<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\JournalAttachment;
use App\Models\LeaveRequest;
use App\Models\MonitoringAttachment;
use App\Models\SupervisorVisit;
use App\Services\PrivateFileService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    public function __construct(
        private readonly PrivateFileService $fileService
    ) {}

    public function attendancePhoto(Attendance $attendance, string $type): StreamedResponse
    {
        $attendance->loadMissing('placement');
        Gate::authorize('view', $attendance);

        $path = match ($type) {
            'check_in' => $attendance->check_in_photo_path,
            'check_out' => $attendance->check_out_photo_path,
            default => abort(404),
        };

        if (! $path) {
            abort(404, 'Foto presensi tidak tersedia.');
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';

        return $this->fileService->response($path, "presensi-{$attendance->id}-{$type}.{$ext}", true);
    }

    public function journalAttachment(JournalAttachment $attachment): StreamedResponse
    {
        $attachment->loadMissing('journal.placement');
        Gate::authorize('view', $attachment->journal);

        return $this->fileService->response($attachment->file_path, $attachment->original_name, true);
    }

    public function leaveAttachment(LeaveRequest $leaveRequest): StreamedResponse
    {
        $leaveRequest->loadMissing('placement');
        Gate::authorize('view', $leaveRequest);

        if (! $leaveRequest->attachment_path) {
            abort(404, 'Lampiran izin tidak tersedia.');
        }

        return $this->fileService->response($leaveRequest->attachment_path, $leaveRequest->attachment_name, true);
    }

    public function monitoringAttachment(MonitoringAttachment $attachment): StreamedResponse
    {
        $attachment->loadMissing('monitoring.placement');
        Gate::authorize('view', $attachment->monitoring);

        return $this->fileService->response($attachment->file_path, $attachment->original_name, true);
    }

    public function visitPhoto(SupervisorVisit $visit): StreamedResponse
    {
        Gate::authorize('view', $visit);

        if (! $visit->photo_path) {
            abort(404, 'Foto dokumentasi kunjungan tidak tersedia.');
        }

        return $this->fileService->response($visit->photo_path, $visit->photo_name ?: "kunjungan-{$visit->id}.jpg", true);
    }

    public function assessmentIndustryEvidence(Assessment $assessment): StreamedResponse
    {
        $assessment->loadMissing('placement');
        Gate::authorize('view', $assessment);

        if (! $assessment->industry_evidence_path) {
            abort(404, 'Bukti lembar nilai industri tidak tersedia.');
        }

        return $this->fileService->response(
            $assessment->industry_evidence_path,
            $assessment->industry_evidence_name ?: "bukti-nilai-industri-{$assessment->id}",
            true
        );
    }
}
