<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Holiday;
use App\Services\AuditLogService;
use App\Services\NationalHolidaySyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function __construct(
        private readonly NationalHolidaySyncService $syncService
    ) {}

    public function index(Request $request): View
    {
        $selectedYear = $request->query('year') ? (int) $request->query('year') : null;
        $currentYear = (int) now()->year;
        $yearOptions = range($currentYear - 1, $currentYear + 2);

        $holidays = Holiday::query()
            ->with('company')
            ->when($selectedYear, fn ($q) => $q->whereYear('date', $selectedYear))
            ->orderBy('date')
            ->paginate(25)
            ->withQueryString();

        return view('admin.holidays.index', [
            'holidays' => $holidays,
            'companies' => Company::where('is_active', true)->orderBy('name')->get(),
            'selectedYear' => $selectedYear,
            'currentYear' => $currentYear,
            'yearOptions' => $yearOptions,
        ]);
    }

    public function sync(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'include_collective_leave' => ['nullable', 'boolean'],
        ]);

        $year = (int) $data['year'];
        $includeCollective = $request->boolean('include_collective_leave');

        $result = $this->syncService->sync($year, $includeCollective);

        if (! $result['success']) {
            return redirect()->route('admin.holidays.index', ['year' => $year])
                ->with('error', $result['message']);
        }

        AuditLogService::log(
            'holiday.synced',
            "Admin menyinkronkan hari libur nasional tahun {$year} ({$result['created']} baru, {$result['updated']} diperbarui) dari {$result['source']}",
            null,
            null,
            ['year' => $year, 'include_collective_leave' => $includeCollective, 'total' => $result['total']]
        );

        return redirect()->route('admin.holidays.index', ['year' => $year])
            ->with('success', $result['message']);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:150'],
            'scope' => ['required', 'in:national,school,company'],
            'company_id' => ['required_if:scope,company', 'nullable', 'exists:companies,id'],
        ]);

        $holiday = Holiday::create([
            'date' => $data['date'],
            'name' => $data['name'],
            'scope' => $data['scope'],
            'company_id' => $data['scope'] === 'company' ? $data['company_id'] : null,
        ]);

        AuditLogService::log('holiday.created', "Admin menambahkan hari libur {$holiday->name} ({$holiday->date->format('d/m/Y')})", $holiday);

        return back()->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function update(Request $request, Holiday $holiday): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:150'],
            'scope' => ['required', 'in:national,school,company'],
            'company_id' => ['required_if:scope,company', 'nullable', 'exists:companies,id'],
        ]);

        $holiday->update([
            'date' => $data['date'],
            'name' => $data['name'],
            'scope' => $data['scope'],
            'company_id' => $data['scope'] === 'company' ? $data['company_id'] : null,
        ]);

        AuditLogService::log('holiday.updated', "Admin memperbarui hari libur {$holiday->name}", $holiday);

        return back()->with('success', 'Hari libur berhasil diperbarui.');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $name = $holiday->name;
        $holiday->delete();
        AuditLogService::log('holiday.deleted', "Admin menghapus hari libur {$name}");

        return back()->with('success', 'Hari libur berhasil dihapus.');
    }
}
