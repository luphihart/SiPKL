<?php

namespace App\Policies;

use App\Models\InternshipPlacement;
use App\Models\User;

class InternshipPlacementPolicy
{
    public function view(User $user, InternshipPlacement $placement): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            return (int) $placement->student_id === (int) $user->id;
        }

        return $user->supervisesPlacement($placement);
    }
}
