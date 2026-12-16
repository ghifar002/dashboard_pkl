<?php

namespace App\Http\Controllers;

use App\Enums\VideoStatus;
use App\Models\Video;
use Illuminate\View\View;

/** Antrean review SVP: video yang menunggu ACC atau revisi, dikelompokkan per tanggal deadline. */
class ReviewController extends Controller
{
    public function __invoke(): View
    {
        $videos = Video::query()
            ->where('status', VideoStatus::MenungguReview->value)
            ->with('logs.user:id,name')
            ->orderBy('deadline')
            ->orderByRaw("CASE priority WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->limit(200)
            ->get();

        $groups = $videos->groupBy(fn (Video $v) => $v->deadline->toDateString());

        return view('review.index', [
            'videos' => $videos,
            'groups' => $groups,
            'totals' => Video::dateTotals($groups->keys()->all()),
        ]);
    }
}
