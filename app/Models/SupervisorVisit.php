<?php

namespace App\Models;

use App\Enums\VisitActivityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupervisorVisit extends Model
{
    protected $fillable = [
        'supervisor_id',
        'company_id',
        'activity_type',
        'visit_date',
        'duration_days',
        'nip',
        'rank_grade',
        'destination_name',
        'destination_address',
        'issue_city',
        'activity_report',
        'photo_path',
        'photo_name',
    ];

    protected function casts(): array
    {
        return [
            'activity_type' => VisitActivityType::class,
            'visit_date' => 'date',
            'duration_days' => 'integer',
        ];
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function destinationFull(): string
    {
        $name = trim($this->destination_name);
        $address = trim($this->destination_address);

        if ($address === '' || $address === '-') {
            return $name;
        }

        return "{$name}, {$address}";
    }

    public function resolvedNip(): string
    {
        return trim((string) ($this->nip ?: $this->supervisor?->supervisorProfile?->nip_or_id ?: '-'));
    }

    public function durationLabel(): string
    {
        $days = max(1, (int) $this->duration_days);

        return "{$days} (".$this->terbilang($days).') Hari';
    }

    private function terbilang(int $number): string
    {
        $words = [
            0 => 'nol', 1 => 'satu', 2 => 'dua', 3 => 'tiga', 4 => 'empat',
            5 => 'lima', 6 => 'enam', 7 => 'tujuh', 8 => 'delapan', 9 => 'sembilan',
            10 => 'sepuluh', 11 => 'sebelas',
        ];

        if ($number < 12) {
            return $words[$number];
        }
        if ($number < 20) {
            return $words[$number - 10].' belas';
        }
        if ($number < 100) {
            $tens = intdiv($number, 10);
            $rem = $number % 10;

            return trim($words[$tens].' puluh'.($rem > 0 ? ' '.$words[$rem] : ''));
        }

        return (string) $number;
    }
}
