<?php

namespace App\Policies;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            return (int) $leaveRequest->student_id === (int) $user->id;
        }

        return $leaveRequest->placement && $user->supervisesPlacement($leaveRequest->placement);
    }

    public function cancel(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->isStudent()
            && (int) $leaveRequest->student_id === (int) $user->id
            && $leaveRequest->status === LeaveStatus::Pending;
    }

    public function decide(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($leaveRequest->status !== LeaveStatus::Pending) {
            return false;
        }

        return $leaveRequest->placement && $leaveRequest->placement->canApproveLeave($user);
    }

    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->isAdmin();
    }
}
