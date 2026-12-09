<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'placement_id',
        'company_shift_id',
        'shift_name_snapshot',
        'shift_start_snapshot',
        'shift_end_snapshot',
        'shift_is_overnight',
        'student_id',
        'attendance_date',
        'status',
        'check_in_at',
        'check_in_lat',
        'check_in_lng',
        'check_in_accuracy',
        'check_in_distance_m',
        'check_in_photo_path',
        'check_out_at',
        'check_out_lat',
        'check_out_lng',
        'check_out_accuracy',
        'check_out_distance_m',
        'check_out_photo_path',
        'late_minutes',
        'early_leave_minutes',
        'is_manual',
        'corrected_by',
        'correction_reason',
        'leave_request_id',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'status' => AttendanceStatus::class,
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_lat' => 'float',
            'check_in_lng' => 'float',
            'check_in_accuracy' => 'float',
            'check_in_distance_m' => 'float',
            'check_out_lat' => 'float',
            'check_out_lng' => 'float',
            'check_out_accuracy' => 'float',
            'check_out_distance_m' => 'float',
            'late_minutes' => 'integer',
            'early_leave_minutes' => 'integer',
            'shift_is_overnight' => 'boolean',
            'is_manual' => 'boolean',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'placement_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(CompanyShift::class, 'company_shift_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(LeaveRequest::class);
    }
}
