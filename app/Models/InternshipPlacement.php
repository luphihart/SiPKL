<?php

namespace App\Models;

use App\Enums\PlacementStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InternshipPlacement extends Model
{
    protected $fillable = [
        'internship_period_id',
        'student_id',
        'company_id',
        'school_supervisor_id',
        'industry_supervisor_id',
        'start_date',
        'end_date',
        'leave_approver_role',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => PlacementStatus::class,
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(InternshipPeriod::class, 'internship_period_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function schoolSupervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'school_supervisor_id');
    }

    public function industrySupervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'industry_supervisor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'placement_id');
    }

    public function dailyJournals(): HasMany
    {
        return $this->hasMany(DailyJournal::class, 'placement_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'placement_id');
    }

    public function monitorings(): HasMany
    {
        return $this->hasMany(StudentMonitoring::class, 'placement_id');
    }

    public function assessment(): HasOne
    {
        return $this->hasOne(Assessment::class, 'placement_id');
    }

    public function canApproveLeave(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($this->leave_approver_role === 'school_supervisor') {
            return $user->isSchoolSupervisor() && (int) $this->school_supervisor_id === (int) $user->id;
        }

        if ($this->leave_approver_role === 'industry_supervisor') {
            return $user->isIndustrySupervisor() && $user->supervisesPlacement($this);
        }

        // 'both'
        return $user->supervisesPlacement($this);
    }
}
