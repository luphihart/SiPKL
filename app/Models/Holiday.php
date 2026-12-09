<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Holiday extends Model
{
    protected $fillable = [
        'date',
        'name',
        'scope',
        'company_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeLabel(): string
    {
        return match ($this->scope) {
            'national' => 'Libur Nasional',
            'school' => 'Libur Sekolah',
            'company' => 'Libur Perusahaan',
            default => ucfirst($this->scope),
        };
    }
}
