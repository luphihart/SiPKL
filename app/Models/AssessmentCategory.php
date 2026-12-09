<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentCategory extends Model
{
    protected $fillable = [
        'evaluator_role',
        'code',
        'name',
        'description',
        'is_major_specific',
        'weight',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_major_specific' => 'boolean',
            'weight' => 'float',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(AssessmentIndicator::class, 'assessment_category_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Ambil daftar indikator aktif yang berlaku untuk siswa pada jurusan tertentu.
     * - Jika TP bertanda khusus jurusan (mis. TP 3): ambil indikator milik jurusan siswa;
     *   bila jurusan tsb belum punya indikator khusus, fallback ke indikator umum (major_id null).
     * - Jika TP umum (mis. TP 1, 2, 4): ambil indikator umum + indikator khusus jurusan siswa (jika ada).
     *
     * @return Collection<int, AssessmentIndicator>
     */
    public function activeIndicatorsForMajor(?int $majorId): Collection
    {
        $active = $this->relationLoaded('indicators')
            ? $this->indicators->where('is_active', true)->values()
            : $this->indicators()->where('is_active', true)->get();

        if ($this->is_major_specific) {
            if ($majorId !== null) {
                $majorSpecific = $active->where('major_id', $majorId)->values();
                if ($majorSpecific->isNotEmpty()) {
                    return $majorSpecific;
                }
            }

            return $active->whereNull('major_id')->values();
        }

        return $active->filter(
            fn (AssessmentIndicator $ind) => $ind->major_id === null || ($majorId !== null && (int) $ind->major_id === $majorId)
        )->values();
    }

    public function evaluatorLabel(): string
    {
        return $this->evaluator_role === 'industry_supervisor'
            ? 'Pembimbing Industri'
            : 'Guru Pembimbing';
    }

    public function displayCode(): string
    {
        return $this->code !== null && $this->code !== '' ? $this->code : (string) $this->sort_order;
    }
}
