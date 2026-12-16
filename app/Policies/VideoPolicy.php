<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Video;

class VideoPolicy
{
    /** SVP dan Editor boleh melihat semua video. */
    public function view(User $user, Video $video): bool
    {
        return $user->isSvp() || $user->isEditor();
    }

    /** Hanya Editor yang boleh mengerjakan/mengirim video. */
    public function work(User $user, Video $video): bool
    {
        return $user->isEditor();
    }
}
