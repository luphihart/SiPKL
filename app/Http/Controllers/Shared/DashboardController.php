<?php

namespace App\Http\Controllers\Shared;

use App\Enums\AssessmentStatus;
use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Enums\LeaveStatus;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\DailyJournal;
use App\Models\InternshipPlacement;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $announcements = Announcement::query()
            ->with([
                'author',
                'reads' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->visibleTo($user)
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->limit(4)
            ->get();

        if ($user->isAdmin()) {
            $today = now();
            $unrecordedCount = $this->attendanceService->getUnrecordedPlacements($today)->count();

            $stats = [
                'students' => User::where('role', UserRole::Student->value)->where('is_active', true)->count(),
                'companies' => Company::where('is_active', true)->count(),
                'active_placements' => InternshipPlacement::where('status', PlacementStatus::Active->value)->count(),
                'today_attendances' => Attendance::whereDate('attendance_date', $today->toDateString())->count(),
                'unrecorded_today' => $unrecordedCount,
                'pending_leaves' => LeaveRequest::where('status', LeaveStatus::Pending->value)->count(),
                'submitted_journals' => DailyJournal::where('status', JournalStatus::Submitted->value)->count(),
                'ready_to_finalize' => Assessment::where('status', '!=', AssessmentStatus::Finalized->value)
                    ->whereNotNull('school_score_total')
                    ->whereNotNull('industry_score_total')
                    ->count(),
            ];

            $recentAttendances = Attendance::with(['student', 'placement.company'])
                ->latest('attendance_date')
                ->latest('id')
                ->limit(6)
                ->get();

            $mapData = $this->buildAttendanceMapData($user, $request);

            return view('dashboard', compact('user', 'stats', 'announcements', 'recentAttendances', 'mapData'));
        }

        if ($user->isStudent()) {
            $placement = $user->activePlacement()->with(['company', 'period', 'schoolSupervisor', 'industrySupervisor'])->first();

            $stats = [
                'present_days' => $placement ? Attendance::where('placement_id', $placement->id)->whereIn('status', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])->count() : 0,
                'late_days' => $placement ? Attendance::where('placement_id', $placement->id)->where('status', AttendanceStatus::Late->value)->count() : 0,
                'approved_journals' => $placement ? DailyJournal::where('placement_id', $placement->id)->where('status', JournalStatus::Approved->value)->count() : 0,
                'pending_journals' => $placement ? DailyJournal::where('placement_id', $placement->id)->whereIn('status', [JournalStatus::Draft->value, JournalStatus::Submitted->value, JournalStatus::NeedsRevision->value])->count() : 0,
                'pending_leaves' => $placement ? LeaveRequest::where('placement_id', $placement->id)->where('status', LeaveStatus::Pending->value)->count() : 0,
                'final_score' => $placement ? Assessment::where('placement_id', $placement->id)->where('status', AssessmentStatus::Finalized->value)->value('final_score') : null,
            ];

            $recentJournals = $placement
                ? DailyJournal::where('placement_id', $placement->id)->latest('journal_date')->limit(5)->get()
                : collect();

            return view('dashboard', compact('user', 'placement', 'stats', 'announcements', 'recentJournals'));
        }

        // Guru Pembimbing / Pembimbing Industri
        $placementIds = $user->supervisedPlacementIds();

        $stats = [
            'students' => empty($placementIds) ? 0 : InternshipPlacement::whereIn('id', $placementIds)->where('status', PlacementStatus::Active->value)->count(),
            'today_present' => Attendance::whereIn('placement_id', $placementIds)->whereDate('attendance_date', today())->count(),
            'journals_to_review' => DailyJournal::whereIn('placement_id', $placementIds)->where('status', JournalStatus::Submitted->value)->count(),
            'pending_leaves' => LeaveRequest::whereIn('placement_id', $placementIds)->where('status', LeaveStatus::Pending->value)->count(),
        ];

        $pendingJournals = DailyJournal::with(['student', 'placement.company'])
            ->whereIn('placement_id', $placementIds)
            ->where('status', JournalStatus::Submitted->value)
            ->latest('submitted_at')
            ->limit(5)
            ->get();

        $pendingLeaves = LeaveRequest::with(['student', 'placement.company'])
            ->whereIn('placement_id', $placementIds)
            ->where('status', LeaveStatus::Pending->value)
            ->latest()
            ->limit(5)
            ->get();

        $mapData = $this->buildAttendanceMapData($user, $request);

        return view('dashboard', compact('user', 'stats', 'announcements', 'pendingJournals', 'pendingLeaves', 'mapData'));
    }

    /**
     * Siapkan data peta & koordinat lokasi presensi siswa sesuai peran:
     * - Admin: semua siswa
     * - Guru Pembimbing: hanya siswa yang diampu
     * - Pembimbing Industri: hanya siswa yang ditempatkan di industri tersebut
     */
    private function buildAttendanceMapData(User $user, Request $request): array
    {
        $rawDate = $request->query('map_date');
        $selectedDate = (is_string($rawDate) && Carbon::hasFormat($rawDate, 'Y-m-d')) ? $rawDate : null;
        $baseQuery = Attendance::query()
            ->with(['student.studentProfile.schoolClass', 'placement.company'])
            ->whereNotNull('check_in_lat')
            ->whereNotNull('check_in_lng');

        if (! $user->isAdmin()) {
            $placementIds = $user->supervisedPlacementIds();
            $baseQuery->whereIn('placement_id', empty($placementIds) ? [-1] : $placementIds);
        }

        $isFallbackLatest = false;

        if ($selectedDate) {
            $attendances = (clone $baseQuery)
                ->whereDate('attendance_date', $selectedDate)
                ->latest('check_in_at')
                ->limit(100)
                ->get();
        } else {
            // Default: presensi hari ini; jika hari ini belum ada, tampilkan presensi GPS terbaru
            $todayItems = (clone $baseQuery)
                ->whereDate('attendance_date', today()->toDateString())
                ->latest('check_in_at')
                ->limit(100)
                ->get();

            if ($todayItems->isNotEmpty()) {
                $attendances = $todayItems;
            } else {
                $isFallbackLatest = true;
                $attendances = (clone $baseQuery)
                    ->latest('attendance_date')
                    ->latest('check_in_at')
                    ->limit(50)
                    ->get();
            }
        }

        $points = $attendances->map(function (Attendance $att) {
            $company = $att->placement?->company;

            return [
                'id' => $att->id,
                'student_name' => $att->student->name,
                'student_class' => $att->student->studentProfile?->schoolClass?->name ?? '-',
                'company_name' => $company?->name ?? '-',
                'date_label' => $att->attendance_date->translatedFormat('d M Y'),
                'status_value' => $att->status->value,
                'status_label' => $att->status->label(),
                'status_badge' => $att->status->badgeClass(),
                'check_in_time' => $att->check_in_at?->format('H:i') ?? '--:--',
                'check_out_time' => $att->check_out_at?->format('H:i') ?? '--:--',
                'lat' => (float) $att->check_in_lat,
                'lng' => (float) $att->check_in_lng,
                'accuracy' => $att->check_in_accuracy !== null ? round((float) $att->check_in_accuracy) : null,
                'distance_m' => $att->check_in_distance_m !== null ? round((float) $att->check_in_distance_m, 1) : null,
                'photo_in_url' => $att->check_in_photo_path ? route('files.attendance', [$att, 'check_in']) : null,
            ];
        })->values();

        // Daftar perusahaan unik yang relevan untuk menampilkan lingkaran radius geofence
        $companies = $attendances
            ->map(fn (Attendance $a) => $a->placement?->company)
            ->filter()
            ->unique('id')
            ->map(fn (Company $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'lat' => (float) $c->latitude,
                'lng' => (float) $c->longitude,
                'radius' => (int) $c->radius_meters,
            ])
            ->values();

        $scopeLabel = match (true) {
            $user->isAdmin() => 'Semua Siswa PKL',
            $user->isSchoolSupervisor() => 'Siswa yang Diampu',
            default => 'Siswa di Industri Anda',
        };

        return [
            'points' => $points,
            'companies' => $companies,
            'selected_date' => $selectedDate,
            'is_fallback_latest' => $isFallbackLatest,
            'scope_label' => $scopeLabel,
        ];
    }
}
