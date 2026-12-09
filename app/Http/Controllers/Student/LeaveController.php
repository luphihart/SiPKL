<?php

namespace App\Http\Controllers\Student;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\AuditLogService;
use App\Services\LeaveService;
use App\Services\PrivateFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaveService,
        private readonly PrivateFileService $fileService
    ) {}

    public function index(Request $request): View
    {
        $student = $request->user();
        $placement = $student->activePlacement;

        $leaves = LeaveRequest::query()
            ->with('decider')
            ->where('student_id', $student->id)
            ->latest()
            ->paginate(12);

        return view('student.leaves.index', [
            'placement' => $placement,
            'leaves' => $leaves,
            'types' => LeaveType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $student = $request->user();
        $placement = $student->activePlacement()->with(['schoolSupervisor', 'industrySupervisor'])->first();
        if (! $placement) {
            return back()->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(array_column(LeaveType::cases(), 'value'))],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'attachment' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'type.required' => 'Pilih jenis pengajuan izin terlebih dahulu.',
            'type.in' => 'Jenis pengajuan yang dipilih tidak tersedia.',
            'start_date.required' => 'Tanggal mulai izin wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'reason.required' => 'Alasan pengajuan izin wajib diisi.',
            'reason.min' => 'Alasan izin terlalu singkat, tulis minimal 5 huruf agar pembimbing memahami keperluan Anda.',
            'attachment.required' => 'Foto bukti lampiran wajib diunggah (surat izin, surat dokter, atau surat tugas).',
            'attachment.image' => 'Lampiran bukti harus berupa foto/gambar (JPG, PNG, atau WebP).',
            'attachment.mimes' => 'Lampiran bukti harus berupa foto/gambar (JPG, PNG, atau WebP).',
            'attachment.max' => 'Ukuran foto lampiran maksimal 10 MB.',
        ]);

        $this->leaveService->submit($student, $placement, $data, $request->file('attachment'));

        return redirect()->route('student.leaves.index')->with('success', 'Pengajuan izin berhasil dikirim.');
    }

    public function cancel(LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('cancel', $leaveRequest);

        $attachmentPath = null;

        $deleted = DB::transaction(function () use ($leaveRequest, &$attachmentPath) {
            $locked = LeaveRequest::query()
                ->with('student')
                ->whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->first();

            if (! $locked || $locked->status !== LeaveStatus::Pending) {
                return false;
            }

            $attachmentPath = $locked->attachment_path;
            $studentName = $locked->student->name;
            $typeLabel = $locked->type->label();
            $dateLabel = $locked->start_date->format('d/m/Y');

            $locked->delete();

            AuditLogService::log(
                'leave.cancelled_deleted',
                "{$studentName} membatalkan dan menghapus pengajuan {$typeLabel} ({$dateLabel})"
            );

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Pengajuan izin sudah diproses pembimbing dan tidak dapat dibatalkan.');
        }

        $this->fileService->delete($attachmentPath);

        return back()->with('success', 'Pengajuan izin berhasil dibatalkan dan dihapus.');
    }
}
