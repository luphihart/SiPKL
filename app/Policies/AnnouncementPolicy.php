<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    public function view(User $user, Announcement $announcement): bool
    {
        return Announcement::query()
            ->whereKey($announcement->id)
            ->visibleTo($user)
            ->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $user->isAdmin() || (int) $announcement->author_id === (int) $user->id;
    }
}
