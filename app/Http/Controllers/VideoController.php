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
    /** Penjadwalan (SVP): form tambah + papan video per tanggal deadline, dengan pencarian dan filter. */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'aktif');
        $priority = (string) $request->query('prioritas', '');
        $sort = (string) $request->query('urut', 'deadline_asc');
        $sort = in_array($sort, ['deadline_asc', 'deadline_desc'], true) ? $sort : 'deadline_asc';

        $step = 120;
        $limit = min(max((int) $request->query('batas', $step), $step), 600);

        $query = Video::query();

        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $query->where(function ($w) use ($like) {
                $w->whereRaw('LOWER(title) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(brief) LIKE ?', [$like]);
            });
        }

        if (Priority::tryFrom($priority) !== null) {
            $query->where('priority', $priority);
        }

        // Jumlah per status (ikut pencarian dan prioritas) untuk tab status.
        $byStatus = (clone $query)->toBase()->reorder()
            ->selectRaw('status, COUNT(*) AS c')->groupBy('status')->pluck('c', 'status');
        $tabCounts = [
            'semua' => (int) $byStatus->sum(),
            'aktif' => (int) $byStatus->except(VideoStatus::Selesai->value)->sum(),
            VideoStatus::MenungguReview->value => (int) ($byStatus[VideoStatus::MenungguReview->value] ?? 0),
            VideoStatus::Revisi->value => (int) ($byStatus[VideoStatus::Revisi->value] ?? 0),
            VideoStatus::Selesai->value => (int) ($byStatus[VideoStatus::Selesai->value] ?? 0),
        ];

        if ($status === 'aktif') {
            $query->active();
        } elseif (VideoStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $total = (clone $query)->count();

        // Urut per tanggal; di dalam satu tanggal, prioritas tinggi lebih dulu.
        $query->orderBy('deadline', $sort === 'deadline_desc' ? 'desc' : 'asc')
            ->orderByRaw("CASE priority WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END")
            ->orderBy('id');

        $videos = $query->limit($limit)->get();
        $groups = $videos->groupBy(fn (Video $v) => $v->deadline->toDateString());

        $totals = Video::dateTotals($groups->keys()->all());

        return view('videos.index', [
            'videos' => $videos,
            'total' => $total,
            'tabCounts' => $tabCounts,
            'nextLimit' => $total > $videos->count() && $limit < 600 ? $limit + $step : null,
            'groups' => $groups,
            'totals' => $totals,
            'hasEditor' => $this->hasEditor(),
            'filters' => compact('q', 'status', 'priority', 'sort'),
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
            ->where('drive_link', $data['drive_link'] ?? null)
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
