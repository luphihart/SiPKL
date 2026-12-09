<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\MonitoringRating;
use App\Http\Controllers\Controller;
use App\Models\InternshipPlacement;
use App\Models\MonitoringAnswer;
use App\Models\MonitoringAttachment;
use App\Models\MonitoringQuestion;
use App\Models\StudentMonitoring;
use App\Services\AuditLogService;
use App\Services\PrivateFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class MonitoringController extends Controller
{
    public function __construct(
        private readonly PrivateFileService $fileService
    ) {}

    public function index(Request $request): View
    {
        $placementIds = $request->user()->supervisedPlacementIds();

        $monitorings = StudentMonitoring::query()
            ->with(['student.studentProfile.schoolClass', 'placement.company', 'monitor', 'answers', 'attachments'])
            ->whereIn('placement_id', $placementIds)
            ->latest('monitoring_date')
            ->latest('id')
            ->paginate(12);

        $placements = InternshipPlacement::with(['student.studentProfile.schoolClass', 'company'])
            ->whereIn('id', $placementIds)
            ->orderByDesc('id')
            ->get();

        return view('supervisor.monitorings.index', [
            'monitorings' => $monitorings,
            'placements' => $placements,
            'questions' => MonitoringQuestion::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(),
            'ratings' => MonitoringRating::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $placementIds = $user->supervisedPlacementIds();

        $data = $request->validate([
            'placement_id' => ['required', Rule::in($placementIds)],
            'monitoring_date' => ['required', 'date'],
            'overall_rating' => ['required', Rule::in(array_column(MonitoringRating::cases(), 'value'))],
            'progress_notes' => ['required', 'string', 'min:5'],
            'obstacles' => ['nullable', 'string'],
            'follow_up' => ['nullable', 'string'],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.rating' => ['required', Rule::in(array_column(MonitoringRating::cases(), 'value'))],
            'answers.*.notes' => ['nullable', 'string', 'max:500'],
            'photos' => ['required', 'array', 'min:1', 'max:1'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'photos.required' => 'Foto dokumentasi monitoring wajib dilampirkan.',
            'photos.min' => 'Foto dokumentasi monitoring wajib dilampirkan.',
            'photos.max' => 'Lampiran monitoring maksimal 1 foto.',
            'photos.*.image' => 'Lampiran monitoring harus berupa foto/gambar (JPG, PNG, atau WebP).',
            'photos.*.mimes' => 'Lampiran monitoring harus berupa foto/gambar (JPG, PNG, atau WebP).',
            'photos.*.max' => 'Ukuran foto monitoring maksimal 10 MB.',
        ]);

        $placement = InternshipPlacement::with('student')->findOrFail($data['placement_id']);
        $activeQuestions = MonitoringQuestion::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()->keyBy('id');

        foreach ($activeQuestions as $qId => $question) {
            if (! isset($data['answers'][$qId]['rating'])) {
                throw ValidationException::withMessages([
                    'answers' => "Penilaian untuk aspek \"{$question->question_text}\" wajib diisi.",
                ]);
            }
        }

        $storedPaths = [];

        try {
            $monitoring = DB::transaction(function () use ($request, $user, $placement, $data, $activeQuestions, &$storedPaths) {
                $monitoring = StudentMonitoring::create([
                    'placement_id' => $placement->id,
                    'student_id' => $placement->student_id,
                    'monitor_id' => $user->id,
                    'monitor_role' => $user->role->value,
                    'monitoring_date' => $data['monitoring_date'],
                    'overall_rating' => $data['overall_rating'],
                    'progress_notes' => $data['progress_notes'],
                    'obstacles' => $data['obstacles'] ?? null,
                    'follow_up' => $data['follow_up'] ?? null,
                ]);

                foreach ($activeQuestions as $qId => $question) {
                    MonitoringAnswer::create([
                        'student_monitoring_id' => $monitoring->id,
                        'monitoring_question_id' => $question->id,
                        'question_text_snapshot' => $question->question_text,
                        'question_order_snapshot' => $question->sort_order,
                        'rating' => $data['answers'][$qId]['rating'],
                        'notes' => $data['answers'][$qId]['notes'] ?? null,
                    ]);
                }

                if ($request->hasFile('photos')) {
                    $placement->loadMissing(['student', 'company']);
                    $appName = (string) \App\Models\AppSetting::getValue('app_name', 'SiPKL');
                    $wmLines = [
                        "{$appName} • MONITORING PKL • ".($placement->student?->name ?? ''),
                        \Carbon\Carbon::parse($data['monitoring_date'])->locale('id')->translatedFormat('d M Y').' • '.($placement->company?->name ?? ''),
                    ];
                    foreach ($request->file('photos') as $photo) {
                        $stored = $this->fileService->storeUploadedFile($photo, 'monitorings/'.$monitoring->id, $wmLines);
                        $storedPaths[] = $stored['path'];
                        MonitoringAttachment::create([
                            'student_monitoring_id' => $monitoring->id,
                            'file_path' => $stored['path'],
                            'original_name' => $stored['original_name'],
                            'mime_type' => $stored['mime_type'],
                            'file_size' => $stored['file_size'],
                        ]);
                    }
                }

                AuditLogService::log('monitoring.created', "{$user->name} mencatat monitoring untuk {$placement->student->name}", $monitoring);

                return $monitoring;
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                $this->fileService->delete($path);
            }
            throw $e;
        }

        return redirect()->route('supervisor.monitorings.index')->with('success', 'Data monitoring siswa berhasil disimpan beserta snapshot pertanyaan.');
    }

    public function show(StudentMonitoring $monitoring): View
    {
        Gate::authorize('view', $monitoring);
        $monitoring->load(['student.studentProfile.schoolClass', 'placement.company', 'monitor', 'answers', 'attachments']);

        return view('supervisor.monitorings.show', compact('monitoring'));
    }

    public function destroy(StudentMonitoring $monitoring): RedirectResponse
    {
        Gate::authorize('delete', $monitoring);

        $paths = $monitoring->attachments()->pluck('file_path')->all();
        $id = $monitoring->id;

        $monitoring->delete();

        foreach ($paths as $path) {
            $this->fileService->delete($path);
        }

        AuditLogService::log('monitoring.deleted', "Data monitoring #{$id} dihapus");

        return redirect()->route('supervisor.monitorings.index')->with('success', 'Data monitoring berhasil dihapus.');
    }
}
