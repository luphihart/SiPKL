<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\DailyJournal;
use App\Models\InternshipPlacement;
use App\Services\ReportExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportExportService $exportService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $placementIds = $user->supervisedPlacementIds();

        $placements = InternshipPlacement::with(['student.studentProfile.schoolClass', 'company', 'period'])
            ->whereIn('id', $placementIds)
            ->orderByDesc('id')
            ->get();

        $companies = $user->isAdmin()
            ? Company::where('is_active', true)->orderBy('name')->get()
            : Company::whereIn('id', $placements->pluck('company_id')->unique())->orderBy('name')->get();

        return view('shared.reports.index', compact('placements', 'companies'));
    }

    /**
     * Laporan presensi Harian / Mingguan / Bulanan dalam format PDF atau CSV.
     */
    public function attendanceExport(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        $placementIds = $user->supervisedPlacementIds();

        $data = $request->validate([
            'period_type' => ['required', 'in:daily,weekly,monthly'],
            'date' => ['required', 'date'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'format' => ['required', 'in:pdf,csv'],
        ]);

        $anchor = Carbon::parse($data['date']);
        [$startDate, $endDate, $periodTitle] = match ($data['period_type']) {
            'daily' => [$anchor->copy()->startOfDay(), $anchor->copy()->endOfDay(), 'Harian ('.$anchor->translatedFormat('d M Y').')'],
            'weekly' => [$anchor->copy()->startOfWeek(), $anchor->copy()->endOfWeek(), 'Mingguan ('.$anchor->copy()->startOfWeek()->format('d/m/Y').' - '.$anchor->copy()->endOfWeek()->format('d/m/Y').')'],
            'monthly' => [$anchor->copy()->startOfMonth(), $anchor->copy()->endOfMonth(), 'Bulanan ('.$anchor->translatedFormat('F Y').')'],
        };

        $attendances = Attendance::query()
            ->with(['student.studentProfile.schoolClass', 'placement.company'])
            ->whereIn('placement_id', $placementIds)
            ->whereDate('attendance_date', '>=', $startDate->toDateString())
            ->whereDate('attendance_date', '<=', $endDate->toDateString())
            ->when($data['company_id'] ?? null, fn ($q, $cid) => $q->whereHas('placement', fn ($p) => $p->where('company_id', $cid)))
            ->orderBy('attendance_date')
            ->orderBy('student_id')
            ->get();

        $filenameBase = 'laporan-presensi-'.$data['period_type'].'-'.$anchor->format('Ymd');

        if ($data['format'] === 'csv') {
            $headers = ['Tanggal', 'NIS', 'Nama Siswa', 'Kelas', 'Perusahaan', 'Shift', 'Status', 'Jam Masuk', 'Jam Pulang', 'Terlambat (mnt)', 'Manual/Koreksi'];
            $rows = $attendances->map(fn (Attendance $a) => [
                $a->attendance_date->format('Y-m-d'),
                $a->student->studentProfile?->nis ?? '-',
                $a->student->name,
                $a->student->studentProfile?->schoolClass?->name ?? '-',
                $a->placement?->company?->name ?? '-',
                $a->shift_name_snapshot ?? 'Reguler',
                $a->status->label(),
                $a->check_in_at?->format('H:i') ?? '-',
                $a->check_out_at?->format('H:i') ?? '-',
                $a->late_minutes,
                $a->is_manual ? 'Ya' : 'Tidak',
            ]);

            return $this->exportService->streamCsv($filenameBase.'.csv', $headers, $rows);
        }

        $pdf = Pdf::loadView('shared.reports.attendance-pdf', [
            'attendances' => $attendances,
            'periodTitle' => $periodTitle,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($filenameBase.'.pdf');
    }

    /**
     * Laporan Jurnal Detail per Siswa lengkap dengan blok tanda tangan (PDF) atau CSV.
     */
    public function studentJournalReport(Request $request, InternshipPlacement $placement): Response|StreamedResponse
    {
        Gate::authorize('view', $placement);

        $placement->load([
            'student.studentProfile.major',
            'student.studentProfile.schoolClass',
            'company',
            'period',
            'schoolSupervisor',
            'industrySupervisor',
        ]);

        $journals = DailyJournal::query()
            ->with('reviewer')
            ->where('placement_id', $placement->id)
            ->orderBy('journal_date')
            ->get();

        $rawNis = (string) ($placement->student->studentProfile?->nis ?? $placement->student_id);
        $safeNis = preg_replace('/[^A-Za-z0-9_-]/', '_', $rawNis) ?: (string) $placement->student_id;

        if ($request->query('format') === 'csv') {
            $headers = ['Tanggal', 'Judul', 'Uraian Kegiatan', 'Kompetensi', 'Status', 'Reviewer', 'Catatan Review'];
            $rows = $journals->map(fn (DailyJournal $j) => [
                $j->journal_date->format('Y-m-d'),
                $j->title,
                $j->activity_description,
                $j->competencies_learned ?? '-',
                $j->status->label(),
                $j->reviewer?->name ?? '-',
                $j->review_notes ?? '-',
            ]);

            return $this->exportService->streamCsv("jurnal-siswa-{$safeNis}.csv", $headers, $rows);
        }

        $pdf = Pdf::loadView('shared.reports.student-journal-pdf', [
            'placement' => $placement,
            'journals' => $journals,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("laporan-jurnal-{$safeNis}.pdf");
    }
}
