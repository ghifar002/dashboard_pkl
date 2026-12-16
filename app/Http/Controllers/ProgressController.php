<?php

namespace App\Http\Controllers;

use App\Services\ProgressReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ProgressController extends Controller
{
    public function __invoke(Request $request, ProgressReport $progress): View
    {
        $period = $request->query('periode') === 'hari' ? 'hari' : 'minggu';
        $anchor = $this->anchor((string) $request->query('tanggal', ''));

        $report = $progress->build($period, $anchor);

        $step = $period === 'hari' ? fn (Carbon $d, int $n) => $d->copy()->addDays($n)
                                   : fn (Carbon $d, int $n) => $d->copy()->addWeeks($n);

        return view('progress.index', [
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
}
