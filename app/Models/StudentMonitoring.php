<?php

namespace App\Models;

use App\Enums\MonitoringRating;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentMonitoring extends Model
{
    protected $fillable = [
        'placement_id',
        'student_id',
        'monitor_id',
        'monitor_role',
        'monitoring_date',
        'overall_rating',
        'progress_notes',
        'obstacles',
        'follow_up',
    ];

    protected function casts(): array
    {
        return [
            'monitoring_date' => 'date',
            'overall_rating' => MonitoringRating::class,
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(InternshipPlacement::class, 'placement_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'monitor_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(MonitoringAnswer::class)->orderBy('question_order_snapshot');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MonitoringAttachment::class);
    }
}
