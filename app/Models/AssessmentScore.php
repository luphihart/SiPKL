<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentScore extends Model
{
    protected $fillable = [
        'assessment_id',
        'assessment_category_id',
        'assessment_indicator_id',
        'evaluator_role',
        'objective_code_snapshot',
        'objective_name_snapshot',
        'objective_order_snapshot',
        'indicator_code_snapshot',
        'indicator_order_snapshot',
        'category_name_snapshot',
        'weight_snapshot',
        'score',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'objective_order_snapshot' => 'integer',
            'indicator_order_snapshot' => 'integer',
            'weight_snapshot' => 'float',
            'score' => 'float',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AssessmentCategory::class, 'assessment_category_id');
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(AssessmentIndicator::class, 'assessment_indicator_id');
    }
}
