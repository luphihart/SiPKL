<?php

namespace App\Http\Controllers\Student;

use App\Enums\JournalStatus;
use App\Http\Controllers\Controller;
use App\Models\DailyJournal;
use App\Models\JournalAttachment;
use App\Notifications\SystemNotification;
use App\Services\AuditLogService;
use App\Services\PrivateFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class JournalController extends Controller
{
    public const MAX_ATTACHMENTS = 1;

    public function __construct(
        private readonly PrivateFileService $fileService
    ) {}

    public function index(Request $request): View
    {
        $student = $request->user();
        $placement = $student->activePlacement;

        $journals = DailyJournal::query()
            ->with(['attachments', 'reviewer'])
            ->where('student_id', $student->id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest('journal_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('student.journals.index', [
            'journals' => $journals,
            'placement' => $placement,
            'statuses' => JournalStatus::cases(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $placement = $request->user()->activePlacement;
        if (! $placement) {
            return redirect()->route('student.journals.index')->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        return view('student.journals.form', [
            'journal' => new DailyJournal(['journal_date' => now()]),
            'placement' => $placement,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $student = $request->user();
        $placement = $student->activePlacement()->with(['schoolSupervisor', 'industrySupervisor'])->first();
        if (! $placement) {
            return back()->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        $data = $this->validateJournal($request, requireAttachment: true);
        $isSubmit = $data['action'] === 'submit';
        $storedPaths = [];

        try {
            $journal = DB::transaction(function () use ($request, $student, $placement, $data, $isSubmit, &$storedPaths) {
                $record = DailyJournal::create([
                    'placement_id' => $placement->id,
                    'student_id' => $student->id,
                    'journal_date' => $data['journal_date'],
                    'title' => $data['title'],
                    'activity_description' => $data['activity_description'],
                    'competencies_learned' => $data['competencies_learned'] ?? null,
                    'status' => $isSubmit ? JournalStatus::Submitted : JournalStatus::Draft,
                    'submitted_at' => $isSubmit ? now() : null,
                ]);

                if ($request->hasFile('attachments')) {
                    $placement->loadMissing('company');
                    $appName = (string) \App\Models\AppSetting::getValue('app_name', 'SiPKL');
                    $wmLines = [
                        "{$appName} • JURNAL PKL • {$student->name}",
                        \Carbon\Carbon::parse($data['journal_date'])->locale('id')->translatedFormat('d M Y').' • '.($placement->company?->name ?? ''),
                    ];
                    foreach ($request->file('attachments') as $file) {
                        $stored = $this->fileService->storeUploadedFile($file, 'journals/'.$student->id.'/'.$record->id, $wmLines);
                        $storedPaths[] = $stored['path'];
                        JournalAttachment::create([
                            'daily_journal_id' => $record->id,
                            'file_path' => $stored['path'],
                            'original_name' => $stored['original_name'],
                            'mime_type' => $stored['mime_type'],
                            'file_size' => $stored['file_size'],
                        ]);
                    }
                }

                AuditLogService::log('journal.created', "{$student->name} membuat jurnal ({$record->status->label()})", $record);

                return $record;
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                $this->fileService->delete($path);
            }
            throw $e;
        }

        if ($isSubmit) {
            $this->notifySupervisors($journal);
        }

        return redirect()->route('student.journals.index')
            ->with('success', $isSubmit ? 'Jurnal berhasil dikirim untuk direview pembimbing.' : 'Jurnal berhasil disimpan sebagai draf.');
    }

    public function show(DailyJournal $journal): View
    {
        Gate::authorize('view', $journal);
        $journal->load(['attachments', 'reviews.reviewer', 'placement.company']);

        return view('student.journals.show', compact('journal'));
    }

    public function edit(DailyJournal $journal): View
    {
        Gate::authorize('update', $journal);
        $journal->load('attachments');

        return view('student.journals.form', [
            'journal' => $journal,
            'placement' => $journal->placement,
        ]);
    }

    public function update(Request $request, DailyJournal $journal): RedirectResponse
    {
        Gate::authorize('update', $journal);

        $data = $this->validateJournal($request, requireAttachment: ! $journal->attachments()->exists());
        $isSubmit = $data['action'] === 'submit';
        // Jurnal yang diminta revisi tidak boleh diturunkan kembali ke Draft agar tidak bisa dihapus oleh siswa
        $nextStatus = $isSubmit
            ? JournalStatus::Submitted
            : ($journal->status === JournalStatus::NeedsRevision ? JournalStatus::NeedsRevision : JournalStatus::Draft);

        $storedPaths = [];
        $oldPathsToDelete = [];

        try {
            DB::transaction(function () use ($request, $journal, $data, $isSubmit, $nextStatus, &$storedPaths, &$oldPathsToDelete) {
                $journal->update([
                    'journal_date' => $data['journal_date'],
                    'title' => $data['title'],
                    'activity_description' => $data['activity_description'],
                    'competencies_learned' => $data['competencies_learned'] ?? null,
                    'status' => $nextStatus,
                    'submitted_at' => $isSubmit ? now() : $journal->submitted_at,
                ]);

                if ($request->hasFile('attachments')) {
                    $oldPathsToDelete = $journal->attachments()->pluck('file_path')->all();
                    $journal->attachments()->delete();

                    $journal->loadMissing(['student', 'placement.company']);
                    $appName = (string) \App\Models\AppSetting::getValue('app_name', 'SiPKL');
                    $wmLines = [
                        "{$appName} • JURNAL PKL • ".($journal->student?->name ?? $request->user()->name),
                        \Carbon\Carbon::parse($data['journal_date'])->locale('id')->translatedFormat('d M Y').' • '.($journal->placement?->company?->name ?? ''),
                    ];
                    foreach ($request->file('attachments') as $file) {
                        $stored = $this->fileService->storeUploadedFile($file, 'journals/'.$journal->student_id.'/'.$journal->id, $wmLines);
                        $storedPaths[] = $stored['path'];
                        JournalAttachment::create([
                            'daily_journal_id' => $journal->id,
                            'file_path' => $stored['path'],
                            'original_name' => $stored['original_name'],
                            'mime_type' => $stored['mime_type'],
                            'file_size' => $stored['file_size'],
                        ]);
                    }
                }

                AuditLogService::log('journal.updated', "{$request->user()->name} memperbarui jurnal ({$nextStatus->label()})", $journal);
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                $this->fileService->delete($path);
            }
            throw $e;
        }

        foreach ($oldPathsToDelete as $oldPath) {
            $this->fileService->delete($oldPath);
        }

        if ($isSubmit) {
            $this->notifySupervisors($journal->fresh());
        }

        return redirect()->route('student.journals.index')
            ->with('success', $isSubmit ? 'Jurnal berhasil dikirim ulang untuk review.' : 'Perubahan jurnal tersimpan.');
    }

    public function destroy(Request $request, DailyJournal $journal): RedirectResponse
    {
        Gate::authorize('delete', $journal);

        $paths = $journal->attachments()->pluck('file_path')->all();
        $title = $journal->title;

        $journal->delete();

        foreach ($paths as $path) {
            $this->fileService->delete($path);
        }

        AuditLogService::log('journal.deleted', "{$request->user()->name} menghapus draf jurnal: {$title}");

        return redirect()->route('student.journals.index')->with('success', 'Draf jurnal berhasil dihapus.');
    }

    private function validateJournal(Request $request, bool $requireAttachment = true): array
    {
        return $request->validate([
            'journal_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:180'],
            'activity_description' => ['required', 'string', 'min:10'],
            'competencies_learned' => ['nullable', 'string'],
            'action' => ['required', 'in:draft,submit'],
            'attachments' => $requireAttachment
                ? ['required', 'array', 'min:1', 'max:'.self::MAX_ATTACHMENTS]
                : ['nullable', 'array', 'max:'.self::MAX_ATTACHMENTS],
            'attachments.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'attachments.required' => 'Foto dokumentasi jurnal wajib dilampirkan.',
            'attachments.min' => 'Foto dokumentasi jurnal wajib dilampirkan.',
            'attachments.max' => 'Lampiran foto jurnal maksimal 1 foto.',
            'attachments.*.image' => 'Lampiran jurnal harus berupa foto/gambar (JPG, PNG, atau WebP).',
            'attachments.*.mimes' => 'Lampiran jurnal harus berupa foto/gambar (JPG, PNG, atau WebP).',
            'attachments.*.max' => 'Ukuran foto lampiran jurnal maksimal 10 MB.',
        ]);
    }

    private function notifySupervisors(DailyJournal $journal): void
    {
        $placement = $journal->placement()->with(['schoolSupervisor', 'industrySupervisor'])->first();
        if (! $placement) {
            return;
        }

        foreach (collect([$placement->schoolSupervisor, $placement->industrySupervisor])->filter()->unique('id') as $sup) {
            $sup->notify(new SystemNotification(
                'Jurnal Baru Menunggu Review',
                "{$journal->student->name} mengirim jurnal tanggal {$journal->journal_date->format('d/m/Y')}: {$journal->title}",
                route('supervisor.journals.index', ['open' => $journal->id]),
                'journal'
            ));
        }
    }
}
