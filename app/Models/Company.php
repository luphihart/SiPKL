<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'name',
        'industry_type',
        'address',
        'phone',
        'email',
        'contact_person',
        'latitude',
        'longitude',
        'radius_meters',
        'max_gps_accuracy_meters',
        'work_schedule_mode',
        'ignore_national_holidays',
        'max_weekly_off_days',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meters' => 'integer',
            'max_gps_accuracy_meters' => 'integer',
            'ignore_national_holidays' => 'boolean',
            'max_weekly_off_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function workSchedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(CompanyShift::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isShiftMode(): bool
    {
        return $this->work_schedule_mode === 'shift';
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(Holiday::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class);
    }

    public function supervisorProfiles(): HasMany
    {
        return $this->hasMany(SupervisorProfile::class);
    }
}
