<?php

namespace App\Enums;

enum LeaveType: string
{
    case Permission = 'permission';
    case Sick = 'sick';
    case OfficialDuty = 'official_duty';

    public function label(): string
    {
        return match ($this) {
            self::Permission => 'Izin',
            self::Sick => 'Sakit',
            self::OfficialDuty => 'Tugas Resmi',
        };
    }

    public function toAttendanceStatus(): AttendanceStatus
    {
        return match ($this) {
            self::Permission => AttendanceStatus::Excused,
            self::Sick => AttendanceStatus::Sick,
            self::OfficialDuty => AttendanceStatus::OfficialDuty,
        };
    }
}
