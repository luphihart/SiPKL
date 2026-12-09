<?php

namespace App\Services;

use App\Models\AssessmentCategory;
use App\Models\AssessmentIndicator;
use App\Models\InternshipPlacement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

class AssessmentImportService
{
    public const MAX_ROWS = 1000;

    public function __construct(
        private readonly SpreadsheetReader $spreadsheetReader,
        private readonly AssessmentService $assessmentService
    ) {}

    /**
     * Buat file template XLSX massal (1 baris = 1 siswa) sesuai peran penilai & jurusan,
     * sudah terisi otomatis dengan daftar siswa bimbingan + nilai yang mungkin sudah pernah diinput.
     */
    public function generateBulkTemplateXlsx(User $actor, string $scopeRole, ?int $majorId = null): string
    {
        $roles = $this->resolveRoles($actor, $scopeRole);
        $placementIds = $actor->supervisedPlacementIds();

        $placements = InternshipPlacement::query()
            ->with([
                'student.studentProfile.schoolClass',
                'student.studentProfile.major',
                'company',
                'assessment.scores',
                'assessment.objectiveNotes',
            ])
            ->whereIn('id', $placementIds)
            ->when($majorId !== null, fn ($q) => $q->whereHas('student.studentProfile', fn ($sp) => $sp->where('major_id', $majorId)))
            ->orderBy('id')
            ->get();

        // Kumpulkan daftar TP & kolom kode indikator sesuai peran (dan jurusan jika dipilih)
        $effectiveMajorId = $majorId ?? $placements->first()?->student?->studentProfile?->major_id;
        $columnPlan = $this->buildBulkColumnPlan($roles, $effectiveMajorId);

        $headers = ['nis', 'nama_siswa', 'kelas', 'jurusan', 'perusahaan'];
        foreach ($columnPlan['columns'] as $col) {
            $headers[] = $col['header'];
        }

        $tmpPath = storage_path('app/private/tmp_assessment_bulk_'.Str::random(12).'.xlsx');
        if (! is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0755, true);
        }

