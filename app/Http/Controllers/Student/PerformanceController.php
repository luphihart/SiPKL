<?php

namespace App\Http\Controllers\Student;

use App\Enums\AssessmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\DailyJournal;
use App\Models\InternshipPeriod;
use App\Models\StudentMonitoring;
use App\Models\User;
use App\Services\AssessmentService;
use App\Services\AuditLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PerformanceController extends Controller
{
    public function __construct(
        private readonly AssessmentService $assessmentService
    ) {}
    public function index(Request $request): View
    {
        $student = $request->user();
        $placement = $student->activePlacement()->with(['company', 'period', 'schoolSupervisor', 'industrySupervisor'])->first();

        $attendanceSummary = [
            'present' => 0,
            'late' => 0,
            'excused' => 0,
            'sick' => 0,
            'official_duty' => 0,
            'shift_off' => 0,
            'absent' => 0,
        ];

        $journalSummary = [
            'approved' => 0,
            'submitted' => 0,
            'needs_revision' => 0,
            'draft' => 0,
        ];

        $finalAssessment = null;
        $structuredSheet = [];
        $monitorings = collect();

        if ($placement) {
            $attCounts = Attendance::query()
                ->where('placement_id', $placement->id)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            foreach ($attCounts as $statusKey => $count) {
                if (isset($attendanceSummary[$statusKey])) {
                    $attendanceSummary[$statusKey] = (int) $count;
                }
            }

            $journalCounts = DailyJournal::query()
                ->where('placement_id', $placement->id)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            foreach ($journalCounts as $statusKey => $count) {
                if (isset($journalSummary[$statusKey])) {
                    $journalSummary[$statusKey] = (int) $count;
                }
            }

            // Siswa HANYA melihat penilaian yang sudah final
            $finalAssessment = Assessment::with(['scores', 'objectiveNotes'])
                ->where('placement_id', $placement->id)
                ->where('status', AssessmentStatus::Finalized->value)
                ->first();

            if ($finalAssessment) {
                $structuredSheet = $this->assessmentService->buildStructuredSheet($finalAssessment, $placement);
            }

            $monitorings = StudentMonitoring::with('monitor')
                ->where('placement_id', $placement->id)
                ->latest('monitoring_date')
                ->get();
        }

        return view('student.performance.index', [
            'placement' => $placement,
            'attendanceSummary' => $attendanceSummary,
            'journalSummary' => $journalSummary,
            'finalAssessment' => $finalAssessment,
            'structuredSheet' => $structuredSheet,
            'monitorings' => $monitorings,
        ]);
    }

    public function assessmentPdf(Request $request): Response
    {
        $student = $request->user();
        $placement = $student->activePlacement()
            ->with(['student.studentProfile.major', 'student.studentProfile.schoolClass', 'company', 'period', 'schoolSupervisor.supervisorProfile', 'industrySupervisor'])
            ->firstOrFail();

        $assessment = Assessment::with(['scores', 'objectiveNotes'])
            ->where('placement_id', $placement->id)
            ->where('status', AssessmentStatus::Finalized->value)
            ->firstOrFail();

        $structuredSheet = $this->assessmentService->buildStructuredSheet($assessment, $placement);

        $rawNis = (string) ($student->studentProfile?->nis ?? $student->id);
        $safeNis = preg_replace('/[^A-Za-z0-9_-]/', '_', $rawNis) ?: (string) $student->id;

        $pdf = Pdf::loadView('supervisor.assessments.pdf', [
            'placement' => $placement,
            'assessment' => $assessment,
            'structuredSheet' => $structuredSheet,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("lembar-penilaian-pkl-{$safeNis}.pdf");
    }

    public function card(Request $request): View
    {
        $cardData = $this->buildCardData($request->user());

        return view('student.card.show', $cardData);
    }

    public function updateCardPhoto(Request $request): RedirectResponse
    {
        $student = $request->user();

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'photo.required' => 'Pilih foto siswa terlebih dahulu.',
            'photo.image' => 'Foto siswa harus berupa gambar (JPG, PNG, atau WebP).',
            'photo.mimes' => 'Foto siswa harus berupa gambar (JPG, PNG, atau WebP).',
            'photo.max' => 'Ukuran foto siswa maksimal 10 MB.',
        ]);

        $oldAvatar = $student->avatar_path;
        $newPath = $this->storeOptimizedAvatar($request->file('photo'));

        $student->update(['avatar_path' => $newPath]);

        if ($oldAvatar && $oldAvatar !== $newPath) {
            Storage::disk('public')->delete($oldAvatar);
        }

        AuditLogService::log('student.card_photo_updated', "{$student->name} memperbarui foto kartu peserta PKL.", $student);

        return redirect()->route('student.card')->with('success', 'Foto siswa berhasil diperbarui pada Kartu Peserta PKL.');
    }

    public function cardPdf(Request $request): Response
    {
        $cardData = $this->buildCardData($request->user());
        $cardData['photoDataUri'] = $this->buildCroppedPhotoDataUri($cardData['student']->avatar_path, 360, 440);

        // 2 halaman Portrait 2:3 -> 240pt x 360pt (84.6mm x 127mm)
        $pdf = Pdf::loadView('student.card.pdf', $cardData)
            ->setPaper([0, 0, 240, 360], 'portrait');

        return $pdf->stream("kartu-peserta-pkl-{$cardData['safeNis']}.pdf");
    }

    private function buildCroppedPhotoDataUri(?string $avatarPath, int $targetW, int $targetH): ?string
    {
        if (! $avatarPath) {
            return null;
        }

        $fullPath = storage_path('app/public/'.$avatarPath);
        if (! is_file($fullPath)) {
            return null;
        }

        $raw = @file_get_contents($fullPath);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring($raw);
            if ($src !== false) {
                $srcW = imagesx($src);
                $srcH = imagesy($src);
                if ($srcW > 0 && $srcH > 0) {
                    $srcRatio = $srcW / $srcH;
                    $dstRatio = $targetW / $targetH;

                    if ($srcRatio > $dstRatio) {
                        $cropH = $srcH;
                        $cropW = (int) round($srcH * $dstRatio);
                        $cropX = (int) round(($srcW - $cropW) / 2);
                        $cropY = 0;
                    } else {
                        $cropW = $srcW;
                        $cropH = (int) round($srcW / $dstRatio);
                        $cropX = 0;
                        // Slightly favor upper third so head/face isn't clipped on portrait shots
                        $cropY = (int) round(($srcH - $cropH) * 0.25);
                    }

                    $dst = imagecreatetruecolor($targetW, $targetH);
                    $white = imagecolorallocate($dst, 255, 255, 255);
                    imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $white);
                    imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $targetW, $targetH, $cropW, $cropH);
                    imagedestroy($src);

                    ob_start();
                    imagejpeg($dst, null, 90);
                    $jpeg = ob_get_clean();
                    imagedestroy($dst);

                    if (is_string($jpeg) && $jpeg !== '') {
                        return 'data:image/jpeg;base64,'.base64_encode($jpeg);
                    }
                } else {
                    imagedestroy($src);
                }
            }
        }

        $mime = mime_content_type($fullPath) ?: 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($raw);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCardData(User $student): array
    {
        $student->load(['studentProfile.major', 'studentProfile.schoolClass']);
        $placement = $student->activePlacement()
            ->with(['company', 'period', 'schoolSupervisor', 'industrySupervisor'])
            ->first();

        $activePeriod = $placement?->period ?? InternshipPeriod::where('is_active', true)->first();

        $startDate = $placement?->start_date ?? $activePeriod?->start_date;
        $endDate = $placement?->end_date ?? $activePeriod?->end_date;

        if ($startDate && $endDate) {
            $periodText = $startDate->locale('id')->translatedFormat('d F Y')
                .' s/d '
                .$endDate->locale('id')->translatedFormat('d F Y');
        } elseif ($activePeriod?->name) {
            $periodText = $activePeriod->name;
        } else {
            $periodText = 'Belum ditentukan';
        }

        $nis = (string) ($student->studentProfile?->nis ?? '-');
        $className = (string) ($student->studentProfile?->schoolClass?->name ?? '-');
        $majorName = (string) ($student->studentProfile?->major?->name ?? '-');
        $rawNis = (string) ($student->studentProfile?->nis ?? $student->id);
        $safeNis = preg_replace('/[^A-Za-z0-9_-]/', '_', $rawNis) ?: (string) $student->id;

        return [
            'student' => $student,
            'placement' => $placement,
            'nis' => $nis,
            'className' => $className,
            'majorName' => $majorName,
            'periodText' => $periodText,
            'safeNis' => $safeNis,
        ];
    }

    private function storeOptimizedAvatar(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        $rawBinary = $realPath ? @file_get_contents($realPath) : false;

        if (is_string($rawBinary) && function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring($rawBinary);
            if ($src !== false) {
                $mime = $file->getMimeType() ?: '';
                if ($mime === 'image/jpeg' && function_exists('exif_read_data') && $realPath) {
                    $exif = @exif_read_data($realPath);
                    $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
                    $src = match ($orientation) {
                        3 => @imagerotate($src, 180, 0) ?: $src,
                        6 => @imagerotate($src, -90, 0) ?: $src,
                        8 => @imagerotate($src, 90, 0) ?: $src,
                        default => $src,
                    };
                }

                $srcW = imagesx($src);
                $srcH = imagesy($src);
                $maxDim = 800;

                if ($srcW > 0 && $srcH > 0) {
                    if (max($srcW, $srcH) > $maxDim) {
                        $ratio = $maxDim / max($srcW, $srcH);
                        $dstW = max(1, (int) round($srcW * $ratio));
                        $dstH = max(1, (int) round($srcH * $ratio));
                    } else {
                        $dstW = $srcW;
                        $dstH = $srcH;
                    }

                    $dst = imagecreatetruecolor($dstW, $dstH);
                    $white = imagecolorallocate($dst, 255, 255, 255);
                    imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $white);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
                    imagedestroy($src);

                    ob_start();
                    imagejpeg($dst, null, 85);
                    $jpeg = ob_get_clean();
                    imagedestroy($dst);

                    if (is_string($jpeg) && strlen($jpeg) > 0) {
                        $path = 'avatars/'.now()->format('Ymd_His').'_'.Str::random(16).'.jpg';
                        Storage::disk('public')->put($path, $jpeg);

                        return $path;
                    }
                } else {
                    imagedestroy($src);
                }
            }
        }

        return $file->store('avatars', 'public');
    }
}
