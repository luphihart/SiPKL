<?php

namespace App\Models;

use App\Enums\MonitoringRating;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringAnswer extends Model
{
    protected $fillable = [
        'student_monitoring_id',
        'monitoring_question_id',
        'question_text_snapshot',
        'question_order_snapshot',
        'rating',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'question_order_snapshot' => 'integer',
            'rating' => MonitoringRating::class,
        ];
    }

    public function monitoring(): BelongsTo
    {
        return $this->belongsTo(StudentMonitoring::class, 'student_monitoring_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(MonitoringQuestion::class, 'monitoring_question_id');
    }
}
