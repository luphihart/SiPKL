<?php

namespace App\Policies;

use App\Models\SupervisorVisit;
use App\Models\User;

class SupervisorVisitPolicy
{
    public function view(User $user, SupervisorVisit $visit): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isSchoolSupervisor() && (int) $visit->supervisor_id === (int) $user->id;
    }

    public function update(User $user, SupervisorVisit $visit): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isSchoolSupervisor() && (int) $visit->supervisor_id === (int) $user->id;
    }

    public function delete(User $user, SupervisorVisit $visit): bool
    {
        return $this->update($user, $visit);
    }
}
