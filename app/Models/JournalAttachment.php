<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalAttachment extends Model
{
    protected $fillable = [
        'daily_journal_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(DailyJournal::class, 'daily_journal_id');
    }
}
