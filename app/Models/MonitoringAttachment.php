<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringAttachment extends Model
{
    protected $fillable = [
        'student_monitoring_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    public function monitoring(): BelongsTo
    {
        return $this->belongsTo(StudentMonitoring::class, 'student_monitoring_id');
    }
}
