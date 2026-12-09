<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InternshipPeriod;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InternshipPeriodController extends Controller
{
    public function index(): View
    {
        return view('admin.periods.index', [
            'periods' => InternshipPeriod::withCount('placements')->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'academic_year' => ['required', 'string', 'max:20'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->boolean('is_active');

        $period = DB::transaction(function () use ($data, $isActive) {
            if ($isActive) {
                InternshipPeriod::query()->update(['is_active' => false]);
            }

            return InternshipPeriod::create([
                'name' => $data['name'],
                'academic_year' => $data['academic_year'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_active' => $isActive,
            ]);
        });

        AuditLogService::log('period.created', "Admin menambahkan periode PKL {$period->name}", $period);

        return back()->with('success', "Periode {$period->name} berhasil ditambahkan.");
    }

    public function update(Request $request, InternshipPeriod $period): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'academic_year' => ['required', 'string', 'max:20'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($period, $data, $isActive) {
            if ($isActive) {
                InternshipPeriod::where('id', '!=', $period->id)->update(['is_active' => false]);
            }

            $period->update([
                'name' => $data['name'],
                'academic_year' => $data['academic_year'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_active' => $isActive,
            ]);
        });

        AuditLogService::log('period.updated', "Admin memperbarui periode PKL {$period->name}", $period);

        return back()->with('success', "Periode {$period->name} berhasil diperbarui.");
    }

    public function activate(InternshipPeriod $period): RedirectResponse
    {
        DB::transaction(function () use ($period) {
            InternshipPeriod::query()->update(['is_active' => false]);
            $period->update(['is_active' => true]);
        });

        AuditLogService::log('period.activated', "Admin mengaktifkan periode PKL {$period->name}", $period);

        return back()->with('success', "Periode {$period->name} kini aktif.");
    }

    public function destroy(InternshipPeriod $period): RedirectResponse
    {
        $name = $period->name;
        $period->delete();
        AuditLogService::log('period.deleted', "Admin menghapus periode PKL {$name}");

        return back()->with('success', 'Periode PKL berhasil dihapus.');
    }
}
