<?php

namespace App\Enums;

enum PlacementStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-50 text-emerald-700',
            self::Completed => 'bg-sky-50 text-sky-700',
            self::Cancelled => 'bg-rose-50 text-rose-700',
        };
    }
}
