<?php

namespace App\Enums;

enum VisitActivityType: string
{
    case Exploration = 'exploration';
    case Handover = 'handover';
    case Monitoring = 'monitoring';
    case Withdrawal = 'withdrawal';

    public function label(): string
    {
        return match ($this) {
            self::Exploration => 'Penjajakan',
            self::Handover => 'Penyerahan Siswa PKL',
            self::Monitoring => 'Monitoring Siswa',
            self::Withdrawal => 'Penarikan Siswa',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Exploration => 'bg-indigo-50 text-indigo-700',
            self::Handover => 'bg-sky-50 text-sky-700',
            self::Monitoring => 'bg-emerald-50 text-emerald-700',
            self::Withdrawal => 'bg-amber-50 text-amber-700',
        };
    }
}
