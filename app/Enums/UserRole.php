<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Student = 'student';
    case SchoolSupervisor = 'school_supervisor';
    case IndustrySupervisor = 'industry_supervisor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin Sekolah',
            self::Student => 'Siswa',
            self::SchoolSupervisor => 'Guru Pembimbing',
            self::IndustrySupervisor => 'Pembimbing Industri',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Admin => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::Student => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::SchoolSupervisor => 'bg-sky-50 text-sky-700 border-sky-200',
            self::IndustrySupervisor => 'bg-amber-50 text-amber-700 border-amber-200',
        };
    }

    public function isSupervisor(): bool
    {
        return in_array($this, [self::SchoolSupervisor, self::IndustrySupervisor], true);
    }
}
