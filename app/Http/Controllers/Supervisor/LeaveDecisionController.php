<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\LeaveStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Services\AuditLogService;
use App\Services\LeaveService;
use App\Services\PrivateFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveDecisionController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaveService,
        private readonly PrivateFileService $fileService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $placementIds = $user->supervisedPlacementIds();
        $search = trim((string) $request->query('q', ''));

        $leaves = LeaveRequest::query()
            ->with(['student.studentProfile.schoolClass', 'placement.company', 'decider'])
            ->whereIn('placement_id', $placementIds)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('reason', 'like', "%{$search}%")
                        ->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('placement.company', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $leavePayloads = $leaves->getCollection()->mapWithKeys(function (LeaveRequest $lv) use ($user) {
            $daysCount = (int) $lv->start_date->diffInDays($lv->end_date) + 1;
            $dateRange = $lv->start_date->translatedFormat('D, d M Y')
                .($lv->start_date->isSameDay($lv->end_date) ? '' : ' – '.$lv->end_date->translatedFormat('D, d M Y'));

            return [
                $lv->id => [
                    'id' => $lv->id,
                    'decide_url' => route('supervisor.leaves.decide', $lv),
                    'can_decide' => $user->can('decide', $lv),
                    'student_name' => $lv->student->name,
                    'student_class' => $lv->student->studentProfile?->schoolClass?->name ?? '-',
                    'company_name' => $lv->placement?->company?->name ?? '-',
                    'type_label' => $lv->type->label(),
                    'days_label' => "{$daysCount} hari",
                    'date_range' => $dateRange,
                    'reason' => $lv->reason,
                    'attachment_url' => $lv->attachment_path ? route('files.leave', $lv) : null,
                    'status_label' => $lv->status->label(),
                    'status_badge' => $lv->status->badgeClass(),
                    'decider_name' => $lv->decider?->name,
                    'decided_at' => $lv->decided_at?->translatedFormat('d M Y, H:i'),
                    'decision_notes' => $lv->decision_notes,
                ],
            ];
        });

        return view('supervisor.leaves.index', [
            'leaves' => $leaves,
            'leavePayloads' => $leavePayloads,
            'search' => $search,
            'statuses' => LeaveStatus::cases(),
        ]);
    }

    public function decide(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('decide', $leaveRequest);

        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'decision_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->leaveService->decide($leaveRequest, $request->user(), $data['decision'], $data['decision_notes'] ?? null);

        return back()->with('success', 'Keputusan izin berhasil disimpan.');
    }

    public function destroy(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('delete', $leaveRequest);

        $leaveRequest->loadMissing('student');
        $studentName = $leaveRequest->student?->name ?? 'Siswa';
        $typeLabel = $leaveRequest->type->label();
        $dateRange = $leaveRequest->start_date->toDateString()
            .($leaveRequest->start_date->isSameDay($leaveRequest->end_date) ? '' : ' s/d '.$leaveRequest->end_date->toDateString());
        $oldSnapshot = $leaveRequest->only(['type', 'start_date', 'end_date', 'status', 'reason']);
        $attachmentPath = $leaveRequest->attachment_path;
        $removedAttendances = 0;

        DB::transaction(function () use ($leaveRequest, $studentName, $typeLabel, $dateRange, $oldSnapshot, &$removedAttendances) {
            // Hapus catatan presensi otomatis (tanpa check-in fisik) yang sebelumnya dibuat dari persetujuan izin ini
            $removedAttendances = Attendance::query()
                ->where('leave_request_id', $leaveRequest->id)
                ->whereNull('check_in_at')
                ->delete();

            // Jika ada presensi fisik yang kebetulan tertaut, lepaskan tautannya saja agar tidak hilang
            Attendance::query()
                ->where('leave_request_id', $leaveRequest->id)
                ->update(['leave_request_id' => null]);

            $leaveRequest->delete();

            AuditLogService::log(
                'leave.deleted',
                "Admin menghapus pengajuan {$typeLabel} milik {$studentName} ({$dateRange})",
                null,
                $oldSnapshot,
                ['removed_auto_attendances' => $removedAttendances]
            );
        });

        $this->fileService->delete($attachmentPath);

        $msg = "Pengajuan {$typeLabel} milik {$studentName} ({$dateRange}) berhasil dihapus.";
        if ($removedAttendances > 0) {
            $msg .= " ({$removedAttendances} presensi otomatis terkait ikut dibersihkan.)";
        }

        return back()->with('success', $msg);
    }
}
