<?php

namespace App\Policies;

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\User;

class AssessmentPolicy
{
    public function view(User $user, Assessment $assessment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            // Siswa hanya melihat penilaian yang sudah final.
            return (int) $assessment->student_id === (int) $user->id
                && $assessment->status === AssessmentStatus::Finalized;
        }

        return $assessment->placement && $user->supervisesPlacement($assessment->placement);
    }

    public function evaluate(User $user, Assessment $assessment): bool
    {
        if ($assessment->isFinalized()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isSupervisor()
            && $assessment->placement
            && $user->supervisesPlacement($assessment->placement);
    }

    public function finalize(User $user, Assessment $assessment): bool
    {
        return $user->isAdmin() && ! $assessment->isFinalized();
    }
}
