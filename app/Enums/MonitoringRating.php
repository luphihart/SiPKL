<?php

namespace App\Enums;

enum MonitoringRating: string
{
    case Good = 'good';
    case Fair = 'fair';
    case Poor = 'poor';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Baik',
            self::Fair => 'Cukup',
            self::Poor => 'Kurang',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Good => 'bg-emerald-50 text-emerald-700',
            self::Fair => 'bg-amber-50 text-amber-700',
            self::Poor => 'bg-rose-50 text-rose-700',
        };
    }
}
