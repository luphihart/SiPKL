<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\PlacementStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\InternshipPlacement;
use App\Services\AttendanceService;
use App\Services\AuditLogService;
use App\Services\PrivateFileService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class AttendanceManagementController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly PrivateFileService $fileService
    ) {}

    public function index(Request $request): View
    {
        $rawDate = (string) $request->query('date', '');
        try {
            $date = $rawDate !== '' ? Carbon::parse($rawDate) : now();
        } catch (Throwable) {
            $date = now();
        }

        $companyId = $request->query('company_id') && ctype_digit((string) $request->query('company_id'))
            ? (int) $request->query('company_id')
            : null;
        $status = $request->query('status');
        $search = trim((string) $request->query('q'));

        $attendances = Attendance::query()
            ->with(['student.studentProfile.schoolClass', 'placement.company', 'corrector'])
            ->whereDate('attendance_date', $date->toDateString())
            ->when($companyId, fn ($q) => $q->whereHas('placement', fn ($p) => $p->where('company_id', $companyId)))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereHas('student', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('student.studentProfile', fn ($sp) => $sp->where('nis', 'like', "%{$search}%"))
                        ->orWhereHas('placement.company', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $unrecorded = $this->attendanceService->getUnrecordedPlacements($date, $companyId);
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $unrecorded = $unrecorded->filter(fn ($pl) => str_contains(mb_strtolower($pl->student->name), $needle)
                || str_contains(mb_strtolower((string) ($pl->student->studentProfile?->nis ?? '')), $needle)
                || str_contains(mb_strtolower($pl->company->name), $needle))->values();
        }

        $activePlacements = InternshipPlacement::with(['student.studentProfile.schoolClass', 'company'])
            ->where('status', PlacementStatus::Active->value)
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.attendances.index', [
            'attendances' => $attendances,
            'unrecorded' => $unrecorded,
            'date' => $date,
            'companies' => Company::where('is_active', true)->orderBy('name')->get(),
            'activePlacements' => $activePlacements,
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'placement_id' => ['required', 'exists:internship_placements,id'],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', Rule::in(array_column(AttendanceStatus::cases(), 'value'))],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'correction_reason' => ['required', 'string', 'max:500'],
        ]);

        if (! empty($data['check_in_time']) && ! empty($data['check_out_time']) && $data['check_out_time'] < $data['check_in_time']) {
            return back()->withInput()->withErrors(['check_out_time' => 'Jam pulang tidak boleh lebih awal dari jam masuk.']);
        }

        $placement = InternshipPlacement::with('student')->findOrFail($data['placement_id']);
        $dateStr = Carbon::parse($data['attendance_date'])->toDateString();

        $payload = [
            'student_id' => $placement->student_id,
            'status' => $data['status'],
            'check_in_at' => ! empty($data['check_in_time']) ? Carbon::parse($dateStr.' '.$data['check_in_time']) : null,
            'check_out_at' => ! empty($data['check_out_time']) ? Carbon::parse($dateStr.' '.$data['check_out_time']) : null,
            'late_minutes' => 0,
            'early_leave_minutes' => 0,
            'leave_request_id' => null,
            'is_manual' => true,
            'corrected_by' => $request->user()->id,
            'correction_reason' => $data['correction_reason'],
        ];

        $existing = Attendance::query()
            ->where('placement_id', $placement->id)
            ->whereDate('attendance_date', $dateStr)
            ->first();

        if ($existing) {
            $existing->update($payload);
            $attendance = $existing->fresh();
        } else {
            $attendance = Attendance::create($payload + [
                'placement_id' => $placement->id,
                'attendance_date' => $dateStr,
            ]);
        }

        AuditLogService::log(
            'attendance.manual',
            "Admin mencatat presensi manual untuk {$placement->student->name} tanggal {$dateStr} ({$attendance->status->label()})",
            $attendance,
            null,
            $attendance->only(['status', 'check_in_at', 'check_out_at', 'correction_reason'])
        );

        return back()->with('success', "Presensi manual {$placement->student->name} berhasil disimpan.");
    }

    public function correct(Request $request, Attendance $attendance): RedirectResponse
    {
        Gate::authorize('correct', $attendance);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_column(AttendanceStatus::cases(), 'value'))],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'correction_reason' => ['required', 'string', 'max:500'],
        ]);

        if (! empty($data['check_in_time']) && ! empty($data['check_out_time']) && $data['check_out_time'] < $data['check_in_time']) {
            return back()->withInput()->withErrors(['check_out_time' => 'Jam pulang tidak boleh lebih awal dari jam masuk.']);
        }

        $old = $attendance->only(['status', 'check_in_at', 'check_out_at', 'correction_reason']);
        $dateStr = $attendance->attendance_date->toDateString();
        $isNonPresentStatus = in_array($data['status'], [
            AttendanceStatus::Absent->value,
            AttendanceStatus::Sick->value,
            AttendanceStatus::Excused->value,
            AttendanceStatus::OfficialDuty->value,
        ], true);

        $attendance->update([
            'status' => $data['status'],
            'check_in_at' => ! empty($data['check_in_time'])
                ? Carbon::parse($dateStr.' '.$data['check_in_time'])
                : ($isNonPresentStatus ? null : $attendance->check_in_at),
            'check_out_at' => ! empty($data['check_out_time'])
                ? Carbon::parse($dateStr.' '.$data['check_out_time'])
                : ($isNonPresentStatus ? null : $attendance->check_out_at),
            'late_minutes' => $data['status'] === AttendanceStatus::Late->value ? $attendance->late_minutes : 0,
            'early_leave_minutes' => 0,
            'is_manual' => true,
            'corrected_by' => $request->user()->id,
            'correction_reason' => $data['correction_reason'],
        ]);

        AuditLogService::log(
            'attendance.corrected',
            "Admin mengoreksi presensi {$attendance->student->name} tanggal {$dateStr}",
            $attendance,
            $old,
            $attendance->fresh()->only(['status', 'check_in_at', 'check_out_at', 'correction_reason'])
        );

        return back()->with('success', 'Koreksi presensi berhasil disimpan dan tercatat pada audit log.');
    }

    public function destroy(Request $request, Attendance $attendance): RedirectResponse
    {
        Gate::authorize('delete', $attendance);

        $attendance->loadMissing('student');
        $studentName = $attendance->student?->name ?? 'Siswa';
        $dateStr = $attendance->attendance_date->toDateString();
        $oldSnapshot = $attendance->only(['status', 'check_in_at', 'check_out_at', 'correction_reason']);
        $photoPaths = array_filter([
            $attendance->check_in_photo_path,
            $attendance->check_out_photo_path,
        ]);

        DB::transaction(function () use ($attendance, $studentName, $dateStr, $oldSnapshot) {
            $attendance->delete();

            AuditLogService::log(
                'attendance.deleted',
                "Admin menghapus data presensi {$studentName} tanggal {$dateStr}",
                null,
                $oldSnapshot
            );
        });

        foreach ($photoPaths as $path) {
            $this->fileService->delete($path);
        }

        return back()->with('success', "Data presensi {$studentName} ({$dateStr}) berhasil dihapus.");
    }
}
