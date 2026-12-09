<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\InternshipPlacement;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\SystemNotification;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class LeaveService
{
    public const MAX_SPAN_DAYS = 30;

    public function __construct(
        private readonly PrivateFileService $fileService,
        private readonly AttendanceService $attendanceService
    ) {}

    public function submit(
        User $student,
        InternshipPlacement $placement,
        array $data,
        ?UploadedFile $attachment = null
    ): LeaveRequest {
        $type = LeaveType::from($data['type']);
        $startDate = Carbon::parse($data['start_date'])->startOfDay();
        $endDate = Carbon::parse($data['end_date'] ?? $data['start_date'])->startOfDay();

        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            ]);
        }

        $spanDays = (int) $startDate->diffInDays($endDate) + 1;
        if ($spanDays > self::MAX_SPAN_DAYS) {
            throw ValidationException::withMessages([
                'end_date' => 'Rentang pengajuan izin maksimal '.self::MAX_SPAN_DAYS.' hari per pengajuan.',
            ]);
        }

        $overlapping = LeaveRequest::query()
            ->where('placement_id', $placement->id)
            ->whereIn('status', [LeaveStatus::Pending->value, LeaveStatus::Approved->value])
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->exists();

        if ($overlapping) {
            throw ValidationException::withMessages([
                'start_date' => 'Sudah ada pengajuan izin yang sedang diproses atau disetujui pada rentang tanggal tersebut.',
            ]);
        }

        $attachmentPath = null;
        $attachmentName = null;
        if ($attachment) {
            $placement->loadMissing('company');
            $appName = (string) \App\Models\AppSetting::getValue('app_name', 'SiPKL');
            $wmLines = [
                "{$appName} • BUKTI ".mb_strtoupper($type->label())." • {$student->name}",
                $startDate->locale('id')->translatedFormat('d M Y').' • '.($placement->company?->name ?? ''),
            ];
            $stored = $this->fileService->storeUploadedFile($attachment, 'leaves/'.$student->id, $wmLines);
            $attachmentPath = $stored['path'];
            $attachmentName = $stored['original_name'];
        }

        try {
            $leave = DB::transaction(function () use ($placement, $student, $type, $startDate, $endDate, $data, $attachmentPath, $attachmentName) {
                $record = LeaveRequest::create([
                    'placement_id' => $placement->id,
                    'student_id' => $student->id,
                    'type' => $type,
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'reason' => $data['reason'],
                    'attachment_path' => $attachmentPath,
                    'attachment_name' => $attachmentName,
                    'status' => LeaveStatus::Pending,
                ]);

                AuditLogService::log(
                    'leave.submitted',
                    "{$student->name} mengajukan {$type->label()} ({$startDate->toDateString()} s/d {$endDate->toDateString()})",
                    $record,
                    null,
                    $record->only(['type', 'start_date', 'end_date']),
                    $student->id
                );

                return $record;
            });
        } catch (Throwable $e) {
            $this->fileService->delete($attachmentPath);
            throw $e;
        }

        // Notifikasi pembimbing yang berwenang memproses
        $targets = collect();
        if (in_array($placement->leave_approver_role, ['school_supervisor', 'both'], true) && $placement->schoolSupervisor) {
            $targets->push($placement->schoolSupervisor);
        }
        if (in_array($placement->leave_approver_role, ['industry_supervisor', 'both'], true)) {
            if ($placement->industrySupervisor) {
                $targets->push($placement->industrySupervisor);
            } else {
                $companySupervisors = User::query()
                    ->where('role', UserRole::IndustrySupervisor->value)
                    ->where('is_active', true)
                    ->whereHas('supervisorProfile', fn ($q) => $q->where('company_id', $placement->company_id))
                    ->get();
                $targets = $targets->merge($companySupervisors);
            }
        }

        foreach ($targets->unique('id') as $approver) {
            $approver->notify(new SystemNotification(
                'Pengajuan '.$type->label().' Baru',
                "{$student->name} mengajukan {$type->label()} untuk tanggal {$leave->start_date->format('d/m/Y')}.",
                route('supervisor.leaves.index'),
                'leave'
            ));
        }

        return $leave;
    }

    public function decide(
        LeaveRequest $leaveRequest,
        User $decider,
        string $decision,
        ?string $notes = null
    ): LeaveRequest {
        if (! in_array($decision, ['approve', 'reject'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan izin tidak valid.',
            ]);
        }

        $newStatus = $decision === 'approve' ? LeaveStatus::Approved : LeaveStatus::Rejected;

        $updated = DB::transaction(function () use ($leaveRequest, $decider, $newStatus, $notes) {
            $locked = LeaveRequest::query()
                ->with(['placement.company', 'student'])
                ->whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== LeaveStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan izin ini sudah diproses sebelumnya.',
                ]);
            }

            $oldStatus = $locked->status->value;

            $locked->update([
                'status' => $newStatus,
                'decided_by' => $decider->id,
                'decided_at' => now(),
                'decision_notes' => $notes,
            ]);

            // Jika izin/sakit/tugas resmi disetujui -> catat otomatis di presensi pada hari kerja
            if ($newStatus === LeaveStatus::Approved) {
                $attendanceStatus = $locked->type->toAttendanceStatus();
                $company = $locked->placement?->company;
                $period = CarbonPeriod::create($locked->start_date, $locked->end_date);

                foreach ($period as $date) {
                    if ($company) {
                        if ($this->attendanceService->resolveHoliday($company, $date)) {
                            continue;
                        }
                        $schedule = $this->attendanceService->resolveWorkSchedule($company, $date);
                        if ($schedule && ! $schedule->is_workday) {
                            continue;
                        }
                    }

                    $existing = Attendance::query()
                        ->where('placement_id', $locked->placement_id)
                        ->whereDate('attendance_date', $date->toDateString())
                        ->lockForUpdate()
                        ->first();

                    // Jangan timpa presensi siswa yang sudah benar-benar hadir (check-in)
                    if ($existing && $existing->check_in_at) {
                        continue;
                    }

                    $payload = [
                        'student_id' => $locked->student_id,
                        'status' => $attendanceStatus,
                        'leave_request_id' => $locked->id,
                        'late_minutes' => 0,
                        'early_leave_minutes' => 0,
                        'is_manual' => false,
                        'correction_reason' => 'Otomatis dari persetujuan '.$locked->type->label(),
                    ];

                    if ($existing) {
                        $existing->update($payload);
                    } else {
                        Attendance::create($payload + [
                            'placement_id' => $locked->placement_id,
                            'attendance_date' => $date->toDateString(),
                        ]);
                    }
                }
            }

            AuditLogService::log(
                'leave.'.$newStatus->value,
                "{$decider->name} {$newStatus->label()} pengajuan {$locked->type->label()} milik {$locked->student->name}",
                $locked,
                ['status' => $oldStatus],
                ['status' => $newStatus->value, 'decision_notes' => $notes],
                $decider->id
            );

            return $locked->fresh();
        });

        $updated->student->notify(new SystemNotification(
            'Pengajuan '.$updated->type->label().' '.$newStatus->label(),
            "Pengajuan {$updated->type->label()} tanggal {$updated->start_date->format('d/m/Y')} telah {$newStatus->label()} oleh {$decider->name}.",
            route('student.leaves.index'),
            'leave'
        ));

        return $updated;
    }
}
