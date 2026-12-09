<?php

namespace App\Services;

use App\Enums\AssessmentStatus;
use App\Models\AppSetting;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\AssessmentIndicator;
use App\Models\AssessmentObjectiveNote;
use App\Models\AssessmentScore;
use App\Models\InternshipPlacement;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentService
{
    public function getOrCreateForPlacement(InternshipPlacement $placement): Assessment
    {
        return Assessment::firstOrCreate(
            ['placement_id' => $placement->id],
            [
                'student_id' => $placement->student_id,
                'school_weight_snapshot' => (float) AppSetting::getValue('assessment_school_weight', 40),
                'industry_weight_snapshot' => (float) AppSetting::getValue('assessment_industry_weight', 60),
                'status' => AssessmentStatus::Draft,
            ]
        );
    }

    /**
     * Ambil daftar Tujuan Pembelajaran (TP) aktif beserta indikator aktif
     * yang berlaku untuk penempatan/jurusan siswa tertentu.
     *
     * @return Collection<int, array{objective: AssessmentCategory, indicators: Collection<int, AssessmentIndicator>}>
     */
    public function getObjectivesWithIndicatorsForPlacement(InternshipPlacement $placement, ?string $evaluatorRole = null): Collection
    {
        $placement->loadMissing('student.studentProfile');
        $majorId = $placement->student?->studentProfile?->major_id;

        $objectives = AssessmentCategory::query()
            ->with(['indicators' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->where('is_active', true)
            ->when($evaluatorRole !== null, fn ($q) => $q->where('evaluator_role', $evaluatorRole))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $objectives->map(fn (AssessmentCategory $objective) => [
            'objective' => $objective,
            'indicators' => $objective->activeIndicatorsForMajor($majorId),
        ]);
    }

    /**
     * Susun struktur tabel penilaian lengkap TP 1-4 (berbasis snapshot tersimpan bila sudah dinilai,
     * atau master TP & indikator siswa bila peran tersebut belum mengisi) untuk tampilan ringkasan & PDF.
     *
     * @return array<int, array{
     *   code: string,
     *   name: string,
     *   evaluator_role: string,
     *   average_score: float|null,
     *   remarks: string|null,
     *   indicators: array<int, array{code: string, name: string, score: float|null}>
     * }>
     */
    public function buildStructuredSheet(Assessment $assessment, InternshipPlacement $placement): array
    {
        $assessment->loadMissing(['scores', 'objectiveNotes']);
        $masterGroups = $this->getObjectivesWithIndicatorsForPlacement($placement);

        $blocks = [];

        foreach (['industry_supervisor', 'school_supervisor'] as $role) {
            $roleScores = $assessment->scores->where('evaluator_role', $role)->values();
            $roleObjNotes = $assessment->objectiveNotes->where('evaluator_role', $role)->values();

            if ($roleScores->isNotEmpty()) {
                // Gunakan snapshot nilai yang tersimpan agar stabil meskipun master diubah nanti
                $grouped = $roleScores->groupBy(function (AssessmentScore $s) {
                    return ($s->objective_order_snapshot ?: 0).'|'.($s->assessment_category_id ?: 0).'|'.($s->objective_code_snapshot ?? '');
                });

                foreach ($grouped as $items) {
                    /** @var AssessmentScore $first */
                    $first = $items->first();
                    $objNote = $roleObjNotes->first(function (AssessmentObjectiveNote $n) use ($first) {
                        if ($first->assessment_category_id && $n->assessment_category_id) {
                            return (int) $n->assessment_category_id === (int) $first->assessment_category_id;
                        }

                        return $n->objective_code_snapshot === $first->objective_code_snapshot;
                    });

                    $avg = $objNote?->average_score ?? round((float) $items->avg('score'), 2);

                    $blocks[] = [
                        'order' => (int) ($first->objective_order_snapshot ?: 99),
                        'code' => $first->objective_code_snapshot ?: (string) ($first->objective_order_snapshot ?: '-'),
                        'name' => $first->objective_name_snapshot ?: $first->category_name_snapshot,
                        'evaluator_role' => $role,
                        'average_score' => $avg,
                        'remarks' => $objNote?->remarks,
                        'indicators' => $items->map(fn (AssessmentScore $sc) => [
                            'code' => $sc->indicator_code_snapshot ?: '',
                            'name' => $sc->category_name_snapshot,
                            'score' => (float) $sc->score,
                        ])->values()->all(),
                    ];
                }
            } else {
                // Belum diisi oleh peran ini -> tampilkan struktur master TP & indikator kosong
                foreach ($masterGroups->where(fn ($g) => $g['objective']->evaluator_role === $role) as $group) {
                    /** @var AssessmentCategory $obj */
                    $obj = $group['objective'];
                    /** @var Collection<int, AssessmentIndicator> $inds */
                    $inds = $group['indicators'];

                    $blocks[] = [
                        'order' => (int) $obj->sort_order,
                        'code' => $obj->displayCode(),
                        'name' => $obj->name,
                        'evaluator_role' => $role,
                        'average_score' => null,
                        'remarks' => null,
                        'indicators' => $inds->values()->map(fn (AssessmentIndicator $ind, int $i) => [
                            'code' => $ind->code ?: ($obj->displayCode().'.'.($i + 1)),
                            'name' => $ind->name,
                            'score' => null,
                        ])->all(),
                    ];
                }
            }
        }

        usort($blocks, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        return $blocks;
    }

    /**
     * Simpan nilai indikator per Tujuan Pembelajaran (TP) dari Pembimbing Industri (TP 1-2)
     * atau Guru Pembimbing (TP 3-4), beserta Keterangan per TP dan Catatan Umum penilai.
     *
     * Rumus:
     * 1) Nilai tiap TP = rata-rata seluruh indikator aktif di dalam TP tersebut.
     * 2) Nilai Peran (Industri / Guru) = rata-rata dari nilai TP yang menjadi tanggung jawab peran tersebut.
     * 3) Nilai Akhir = (Nilai Guru * Bobot Guru + Nilai Industri * Bobot Industri) / Total Bobot.
     *
     * @param  array<int, array{score: float|int, notes?: string|null}>  $scoresByIndicatorId
     * @param  array<int, string|null>  $objectiveRemarksByObjectiveId
     * @param  array{path: string, original_name: string}|null  $industryEvidence
     */
    public function saveRoleScores(
        Assessment $assessment,
        User $evaluator,
        string $evaluatorRole,
        array $scoresByIndicatorId,
        array $objectiveRemarksByObjectiveId = [],
        ?string $notes = null,
        ?array $industryEvidence = null
    ): Assessment {
        if (! in_array($evaluatorRole, ['school_supervisor', 'industry_supervisor'], true)) {
            throw ValidationException::withMessages([
                'evaluator_role' => 'Peran penilai tidak valid.',
            ]);
        }

        $placement = $assessment->placement()->with('student.studentProfile')->firstOrFail();
        $objectiveGroups = $this->getObjectivesWithIndicatorsForPlacement($placement, $evaluatorRole)
            ->filter(fn (array $group) => $group['indicators']->isNotEmpty())
            ->values();

        if ($objectiveGroups->isEmpty()) {
            throw ValidationException::withMessages([
                'assessment' => 'Belum ada Tujuan Pembelajaran (TP) & indikator aktif untuk peran penilai ini. Hubungi Admin untuk melengkapi indikator.',
            ]);
        }

        // Validasi seluruh indikator aktif wajib terisi (0-100)
        foreach ($objectiveGroups as $group) {
            /** @var AssessmentCategory $objective */
            $objective = $group['objective'];
            /** @var Collection<int, AssessmentIndicator> $indicators */
            $indicators = $group['indicators'];

            foreach ($indicators as $indicator) {
                $input = $scoresByIndicatorId[$indicator->id] ?? null;
                if (! is_array($input) || ! isset($input['score']) || $input['score'] === '' || $input['score'] === null) {
                    $label = trim(($indicator->code ? $indicator->code.' ' : '').$indicator->name);
                    throw ValidationException::withMessages([
                        'scores' => "Nilai indikator \"{$label}\" pada TP {$objective->displayCode()} wajib diisi.",
                    ]);
                }
            }
        }

        DB::transaction(function () use (
            $assessment,
            $evaluator,
            $evaluatorRole,
            $objectiveGroups,
            $scoresByIndicatorId,
            $objectiveRemarksByObjectiveId,
            $notes,
            $industryEvidence
        ) {
            $locked = Assessment::query()
                ->with('student')
                ->whereKey($assessment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isFinalized()) {
                throw ValidationException::withMessages([
                    'assessment' => 'Penilaian sudah difinalisasi dan tidak dapat diubah lagi.',
                ]);
            }

            // Hapus snapshot nilai & keterangan TP lama untuk peran ini sebelum menulis yang terbaru
            AssessmentScore::query()
                ->where('assessment_id', $locked->id)
                ->where('evaluator_role', $evaluatorRole)
                ->delete();

            AssessmentObjectiveNote::query()
                ->where('assessment_id', $locked->id)
                ->where('evaluator_role', $evaluatorRole)
                ->delete();

            $objectiveAverages = [];

            foreach ($objectiveGroups as $group) {
                /** @var AssessmentCategory $objective */
                $objective = $group['objective'];
                /** @var Collection<int, AssessmentIndicator> $indicators */
                $indicators = $group['indicators'];

                $tpScores = [];
                $objCode = $objective->displayCode();

                foreach ($indicators->values() as $idx => $indicator) {
                    $input = $scoresByIndicatorId[$indicator->id];
                    $score = round(max(0, min(100, (float) $input['score'])), 2);
                    $tpScores[] = $score;

                    AssessmentScore::create([
                        'assessment_id' => $locked->id,
                        'assessment_category_id' => $objective->id,
                        'assessment_indicator_id' => $indicator->id,
                        'evaluator_role' => $evaluatorRole,
                        'objective_code_snapshot' => $objCode,
                        'objective_name_snapshot' => $objective->name,
                        'objective_order_snapshot' => $objective->sort_order,
                        'indicator_code_snapshot' => $indicator->code ?: ($objCode.'.'.($idx + 1)),
                        'indicator_order_snapshot' => $indicator->sort_order ?: ($idx + 1),
                        'category_name_snapshot' => $indicator->name,
                        'weight_snapshot' => 0,
                        'score' => $score,
                        'notes' => isset($input['notes']) && trim((string) $input['notes']) !== ''
                            ? trim((string) $input['notes'])
                            : null,
                    ]);
                }

                $tpAvg = round(array_sum($tpScores) / count($tpScores), 2);
                $objectiveAverages[] = $tpAvg;

                $rawRemark = $objectiveRemarksByObjectiveId[$objective->id] ?? null;
                $remark = $rawRemark !== null && trim((string) $rawRemark) !== '' ? trim((string) $rawRemark) : null;

                AssessmentObjectiveNote::create([
                    'assessment_id' => $locked->id,
                    'assessment_category_id' => $objective->id,
                    'evaluator_role' => $evaluatorRole,
                    'objective_code_snapshot' => $objCode,
                    'objective_name_snapshot' => $objective->name,
                    'objective_order_snapshot' => $objective->sort_order,
                    'average_score' => $tpAvg,
                    'remarks' => $remark,
                ]);
            }

            $roleTotal = round(array_sum($objectiveAverages) / count($objectiveAverages), 2);

            $updates = [
                'status' => AssessmentStatus::InReview,
            ];

            $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

            if ($evaluatorRole === 'school_supervisor') {
                $updates['school_score_total'] = $roleTotal;
                $updates['school_notes'] = $cleanNotes;
                $updates['school_submitted_by'] = $evaluator->id;
                $updates['school_submitted_at'] = now();
            } else {
                $updates['industry_score_total'] = $roleTotal;
                $updates['industry_notes'] = $cleanNotes;
                $updates['industry_submitted_by'] = $evaluator->id;
                $updates['industry_submitted_at'] = now();
                $updates['industry_entered_by_school'] = $evaluator->isSchoolSupervisor();

                if ($industryEvidence !== null) {
                    $updates['industry_evidence_path'] = $industryEvidence['path'];
                    $updates['industry_evidence_name'] = $industryEvidence['original_name'];
                }
            }

            $locked->update($updates);
            $this->recomputeComposite($locked->fresh());

            $auditDesc = ($evaluatorRole === 'industry_supervisor' && $evaluator->isSchoolSupervisor())
                ? "{$evaluator->name} menginput nilai Pembimbing Industri (TP 1-2) mewakili DUDI untuk {$locked->student->name} (rata-rata TP {$roleTotal})"
                : "{$evaluator->name} menyimpan nilai ({$evaluatorRole}) untuk {$locked->student->name} (rata-rata TP {$roleTotal})";

            AuditLogService::log(
                'assessment.scored',
                $auditDesc,
                $locked,
                null,
                [
                    'evaluator_role' => $evaluatorRole,
                    'role_total' => $roleTotal,
                    'delegated_by_school' => $evaluatorRole === 'industry_supervisor' && $evaluator->isSchoolSupervisor(),
                ],
                $evaluator->id
            );
        });

        return $assessment->fresh(['scores', 'objectiveNotes']);
    }

    public function finalize(Assessment $assessment, User $admin): Assessment
    {
        $finalized = DB::transaction(function () use ($assessment, $admin) {
            $locked = Assessment::query()
                ->with('student')
                ->whereKey($assessment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isFinalized()) {
                throw ValidationException::withMessages([
                    'assessment' => 'Penilaian ini sudah berstatus final.',
                ]);
            }

            if ($locked->school_score_total === null || $locked->industry_score_total === null) {
                throw ValidationException::withMessages([
                    'assessment' => 'Nilai dari Pembimbing Industri (TP 1-2) dan Guru Pembimbing (TP 3-4) harus sama-sama terisi sebelum difinalisasi.',
                ]);
            }

            $composite = $this->calculateComposite(
                (float) $locked->school_score_total,
                (float) $locked->industry_score_total
            );

            $locked->update([
                'school_weight_snapshot' => $composite['school_weight'],
                'industry_weight_snapshot' => $composite['industry_weight'],
                'final_score' => $composite['final_score'],
                'grade_letter' => $composite['grade_letter'],
                'status' => AssessmentStatus::Finalized,
                'finalized_by' => $admin->id,
                'finalized_at' => now(),
            ]);

            AuditLogService::log(
                'assessment.finalized',
                "Admin {$admin->name} memfinalisasi penilaian {$locked->student->name} (Nilai akhir: {$composite['final_score']} / {$composite['grade_letter']})",
                $locked,
                null,
                ['final_score' => $composite['final_score'], 'grade_letter' => $composite['grade_letter']],
                $admin->id
            );

            return $locked->fresh();
        });

        $finalized->student->notify(new SystemNotification(
            'Penilaian PKL Telah Difinalisasi',
            "Nilai akhir PKL Anda telah difinalisasi: {$finalized->final_score} (Predikat {$finalized->grade_letter}).",
            route('student.performance'),
            'assessment'
        ));

        return $finalized;
    }

    public function gradeLetter(float $score): string
    {
        return match (true) {
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            $score >= 60 => 'D',
            default => 'E',
        };
    }

    private function recomputeComposite(Assessment $assessment): void
    {
        if ($assessment->school_score_total === null || $assessment->industry_score_total === null) {
            return;
        }

        $composite = $this->calculateComposite(
            (float) $assessment->school_score_total,
            (float) $assessment->industry_score_total
        );

        $assessment->update([
            'school_weight_snapshot' => $composite['school_weight'],
            'industry_weight_snapshot' => $composite['industry_weight'],
            'final_score' => $composite['final_score'],
            'grade_letter' => $composite['grade_letter'],
        ]);
    }

    /**
     * @return array{school_weight: float, industry_weight: float, final_score: float, grade_letter: string}
     */
    private function calculateComposite(float $schoolTotal, float $industryTotal): array
    {
        $schoolWeight = max(0.0, (float) AppSetting::getValue('assessment_school_weight', 40));
        $industryWeight = max(0.0, (float) AppSetting::getValue('assessment_industry_weight', 60));
        $totalW = $schoolWeight + $industryWeight;

        if ($totalW <= 0) {
            $schoolWeight = 40.0;
            $industryWeight = 60.0;
            $totalW = 100.0;
        }

        $finalScore = round(
            ($schoolTotal * ($schoolWeight / $totalW)) +
            ($industryTotal * ($industryWeight / $totalW)),
            2
        );

        return [
            'school_weight' => $schoolWeight,
            'industry_weight' => $industryWeight,
            'final_score' => $finalScore,
            'grade_letter' => $this->gradeLetter($finalScore),
        ];
    }
}
