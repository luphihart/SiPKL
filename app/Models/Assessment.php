<?php

namespace App\Models;

use App\Enums\AssessmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    protected $fillable = [
        'placement_id',
        'student_id',
        'school_score_total',
        'industry_score_total',
        'school_weight_snapshot',
        'industry_weight_snapshot',
        'final_score',
        'grade_letter',
        'school_notes',
        'industry_notes',
        'industry_evidence_path',
        'industry_evidence_name',
        'industry_entered_by_school',
        'school_submitted_by',
        'school_submitted_at',
        'industry_submitted_by',
        'industry_submitted_at',
        'status',
        'finalized_by',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'school_score_total' => 'float',
            'industry_score_total' => 'float',
            'school_weight_snapshot' => 'float',
            'industry_weight_snapshot' => 'float',
            'final_score' => 'float',
            'school_submitted_at' => 'datetime',
            'industry_submitted_at' => 'datetime',
            'finalized_at' => 'datetime',
            'industry_entered_by_school' => 'boolean',
            'status' => AssessmentStatus::class,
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

    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class)
            ->orderBy('objective_order_snapshot')
            ->orderBy('indicator_order_snapshot')
            ->orderBy('id');
    }

    public function objectiveNotes(): HasMany
    {
        return $this->hasMany(AssessmentObjectiveNote::class)
            ->orderBy('objective_order_snapshot')
            ->orderBy('id');
    }

    public function schoolSubmitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'school_submitted_by');
    }

    public function industrySubmitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'industry_submitted_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function isFinalized(): bool
    {
        return $this->status === AssessmentStatus::Finalized;
    }

    public function hasIndustryEvidence(): bool
    {
        return ! empty($this->industry_evidence_path);
    }
}
