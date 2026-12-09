<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkSchedule extends Model
{
    protected $fillable = [
        'company_id',
        'day_of_week',
        'is_workday',
        'start_time',
        'end_time',
        'late_tolerance_minutes',
        'check_in_open_before_minutes',
        'check_in_close_after_minutes',
        'check_out_close_after_minutes',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_workday' => 'boolean',
            'late_tolerance_minutes' => 'integer',
            'check_in_open_before_minutes' => 'integer',
            'check_in_close_after_minutes' => 'integer',
            'check_out_close_after_minutes' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public static function dayName(int $dayOfWeek): string
    {
        return match ($dayOfWeek) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
            default => '-',
        };
    }
}
