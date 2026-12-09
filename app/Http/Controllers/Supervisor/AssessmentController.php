<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\InternshipPlacement;
use App\Models\Major;
use App\Services\AssessmentImportService;
use App\Services\AssessmentService;
use App\Services\PrivateFileService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class AssessmentController extends Controller
{
    public function __construct(
        private readonly AssessmentService $assessmentService,
        private readonly AssessmentImportService $importService,
        private readonly PrivateFileService $fileService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $placementIds = $user->supervisedPlacementIds();
        $search = trim((string) $request->query('q', ''));

        $placements = InternshipPlacement::query()
            ->with(['student.studentProfile.schoolClass', 'student.studentProfile.major', 'company', 'period', 'assessment'])
            ->whereIn('id', $placementIds)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('company', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $majors = Major::orderBy('name')->get(['id', 'code', 'name']);

        return view('supervisor.assessments.index', compact('placements', 'search', 'majors'));
    }

    public function edit(Request $request, InternshipPlacement $placement): View
    {
        Gate::authorize('view', $placement);

        $placement->load([
            'student.studentProfile.schoolClass',
            'student.studentProfile.major',
            'company',
            'period',
            'schoolSupervisor.supervisorProfile',
            'industrySupervisor',
        ]);

        $assessment = $this->assessmentService->getOrCreateForPlacement($placement);
        $assessment->load(['scores', 'objectiveNotes', 'industrySubmitter', 'schoolSubmitter']);

        $industryObjectives = $this->assessmentService->getObjectivesWithIndicatorsForPlacement($placement, 'industry_supervisor');
        $schoolObjectives = $this->assessmentService->getObjectivesWithIndicatorsForPlacement($placement, 'school_supervisor');

        $existingScores = $assessment->scores->keyBy('assessment_indicator_id');
        $existingRemarks = $assessment->objectiveNotes->keyBy('assessment_category_id');
        $structuredSheet = $this->assessmentService->buildStructuredSheet($assessment, $placement);

        return view('supervisor.assessments.edit', [
            'placement' => $placement,
            'assessment' => $assessment,
            'industryObjectives' => $industryObjectives,
            'schoolObjectives' => $schoolObjectives,
            'existingScores' => $existingScores,
            'existingRemarks' => $existingRemarks,
            'structuredSheet' => $structuredSheet,
        ]);
    }

    public function saveScores(Request $request, InternshipPlacement $placement): RedirectResponse
    {
        Gate::authorize('view', $placement);

        $assessment = $this->assessmentService->getOrCreateForPlacement($placement);
        Gate::authorize('evaluate', $assessment);

        $user = $request->user();
        $evaluatorRole = (string) $request->input('evaluator_role', '');

        if ($user->isIndustrySupervisor()) {
            $evaluatorRole = 'industry_supervisor';
        } elseif ($user->isSchoolSupervisor()) {
            if ($evaluatorRole === '') {
                $evaluatorRole = 'school_supervisor';
            }
            if (! in_array($evaluatorRole, ['school_supervisor', 'industry_supervisor'], true)) {
                abort(422, 'Peran penilai tidak valid.');
            }
        } elseif (! in_array($evaluatorRole, ['school_supervisor', 'industry_supervisor'], true)) {
            abort(422, 'Peran penilai tidak valid.');
        }

        $isSchoolRepresentingIndustry = $user->isSchoolSupervisor() && $evaluatorRole === 'industry_supervisor';

        $validated = $request->validate([
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.score' => ['required', 'numeric', 'min:0', 'max:100'],
            'scores.*.notes' => ['nullable', 'string', 'max:500'],
            'objective_remarks' => ['nullable', 'array'],
            'objective_remarks.*' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'industry_evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'scores.required' => 'Nilai indikator wajib diisi.',
            'scores.*.score.required' => 'Setiap indikator wajib diisi nilainya (0-100).',
            'scores.*.score.numeric' => 'Nilai indikator harus berupa angka.',
            'scores.*.score.min' => 'Nilai indikator minimal 0.',
            'scores.*.score.max' => 'Nilai indikator maksimal 100.',
            'industry_evidence.image' => 'Bukti lembar nilai harus berupa foto/gambar (JPG, PNG, atau WebP).',
            'industry_evidence.mimes' => 'Bukti lembar nilai harus berupa foto/gambar (JPG, PNG, atau WebP).',
            'industry_evidence.max' => 'Ukuran bukti lembar nilai maksimal 10 MB.',
        ]);

        $storedEvidence = null;
        $oldEvidencePath = null;
        if ($evaluatorRole === 'industry_supervisor' && $request->hasFile('industry_evidence')) {
            $placement->loadMissing(['student', 'company']);
            $appName = (string) \App\Models\AppSetting::getValue('app_name', 'SiPKL');
            $wmLines = [
                "{$appName} • BUKTI NILAI DUDI • ".($placement->student?->name ?? ''),
                now()->locale('id')->translatedFormat('d M Y, H:i').' WIB • '.($placement->company?->name ?? ''),
            ];
            $storedEvidence = $this->fileService->storeUploadedFile(
                $request->file('industry_evidence'),
                'assessments/'.$assessment->id,
                $wmLines
            );
            $oldEvidencePath = $assessment->industry_evidence_path;
        }

        try {
            $this->assessmentService->saveRoleScores(
                $assessment,
                $user,
                $evaluatorRole,
                $validated['scores'],
                $validated['objective_remarks'] ?? [],
                $validated['notes'] ?? null,
                $storedEvidence
            );
        } catch (Throwable $e) {
            if ($storedEvidence) {
                $this->fileService->delete($storedEvidence['path']);
            }
            throw $e;
        }

        if ($oldEvidencePath && $storedEvidence) {
            $this->fileService->delete($oldEvidencePath);
        }

        $roleName = $isSchoolRepresentingIndustry
            ? 'Pembimbing Industri (TP 1–2, mewakili DUDI)'
            : ($evaluatorRole === 'industry_supervisor' ? 'Pembimbing Industri (TP 1-2)' : 'Guru Pembimbing (TP 3-4)');

        return redirect()->route('supervisor.assessments.edit', $placement)
            ->with('success', "Nilai {$roleName} berhasil disimpan.");
    }

    public function finalize(Request $request, Assessment $assessment): RedirectResponse
    {
        Gate::authorize('finalize', $assessment);
        $this->assessmentService->finalize($assessment, $request->user());

        return redirect()->route('supervisor.assessments.edit', $assessment->placement_id)
            ->with('success', 'Penilaian berhasil difinalisasi dan kini dapat dilihat oleh siswa.');
    }

    public function pdf(InternshipPlacement $placement): Response
    {
        Gate::authorize('view', $placement);

        $placement->load([
            'student.studentProfile.major',
            'student.studentProfile.schoolClass',
            'company',
            'period',
            'schoolSupervisor.supervisorProfile',
            'industrySupervisor',
        ]);

        $assessment = $this->assessmentService->getOrCreateForPlacement($placement);
        $structuredSheet = $this->assessmentService->buildStructuredSheet($assessment, $placement);

        $rawNis = (string) ($placement->student->studentProfile?->nis ?? $placement->student_id);
        $safeNis = preg_replace('/[^A-Za-z0-9_-]/', '_', $rawNis) ?: (string) $placement->student_id;

        $pdf = Pdf::loadView('supervisor.assessments.pdf', [
            'placement' => $placement,
            'assessment' => $assessment,
            'structuredSheet' => $structuredSheet,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("lembar-penilaian-pkl-{$safeNis}.pdf");
    }

    public function importTemplate(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $scopeRole = (string) $request->query('scope_role', $this->defaultScopeRole($user));
        $majorId = $request->query('major_id') && ctype_digit((string) $request->query('major_id'))
            ? (int) $request->query('major_id')
            : null;

        $path = $this->importService->generateBulkTemplateXlsx($user, $scopeRole, $majorId);

        $effectiveScope = $user->isIndustrySupervisor() ? 'industry_supervisor' : $scopeRole;
        $suffix = match ($effectiveScope) {
            'industry_supervisor' => 'industri-tp1-2',
            'school_supervisor' => 'guru-tp3-4',
            default => 'lengkap-tp1-4',
        };

        return response()->download($path, "template-import-nilai-{$suffix}.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function importStore(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
            'scope_role' => ['nullable', 'in:industry_supervisor,school_supervisor,both'],
        ], [
            'file.required' => 'Pilih file XLSX atau CSV untuk diimport.',
            'file.mimes' => 'Format file harus XLSX atau CSV.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $scopeRole = $data['scope_role'] ?? $this->defaultScopeRole($user);
        $result = $this->importService->importBulk($request->file('file'), $user, $scopeRole);

        if (! $result['success']) {
            return redirect()->route('supervisor.assessments.index')
                ->with('import_errors', $result['errors'])
                ->with('error', 'Import nilai dibatalkan karena terdapat kesalahan validasi. Perbaiki baris di bawah lalu unggah ulang.');
        }

        $msg = "Berhasil mengimport nilai untuk {$result['imported_count']} siswa.";
        if ($result['skipped_count'] > 0) {
            $msg .= " ({$result['skipped_count']} baris kosong dilewati.)";
        }

        return redirect()->route('supervisor.assessments.index')->with('success', $msg);
    }

    public function singleImportTemplate(Request $request, InternshipPlacement $placement): BinaryFileResponse
    {
        Gate::authorize('view', $placement);

        $user = $request->user();
        $scopeRole = (string) $request->query('scope_role', $this->defaultScopeRole($user));
        $path = $this->importService->generateSingleTemplateXlsx($placement, $user, $scopeRole);

        $rawNis = (string) ($placement->student->studentProfile?->nis ?? $placement->student_id);
        $safeNis = preg_replace('/[^A-Za-z0-9_-]/', '_', $rawNis) ?: (string) $placement->student_id;

        return response()->download($path, "lembar-nilai-{$safeNis}.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function singleImportStore(Request $request, InternshipPlacement $placement): RedirectResponse
    {
        Gate::authorize('view', $placement);

        $assessment = $this->assessmentService->getOrCreateForPlacement($placement);
        Gate::authorize('evaluate', $assessment);

        $user = $request->user();
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
            'scope_role' => ['nullable', 'in:industry_supervisor,school_supervisor,both'],
            'industry_evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'file.required' => 'Pilih file XLSX atau CSV untuk diimport.',
            'file.mimes' => 'Format file harus XLSX atau CSV.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
            'industry_evidence.image' => 'Bukti lembar nilai harus berupa foto/gambar (JPG, PNG, atau WebP).',
            'industry_evidence.mimes' => 'Bukti lembar nilai harus berupa foto/gambar (JPG, PNG, atau WebP).',
            'industry_evidence.max' => 'Ukuran bukti lembar nilai maksimal 10 MB.',
        ]);

        $scopeRole = $data['scope_role'] ?? $this->defaultScopeRole($user);

        $storedEvidence = null;
        $oldEvidencePath = null;
        if ($request->hasFile('industry_evidence') && in_array($scopeRole, ['industry_supervisor', 'both'], true)) {
            $placement->loadMissing(['student', 'company']);
            $appName = (string) \App\Models\AppSetting::getValue('app_name', 'SiPKL');
            $wmLines = [
                "{$appName} • BUKTI NILAI DUDI • ".($placement->student?->name ?? ''),
                now()->locale('id')->translatedFormat('d M Y, H:i').' WIB • '.($placement->company?->name ?? ''),
            ];
            $storedEvidence = $this->fileService->storeUploadedFile(
                $request->file('industry_evidence'),
                'assessments/'.$assessment->id,
                $wmLines
            );
            $oldEvidencePath = $assessment->industry_evidence_path;
        }

        $result = $this->importService->importSingleSheet(
            $request->file('file'),
            $placement,
            $user,
            $scopeRole,
            $storedEvidence
        );

        if (! $result['success']) {
            if ($storedEvidence) {
                $this->fileService->delete($storedEvidence['path']);
            }

            return redirect()->route('supervisor.assessments.edit', $placement)
                ->with('single_import_errors', $result['errors'])
                ->with('error', 'Import lembar nilai gagal. Periksa pesan di bawah.');
        }

        if ($oldEvidencePath && $storedEvidence) {
            $this->fileService->delete($oldEvidencePath);
        }

        return redirect()->route('supervisor.assessments.edit', $placement)
            ->with('success', "Lembar nilai {$placement->student->name} berhasil diimport dan disimpan.");
    }

    private function defaultScopeRole($user): string
    {
        if ($user->isIndustrySupervisor()) {
            return 'industry_supervisor';
        }
        if ($user->isSchoolSupervisor()) {
            return 'school_supervisor';
        }

        return 'both';
    }
}
