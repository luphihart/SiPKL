<?php

namespace App\Policies;

use App\Models\StudentMonitoring;
use App\Models\User;

class StudentMonitoringPolicy
{
    public function view(User $user, StudentMonitoring $monitoring): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            return (int) $monitoring->student_id === (int) $user->id;
        }

        return $monitoring->placement && $user->supervisesPlacement($monitoring->placement);
    }

    public function delete(User $user, StudentMonitoring $monitoring): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isSupervisor()
            && (int) $monitoring->monitor_id === (int) $user->id
            && $monitoring->placement
            && $user->supervisesPlacement($monitoring->placement);
    }
}
