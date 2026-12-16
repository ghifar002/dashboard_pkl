<?php

namespace App\Http\Controllers;

use App\Enums\VideoStatus;
use App\Models\Video;
use Illuminate\View\View;

/** Antrean review SVP: semua video yang menunggu keputusan ACC atau revisi. */
class ReviewController extends Controller
{
    public function __invoke(): View
    {
        $videos = Video::query()
            ->where('status', VideoStatus::MenungguReview->value)
            ->with('logs.user:id,name')
            ->orderByUrgency()
            ->paginate(10);

        return view('review.index', ['videos' => $videos]);
    }
}
