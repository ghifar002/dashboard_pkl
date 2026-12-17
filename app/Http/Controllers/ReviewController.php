<?php

namespace App\Http\Controllers;

use App\Enums\VideoStatus;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Review SVP, dua tampilan:
 * - menunggu: video yang menunggu ACC atau revisi (tampilan utama),
 * - selesai: video yang sudah di-ACC (hanya dibaca).
 * Keduanya dikelompokkan per tanggal deadline.
 */
class ReviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filter = $request->query('filter') === 'selesai' ? 'selesai' : 'menunggu';
        $status = $filter === 'selesai' ? VideoStatus::Selesai : VideoStatus::MenungguReview;

        $counts = Video::query()->toBase()
            ->selectRaw('status, COUNT(*) AS c')
            ->whereIn('status', [VideoStatus::MenungguReview->value, VideoStatus::Selesai->value])
            ->groupBy('status')
            ->pluck('c', 'status');

        $query = Video::query()->where('status', $status->value);

        if ($filter === 'menunggu') {
            $query->with('logs.user:id,name')->orderBy('deadline');
        } else {
            // Yang sudah beres: deadline terbaru lebih dulu.
            $query->orderBy('deadline', 'desc');
        }

        $videos = $query
            ->orderByRaw("CASE priority WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->limit(200)
            ->get();

        $groups = $videos->groupBy(fn (Video $v) => $v->deadline->toDateString());

        return view('review.index', [
            'videos' => $videos,
            'groups' => $groups,
            'totals' => Video::dateTotals($groups->keys()->all()),
            'filter' => $filter,
            'counts' => [
                'menunggu' => (int) ($counts[VideoStatus::MenungguReview->value] ?? 0),
                'selesai' => (int) ($counts[VideoStatus::Selesai->value] ?? 0),
            ],
        ]);
    }
}
