<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\VideoStatus;
use App\Models\User;
use App\Models\Video;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat status video berubah. Setiap perubahan:
 *  - dicek dulu apakah transisinya sah (di dalam transaksi + row lock, aman dari klik ganda),
 *  - dicatat ke video_logs bersama catatannya.
 *
 * baru ──mulai──▶ dikerjakan ──kirim──▶ menunggu_review ──ACC──▶ selesai
 *                     ▲                       │
 *                     └──── revisi ◀──────────┘
 */
class VideoWorkflow
{
    /** SVP menjadwalkan video baru; otomatis masuk ke antrean Editor. */
    public function create(array $data, User $svp): Video
    {
        return DB::transaction(function () use ($data, $svp) {
            $video = new Video($data);
            $video->created_by = $svp->id;
            // Editor hanya satu: video otomatis masuk ke editor tersebut.
            $video->assigned_to = User::query()
                ->where('role', Role::Editor->value)
                ->orderBy('id')
                ->value('id');
            $video->status = VideoStatus::Baru;
            $video->save();

            $video->logs()->create([
                'user_id' => $svp->id,
                'from_status' => null,
                'to_status' => VideoStatus::Baru,
                'note' => null,
            ]);

            return $video;
        });
    }

    /** Editor mulai mengerjakan (dari Belum dikerjakan atau dari Revisi). */
    public function start(Video $video, User $editor, ?string $note = null): Video
    {
        return $this->transition(
            $video,
            [VideoStatus::Baru, VideoStatus::Revisi],
            VideoStatus::Dikerjakan,
            $editor,
            $note,
            function (Video $v) {
                if ($v->started_at === null) {
                    $v->started_at = now();
                }
            },
        );
    }

    /** Editor mengirim hasil edit ke SVP untuk direview. */
    public function submit(Video $video, User $editor, string $resultLink, ?string $note = null): Video
    {
        return $this->transition(
            $video,
            [VideoStatus::Baru, VideoStatus::Dikerjakan, VideoStatus::Revisi],
            VideoStatus::MenungguReview,
            $editor,
            $note,
            function (Video $v) use ($resultLink) {
                if ($v->started_at === null) {
                    $v->started_at = now();
                }
                $v->result_link = $resultLink;
                $v->submitted_at = now();
            },
        );
    }

    /** SVP meminta revisi (catatan wajib, divalidasi di controller). */
    public function requestRevision(Video $video, User $svp, string $note): Video
    {
        return $this->transition(
            $video,
            [VideoStatus::MenungguReview],
            VideoStatus::Revisi,
            $svp,
            $note,
            function (Video $v) {
                $v->revision_count = $v->revision_count + 1;
                $v->completed_at = null;
            },
        );
    }

    /** SVP meng-ACC hasil edit. */
    public function approve(Video $video, User $svp, ?string $note = null): Video
    {
        return $this->transition(
            $video,
            [VideoStatus::MenungguReview],
            VideoStatus::Selesai,
            $svp,
            $note,
            function (Video $v) {
                $v->completed_at = now();
            },
        );
    }

    /**
     * @param  list<VideoStatus>  $allowedFrom
     */
    private function transition(
        Video $video,
        array $allowedFrom,
        VideoStatus $to,
        User $actor,
        ?string $note,
        ?Closure $mutate = null,
    ): Video {
        return DB::transaction(function () use ($video, $allowedFrom, $to, $actor, $note, $mutate) {
            $locked = Video::query()->lockForUpdate()->findOrFail($video->getKey());

            if (! in_array($locked->status, $allowedFrom, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status video sudah berubah menjadi "'.$locked->status->label().'". Muat ulang halaman lalu coba lagi.',
                ]);
            }

            $previous = $locked->status;
            $locked->status = $to;

            if ($mutate !== null) {
                $mutate($locked);
            }

            $locked->save();

            $locked->logs()->create([
                'user_id' => $actor->id,
                'from_status' => $previous,
                'to_status' => $to,
                'note' => filled($note) ? trim($note) : null,
            ]);

            return $locked;
        });
    }
}
