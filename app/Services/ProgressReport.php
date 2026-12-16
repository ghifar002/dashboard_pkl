<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\VideoStatus;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Laporan progres untuk SVP: berapa video dikirim/di-ACC, mana yang belum beres,
 * per hari atau per minggu (Senin–Minggu), total dan per editor.
 *
 * Definisi:
 *  - Dikirim ke review : jumlah kejadian "kirim" oleh Editor pada periode itu.
 *  - Di-ACC            : jumlah kejadian "selesai" oleh SVP pada periode itu.
 *  - Revisi diminta    : jumlah kejadian "revisi" oleh SVP pada periode itu.
 *  - Belum beres       : video aktif (belum di-ACC) yang deadline-nya jatuh di periode itu
 *                        (kondisi saat laporan dibuka).
 *  - Terlambat         : video aktif yang deadline-nya sebelum periode itu.
 */
class ProgressReport
{
    /**
     * @param  'hari'|'minggu'  $period
     */
    public function build(string $period, Carbon $anchor): array
    {
        $anchor = $anchor->copy()->startOfDay();
        $weekStart = $anchor->copy()->startOfWeek();
        $weekEnd = $anchor->copy()->endOfWeek();

        if ($period === 'hari') {
            $start = $anchor->copy();
            $end = $anchor->copy()->endOfDay();
        } else {
            $start = $weekStart->copy();
            $end = $weekEnd->copy();
        }

        // Semua kejadian penting dalam minggu terpilih; periode "hari" cukup memfilternya.
        $weekLogs = VideoLog::query()
            ->whereBetween('created_at', [$weekStart, $weekEnd])
            ->whereIn('to_status', [
                VideoStatus::MenungguReview->value,
                VideoStatus::Selesai->value,
                VideoStatus::Revisi->value,
            ])
            ->with('video:id,title,assigned_to')
            ->get();

        $logs = $weekLogs->filter(fn (VideoLog $log) => $log->created_at->between($start, $end));

        $due = Video::query()->active()
            ->whereBetween('deadline', [$start->toDateString(), $end->toDateString()])
            ->with('editor:id,name')
            ->orderByUrgency()
            ->get();

        $overdue = Video::query()->active()
            ->where('deadline', '<', $start->toDateString())
            ->with('editor:id,name')
            ->orderBy('deadline')
            ->get();

        $done = Video::query()
            ->where('status', VideoStatus::Selesai->value)
            ->whereBetween('completed_at', [$start, $end])
            ->with('editor:id,name')
            ->orderByDesc('completed_at')
            ->get();

        $unfinished = $due->concat($overdue);

        $editors = User::query()
            ->where('role', Role::Editor->value)
            ->orderBy('name')
            ->get(['id', 'name']);

        $single = $editors->count() === 1; // editor tunggal: semua video dihitung miliknya
        $editorRows = $editors->map(function (User $editor) use ($logs, $unfinished, $single) {
            $mine = fn ($video) => $single || $video?->assigned_to === $editor->id;

            return [
                'editor' => $editor,
                'submitted' => $logs
                    ->filter(fn (VideoLog $l) => $l->to_status === VideoStatus::MenungguReview && $l->user_id === $editor->id)
                    ->count(),
                'approved' => $logs
                    ->filter(fn (VideoLog $l) => $l->to_status === VideoStatus::Selesai && $mine($l->video))
                    ->count(),
                'revisions' => $logs
                    ->filter(fn (VideoLog $l) => $l->to_status === VideoStatus::Revisi && $mine($l->video))
                    ->count(),
                'unfinished' => $unfinished->filter(fn ($v) => $mine($v))->count(),
            ];
        });

        return [
            'period' => $period,
            'start' => $start,
            'end' => $end,
            'kpi' => [
                'submitted' => $this->countTo($logs, VideoStatus::MenungguReview),
                'approved' => $this->countTo($logs, VideoStatus::Selesai),
                'revisions' => $this->countTo($logs, VideoStatus::Revisi),
                'unfinished' => $due->count(),
                'overdue' => $overdue->count(),
            ],
            'editors' => $editorRows,
            'series' => $this->weekSeries($weekStart, $weekEnd, $weekLogs),
            'due' => $due,
            'overdue' => $overdue,
            'done' => $done,
        ];
    }

    private function countTo(Collection $logs, VideoStatus $status): int
    {
        return $logs->filter(fn (VideoLog $l) => $l->to_status === $status)->count();
    }

    /**
     * Data 7 hari (Senin–Minggu) untuk grafik dan tabel ringkas.
     *
     * @return list<array{date: Carbon, label: string, full: string, submitted: int, approved: int, unfinished: int}>
     */
    private function weekSeries(Carbon $weekStart, Carbon $weekEnd, Collection $weekLogs): array
    {
        $weekDue = Video::query()->active()
            ->whereBetween('deadline', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get(['id', 'deadline']);

        $series = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->copy()->addDays($i);

            $series[] = [
                'date' => $day,
                'label' => $day->translatedFormat('D'),
                'full' => $day->translatedFormat('l, d M'),
                'submitted' => $weekLogs
                    ->filter(fn (VideoLog $l) => $l->to_status === VideoStatus::MenungguReview && $l->created_at->isSameDay($day))
                    ->count(),
                'approved' => $weekLogs
                    ->filter(fn (VideoLog $l) => $l->to_status === VideoStatus::Selesai && $l->created_at->isSameDay($day))
                    ->count(),
                'unfinished' => $weekDue
                    ->filter(fn (Video $v) => $v->deadline->isSameDay($day))
                    ->count(),
            ];
        }

        return $series;
    }
}
