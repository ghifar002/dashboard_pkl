<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Services\VideoWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Aksi perubahan status: Editor (mulai, kirim) dan SVP (review: revisi / ACC). */
class VideoWorkflowController extends Controller
{
    public function start(Request $request, Video $video, VideoWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('work', $video);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $workflow->start($video, $request->user(), $data['note'] ?? null);

        return $this->backTo($request, $video)
            ->with('status', 'Status diubah menjadi "Dikerjakan". Selamat mengedit!');
    }

    public function submit(Request $request, Video $video, VideoWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('work', $video);

        $data = $request->validate([
            'result_link' => ['required', 'string', 'max:500', 'url:http,https'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $workflow->submit($video, $request->user(), $data['result_link'], $data['note'] ?? null);

        return $this->backTo($request, $video)
            ->with('status', 'Hasil edit terkirim ke SVP untuk direview.');
    }

    public function review(Request $request, Video $video, VideoWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['revisi', 'acc'])],
            'note' => ['required_if:action,revisi', 'nullable', 'string', 'max:2000'],
        ], [
            'note.required_if' => 'Catatan wajib diisi saat meminta revisi, supaya editor tahu apa yang perlu diubah.',
        ]);

        if ($data['action'] === 'revisi') {
            $workflow->requestRevision($video, $request->user(), $data['note']);
            $message = 'Revisi diminta. Video dikembalikan ke editor.';
        } else {
            $workflow->approve($video, $request->user(), $data['note'] ?? null);
            $message = 'Video di-ACC dan ditandai selesai.';
        }

        // Dari halaman Review, kembali ke antrean supaya bisa lanjut ke video berikutnya.
        $target = $request->input('from') === 'review'
            ? route('review.index')
            : route('videos.show', $video);

        return redirect($target)->with('status', $message);
    }

    /** Dari antrean kerja (kartu) kembali ke antrean; selain itu ke halaman detail video. */
    private function backTo(Request $request, Video $video): RedirectResponse
    {
        return $request->input('from') === 'queue'
            ? redirect()->route('dashboard')
            : redirect()->route('videos.show', $video);
    }
}
