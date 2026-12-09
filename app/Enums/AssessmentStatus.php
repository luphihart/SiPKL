<?php

namespace App\Enums;

enum AssessmentStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Finalized = 'finalized';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::InReview => 'Dalam Penilaian',
            self::Finalized => 'Final',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-600',
            self::InReview => 'bg-amber-50 text-amber-700',
            self::Finalized => 'bg-emerald-50 text-emerald-700',
        };
    }
}
