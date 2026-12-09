<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalReview extends Model
{
    protected $fillable = [
        'daily_journal_id',
        'reviewer_id',
        'action',
        'notes',
    ];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(DailyJournal::class, 'daily_journal_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
