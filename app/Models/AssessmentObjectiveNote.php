<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentObjectiveNote extends Model
{
    protected $fillable = [
        'assessment_id',
        'assessment_category_id',
        'evaluator_role',
        'objective_code_snapshot',
        'objective_name_snapshot',
        'objective_order_snapshot',
        'average_score',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'objective_order_snapshot' => 'integer',
            'average_score' => 'float',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function objective(): BelongsTo
    {
        return $this->belongsTo(AssessmentCategory::class, 'assessment_category_id');
    }
}
