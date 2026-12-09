<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case Excused = 'excused';
    case Sick = 'sick';
    case OfficialDuty = 'official_duty';
    case ShiftOff = 'shift_off';
    case Absent = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Late => 'Terlambat',
            self::Excused => 'Izin',
            self::Sick => 'Sakit',
            self::OfficialDuty => 'Tugas Resmi',
            self::ShiftOff => 'Libur Shift',
            self::Absent => 'Alpa / Tidak Hadir',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Present => 'bg-emerald-50 text-emerald-700',
            self::Late => 'bg-amber-50 text-amber-700',
            self::Excused => 'bg-sky-50 text-sky-700',
            self::Sick => 'bg-purple-50 text-purple-700',
            self::OfficialDuty => 'bg-indigo-50 text-indigo-700',
            self::ShiftOff => 'bg-violet-100 text-violet-700',
            self::Absent => 'bg-rose-50 text-rose-700',
        };
    }
}