        $writer = new XlsxWriter;
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues($headers));

        foreach ($placements as $pl) {
            $assessment = $pl->assessment;
            if ($assessment && $assessment->isFinalized()) {
                continue; // Siswa yang sudah final tidak perlu diimpor ulang
            }

            $scoreByCode = [];
            $remarkByTpCode = [];
            if ($assessment) {
                foreach ($assessment->scores as $sc) {
                    $cKey = $this->normalizeCode($sc->indicator_code_snapshot ?? '');
                    if ($cKey !== '') {
                        $scoreByCode[$cKey] = (float) $sc->score;
                    }
                }
                foreach ($assessment->objectiveNotes as $note) {
                    $tpKey = $this->normalizeCode($note->objective_code_snapshot ?? '');
                    if ($tpKey !== '') {
                        $remarkByTpCode[$tpKey] = (string) ($note->remarks ?? '');
                    }
                }
            }

            $rowValues = [
                (string) ($pl->student->studentProfile?->nis ?? ''),
                (string) $pl->student->name,
                (string) ($pl->student->studentProfile?->schoolClass?->name ?? '-'),
                (string) ($pl->student->studentProfile?->major?->code ?? '-'),
                (string) ($pl->company?->name ?? '-'),
            ];

            foreach ($columnPlan['columns'] as $col) {
                if ($col['type'] === 'indicator') {
                    $rowValues[] = $scoreByCode[$col['code']] ?? '';
                } elseif ($col['type'] === 'tp_remark') {
                    $rowValues[] = $remarkByTpCode[$col['code']] ?? '';
                } elseif ($col['type'] === 'role_note') {
                    $rowValues[] = $col['role'] === 'industry_supervisor'
                        ? (string) ($assessment?->industry_notes ?? '')
                        : (string) ($assessment?->school_notes ?? '');
                }
            }

            $writer->addRow(Row::fromValues($rowValues));
        }

        $writer->close();

        return $tmpPath;
    }

    /**
     * Import nilai massal (1 baris = 1 siswa) dari XLSX atau CSV dengan validasi all-or-nothing.
     *
     * @return array{success: bool, imported_count: int, skipped_count: int, errors: array<int, array{row: int, messages: array<int, string>}>}
     */
    public function importBulk(UploadedFile $file, User $actor, string $scopeRole): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv'], true)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'skipped_count' => 0,
                'errors' => [['row' => 0, 'messages' => ['Format file harus XLSX atau CSV.']]],
            ];
        }

        try {
            $rows = $this->spreadsheetReader->readRows($file->getRealPath(), $ext);
        } catch (Throwable) {
            return [
                'success' => false,
                'imported_count' => 0,
                'skipped_count' => 0,
                'errors' => [['row' => 0, 'messages' => ['Berkas tidak dapat dibaca. Pastikan file XLSX/CSV valid dan tidak rusak.']]],
            ];
        }

        if (empty($rows)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'skipped_count' => 0,
                'errors' => [['row' => 0, 'messages' => ['File kosong atau tidak memiliki baris data siswa.']]],
            ];
        }

        if (count($rows) > self::MAX_ROWS) {
            return [
                'success' => false,
                'imported_count' => 0,
                'skipped_count' => 0,
                'errors' => [['row' => 0, 'messages' => ['Jumlah baris melebihi batas maksimum '.self::MAX_ROWS.' baris.']]],
            ];
        }

        $roles = $this->resolveRoles($actor, $scopeRole);
        $placementIds = $actor->supervisedPlacementIds();

        // Petakan NIS -> InternshipPlacement aktif yang berada di bawah bimbingan actor
        $placements = InternshipPlacement::query()
            ->with(['student.studentProfile.major', 'assessment'])
            ->whereIn('id', $placementIds)
            ->orderByDesc('id')
            ->get();

        $placementByNis = [];
        foreach ($placements as $pl) {
            $nis = trim((string) ($pl->student?->studentProfile?->nis ?? ''));
            if ($nis !== '' && ! isset($placementByNis[$nis])) {
                $placementByNis[$nis] = $pl;
            }
        }

        $errors = [];
        $parsedPayloads = [];
        $skippedCount = 0;
        $seenNis = [];

        foreach ($rows as $entry) {
            $rowNum = $entry['row_number'];
            $data = $entry['data'];
            $rowErrors = [];

            $nis = trim((string) ($data['nis'] ?? ''));
            if ($nis === '') {
                $rowErrors[] = 'Kolom NIS wajib diisi untuk mengenali siswa.';
                $errors[] = ['row' => $rowNum, 'messages' => $rowErrors];

                continue;
            }

            if (isset($seenNis[$nis])) {
                $rowErrors[] = "NIS {$nis} duplikat di dalam file (sudah muncul di baris {$seenNis[$nis]}).";
                $errors[] = ['row' => $rowNum, 'messages' => $rowErrors];

                continue;
            }
            $seenNis[$nis] = $rowNum;

            /** @var InternshipPlacement|null $placement */
            $placement = $placementByNis[$nis] ?? null;
            if (! $placement) {
                $rowErrors[] = "Siswa dengan NIS {$nis} tidak ditemukan dalam daftar penempatan bimbingan Anda.";
                $errors[] = ['row' => $rowNum, 'messages' => $rowErrors];

                continue;
            }

            if ($placement->assessment && $placement->assessment->isFinalized()) {
                $rowErrors[] = "Penilaian siswa {$placement->student->name} (NIS {$nis}) sudah difinalisasi dan terkunci.";
                $errors[] = ['row' => $rowNum, 'messages' => $rowErrors];

                continue;
            }

            // Ekstrak peta nilai per kode indikator, keterangan per TP, dan catatan per peran dari baris ini
            $extracted = $this->extractRowValues($data);

            $roleBatches = [];
            $rowHasAnyScore = false;

            foreach ($roles as $role) {
                $groups = $this->assessmentService->getObjectivesWithIndicatorsForPlacement($placement, $role)
                    ->filter(fn (array $g) => $g['indicators']->isNotEmpty())
                    ->values();

                if ($groups->isEmpty()) {
                    continue;
                }

                $scoresByIndId = [];
                $remarksByObjId = [];
                $roleFilledCount = 0;
                $missingLabels = [];

                foreach ($groups as $g) {
                    /** @var AssessmentCategory $tp */
                    $tp = $g['objective'];
                    $tpCode = $this->normalizeCode($tp->displayCode());
                    $remarksByObjId[$tp->id] = $extracted['tp_remarks'][$tpCode] ?? null;

                    /** @var Collection<int, AssessmentIndicator> $inds */
                    $inds = $g['indicators'];
                    foreach ($inds->values() as $idx => $ind) {
                        $indCode = $this->normalizeCode($ind->code ?: ($tp->displayCode().'.'.($idx + 1)));
                        $rawVal = $extracted['scores'][$indCode] ?? null;

                        if ($rawVal === null || $rawVal === '') {
                            $missingLabels[] = $indCode;

                            continue;
                        }

                        $num = $this->parseNumericScore($rawVal);
                        if ($num === null) {
                            $rowErrors[] = "Nilai indikator {$indCode} ('{$rawVal}') harus berupa angka antara 0 sampai 100.";

                            continue;
                        }

                        $scoresByIndId[$ind->id] = ['score' => $num];
                        $roleFilledCount++;
                        $rowHasAnyScore = true;
                    }
                }

                if ($roleFilledCount > 0) {
                    if (! empty($missingLabels)) {
                        $rowErrors[] = 'Indikator berikut belum diisi nilainya: '.implode(', ', $missingLabels).'.';
                    } else {
                        $noteKey = $role === 'industry_supervisor' ? 'industry' : 'school';
                        $roleBatches[$role] = [
                            'scores' => $scoresByIndId,
                            'remarks' => $remarksByObjId,
                            'notes' => $extracted['role_notes'][$noteKey] ?? ($extracted['role_notes']['generic'] ?? null),
                        ];
                    }
                }
            }

            if (! empty($rowErrors)) {
                $errors[] = ['row' => $rowNum, 'messages' => array_values(array_unique($rowErrors))];
            } elseif (! $rowHasAnyScore) {
                // Baris siswa belum diisi nilainya sama sekali -> lewati dengan aman
                $skippedCount++;
            } else {
                $parsedPayloads[] = [
                    'placement' => $placement,
                    'batches' => $roleBatches,
                ];
            }
        }

        if (! empty($errors)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'skipped_count' => $skippedCount,
                'errors' => $errors,
            ];
        }

        if (empty($parsedPayloads)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'skipped_count' => $skippedCount,
                'errors' => [['row' => 0, 'messages' => ['Tidak ada baris siswa yang berisi nilai untuk diimport. Pastikan minimal 1 siswa terisi nilainya.']]],
            ];
        }

        DB::transaction(function () use ($parsedPayloads, $actor) {
            foreach ($parsedPayloads as $item) {
                $assessment = $this->assessmentService->getOrCreateForPlacement($item['placement']);
                foreach ($item['batches'] as $role => $batch) {
                    $this->assessmentService->saveRoleScores(
                        $assessment,
                        $actor,
                        $role,
                        $batch['scores'],
                        $batch['remarks'],
                        $batch['notes']
                    );
                }
            }
        });

        AuditLogService::log(
            'assessments.import_bulk',
            "{$actor->name} mengimport nilai massal untuk ".count($parsedPayloads)." siswa ({$scopeRole})",
            null,
            null,
            ['imported_count' => count($parsedPayloads), 'skipped_count' => $skippedCount, 'scope' => $scopeRole],
            $actor->id
        );

        return [
            'success' => true,
            'imported_count' => count($parsedPayloads),
            'skipped_count' => $skippedCount,
            'errors' => [],
        ];
    }

    /**
     * Buat template XLSX vertikal (persis format tabel contoh 1 siswa) sesuai peran penilai.
     */
    public function generateSingleTemplateXlsx(InternshipPlacement $placement, User $actor, string $scopeRole): string
    {
        $placement->loadMissing([
            'student.studentProfile.major',
            'student.studentProfile.schoolClass',
            'company',
            'schoolSupervisor',
            'industrySupervisor',
            'assessment.scores',
            'assessment.objectiveNotes',
        ]);

        $roles = $this->resolveRoles($actor, $scopeRole, true);
        $assessment = $placement->assessment;

        $scoreByIndId = $assessment ? $assessment->scores->keyBy('assessment_indicator_id') : collect();
        $remarkByObjId = $assessment ? $assessment->objectiveNotes->keyBy('assessment_category_id') : collect();

        $tmpPath = storage_path('app/private/tmp_assessment_single_'.Str::random(12).'.xlsx');
        if (! is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0755, true);
        }

        $writer = new XlsxWriter;
        $writer->openToFile($tmpPath);

        // Identitas siswa (persis format contoh)
        $writer->addRow(Row::fromValues(['Nama Siswa', ':', (string) $placement->student->name]));
        $writer->addRow(Row::fromValues(['NIS', ':', (string) ($placement->student->studentProfile?->nis ?? '-')]));
        $writer->addRow(Row::fromValues(['Nama Pembimbing Industri', ':', (string) ($placement->industrySupervisor?->name ?? '-')]));
        $writer->addRow(Row::fromValues(['Nama Guru Pembimbing', ':', (string) ($placement->schoolSupervisor?->name ?? '-')]));
        $writer->addRow(Row::fromValues(['Nama Industri/Tempat PKL', ':', (string) ($placement->company?->name ?? '-')]));
        $writer->addRow(Row::fromValues(['']));

        // Header tabel
        $writer->addRow(Row::fromValues(['No.', 'Kode', 'Tujuan Pembelajaran/Indikator', 'Nilai', 'Keterangan']));

        foreach ($roles as $role) {
            $groups = $this->assessmentService->getObjectivesWithIndicatorsForPlacement($placement, $role);
            foreach ($groups as $g) {
                /** @var AssessmentCategory $tp */
                $tp = $g['objective'];
                $tpRemark = (string) ($remarkByObjId->get($tp->id)?->remarks ?? '');

                $writer->addRow(Row::fromValues([
                    $tp->displayCode(),
                    '',
                    $tp->name,
                    '',
                    $tpRemark,
                ]));

                foreach ($g['indicators']->values() as $idx => $ind) {
                    $indCode = $ind->code ?: ($tp->displayCode().'.'.($idx + 1));
                    $saved = $scoreByIndId->get($ind->id);
                    $writer->addRow(Row::fromValues([
                        '',
                        $indCode,
                        $ind->name,
                        $saved ? (float) $saved->score : '',
                        '',
                    ]));
                }
            }
        }

        if (in_array('industry_supervisor', $roles, true)) {
            $writer->addRow(Row::fromValues([
                '',
                '',
                'Catatan Pembimbing Industri',
                (string) ($assessment?->industry_notes ?? ''),
                '',
            ]));
        }

        if (in_array('school_supervisor', $roles, true)) {
            $writer->addRow(Row::fromValues([
                '',
                '',
                'Catatan Guru Pembimbing',
                (string) ($assessment?->school_notes ?? ''),
                '',
            ]));
        }

        $writer->close();

        return $tmpPath;
    }

    /**
     * Import nilai 1 siswa dari format tabel vertikal (persis contoh Excel: No. | Kode | TP/Indikator | Nilai | Keterangan).
     *
     * @param  array{path: string, original_name: string}|null  $industryEvidence
     * @return array{success: bool, errors: array<int, string>}
     */
    public function importSingleSheet(
        UploadedFile $file,
        InternshipPlacement $placement,
        User $actor,
        string $scopeRole,
        ?array $industryEvidence = null
    ): array {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv'], true)) {
            return ['success' => false, 'errors' => ['Format file harus XLSX atau CSV.']];
        }

        $assessment = $this->assessmentService->getOrCreateForPlacement($placement);
        if ($assessment->isFinalized()) {
            return ['success' => false, 'errors' => ['Penilaian siswa ini sudah difinalisasi dan terkunci.']];
        }

        try {
            $rawRows = $this->readRawGrid($file->getRealPath(), $ext);
        } catch (Throwable) {
            return ['success' => false, 'errors' => ['Berkas tidak dapat dibaca. Pastikan file XLSX/CSV valid.']];
        }

        if (empty($rawRows)) {
            return ['success' => false, 'errors' => ['File kosong atau tidak berisi tabel penilaian.']];
        }

        // Cari posisi baris header tabel & indeks kolom Nilai / Keterangan
        $nilaiColIdx = null;
        $ketColIdx = null;
        $headerFoundRow = -1;

        foreach ($rawRows as $rIdx => $cells) {
            foreach ($cells as $cIdx => $val) {
                $low = mb_strtolower(trim($val));
                if ($low === 'nilai') {
                    $nilaiColIdx = $cIdx;
                    $headerFoundRow = $rIdx;
                } elseif (str_contains($low, 'keterangan') && $headerFoundRow === $rIdx) {
                    $ketColIdx = $cIdx;
                }
            }
            if ($headerFoundRow >= 0) {
                break;
            }
        }

        if ($nilaiColIdx === null) {
            return ['success' => false, 'errors' => ['Header kolom "Nilai" tidak ditemukan. Gunakan template Lembar Penilaian yang disediakan.']];
        }

        // Parse kode indikator, nilai, keterangan per TP, dan catatan bawah
        $foundScores = [];
        $foundTpRemarks = [];
        $industryNotes = null;
        $schoolNotes = null;
        $errors = [];

        $currentTpCode = null;
        $totalRows = count($rawRows);

        for ($r = $headerFoundRow + 1; $r < $totalRows; $r++) {
            $cells = $rawRows[$r];
            $joinedLower = mb_strtolower(implode(' ', $cells));

            // Deteksi baris Catatan Pembimbing Industri / Catatan Guru Pembimbing
            if (str_contains($joinedLower, 'catatan pembimbing industri')) {
                $industryNotes = $this->extractNoteFromVerticalRow($rawRows, $r, $nilaiColIdx, 'catatan pembimbing industri');

                continue;
            }
            if (str_contains($joinedLower, 'catatan guru pembimbing')) {
                $schoolNotes = $this->extractNoteFromVerticalRow($rawRows, $r, $nilaiColIdx, 'catatan guru pembimbing');

                continue;
            }

            // Deteksi kode di 3 kolom pertama (No. / Kode)
            $detectedTp = null;
            $detectedInd = null;

            for ($c = 0; $c < min(3, count($cells)); $c++) {
                $token = $this->normalizeCode($cells[$c] ?? '');
                if ($token === '') {
                    continue;
                }
                if (preg_match('/^\d+\.\d+$/', $token)) {
                    $detectedInd = $token;
                    break;
                }
                if ($c === 0 && preg_match('/^\d+$/', $token)) {
                    $detectedTp = $token;
                }
            }

            if ($detectedTp !== null && $detectedInd === null) {
                $currentTpCode = $detectedTp;
                if ($ketColIdx !== null && isset($cells[$ketColIdx]) && trim($cells[$ketColIdx]) !== '') {
                    $foundTpRemarks[$currentTpCode] = trim($cells[$ketColIdx]);
                }

                continue;
            }

            if ($detectedInd !== null) {
                $rawScore = trim((string) ($cells[$nilaiColIdx] ?? ''));
                if ($rawScore !== '') {
                    $parsed = $this->parseNumericScore($rawScore);
                    if ($parsed === null) {
                        $errors[] = "Baris ".($r + 1)." (indikator {$detectedInd}): Nilai '{$rawScore}' harus angka 0–100.";
                    } else {
                        $foundScores[$detectedInd] = $parsed;
                    }
                }
                // Jika keterangan ditulis di salah satu baris indikator dalam TP yang sama dan TP belum punya keterangan
                if ($currentTpCode !== null && $ketColIdx !== null && empty($foundTpRemarks[$currentTpCode]) && trim((string) ($cells[$ketColIdx] ?? '')) !== '') {
                    $foundTpRemarks[$currentTpCode] = trim((string) $cells[$ketColIdx]);
                }
            }
        }

        if (! empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $roles = $this->resolveRoles($actor, $scopeRole, true);
        $roleBatches = [];

        foreach ($roles as $role) {
            $groups = $this->assessmentService->getObjectivesWithIndicatorsForPlacement($placement, $role)
                ->filter(fn (array $g) => $g['indicators']->isNotEmpty())
                ->values();

            if ($groups->isEmpty()) {
                continue;
            }

            $scoresByIndId = [];
            $remarksByObjId = [];
            $filled = 0;
            $missing = [];

            foreach ($groups as $g) {
                /** @var AssessmentCategory $tp */
                $tp = $g['objective'];
                $tpCode = $this->normalizeCode($tp->displayCode());
                $remarksByObjId[$tp->id] = $foundTpRemarks[$tpCode] ?? null;

                foreach ($g['indicators']->values() as $idx => $ind) {
                    $indCode = $this->normalizeCode($ind->code ?: ($tp->displayCode().'.'.($idx + 1)));
                    if (! array_key_exists($indCode, $foundScores)) {
                        $missing[] = $indCode;

                        continue;
                    }
                    $scoresByIndId[$ind->id] = ['score' => $foundScores[$indCode]];
                    $filled++;
                }
            }

            if ($filled > 0 || count($roles) === 1) {
                if (! empty($missing)) {
                    $roleName = $role === 'industry_supervisor' ? 'Pembimbing Industri (TP 1–2)' : 'Guru Pembimbing (TP 3–4)';
                    $errors[] = "Nilai {$roleName} belum lengkap. Indikator yang kosong: ".implode(', ', $missing).'.';
                } else {
                    $roleBatches[$role] = [
                        'scores' => $scoresByIndId,
                        'remarks' => $remarksByObjId,
                        'notes' => $role === 'industry_supervisor' ? $industryNotes : $schoolNotes,
                    ];
                }
            }
        }

        if (! empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if (empty($roleBatches)) {
            return ['success' => false, 'errors' => ['Tidak ditemukan nilai indikator yang sesuai pada file yang diunggah.']];
        }

        DB::transaction(function () use ($assessment, $actor, $roleBatches, $industryEvidence) {
            foreach ($roleBatches as $role => $batch) {
                $this->assessmentService->saveRoleScores(
                    $assessment,
                    $actor,
                    $role,
                    $batch['scores'],
                    $batch['remarks'],
                    $batch['notes'],
                    $role === 'industry_supervisor' ? $industryEvidence : null
                );
            }
        });

        AuditLogService::log(
            'assessments.import_single',
            "{$actor->name} mengimport lembar nilai {$placement->student->name} ({$scopeRole})",
            $assessment,
            null,
            ['scope' => $scopeRole],
            $actor->id
        );

        return ['success' => true, 'errors' => []];
    }

    /**
     * @return array<int, string>
     */
    private function resolveRoles(User $actor, string $scopeRole, bool $allowSchoolDelegation = true): array
    {
        if ($actor->isIndustrySupervisor()) {
            return ['industry_supervisor'];
        }
        if ($actor->isSchoolSupervisor() && ! $allowSchoolDelegation) {
            return ['school_supervisor'];
        }

        return match ($scopeRole) {
            'industry_supervisor' => ['industry_supervisor'],
            'school_supervisor' => ['school_supervisor'],
            default => ['industry_supervisor', 'school_supervisor'],
        };
    }

    /**
     * @param  array<int, string>  $roles
     * @return array{columns: array<int, array{type: string, code?: string, role?: string, header: string}>}
     */
    private function buildBulkColumnPlan(array $roles, ?int $majorId): array
    {
        $objectives = AssessmentCategory::query()
            ->with(['indicators' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->where('is_active', true)
            ->whereIn('evaluator_role', $roles)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $columns = [];

        foreach ($roles as $role) {
            $roleObjs = $objectives->where('evaluator_role', $role);
            foreach ($roleObjs as $tp) {
                $tpCode = $this->normalizeCode($tp->displayCode());
                $inds = $tp->activeIndicatorsForMajor($majorId);
                foreach ($inds->values() as $idx => $ind) {
                    $indCode = $this->normalizeCode($ind->code ?: ($tpCode.'.'.($idx + 1)));
                    $shortName = Str::limit($ind->name, 48, '');
                    $columns[] = [
                        'type' => 'indicator',
                        'code' => $indCode,
                        'header' => "{$indCode} - {$shortName}",
                    ];
                }
                $columns[] = [
                    'type' => 'tp_remark',
                    'code' => $tpCode,
                    'header' => "Keterangan TP {$tpCode}",
                ];
            }

            $columns[] = [
                'type' => 'role_note',
                'role' => $role,
                'header' => $role === 'industry_supervisor' ? 'Catatan Pembimbing Industri' : 'Catatan Guru Pembimbing',
            ];
        }

        return ['columns' => $columns];
    }

    /**
     * @param  array<string, string>  $data
     * @return array{scores: array<string, string>, tp_remarks: array<string, string>, role_notes: array<string, string>}
     */
    private function extractRowValues(array $data): array
    {
        $scores = [];
        $tpRemarks = [];
        $roleNotes = [];

        foreach ($data as $key => $val) {
            $trimVal = trim((string) $val);
            $normKey = strtolower(trim($key));

            // Kolom nilai indikator: mis. "1.1_-_dapat_berkomunikasi...", "1.1", "ind_1.1", "tp_1.1"
            if (preg_match('/^(?:ind_|tp_)?(\d+\.\d+)(?:\b|_|-|\s|$)/', $normKey, $m)) {
                $scores[$this->normalizeCode($m[1])] = $trimVal;

                continue;
            }

            // Kolom keterangan TP: mis. "keterangan_tp_1", "ket_tp_1", "keterangan_1"
            if (preg_match('/^(?:keterangan|ket)_(?:tp_)?(\d+)$/', $normKey, $m)) {
                if ($trimVal !== '') {
                    $tpRemarks[$this->normalizeCode($m[1])] = $trimVal;
                }

                continue;
            }

            // Kolom catatan umum
            if (str_contains($normKey, 'catatan')) {
                if ($trimVal === '') {
                    continue;
                }
                if (str_contains($normKey, 'industri')) {
                    $roleNotes['industry'] = $trimVal;
                } elseif (str_contains($normKey, 'guru') || str_contains($normKey, 'sekolah')) {
                    $roleNotes['school'] = $trimVal;
                } else {
                    $roleNotes['generic'] = $trimVal;
                }
            }
        }

        return [
            'scores' => $scores,
            'tp_remarks' => $tpRemarks,
            'role_notes' => $roleNotes,
        ];
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readRawGrid(string $path, string $ext): array
    {
        $reader = $ext === 'xlsx' ? new XlsxReader : new CsvReader;
        $reader->open($path);

        $grid = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = array_map(
                        fn ($cell) => is_scalar($cell->getValue()) ? trim((string) $cell->getValue()) : '',
                        $row->getCells()
                    );
                    if (! empty($cells)) {
                        $cells[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', $cells[0]);
                    }
                    $grid[] = $cells;
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return $grid;
    }

    /**
     * @param  array<int, array<int, string>>  $rawRows
     */
    private function extractNoteFromVerticalRow(array $rawRows, int $rowIdx, int $nilaiColIdx, string $labelNeedle): ?string
    {
        $row = $rawRows[$rowIdx] ?? [];

        // Cek sel pada kolom Nilai di baris yang sama (format template SiPKL)
        $sameRowVal = trim((string) ($row[$nilaiColIdx] ?? ''));
        if ($sameRowVal !== '' && mb_strtolower($sameRowVal) !== $labelNeedle) {
            return $sameRowVal;
        }

        // Cek sel lain di sebelah kanan label pada baris yang sama
        foreach ($row as $cell) {
            $t = trim($cell);
            if ($t !== '' && ! str_contains(mb_strtolower($t), $labelNeedle) && $t !== ':') {
                return $t;
            }
        }

        // Cek baris tepat di bawahnya (format Excel manual di mana catatan ditulis di baris bawah label)
        $nextRow = $rawRows[$rowIdx + 1] ?? [];
        $nextJoined = mb_strtolower(implode(' ', $nextRow));
        if (
            ! str_contains($nextJoined, 'catatan ')
            && ! str_contains($nextJoined, 'keterangan:')
            && ! str_contains($nextJoined, 'poin 1 dan 2')
        ) {
            $texts = array_values(array_filter(array_map('trim', $nextRow), fn ($v) => $v !== ''));
            if (! empty($texts)) {
                return implode(' ', $texts);
            }
        }

        return null;
    }

    private function normalizeCode(string $code): string
    {
        return rtrim(trim($code), '.');
    }

    private function parseNumericScore(string $raw): ?float
    {
        $normalized = str_replace(',', '.', trim($raw));
        if (! is_numeric($normalized)) {
            return null;
        }

        $num = (float) $normalized;
        if ($num < 0 || $num > 100) {
            return null;
        }

        return round($num, 2);
    }
}
