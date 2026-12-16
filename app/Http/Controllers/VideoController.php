<?php

namespace App\Http\Controllers;

use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\VideoStatus;
use App\Http\Requests\VideoRequest;
use App\Models\User;
use App\Models\Video;
use App\Services\VideoWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VideoController extends Controller
{
    /** Penjadwalan (SVP): form tambah + daftar video dengan pencarian, filter, urutan, paginasi. */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'aktif');
        $priority = (string) $request->query('prioritas', '');
        $sort = (string) $request->query('urut', 'deadline_asc');
        $per = (int) $request->query('per', 8);
        $per = in_array($per, [4, 8, 12, 24], true) ? $per : 8;

        $query = Video::query()->with('editor:id,name');

        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $query->where(function ($w) use ($like) {
                $w->whereRaw('LOWER(title) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(brief) LIKE ?', [$like]);
            });
        }

        if ($status === 'aktif') {
            $query->active();
        } elseif (VideoStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if (Priority::tryFrom($priority) !== null) {
            $query->where('priority', $priority);
        }

        $priorityCase = "CASE priority WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END";

        match ($sort) {
            'deadline_desc' => $query->orderByDesc('deadline')->orderByRaw($priorityCase),
            'prioritas_desc' => $query->orderByRaw($priorityCase)->orderBy('deadline'),
            'prioritas_asc' => $query->orderByRaw($priorityCase.' DESC')->orderBy('deadline'),
            'terbaru' => $query->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->orderBy('deadline')->orderByRaw($priorityCase),
        };

        return view('videos.index', [
            'videos' => $query->paginate($per)->withQueryString(),
            'hasEditor' => $this->hasEditor(),
            'filters' => compact('q', 'status', 'priority', 'sort', 'per'),
        ]);
    }

    public function store(VideoRequest $request, VideoWorkflow $workflow): RedirectResponse
    {
        $data = $request->validated();

        // Cegah video ganda kalau tombol Simpan terklik berkali-kali saat koneksi lambat.
        $duplicate = Video::query()
            ->where('created_by', $request->user()->id)
            ->where('title', $data['title'])
            ->where('brief', $data['brief'])
            ->where('drive_link', $data['drive_link'])
            ->where('created_at', '>=', now()->subMinutes(2))
            ->exists();

        if ($duplicate) {
            return redirect()
                ->route('videos.index')
                ->with('status', 'Video "'.$data['title'].'" sudah dijadwalkan barusan, jadi tidak dibuat dua kali.');
        }

        $video = $workflow->create($data, $request->user());

        return redirect()
            ->route('videos.index')
            ->with('status', 'Video "'.$video->title.'" dijadwalkan dan langsung dikirim ke editor.');
    }

    /** Detail video: SVP dan Editor boleh melihat semua video. */
    public function show(Request $request, Video $video): View
    {
        Gate::authorize('view', $video);

        $video->load(['editor:id,name', 'creator:id,name', 'logs.user:id,name,role']);

        $latestRevision = $video->status === VideoStatus::Revisi
            ? $video->logs->last(fn ($log) => $log->to_status === VideoStatus::Revisi)
            : null;

        return view('videos.show', [
            'video' => $video,
            'latestRevision' => $latestRevision,
        ]);
    }

    public function update(VideoRequest $request, Video $video): RedirectResponse
    {
        if ($video->status === VideoStatus::Selesai) {
            return back()->withErrors(['status' => 'Video yang sudah selesai tidak bisa diubah.']);
        }

        $video->update($request->validated());

        return redirect()
            ->route('videos.show', $video)
            ->with('status', 'Perubahan jadwal disimpan.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        $title = $video->title;
        $video->delete();

        return redirect()
            ->route('videos.index')
            ->with('status', 'Video "'.$title.'" dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'exists:videos,id'],
        ], [
            'ids.required' => 'Pilih minimal satu video untuk dihapus.',
            'ids.min' => 'Pilih minimal satu video untuk dihapus.',
        ]);

        $count = Video::whereIn('id', $data['ids'])->delete();

        return redirect()
            ->route('videos.index')
            ->with('status', $count.' video dihapus.');
    }

    private function hasEditor(): bool
    {
        return User::query()->where('role', Role::Editor->value)->exists();
    }
}
