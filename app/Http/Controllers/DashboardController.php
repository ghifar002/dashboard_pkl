<?php

namespace App\Http\Controllers;

use App\Enums\VideoStatus;
use App\Models\Video;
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

        return view('dashboard.svp', [
            'kpi' => $kpi,
            'awaiting' => $awaiting,
            'urgent' => $urgent,
            'today' => $progress->build('hari', $today),
        ]);
    }

    /** Antrean Kerja Editor: video yang perlu dikerjakan, dikelompokkan per tanggal deadline. */
    private function editor(Request $request): View
    {
        $today = Carbon::today();
        $work = VideoStatus::editorWorkValues();
        $soonLimit = $today->copy()->addDays(2)->toDateString();

        $counts = [
            'aktif' => Video::query()->whereIn('status', $work)->count(),
            'revisi' => Video::query()->where('status', VideoStatus::Revisi->value)->count(),
            'tinggi' => Video::query()->whereIn('status', $work)->where('priority', 'tinggi')->count(),
            'mepet' => Video::query()->whereIn('status', $work)->where('deadline', '<=', $soonLimit)->count(),
        ];

        $filter = (string) $request->query('filter', 'aktif');
        if (! array_key_exists($filter, $counts)) {
            $filter = 'aktif';
        }

        $query = Video::query()->with('logs');

        match ($filter) {
            'revisi' => $query->where('status', VideoStatus::Revisi->value),
            'tinggi' => $query->whereIn('status', $work)->where('priority', 'tinggi'),
            'mepet' => $query->whereIn('status', $work)->where('deadline', '<=', $soonLimit),
            default => $query->whereIn('status', $work),
        };

        // Per tanggal (terdekat dulu, yang terlambat otomatis paling kiri); di dalam tanggal, prioritas tinggi dulu.
        $videos = $query->orderBy('deadline')
            ->orderByRaw("CASE priority WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->limit(200)
            ->get();

        $groups = $videos->groupBy(fn (Video $v) => $v->deadline->toDateString());

        return view('dashboard.editor', [
            'videos' => $videos,
            'groups' => $groups,
            'totals' => Video::dateTotals($groups->keys()->all()),
            'counts' => $counts,
            'filter' => $filter,
        ]);
    }
}
