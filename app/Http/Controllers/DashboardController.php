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
            ? $this->svp($request, $progress)
            : $this->editor($request);
    }

    /** Dashboard SVP: yang perlu tindakan sekarang + laporan per hari/minggu. */
    private function svp(Request $request, ProgressReport $progress): View
    {
        $today = Carbon::today();

        $attention = [
            'review' => Video::where('status', VideoStatus::MenungguReview->value)->count(),
            'overdue' => Video::active()->where('deadline', '<', $today->toDateString())->count(),
            'soon' => Video::active()
                ->whereBetween('deadline', [$today->toDateString(), $today->copy()->addDays(2)->toDateString()])
                ->count(),
        ];

        $period = $request->query('periode') === 'hari' ? 'hari' : 'minggu';
        $anchor = $this->anchor((string) $request->query('tanggal', ''));
        $report = $progress->build($period, $anchor);

        $step = $period === 'hari'
            ? fn (Carbon $d, int $n) => $d->copy()->addDays($n)
            : fn (Carbon $d, int $n) => $d->copy()->addWeeks($n);

        return view('dashboard.svp', [
            'attention' => $attention,
            'report' => $report,
            'period' => $period,
            'anchor' => $anchor,
            'prev' => $step($anchor, -1)->toDateString(),
            'next' => $step($anchor, 1)->toDateString(),
            'chart' => [
                'labels' => array_column($report['series'], 'label'),
                'submitted' => array_column($report['series'], 'submitted'),
                'approved' => array_column($report['series'], 'approved'),
                'unfinished' => array_column($report['series'], 'unfinished'),
            ],
        ]);
    }

    private function anchor(string $value): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            try {
                return Carbon::createFromFormat('!Y-m-d', $value);
            } catch (\Throwable) {
                // jatuh ke hari ini
            }
        }

        return Carbon::today();
    }

    /** Antrean Kerja Editor: video yang perlu dikerjakan, dikelompokkan per tanggal deadline. */
    private function editor(Request $request): View
    {
        $today = Carbon::today();
        $work = VideoStatus::editorWorkValues();
        $soonLimit = $today->copy()->addDays(2)->toDateString();

        $counts = [
            'aktif' => Video::query()->whereIn('status', $work)->count(),
            'dikerjakan' => Video::query()->where('status', VideoStatus::Dikerjakan->value)->count(),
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
            'dikerjakan' => $query->where('status', VideoStatus::Dikerjakan->value),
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
