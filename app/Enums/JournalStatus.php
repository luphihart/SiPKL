<?php

namespace App\Enums;

enum JournalStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case NeedsRevision = 'needs_revision';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Menunggu Review',
            self::NeedsRevision => 'Perlu Revisi',
            self::Approved => 'Disetujui',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-600',
            self::Submitted => 'bg-sky-50 text-sky-700',
            self::NeedsRevision => 'bg-amber-50 text-amber-700',
            self::Approved => 'bg-emerald-50 text-emerald-700',
        };
    }
}
