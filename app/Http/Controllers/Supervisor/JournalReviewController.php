<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\JournalStatus;
use App\Http\Controllers\Controller;
use App\Models\DailyJournal;
use App\Models\JournalReview;
use App\Notifications\SystemNotification;
use App\Services\AuditLogService;
use App\Services\PrivateFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JournalReviewController extends Controller
{
    public function __construct(
        private readonly PrivateFileService $fileService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $placementIds = $user->supervisedPlacementIds();
        $search = trim((string) $request->query('q', ''));

        $journals = DailyJournal::query()
            ->with(['student.studentProfile.schoolClass', 'placement.company', 'attachments', 'reviewer', 'reviews.reviewer'])
            ->whereIn('placement_id', $placementIds)
            ->where('status', '!=', JournalStatus::Draft->value)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('placement.company', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('journal_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $journalPayloads = $journals->getCollection()
            ->mapWithKeys(fn (DailyJournal $journal) => [$journal->id => $this->serializeJournal($journal)]);

        $openId = old('journal_id') ?: $request->query('open');
        $initialJournal = null;

        if ($openId) {
            $target = DailyJournal::query()
                ->with(['student.studentProfile.schoolClass', 'placement.company', 'attachments', 'reviewer', 'reviews.reviewer'])
                ->whereIn('placement_id', $placementIds)
                ->where('status', '!=', JournalStatus::Draft->value)
                ->find($openId);

            if ($target && Gate::allows('view', $target)) {
                $initialJournal = $this->serializeJournal($target);
            }
        }

        return view('supervisor.journals.index', [
            'journals' => $journals,
            'journalPayloads' => $journalPayloads,
            'initialJournal' => $initialJournal,
            'search' => $search,
            'statuses' => [JournalStatus::Submitted, JournalStatus::NeedsRevision, JournalStatus::Approved],
        ]);
    }

    public function show(DailyJournal $journal): RedirectResponse
    {
        Gate::authorize('view', $journal);

        return redirect()->route('supervisor.journals.index', ['open' => $journal->id]);
    }

    public function review(Request $request, DailyJournal $journal): RedirectResponse
    {
        Gate::authorize('review', $journal);

        $data = $request->validate([
            'action' => ['required', 'in:approved,needs_revision'],
            'notes' => ['required_if:action,needs_revision', 'nullable', 'string', 'max:1000'],
        ], [
            'notes.required_if' => 'Catatan revisi wajib diisi jika meminta revisi jurnal.',
        ]);

        $newStatus = $data['action'] === 'approved' ? JournalStatus::Approved : JournalStatus::NeedsRevision;

        DB::transaction(function () use ($request, $journal, $data, $newStatus) {
            $journal->update([
                'status' => $newStatus,
                'reviewed_by' => $request->user()->id,
                'review_notes' => $data['notes'] ?? null,
                'approved_at' => $newStatus === JournalStatus::Approved ? now() : null,
            ]);

            JournalReview::create([
                'daily_journal_id' => $journal->id,
                'reviewer_id' => $request->user()->id,
                'action' => $data['action'],
                'notes' => $data['notes'] ?? null,
            ]);

            AuditLogService::log(
                'journal.reviewed',
                "{$request->user()->name} menandai jurnal {$journal->student->name} sebagai {$newStatus->label()}",
                $journal,
                null,
                ['status' => $newStatus->value, 'notes' => $data['notes'] ?? null]
            );
        });

        $journal->student->notify(new SystemNotification(
            'Jurnal '.$newStatus->label(),
            "Jurnal Anda tanggal {$journal->journal_date->format('d/m/Y')} telah ditandai {$newStatus->label()} oleh {$request->user()->name}.",
            route('student.journals.show', $journal),
            'journal'
        ));

        $redirectParams = array_filter([
            'status' => $request->input('return_status'),
            'q' => $request->input('return_q'),
        ], fn ($v) => filled($v));

        return redirect()->route('supervisor.journals.index', $redirectParams)
            ->with('success', "Status jurnal berhasil diperbarui menjadi {$newStatus->label()}.");
    }

    public function destroy(Request $request, DailyJournal $journal): RedirectResponse
    {
        Gate::authorize('delete', $journal);

        $journal->loadMissing('student');
        $studentName = $journal->student?->name ?? 'Siswa';
        $title = $journal->title;
        $dateStr = $journal->journal_date->toDateString();
        $oldSnapshot = $journal->only(['title', 'journal_date', 'status']);
        $paths = $journal->attachments()->pluck('file_path')->all();

        DB::transaction(function () use ($journal, $studentName, $title, $dateStr, $oldSnapshot) {
            $journal->delete();

            AuditLogService::log(
                'journal.deleted',
                "Admin menghapus jurnal {$studentName} ({$dateStr}): {$title}",
                null,
                $oldSnapshot
            );
        });

        foreach ($paths as $path) {
            $this->fileService->delete($path);
        }

        return back()->with('success', "Jurnal \"{$title}\" milik {$studentName} berhasil dihapus.");
    }

    private function serializeJournal(DailyJournal $journal): array
    {
        return [
            'id' => $journal->id,
            'review_url' => route('supervisor.journals.review', $journal),
            'title' => $journal->title,
            'date_label' => $journal->journal_date->translatedFormat('l, d M Y'),
            'status' => $journal->status->value,
            'status_label' => $journal->status->label(),
            'status_badge' => $journal->status->badgeClass(),
            'student_name' => $journal->student->name,
            'student_class' => $journal->student->studentProfile?->schoolClass?->name ?? '-',
            'company_name' => $journal->placement?->company?->name ?? '-',
            'activity_description' => $journal->activity_description,
            'competencies_learned' => $journal->competencies_learned,
            'attachments' => $journal->attachments->map(fn ($att) => [
                'name' => $att->original_name,
                'url' => route('files.journal', $att),
            ])->values()->all(),
            'reviews' => $journal->reviews->sortByDesc('id')->map(fn ($rev) => [
                'reviewer_name' => $rev->reviewer?->name ?? 'Pembimbing',
                'action' => $rev->action,
                'action_label' => $rev->action === 'approved' ? 'Disetujui' : 'Perlu Revisi',
                'notes' => $rev->notes,
                'created_at' => $rev->created_at->format('d/m/Y H:i'),
            ])->values()->all(),
        ];
    }
}
