<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyShift extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'start_time',
        'end_time',
        'is_overnight',
        'late_tolerance_minutes',
        'check_in_open_before_minutes',
        'check_in_close_after_minutes',
        'check_out_close_after_minutes',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_overnight' => 'boolean',
            'late_tolerance_minutes' => 'integer',
            'check_in_open_before_minutes' => 'integer',
            'check_in_close_after_minutes' => 'integer',
            'check_out_close_after_minutes' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function timeRangeLabel(): string
    {
        $start = substr((string) $this->start_time, 0, 5);
        $end = substr((string) $this->end_time, 0, 5);

        return $this->is_overnight ? "{$start}–{$end} (+1 hari)" : "{$start}–{$end}";
    }

    /**
     * Hitung jendela waktu presensi untuk shift ini pada tanggal mulai tertentu.
     * Mendukung shift lintas hari (overnight, mis. 22:00 - 06:00).
     *
     * @return array{start_time: Carbon, end_time: Carbon, check_in_open: Carbon, check_in_close: Carbon, check_out_open: Carbon, check_out_close: Carbon, late_after: Carbon}
     */
    public function computeWindowsForDate(Carbon $shiftDate): array
    {
        $dateStr = $shiftDate->toDateString();
        $startTime = Carbon::parse($dateStr.' '.$this->start_time, $shiftDate->timezone);
        $endTime = Carbon::parse($dateStr.' '.$this->end_time, $shiftDate->timezone);

        if ($this->is_overnight || $endTime->lte($startTime)) {
            $endTime->addDay();
        }

        return [
            'start_time' => $startTime,
            'end_time' => $endTime,
            'check_in_open' => $startTime->copy()->subMinutes($this->check_in_open_before_minutes),
            'check_in_close' => $startTime->copy()->addMinutes($this->check_in_close_after_minutes),
            'check_out_open' => $endTime->copy(),
            'check_out_close' => $endTime->copy()->addMinutes($this->check_out_close_after_minutes),
            'late_after' => $startTime->copy()->addMinutes($this->late_tolerance_minutes),
        ];
    }
}
