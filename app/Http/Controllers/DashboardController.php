<?php

namespace App\Http\Controllers;

use App\Enums\VideoStatus;
use App\Models\Video;
use App\Models\VideoLog;
use App\Services\ProgressReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ProgressReport $progress): View
    {
        return $request->user()->isSvp()
            ? $this->svp($progress)
            : $this->editor($request);
    }

    private function svp(ProgressReport $progress): View
    {
        $today = Carbon::today();

        $kpi = [
            'review' => Video::where('status', VideoStatus::MenungguReview->value)->count(),
            'working' => Video::whereIn('status', [VideoStatus::Baru->value, VideoStatus::Dikerjakan->value])->count(),
            'revision' => Video::where('status', VideoStatus::Revisi->value)->count(),
            'overdue' => Video::active()->where('deadline', '<', $today->toDateString())->count(),
            'done_week' => Video::where('status', VideoStatus::Selesai->value)
                ->whereBetween('completed_at', [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()])
                ->count(),
        ];

        $awaiting = Video::where('status', VideoStatus::MenungguReview->value)
            ->with('editor:id,name')
            ->orderBy('submitted_at')
            ->limit(6)
            ->get();

        // Video yang masih di tangan Editor, diurutkan dari yang paling mendesak.
        $urgent = Video::query()
            ->whereIn('status', VideoStatus::editorWorkValues())
            ->with('editor:id,name')
            ->orderByUrgency()
            ->limit(4)
            ->get();

        $activity = VideoLog::with(['video:id,title', 'user:id,name'])
            ->latest()
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('dashboard.svp', [
            'kpi' => $kpi,
            'awaiting' => $awaiting,
            'urgent' => $urgent,
            'activity' => $activity,
            'today' => $progress->build('hari', $today),
        ]);
    }

    private function editor(Request $request): View
    {
        $user = $request->user();
        $today = Carbon::today();
        $work = VideoStatus::editorWorkValues();
        $soonLimit = $today->copy()->addDays(2)->toDateString();

        $mine = fn () => Video::query()->where('assigned_to', $user->id);

        $counts = [
            'aktif' => $mine()->whereIn('status', $work)->count(),
            'revisi' => $mine()->where('status', VideoStatus::Revisi->value)->count(),
            'tinggi' => $mine()->whereIn('status', $work)->where('priority', 'tinggi')->count(),
            'mepet' => $mine()->whereIn('status', $work)->where('deadline', '<=', $soonLimit)->count(),
            'menunggu' => $mine()->where('status', VideoStatus::MenungguReview->value)->count(),
            'selesai' => $mine()->where('status', VideoStatus::Selesai->value)->count(),
        ];

        $filter = (string) $request->query('filter', 'aktif');
        if (! array_key_exists($filter, $counts)) {
            $filter = 'aktif';
        }

        $query = $mine()->with('creator:id,name');

        if ($filter === 'aktif') {
            $query->whereIn('status', $work)->orderByUrgency();
        } elseif ($filter === 'revisi') {
            $query->where('status', VideoStatus::Revisi->value)->orderByUrgency();
        } elseif ($filter === 'tinggi') {
            $query->whereIn('status', $work)->where('priority', 'tinggi')->orderByUrgency();
        } elseif ($filter === 'mepet') {
            $query->whereIn('status', $work)->where('deadline', '<=', $soonLimit)->orderByUrgency();
        } elseif ($filter === 'menunggu') {
            $query->where('status', VideoStatus::MenungguReview->value)->orderBy('submitted_at');
        } else {
            $query->where('status', VideoStatus::Selesai->value)->orderByDesc('completed_at');
        }

        $kpi = [
            'aktif' => $counts['aktif'],
            'revisi' => $counts['revisi'],
            'mepet' => $counts['mepet'],
            'done_week' => $mine()->where('status', VideoStatus::Selesai->value)
                ->whereBetween('completed_at', [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()])
                ->count(),
        ];

        return view('dashboard.editor', [
            'videos' => $query->paginate(8)->withQueryString(),
            'counts' => $counts,
            'filter' => $filter,
            'kpi' => $kpi,
        ]);
    }
}
