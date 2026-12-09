<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyShift;
use App\Models\WorkSchedule;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $rawCompanyId = $request->query('company_id');
        $companyId = ($rawCompanyId !== null && $rawCompanyId !== '' && ctype_digit((string) $rawCompanyId))
            ? (int) $rawCompanyId
            : null;

        $selectedCompany = $companyId ? Company::with('shifts')->find($companyId) : null;
        if ($companyId !== null && ! $selectedCompany) {
            $companyId = null;
        }

        $existing = WorkSchedule::query()
            ->when($companyId === null, fn ($q) => $q->whereNull('company_id'), fn ($q) => $q->where('company_id', $companyId))
            ->get()
            ->keyBy('day_of_week');

        $days = collect(range(1, 7))->map(function (int $day) use ($existing, $companyId) {
            return $existing->get($day) ?? new WorkSchedule([
                'company_id' => $companyId,
                'day_of_week' => $day,
                'is_workday' => $day <= 5,
                'start_time' => $day <= 5 ? '08:00' : null,
                'end_time' => $day <= 5 ? '16:00' : null,
                'late_tolerance_minutes' => 15,
                'check_in_open_before_minutes' => 60,
                'check_in_close_after_minutes' => 180,
                'check_out_close_after_minutes' => 180,
            ]);
        });

        return view('admin.work-schedules.index', [
            'days' => $days,
            'companies' => Company::where('is_active', true)->orderBy('name')->get(),
            'selectedCompanyId' => $companyId,
            'selectedCompany' => $selectedCompany,
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $rawCompanyId = $request->input('company_id');
        $companyId = ($rawCompanyId !== null && $rawCompanyId !== '' && ctype_digit((string) $rawCompanyId))
            ? (int) $rawCompanyId
            : null;

        $request->validate([
            'company_id' => ['nullable', 'exists:companies,id'],
            'days' => ['required', 'array'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time' => ['nullable', 'date_format:H:i'],
            'days.*.late_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'days.*.check_in_open_before_minutes' => ['nullable', 'integer', 'min:0', 'max:360'],
            'days.*.check_in_close_after_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
            'days.*.check_out_close_after_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
        ]);

        foreach (range(1, 7) as $day) {
            $row = $request->input("days.{$day}", []);
            if (! empty($row['is_workday'])) {
                $start = $row['start_time'] ?: '08:00';
                $end = $row['end_time'] ?: '16:00';
                if ($end <= $start) {
                    $dayName = WorkSchedule::dayName($day);

                    return back()->withInput()->withErrors([
                        "days.{$day}.end_time" => "Jam pulang hari {$dayName} harus lebih akhir dari jam masuk.",
                    ]);
                }
            }
        }

        DB::transaction(function () use ($request, $companyId) {
            foreach (range(1, 7) as $day) {
                $row = $request->input("days.{$day}", []);
                $isWorkday = ! empty($row['is_workday']);

                $payload = [
                    'is_workday' => $isWorkday,
                    'start_time' => $isWorkday ? (($row['start_time'] ?: '08:00').':00') : null,
                    'end_time' => $isWorkday ? (($row['end_time'] ?: '16:00').':00') : null,
                    'late_tolerance_minutes' => (int) ($row['late_tolerance_minutes'] ?? 15),
                    'check_in_open_before_minutes' => (int) ($row['check_in_open_before_minutes'] ?? 60),
                    'check_in_close_after_minutes' => (int) ($row['check_in_close_after_minutes'] ?? 180),
                    'check_out_close_after_minutes' => (int) ($row['check_out_close_after_minutes'] ?? 180),
                ];

                $existing = WorkSchedule::query()
                    ->when($companyId === null, fn ($q) => $q->whereNull('company_id'), fn ($q) => $q->where('company_id', $companyId))
                    ->where('day_of_week', $day)
                    ->first();

                if ($existing) {
                    $existing->update($payload);
                } else {
                    WorkSchedule::create($payload + [
                        'company_id' => $companyId,
                        'day_of_week' => $day,
                    ]);
                }
            }
        });

        $targetLabel = $companyId ? Company::find($companyId)?->name : 'Default Global';
        AuditLogService::log('work_schedule.updated', "Admin memperbarui jadwal kerja ({$targetLabel})");

        return redirect()->route('admin.work-schedules.index', ['company_id' => $companyId])
            ->with('success', "Jadwal kerja ({$targetLabel}) berhasil disimpan.");
    }

    public function updateCompanyMode(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'work_schedule_mode' => ['required', 'in:regular,shift'],
            'ignore_national_holidays' => ['nullable', 'boolean'],
            'max_weekly_off_days' => ['required', 'integer', 'min:0', 'max:7'],
        ]);

        $company->update([
            'work_schedule_mode' => $data['work_schedule_mode'],
            'ignore_national_holidays' => $request->boolean('ignore_national_holidays'),
            'max_weekly_off_days' => (int) $data['max_weekly_off_days'],
        ]);

        // Jika beralih ke mode shift dan belum punya shift sama sekali, buatkan 2 shift awal (Pagi & Siang)
        if ($company->isShiftMode() && $company->shifts()->count() === 0) {
            $this->seedPresetShifts($company, '2shift');
        }

        $modeLabel = $company->isShiftMode() ? 'Sistem Shift & Libur Bergilir' : 'Jam Tetap (Reguler)';
        AuditLogService::log('company_schedule_mode.updated', "Admin mengubah mode jadwal {$company->name} menjadi {$modeLabel}", $company);

        return redirect()->route('admin.work-schedules.index', ['company_id' => $company->id])
            ->with('success', "Mode jadwal {$company->name} berhasil disimpan ({$modeLabel}).");
    }

    public function storeShift(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'check_in_open_before_minutes' => ['required', 'integer', 'min:0', 'max:360'],
            'check_in_close_after_minutes' => ['required', 'integer', 'min:0', 'max:480'],
            'check_out_close_after_minutes' => ['required', 'integer', 'min:0', 'max:480'],
        ]);

        $isOvernight = $data['end_time'] <= $data['start_time'];
        $nextOrder = ((int) $company->shifts()->max('sort_order')) + 1;

        $shift = $company->shifts()->create([
            'name' => trim($data['name']),
            'start_time' => $data['start_time'].':00',
            'end_time' => $data['end_time'].':00',
            'is_overnight' => $isOvernight,
            'late_tolerance_minutes' => (int) $data['late_tolerance_minutes'],
            'check_in_open_before_minutes' => (int) $data['check_in_open_before_minutes'],
            'check_in_close_after_minutes' => (int) $data['check_in_close_after_minutes'],
            'check_out_close_after_minutes' => (int) $data['check_out_close_after_minutes'],
            'sort_order' => $nextOrder,
            'is_active' => true,
        ]);

        AuditLogService::log('company_shift.created', "Admin menambah {$shift->name} ({$shift->timeRangeLabel()}) untuk {$company->name}", $shift);

        return redirect()->route('admin.work-schedules.index', ['company_id' => $company->id])
            ->with('success', "Shift \"{$shift->name}\" berhasil ditambahkan.");
    }

    public function updateShift(Request $request, CompanyShift $shift): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'check_in_open_before_minutes' => ['required', 'integer', 'min:0', 'max:360'],
            'check_in_close_after_minutes' => ['required', 'integer', 'min:0', 'max:480'],
            'check_out_close_after_minutes' => ['required', 'integer', 'min:0', 'max:480'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isOvernight = $data['end_time'] <= $data['start_time'];

        $shift->update([
            'name' => trim($data['name']),
            'start_time' => $data['start_time'].':00',
            'end_time' => $data['end_time'].':00',
            'is_overnight' => $isOvernight,
            'late_tolerance_minutes' => (int) $data['late_tolerance_minutes'],
            'check_in_open_before_minutes' => (int) $data['check_in_open_before_minutes'],
            'check_in_close_after_minutes' => (int) $data['check_in_close_after_minutes'],
            'check_out_close_after_minutes' => (int) $data['check_out_close_after_minutes'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogService::log('company_shift.updated', "Admin memperbarui shift #{$shift->id} ({$shift->name})", $shift);

        return redirect()->route('admin.work-schedules.index', ['company_id' => $shift->company_id])
            ->with('success', "Shift \"{$shift->name}\" berhasil diperbarui.");
    }

    public function destroyShift(CompanyShift $shift): RedirectResponse
    {
        $companyId = $shift->company_id;
        $name = $shift->name;
        $shift->delete();

        AuditLogService::log('company_shift.deleted', "Admin menghapus shift {$name}");

        return redirect()->route('admin.work-schedules.index', ['company_id' => $companyId])
            ->with('success', "Shift \"{$name}\" dihapus.");
    }

    private function seedPresetShifts(Company $company, string $preset): void
    {
        $presets = $preset === '3shift'
            ? [
                ['name' => 'Shift Pagi', 'start_time' => '07:00:00', 'end_time' => '15:00:00', 'is_overnight' => false, 'sort_order' => 1],
                ['name' => 'Shift Siang', 'start_time' => '15:00:00', 'end_time' => '23:00:00', 'is_overnight' => false, 'sort_order' => 2],
                ['name' => 'Shift Malam', 'start_time' => '23:00:00', 'end_time' => '07:00:00', 'is_overnight' => true, 'sort_order' => 3],
            ]
            : [
                ['name' => 'Shift Pagi', 'start_time' => '07:00:00', 'end_time' => '15:00:00', 'is_overnight' => false, 'sort_order' => 1],
                ['name' => 'Shift Siang', 'start_time' => '14:00:00', 'end_time' => '22:00:00', 'is_overnight' => false, 'sort_order' => 2],
            ];

        foreach ($presets as $item) {
            CompanyShift::firstOrCreate(
                ['company_id' => $company->id, 'name' => $item['name']],
                $item + [
                    'late_tolerance_minutes' => 15,
                    'check_in_open_before_minutes' => 60,
                    'check_in_close_after_minutes' => 180,
                    'check_out_close_after_minutes' => 180,
                    'is_active' => true,
                ]
            );
        }
    }
}
