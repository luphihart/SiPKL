<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\InternshipPeriod;
use App\Models\InternshipPlacement;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InternshipPlacementController extends Controller
{
    public function index(Request $request): View
    {
        $periodId = $request->query('period_id');
        $companyId = $request->query('company_id');

        $placements = InternshipPlacement::query()
            ->with(['period', 'student.studentProfile.schoolClass', 'company', 'schoolSupervisor', 'industrySupervisor'])
            ->when($periodId, fn ($q) => $q->where('internship_period_id', $periodId))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $periods = InternshipPeriod::orderByDesc('start_date')->get();

        $placedByPeriod = InternshipPlacement::query()
            ->get(['internship_period_id', 'student_id'])
            ->groupBy('internship_period_id')
            ->map(fn ($items) => $items->pluck('student_id')->map(fn ($id) => (int) $id)->values()->all())
            ->all();

        $students = User::with('studentProfile.schoolClass')
            ->where('role', UserRole::Student->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.placements.index', [
            'placements' => $placements,
            'periods' => $periods,
            'placedByPeriod' => $placedByPeriod,
            'students' => $students,
            'classes' => SchoolClass::with('major')->where('is_active', true)->orderBy('name')->get(),
            'companies' => Company::where('is_active', true)->orderBy('name')->get(),
            'schoolSupervisors' => User::where('role', UserRole::SchoolSupervisor->value)->where('is_active', true)->orderBy('name')->get(),
            'industrySupervisors' => User::with('supervisorProfile.company')->where('role', UserRole::IndustrySupervisor->value)->where('is_active', true)->orderBy('name')->get(),
            'statuses' => PlacementStatus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Dukung plotting massal (student_ids[]) maupun satuan (student_id)
        if ($request->filled('student_id') && ! $request->filled('student_ids')) {
            $request->merge(['student_ids' => [(int) $request->input('student_id')]]);
        }

        $data = $request->validate([
            'internship_period_id' => ['required', 'exists:internship_periods,id'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'company_id' => ['required', 'exists:companies,id'],
            'school_supervisor_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', UserRole::SchoolSupervisor->value)),
            ],
            'industry_supervisor_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', UserRole::IndustrySupervisor->value)),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'leave_approver_role' => ['required', 'in:school_supervisor,industry_supervisor,both'],
            'status' => ['required', Rule::in(array_column(PlacementStatus::cases(), 'value'))],
            'notes' => ['nullable', 'string'],
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa untuk ditempatkan.',
            'student_ids.min' => 'Pilih minimal satu siswa untuk ditempatkan.',
            'school_supervisor_id.exists' => 'Guru pembimbing yang dipilih tidak valid.',
            'industry_supervisor_id.exists' => 'Pembimbing industri yang dipilih tidak valid.',
        ]);

        $requestedIds = collect($data['student_ids'])->map(fn ($id) => (int) $id)->unique()->values();

        // Filter hanya siswa valid (role student)
        $validStudentIds = User::whereIn('id', $requestedIds)
            ->where('role', UserRole::Student->value)
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        if ($validStudentIds->isEmpty()) {
            return back()->with('error', 'Tidak ada pengguna dengan peran siswa yang valid pada pilihan Anda.');
        }

        $company = Company::findOrFail($data['company_id']);
        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($validStudentIds, $data, &$createdCount, &$skippedCount) {
            $alreadyPlacedIds = InternshipPlacement::query()
                ->where('internship_period_id', $data['internship_period_id'])
                ->whereIn('student_id', $validStudentIds)
                ->lockForUpdate()
                ->pluck('student_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $toInsertIds = $validStudentIds->reject(fn ($id) => in_array($id, $alreadyPlacedIds, true))->values();
            $skippedCount = count($alreadyPlacedIds);
            $createdCount = $toInsertIds->count();

            foreach ($toInsertIds as $studentId) {
                InternshipPlacement::create([
                    'internship_period_id' => $data['internship_period_id'],
                    'student_id' => $studentId,
                    'company_id' => $data['company_id'],
                    'school_supervisor_id' => ! empty($data['school_supervisor_id']) ? $data['school_supervisor_id'] : null,
                    'industry_supervisor_id' => ! empty($data['industry_supervisor_id']) ? $data['industry_supervisor_id'] : null,
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'leave_approver_role' => $data['leave_approver_role'],
                    'status' => $data['status'],
                    'notes' => $data['notes'] ?? null,
                ]);
            }
        });

        if ($createdCount === 0) {
            return back()->with('error', 'Semua siswa yang dipilih sudah memiliki penempatan pada periode PKL ini.');
        }

        AuditLogService::log(
            'placement.bulk_created',
            "Admin melakukan plotting {$createdCount} siswa di {$company->name}",
            null,
            null,
            ['company_id' => $company->id, 'student_count' => $createdCount, 'skipped_count' => $skippedCount]
        );

        $message = "Berhasil menempatkan {$createdCount} siswa di {$company->name}.";
        if ($skippedCount > 0) {
            $message .= " ({$skippedCount} siswa dilewati karena sudah ditempatkan pada periode ini.)";
        }

        return back()->with('success', $message);
    }

    public function update(Request $request, InternshipPlacement $placement): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'school_supervisor_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', UserRole::SchoolSupervisor->value)),
            ],
            'industry_supervisor_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', UserRole::IndustrySupervisor->value)),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'leave_approver_role' => ['required', 'in:school_supervisor,industry_supervisor,both'],
            'status' => ['required', Rule::in(array_column(PlacementStatus::cases(), 'value'))],
            'notes' => ['nullable', 'string'],
        ], [
            'school_supervisor_id.exists' => 'Guru pembimbing yang dipilih tidak valid.',
            'industry_supervisor_id.exists' => 'Pembimbing industri yang dipilih tidak valid.',
        ]);

        $placement->update($data);
        AuditLogService::log('placement.updated', "Admin memperbarui penempatan {$placement->student->name}", $placement);

        return back()->with('success', 'Penempatan siswa berhasil diperbarui.');
    }

    public function destroy(InternshipPlacement $placement): RedirectResponse
    {
        $studentName = $placement->student->name;
        $placement->delete();
        AuditLogService::log('placement.deleted', "Admin menghapus penempatan {$studentName}");

        return back()->with('success', 'Penempatan siswa berhasil dihapus.');
    }
}
