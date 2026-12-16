<?php

namespace App\Http\Controllers;

use App\Enums\VideoStatus;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Terkirim (Editor): video yang sudah dikirim, menunggu review SVP atau sudah selesai (30 hari terakhir). */
class EditorSentController extends Controller
{
    public function __invoke(Request $request): View
    {
        $since = Carbon::today()->subDays(30);

        $base = [
            'menunggu' => fn () => Video::query()->where('status', VideoStatus::MenungguReview->value),
            'selesai' => fn () => Video::query()
                ->where('status', VideoStatus::Selesai->value)
                ->where('completed_at', '>=', $since),
        ];

        $counts = [
            'menunggu' => $base['menunggu']()->count(),
            'selesai' => $base['selesai']()->count(),
        ];

        $filter = (string) $request->query('filter', 'menunggu');
        if (! array_key_exists($filter, $base)) {
            $filter = 'menunggu';
        }

        // Menunggu: tanggal terdekat dulu. Selesai: yang terbaru dulu.
        $videos = $base[$filter]()
            ->orderBy('deadline', $filter === 'selesai' ? 'desc' : 'asc')
            ->orderByRaw("CASE priority WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->limit(200)
            ->get();

        $groups = $videos->groupBy(fn (Video $v) => $v->deadline->toDateString());

        return view('editor.sent', [
            'videos' => $videos,
            'groups' => $groups,
            'totals' => Video::dateTotals($groups->keys()->all()),
            'counts' => $counts,
            'filter' => $filter,
        ]);
    }
}
