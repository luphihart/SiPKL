<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\InternshipPlacement;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AttendanceMonitorController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $placementIds = $user->supervisedPlacementIds();

        $rawDate = (string) $request->query('date', '');
        try {
            $date = $rawDate !== '' ? Carbon::parse($rawDate) : now();
        } catch (Throwable) {
            $date = now();
        }

        $companyId = $request->query('company_id') && ctype_digit((string) $request->query('company_id'))
            ? (int) $request->query('company_id')
            : null;
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = Attendance::query()
            ->whereIn('placement_id', $placementIds)
            ->whereDate('attendance_date', $date->toDateString())
            ->when($companyId, fn ($q) => $q->whereHas('placement', fn ($p) => $p->where('company_id', $companyId)));

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $attendances = (clone $baseQuery)
            ->with(['student.studentProfile.schoolClass', 'placement.company'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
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

        $allowedPlacementMap = array_flip($placementIds);
        $unrecorded = $this->attendanceService->getUnrecordedPlacements($date, $companyId)
            ->filter(fn ($pl) => isset($allowedPlacementMap[$pl->id]))
            ->values();

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $unrecorded = $unrecorded->filter(fn ($pl) => str_contains(mb_strtolower($pl->student->name), $needle)
                || str_contains(mb_strtolower((string) ($pl->student->studentProfile?->nis ?? '')), $needle)
                || str_contains(mb_strtolower($pl->company->name), $needle))->values();
        }

        $companyIds = InternshipPlacement::whereIn('id', $placementIds)
            ->distinct()
            ->pluck('company_id');

        $companies = Company::whereIn('id', $companyIds)->orderBy('name')->get(['id', 'name']);

        return view('supervisor.attendances.index', [
            'attendances' => $attendances,
            'unrecorded' => $unrecorded,
            'date' => $date,
            'companies' => $companies,
            'statuses' => AttendanceStatus::cases(),
            'summary' => [
                'present_or_late' => (int) ($statusCounts['present'] ?? 0) + (int) ($statusCounts['late'] ?? 0),
                'leave_or_off' => (int) ($statusCounts['excused'] ?? 0) + (int) ($statusCounts['sick'] ?? 0) + (int) ($statusCounts['official_duty'] ?? 0) + (int) ($statusCounts['shift_off'] ?? 0),
                'unrecorded' => $unrecorded->count(),
            ],
        ]);
    }
}
