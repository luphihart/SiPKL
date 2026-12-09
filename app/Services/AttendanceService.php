<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\PlacementStatus;
use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\CompanyShift;
use App\Models\Holiday;
use App\Models\InternshipPlacement;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class AttendanceService
{
    public function __construct(
        private readonly PrivateFileService $fileService
    ) {}

    /**
     * Hitung jarak (meter) antara 2 koordinat menggunakan rumus Haversine.
     */
    public function haversineDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0; // meter

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = min(1.0, max(0.0, sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2)));

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }

    /**
     * Ambil jadwal kerja untuk perusahaan pada hari tertentu (fallback ke default global).
     */
    public function resolveWorkSchedule(Company $company, Carbon $date): ?WorkSchedule
    {
        $dayOfWeek = $date->dayOfWeekIso; // 1 = Senin .. 7 = Minggu

        $companySchedule = WorkSchedule::query()
            ->where('company_id', $company->id)
            ->where('day_of_week', $dayOfWeek)
            ->first();

        if ($companySchedule) {
            return $companySchedule;
        }

        return WorkSchedule::query()
            ->whereNull('company_id')
            ->where('day_of_week', $dayOfWeek)
            ->first();
    }

    /**
     * Cek apakah tanggal merupakan hari libur bagi perusahaan.
     * Jika perusahaan mengaktifkan ignore_national_holidays (mis. hotel/retail), libur nasional dilewati.
     */
    public function resolveHoliday(Company $company, Carbon $date): ?Holiday
    {
        $globalScopes = $company->ignore_national_holidays ? ['school'] : ['national', 'school'];

        return Holiday::query()
            ->whereDate('date', $date->toDateString())
            ->where(function ($q) use ($company, $globalScopes) {
                $q->whereIn('scope', $globalScopes)
                    ->orWhere(function ($c) use ($company) {
                        $c->where('scope', 'company')
                            ->where('company_id', $company->id);
                    });
            })
            ->first();
    }

    /**
     * Cek apakah siswa memiliki izin/sakit/tugas resmi yang membebaskan presensi masuk pada tanggal tersebut.
     */
    public function findApprovedExemptLeave(InternshipPlacement $placement, Carbon $date): ?LeaveRequest
    {
        return LeaveRequest::query()
            ->where('placement_id', $placement->id)
            ->where('status', LeaveStatus::Approved->value)
            ->whereIn('type', [
                LeaveType::Permission->value,
                LeaveType::Sick->value,
                LeaveType::OfficialDuty->value,
            ])
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->first();
    }

    /**
     * Cari sesi presensi aktif: mendukung shift malam lintas hari dari kemarin yang belum check-out.
     */
    public function findActiveAttendance(InternshipPlacement $placement, Carbon $now): ?Attendance
    {
        $company = $placement->company;

        if ($company->isShiftMode()) {
            $yesterday = $now->copy()->subDay()->toDateString();
            $overnightOpen = Attendance::query()
                ->with('shift')
                ->where('placement_id', $placement->id)
                ->whereDate('attendance_date', $yesterday)
                ->where('shift_is_overnight', true)
                ->whereNotNull('check_in_at')
                ->whereNull('check_out_at')
                ->first();

            if ($overnightOpen) {
                $win = $this->computeAttendanceShiftWindows($overnightOpen, $now->timezone);
                if ($win && $now->lte($win['check_out_close'])) {
                    return $overnightOpen;
                }
            }
        }

        return Attendance::query()
            ->with('shift')
            ->where('placement_id', $placement->id)
            ->whereDate('attendance_date', $now->toDateString())
            ->first();
    }

    /**
     * Hitung jumlah hari Libur Shift (Off) yang sudah dipakai siswa pada minggu berjalan (Senin-Minggu).
     */
    public function countWeeklyShiftOff(InternshipPlacement $placement, Carbon $referenceDate): int
    {
        $weekStart = $referenceDate->copy()->startOfWeek()->toDateString();
        $weekEnd = $referenceDate->copy()->endOfWeek()->toDateString();

        return Attendance::query()
            ->where('placement_id', $placement->id)
            ->where('status', AttendanceStatus::ShiftOff->value)
            ->whereDate('attendance_date', '>=', $weekStart)
            ->whereDate('attendance_date', '<=', $weekEnd)
            ->count();
    }

    /**
     * Status hari ini untuk tampilan halaman presensi siswa.
     */
    public function getTodayContext(InternshipPlacement $placement, ?Carbon $serverNow = null): array
    {
        $now = $serverNow ? $serverNow->copy() : now();
        $company = $placement->company;
        $isShiftMode = $company->isShiftMode();
        $schedule = $isShiftMode ? null : $this->resolveWorkSchedule($company, $now);
        $holiday = $this->resolveHoliday($company, $now);
        $exemptLeave = $this->findApprovedExemptLeave($placement, $now);
        $attendance = $this->findActiveAttendance($placement, $now);

        $shifts = $isShiftMode
            ? $company->shifts()->where('is_active', true)->get()
            : collect();

        $shiftWindows = [];
        $recommendedShiftId = null;

        if ($isShiftMode) {
            foreach ($shifts as $sh) {
                $w = $sh->computeWindowsForDate($now);
                $isOpenNow = $now->gte($w['check_in_open']) && $now->lte($w['check_in_close']);
                $shiftWindows[$sh->id] = $w + ['is_open_now' => $isOpenNow];
                if ($isOpenNow && $recommendedShiftId === null) {
                    $recommendedShiftId = $sh->id;
                }
            }
            if ($recommendedShiftId === null && $shifts->isNotEmpty()) {
                $recommendedShiftId = $shifts->first()->id;
            }
        }

        if ($attendance && $attendance->shift_start_snapshot && $attendance->shift_end_snapshot) {
            $windows = $this->computeAttendanceShiftWindows($attendance, $now->timezone);
        } elseif ($isShiftMode && $recommendedShiftId && isset($shiftWindows[$recommendedShiftId])) {
            $windows = $shiftWindows[$recommendedShiftId];
        } else {
            $windows = $this->computeWindows($schedule, $now);
        }

        return [
            'server_now' => $now,
            'is_shift_mode' => $isShiftMode,
            'shifts' => $shifts,
            'shift_windows' => $shiftWindows,
            'recommended_shift_id' => $recommendedShiftId,
            'weekly_off_used' => $isShiftMode ? $this->countWeeklyShiftOff($placement, $now) : 0,
            'weekly_off_limit' => (int) $company->max_weekly_off_days,
            'schedule' => $schedule,
            'holiday' => $holiday,
            'exempt_leave' => $exemptLeave,
            'attendance' => $attendance,
            'windows' => $windows,
        ];
    }

    public function computeWindows(?WorkSchedule $schedule, Carbon $date): ?array
    {
        if (! $schedule || ! $schedule->is_workday || ! $schedule->start_time || ! $schedule->end_time) {
            return null;
        }

        $openBefore = (int) ($schedule->check_in_open_before_minutes ?? AppSetting::getValue('attendance_checkin_open_before', 60));
        $closeAfter = (int) ($schedule->check_in_close_after_minutes ?? AppSetting::getValue('attendance_checkin_close_after', 180));
        $checkOutCloseAfter = (int) ($schedule->check_out_close_after_minutes ?? AppSetting::getValue('attendance_checkout_close_after', 180));

        $startTime = Carbon::parse($date->toDateString().' '.$schedule->start_time, $date->timezone);
        $endTime = Carbon::parse($date->toDateString().' '.$schedule->end_time, $date->timezone);

        return [
            'start_time' => $startTime,
            'end_time' => $endTime,
            'check_in_open' => $startTime->copy()->subMinutes($openBefore),
            'check_in_close' => $startTime->copy()->addMinutes($closeAfter),
            'check_out_open' => $endTime->copy(),
            'check_out_close' => $endTime->copy()->addMinutes($checkOutCloseAfter),
            'late_after' => $startTime->copy()->addMinutes((int) $schedule->late_tolerance_minutes),
        ];
    }

    public function computeAttendanceShiftWindows(Attendance $attendance, $timezone = null): ?array
    {
        if (! $attendance->shift_start_snapshot || ! $attendance->shift_end_snapshot) {
            return null;
        }

        $dateStr = $attendance->attendance_date->toDateString();
        $tz = $timezone ?: config('app.timezone', 'Asia/Jakarta');
        $startTime = Carbon::parse($dateStr.' '.$attendance->shift_start_snapshot, $tz);
        $endTime = Carbon::parse($dateStr.' '.$attendance->shift_end_snapshot, $tz);

        if ($attendance->shift_is_overnight || $endTime->lte($startTime)) {
            $endTime->addDay();
        }

        $shift = $attendance->shift;
        $openBefore = (int) ($shift?->check_in_open_before_minutes ?? AppSetting::getValue('attendance_checkin_open_before', 60));
        $closeAfter = (int) ($shift?->check_in_close_after_minutes ?? AppSetting::getValue('attendance_checkin_close_after', 180));
        $checkOutCloseAfter = (int) ($shift?->check_out_close_after_minutes ?? AppSetting::getValue('attendance_checkout_close_after', 180));
        $lateTolerance = (int) ($shift?->late_tolerance_minutes ?? 15);

        return [
            'start_time' => $startTime,
            'end_time' => $endTime,
            'check_in_open' => $startTime->copy()->subMinutes($openBefore),
            'check_in_close' => $startTime->copy()->addMinutes($closeAfter),
            'check_out_open' => $endTime->copy(),
            'check_out_close' => $endTime->copy()->addMinutes($checkOutCloseAfter),
            'late_after' => $startTime->copy()->addMinutes($lateTolerance),
        ];
    }

    /**
     * Proses Presensi Masuk (Check-in) berbasis jam server + validasi Haversine + akurasi GPS.
     * Mendukung Mode Reguler maupun Mode Multi-Shift (termasuk shift malam lintas hari).
     */
    public function checkIn(
        User $student,
        InternshipPlacement $placement,
        float $latitude,
        float $longitude,
        float $accuracy,
        UploadedFile|string $photo,
        ?Carbon $serverNow = null,
        ?int $companyShiftId = null
    ): Attendance {
        // Selalu gunakan jam server
        $now = $serverNow ? $serverNow->copy() : now();
        $company = $placement->company;
        $isShiftMode = $company->isShiftMode();

        $this->validatePlacementPeriod($placement, $now);

        if ($holiday = $this->resolveHoliday($company, $now)) {
            throw ValidationException::withMessages([
                'attendance' => "Hari ini adalah hari libur ({$holiday->name}). Presensi tidak diperlukan.",
            ]);
        }

        if ($exemptLeave = $this->findApprovedExemptLeave($placement, $now)) {
            throw ValidationException::withMessages([
                'attendance' => "Anda memiliki {$exemptLeave->type->label()} yang telah disetujui hari ini, sehingga presensi masuk dibebaskan.",
            ]);
        }

        $selectedShift = null;
        if ($isShiftMode) {
            if (! $companyShiftId) {
                throw ValidationException::withMessages([
                    'company_shift_id' => 'Pilih shift kerja Anda hari ini terlebih dahulu.',
                ]);
            }

            $selectedShift = CompanyShift::query()
                ->where('id', $companyShiftId)
                ->where('company_id', $company->id)
                ->where('is_active', true)
                ->first();

            if (! $selectedShift) {
                throw ValidationException::withMessages([
                    'company_shift_id' => 'Shift yang dipilih tidak valid atau sudah tidak aktif.',
                ]);
            }

            $windows = $selectedShift->computeWindowsForDate($now);
            $shiftLabel = " ({$selectedShift->name})";
        } else {
            $schedule = $this->validateRegularWorkday($company, $now);
            $windows = $this->computeWindows($schedule, $now);
            $shiftLabel = '';
        }

        $existing = Attendance::query()
            ->where('placement_id', $placement->id)
            ->whereDate('attendance_date', $now->toDateString())
            ->first();

        if ($existing && $existing->check_in_at) {
            throw ValidationException::withMessages([
                'attendance' => 'Anda sudah melakukan presensi masuk hari ini pada pukul '.$existing->check_in_at->format('H:i').'.',
            ]);
        }

        if ($existing && $existing->status === AttendanceStatus::ShiftOff) {
            throw ValidationException::withMessages([
                'attendance' => 'Hari ini sudah ditandai sebagai Libur Shift (Off). Batalkan Libur Shift terlebih dahulu jika Anda tetap masuk kerja.',
            ]);
        }

        if ($existing && $existing->is_manual) {
            throw ValidationException::withMessages([
                'attendance' => 'Presensi Anda hari ini sudah dicatat secara manual oleh admin ('.$existing->status->label().').',
            ]);
        }

        if ($now->lt($windows['check_in_open'])) {
            throw ValidationException::withMessages([
                'attendance' => "Belum waktunya absen masuk{$shiftLabel}. Presensi masuk dibuka mulai pukul ".$windows['check_in_open']->format('H:i').' WIB.',
            ]);
        }

        if ($now->gt($windows['check_in_close'])) {
            throw ValidationException::withMessages([
                'attendance' => "Waktu absen masuk{$shiftLabel} hari ini sudah lewat (batas pukul ".$windows['check_in_close']->format('H:i').' WIB). Silakan hubungi pembimbing atau admin jika ada kendala.',
            ]);
        }

        $distance = $this->validateGpsLocation($company, $latitude, $longitude, $accuracy);
        $appName = (string) AppSetting::getValue('app_name', 'SiPKL');
        $wmLines = [
            "{$appName} • PRESENSI MASUK • {$student->name}",
            $now->locale('id')->translatedFormat('d M Y, H:i').' WIB • '.$company->name.($selectedShift ? " ({$selectedShift->name})" : ''),
        ];
        $photoPath = $this->storePhoto($photo, 'attendances/'.$now->format('Y/m').'/'.$student->id, $wmLines);

        $lateMinutes = 0;
        $status = AttendanceStatus::Present;
        if ($now->gt($windows['late_after'])) {
            $lateMinutes = (int) $windows['start_time']->diffInMinutes($now);
            $status = AttendanceStatus::Late;
        }

        try {
            $attendance = DB::transaction(function () use ($placement, $student, $now, $status, $latitude, $longitude, $accuracy, $distance, $photoPath, $lateMinutes, $selectedShift) {
                $locked = Attendance::query()
                    ->where('placement_id', $placement->id)
                    ->whereDate('attendance_date', $now->toDateString())
                    ->lockForUpdate()
                    ->first();

                if ($locked && $locked->check_in_at) {
                    throw ValidationException::withMessages([
                        'attendance' => 'Anda sudah melakukan presensi masuk hari ini pada pukul '.$locked->check_in_at->format('H:i').'.',
                    ]);
                }

                if ($locked && $locked->status === AttendanceStatus::ShiftOff) {
                    throw ValidationException::withMessages([
                        'attendance' => 'Hari ini sudah ditandai sebagai Libur Shift (Off). Batalkan Libur Shift terlebih dahulu jika Anda tetap masuk kerja.',
                    ]);
                }

                if ($locked && $locked->is_manual) {
                    throw ValidationException::withMessages([
                        'attendance' => 'Presensi Anda hari ini sudah dicatat secara manual oleh admin ('.$locked->status->label().').',
                    ]);
                }

                $payload = [
                    'student_id' => $student->id,
                    'company_shift_id' => $selectedShift?->id,
                    'shift_name_snapshot' => $selectedShift?->name,
                    'shift_start_snapshot' => $selectedShift?->start_time,
                    'shift_end_snapshot' => $selectedShift?->end_time,
                    'shift_is_overnight' => (bool) ($selectedShift?->is_overnight ?? false),
                    'status' => $status,
                    'check_in_at' => $now,
                    'check_in_lat' => $latitude,
                    'check_in_lng' => $longitude,
                    'check_in_accuracy' => $accuracy,
                    'check_in_distance_m' => $distance,
                    'check_in_photo_path' => $photoPath,
                    'late_minutes' => $lateMinutes,
                    'is_manual' => false,
                ];

                if ($locked) {
                    $locked->update($payload);
                    $record = $locked->fresh();
                } else {
                    $record = Attendance::create($payload + [
                        'placement_id' => $placement->id,
                        'attendance_date' => $now->toDateString(),
                    ]);
                }

                $shiftAudit = $selectedShift ? ", {$selectedShift->name}" : '';
                AuditLogService::log(
                    'attendance.check_in',
                    "Presensi masuk {$student->name} ({$status->label()}{$shiftAudit}, jarak {$distance}m, akurasi {$accuracy}m)",
                    $record,
                    null,
                    [
                        'check_in_at' => $now->toDateTimeString(),
                        'shift' => $selectedShift?->name,
                        'distance_m' => $distance,
                        'accuracy' => $accuracy,
                        'late_minutes' => $lateMinutes,
                    ],
                    $student->id
                );

                return $record;
            });
        } catch (Throwable $e) {
            $this->fileService->delete($photoPath);
            throw $e;
        }

        return $attendance;
    }

    /**
     * Proses Presensi Pulang (Check-out).
     * Mendukung jadwal reguler maupun shift (termasuk check-out pagi hari dari shift malam kemarin).
     */
    public function checkOut(
        User $student,
        InternshipPlacement $placement,
        float $latitude,
        float $longitude,
        float $accuracy,
        UploadedFile|string $photo,
        ?Carbon $serverNow = null
    ): Attendance {
        $now = $serverNow ? $serverNow->copy() : now();
        $company = $placement->company;

        $this->validatePlacementPeriod($placement, $now);

        $attendance = $this->findActiveAttendance($placement, $now);

        if (! $attendance || ! $attendance->check_in_at) {
            throw ValidationException::withMessages([
                'attendance' => 'Anda belum melakukan presensi masuk hari ini.',
            ]);
        }

        if ($attendance->check_out_at) {
            throw ValidationException::withMessages([
                'attendance' => 'Anda sudah melakukan presensi pulang hari ini pada pukul '.$attendance->check_out_at->format('H:i').'.',
            ]);
        }

        if ($attendance->shift_start_snapshot && $attendance->shift_end_snapshot) {
            $windows = $this->computeAttendanceShiftWindows($attendance, $now->timezone);
            $shiftLabel = $attendance->shift_name_snapshot ? " ({$attendance->shift_name_snapshot})" : '';
        } else {
            $schedule = $this->validateWorkdayAndHoliday($company, $now);
            $windows = $this->computeWindows($schedule, $now);
            $shiftLabel = '';
        }

        if ($now->lt($windows['end_time'])) {
            throw ValidationException::withMessages([
                'attendance' => "Belum waktunya absen pulang{$shiftLabel}. Presensi pulang baru bisa dilakukan mulai pukul ".$windows['end_time']->format('H:i').' WIB.',
            ]);
        }

        if ($now->gt($windows['check_out_close'])) {
            throw ValidationException::withMessages([
                'attendance' => "Waktu absen pulang{$shiftLabel} sudah lewat (batas pukul ".$windows['check_out_close']->format('H:i').' WIB). Silakan hubungi pembimbing atau admin jika ada kendala.',
            ]);
        }

        $distance = $this->validateGpsLocation($company, $latitude, $longitude, $accuracy);
        $appName = (string) AppSetting::getValue('app_name', 'SiPKL');
        $wmLines = [
            "{$appName} • PRESENSI PULANG • {$student->name}",
            $now->locale('id')->translatedFormat('d M Y, H:i').' WIB • '.$company->name.($attendance->shift_name_snapshot ? " ({$attendance->shift_name_snapshot})" : ''),
        ];
        $photoPath = $this->storePhoto($photo, 'attendances/'.$now->format('Y/m').'/'.$student->id, $wmLines);

        try {
            $updated = DB::transaction(function () use ($attendance, $student, $now, $latitude, $longitude, $accuracy, $distance, $photoPath) {
                $locked = Attendance::query()->whereKey($attendance->id)->lockForUpdate()->firstOrFail();

                if ($locked->check_out_at) {
                    throw ValidationException::withMessages([
                        'attendance' => 'Anda sudah melakukan presensi pulang hari ini pada pukul '.$locked->check_out_at->format('H:i').'.',
                    ]);
                }

                $locked->update([
                    'check_out_at' => $now,
                    'check_out_lat' => $latitude,
                    'check_out_lng' => $longitude,
                    'check_out_accuracy' => $accuracy,
                    'check_out_distance_m' => $distance,
                    'check_out_photo_path' => $photoPath,
                    'early_leave_minutes' => 0,
                ]);

                AuditLogService::log(
                    'attendance.check_out',
                    "Presensi pulang {$student->name} (jarak {$distance}m, akurasi {$accuracy}m)",
                    $locked,
                    null,
                    [
                        'check_out_at' => $now->toDateTimeString(),
                        'shift' => $locked->shift_name_snapshot,
                        'distance_m' => $distance,
                        'accuracy' => $accuracy,
                    ],
                    $student->id
                );

                return $locked->fresh();
            });
        } catch (Throwable $e) {
            $this->fileService->delete($photoPath);
            throw $e;
        }

        return $updated;
    }

    /**
     * Siswa menandai hari ini sebagai Libur Shift (Off) khusus pada perusahaan bermode shift.
     */
    public function markShiftOff(
        User $student,
        InternshipPlacement $placement,
        ?string $notes = null,
        ?Carbon $serverNow = null
    ): Attendance {
        $now = $serverNow ? $serverNow->copy() : now();
        $company = $placement->company;

        if (! $company->isShiftMode()) {
            throw ValidationException::withMessages([
                'attendance' => 'Fitur Libur Shift hanya berlaku untuk perusahaan dengan mode jadwal shift.',
            ]);
        }

        $this->validatePlacementPeriod($placement, $now);

        $existing = Attendance::query()
            ->where('placement_id', $placement->id)
            ->whereDate('attendance_date', $now->toDateString())
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'attendance' => 'Status presensi hari ini sudah tercatat ('.$existing->status->label().').',
            ]);
        }

        $limit = (int) $company->max_weekly_off_days;
        $used = $this->countWeeklyShiftOff($placement, $now);
        if ($limit <= 0 || $used >= $limit) {
            throw ValidationException::withMessages([
                'attendance' => $limit <= 0
                    ? 'Perusahaan ini tidak menyediakan jatah Libur Shift mandiri. Hubungi pembimbing jika Anda libur.'
                    : "Jatah Libur Shift minggu ini sudah terpakai semua ({$used}/{$limit} hari). Hubungi pembimbing atau admin jika ada jadwal khusus.",
            ]);
        }

        $reason = $notes && trim($notes) !== '' ? trim($notes) : 'Libur Shift (Off)';

        return DB::transaction(function () use ($placement, $student, $now, $reason) {
            $record = Attendance::create([
                'placement_id' => $placement->id,
                'student_id' => $student->id,
                'attendance_date' => $now->toDateString(),
                'status' => AttendanceStatus::ShiftOff,
                'is_manual' => false,
                'correction_reason' => $reason,
            ]);

            AuditLogService::log(
                'attendance.shift_off',
                "{$student->name} menandai Libur Shift (Off) pada {$now->toDateString()} ({$reason})",
                $record,
                null,
                ['date' => $now->toDateString(), 'reason' => $reason],
                $student->id
            );

            return $record;
        });
    }

    /**
     * Batalkan Libur Shift (Off) hari ini jika siswa salah klik dan ternyata masuk kerja.
     */
    public function cancelShiftOff(User $student, InternshipPlacement $placement, ?Carbon $serverNow = null): void
    {
        $now = $serverNow ? $serverNow->copy() : now();

        $record = Attendance::query()
            ->where('placement_id', $placement->id)
            ->whereDate('attendance_date', $now->toDateString())
            ->where('status', AttendanceStatus::ShiftOff->value)
            ->where('is_manual', false)
            ->first();

        if (! $record) {
            throw ValidationException::withMessages([
                'attendance' => 'Tidak ada catatan Libur Shift hari ini yang dapat dibatalkan.',
            ]);
        }

        $record->delete();

        AuditLogService::log(
            'attendance.shift_off_cancelled',
            "{$student->name} membatalkan Libur Shift pada {$now->toDateString()}",
            null,
            null,
            ['date' => $now->toDateString()],
            $student->id
        );
    }

    /**
     * Daftar penempatan aktif yang belum tercatat presensinya pada tanggal kerja tertentu.
     */
    public function getUnrecordedPlacements(Carbon $date, ?int $companyId = null): Collection
    {
        $placements = InternshipPlacement::query()
            ->with(['student.studentProfile.schoolClass', 'company', 'schoolSupervisor'])
            ->where('status', PlacementStatus::Active->value)
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->get();

        if ($placements->isEmpty()) {
            return collect();
        }

        $recordedPlacementIds = Attendance::query()
            ->whereDate('attendance_date', $date->toDateString())
            ->pluck('placement_id')
            ->flip()
            ->all();

        $holidays = Holiday::query()
            ->whereDate('date', $date->toDateString())
            ->get();

        $hasSchoolHoliday = $holidays->contains(fn (Holiday $h) => $h->scope === 'school');
        if ($hasSchoolHoliday) {
            return collect();
        }

        $hasNationalHoliday = $holidays->contains(fn (Holiday $h) => $h->scope === 'national');
        $companyHolidayIds = $holidays
            ->where('scope', 'company')
            ->pluck('company_id')
            ->filter()
            ->flip()
            ->all();

        $dayOfWeek = $date->dayOfWeekIso;
        $schedules = WorkSchedule::query()
            ->where('day_of_week', $dayOfWeek)
            ->get();

        $defaultSchedule = $schedules->firstWhere('company_id', null);
        $companySchedules = $schedules->whereNotNull('company_id')->keyBy('company_id');

        return $placements->filter(function (InternshipPlacement $placement) use (
            $recordedPlacementIds,
            $hasNationalHoliday,
            $companyHolidayIds,
            $companySchedules,
            $defaultSchedule
        ) {
            if (isset($recordedPlacementIds[$placement->id])) {
                return false;
            }

            if (isset($companyHolidayIds[$placement->company_id])) {
                return false;
            }

            if ($hasNationalHoliday && ! $placement->company?->ignore_national_holidays) {
                return false;
            }

            // Perusahaan mode shift buka Senin-Minggu
            if ($placement->company?->isShiftMode()) {
                return true;
            }

            $schedule = $companySchedules->get($placement->company_id) ?? $defaultSchedule;
            if (! $schedule || ! $schedule->is_workday) {
                return false;
            }

            return true;
        })->values();
    }

    private function validatePlacementPeriod(InternshipPlacement $placement, Carbon $now): void
    {
        if ($placement->status !== PlacementStatus::Active) {
            throw ValidationException::withMessages([
                'attendance' => 'Penempatan PKL Anda saat ini tidak berstatus aktif.',
            ]);
        }

        if ($now->toDateString() < $placement->start_date->toDateString() || $now->toDateString() > $placement->end_date->toDateString()) {
            throw ValidationException::withMessages([
                'attendance' => 'Presensi tidak dapat dilakukan karena hari ini berada di luar jadwal periode PKL Anda.',
            ]);
        }
    }

    private function validateWorkdayAndHoliday(Company $company, Carbon $now): WorkSchedule
    {
        if ($holiday = $this->resolveHoliday($company, $now)) {
            throw ValidationException::withMessages([
                'attendance' => "Hari ini adalah hari libur ({$holiday->name}). Presensi tidak diperlukan.",
            ]);
        }

        return $this->validateRegularWorkday($company, $now);
    }

    private function validateRegularWorkday(Company $company, Carbon $now): WorkSchedule
    {
        $schedule = $this->resolveWorkSchedule($company, $now);
        if (! $schedule || ! $schedule->is_workday || ! $schedule->start_time || ! $schedule->end_time) {
            throw ValidationException::withMessages([
                'attendance' => 'Hari ini bukan hari kerja sesuai jadwal perusahaan.',
            ]);
        }

        return $schedule;
    }

    public function effectiveMaxGpsAccuracy(Company $company): int
    {
        if ($company->max_gps_accuracy_meters > 0) {
            return (int) $company->max_gps_accuracy_meters;
        }

        return (int) AppSetting::getValue('attendance_max_gps_accuracy', 150);
    }

    private function validateGpsLocation(Company $company, float $latitude, float $longitude, float $accuracy): float
    {
        $maxAccuracy = $this->effectiveMaxGpsAccuracy($company);

        if ($accuracy <= 0 || $accuracy > $maxAccuracy) {
            throw ValidationException::withMessages([
                'gps' => "Sinyal GPS belum akurat ({$accuracy}m, maksimal {$maxAccuracy}m). Pastikan lokasi/GPS aktif lalu coba lagi di tempat terbuka.",
            ]);
        }

        $distance = $this->haversineDistanceMeters(
            $latitude,
            $longitude,
            (float) $company->latitude,
            (float) $company->longitude
        );

        if ($distance > $company->radius_meters) {
            throw ValidationException::withMessages([
                'gps' => "Posisi Anda masih di luar area tempat PKL (jarak {$distance}m, batas {$company->radius_meters}m). Dekati lokasi lalu tekan Refresh GPS.",
            ]);
        }

        return $distance;
    }

    /**
     * @param  array<int, string>  $watermarkLines
     */
    private function storePhoto(UploadedFile|string $photo, string $directory, array $watermarkLines = []): string
    {
        if ($photo instanceof UploadedFile) {
            return $this->fileService->storeUploadedFile($photo, $directory, $watermarkLines, 640, 72)['path'];
        }

        try {
            return $this->fileService->storeBase64Image($photo, $directory, $watermarkLines, 640, 72);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['photo' => $e->getMessage()]);
        }
    }
}
