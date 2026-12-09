<?php

namespace App\Models;

use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'avatar_path',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student;
    }

    public function isSchoolSupervisor(): bool
    {
        return $this->role === UserRole::SchoolSupervisor;
    }

    public function isIndustrySupervisor(): bool
    {
        return $this->role === UserRole::IndustrySupervisor;
    }

    public function isSupervisor(): bool
    {
        return $this->role?->isSupervisor() ?? false;
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function supervisorProfile(): HasOne
    {
        return $this->hasOne(SupervisorProfile::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'student_id');
    }

    public function activePlacement(): HasOne
    {
        return $this->hasOne(InternshipPlacement::class, 'student_id')
            ->ofMany(
                ['start_date' => 'max', 'id' => 'max'],
                fn ($q) => $q->where('status', PlacementStatus::Active->value)
            );
    }

    public function schoolSupervisedPlacements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'school_supervisor_id');
    }

    public function industrySupervisedPlacements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'industry_supervisor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    public function dailyJournals(): HasMany
    {
        return $this->hasMany(DailyJournal::class, 'student_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'student_id');
    }

    public function monitorings(): HasMany
    {
        return $this->hasMany(StudentMonitoring::class, 'student_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'student_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Placement IDs yang dapat diakses pembimbing (guru atau industri).
     */
    public function supervisedPlacementIds(): array
    {
        if ($this->isAdmin()) {
            return InternshipPlacement::pluck('id')->all();
        }

        if ($this->isSchoolSupervisor()) {
            return $this->schoolSupervisedPlacements()->pluck('id')->all();
        }

        if ($this->isIndustrySupervisor()) {
            $companyId = $this->supervisorProfile?->company_id;

            return InternshipPlacement::query()
                ->where(function ($q) use ($companyId) {
                    $q->where('industry_supervisor_id', $this->id);
                    if ($companyId) {
                        $q->orWhere('company_id', $companyId);
                    }
                })
                ->pluck('id')
                ->all();
        }

        return [];
    }

    public function supervisesPlacement(InternshipPlacement $placement): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isSchoolSupervisor()) {
            return (int) $placement->school_supervisor_id === (int) $this->id;
        }

        if ($this->isIndustrySupervisor()) {
            if ((int) $placement->industry_supervisor_id === (int) $this->id) {
                return true;
            }
            $companyId = $this->supervisorProfile?->company_id;

            return $companyId && (int) $placement->company_id === (int) $companyId;
        }

        return false;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = array_map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)), array_slice($parts, 0, 2));

        return implode('', $letters) ?: 'U';
    }
}
