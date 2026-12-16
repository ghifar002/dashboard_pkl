<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Video;

class VideoPolicy
{
    /** SVP melihat semua video; Editor hanya video yang ditugaskan kepadanya. */
    public function view(User $user, Video $video): bool
    {
        return $user->isSvp() || ($user->isEditor() && $video->assigned_to === $user->id);
    }

    /** Hanya Editor yang ditugaskan yang boleh mengerjakan/mengirim video. */
    public function work(User $user, Video $video): bool
    {
        return $user->isEditor() && $video->assigned_to === $user->id;
    }
}
