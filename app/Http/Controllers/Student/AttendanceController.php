<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {}

    public function index(Request $request): View
    {
        $student = $request->user();
        $placement = $student->activePlacement()->with(['company', 'period'])->first();
        $context = $placement ? $this->attendanceService->getTodayContext($placement) : null;

        $history = $placement
            ? Attendance::where('placement_id', $placement->id)
                ->latest('attendance_date')
                ->paginate(15)
            : collect();

        return view('student.attendance.index', [
            'placement' => $placement,
            'context' => $context,
            'history' => $history,
            'maxGpsAccuracy' => $placement ? $this->attendanceService->effectiveMaxGpsAccuracy($placement->company) : 150,
            'faceDetectionEnabled' => AppSetting::getValue('attendance_face_detection_enabled', '1') === '1',
            'faceLivenessMode' => (string) AppSetting::getValue('attendance_face_liveness_mode', 'none'),
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $student = $request->user();
        $placement = $student->activePlacement()->with('company')->first();

        if (! $placement) {
            return back()->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        $validated = $this->validateAttendancePayload($request, true);

        $this->attendanceService->checkIn(
            $student,
            $placement,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (float) $validated['accuracy'],
            $validated['photo_data'],
            null,
            ! empty($validated['company_shift_id']) ? (int) $validated['company_shift_id'] : null
        );

        return redirect()->route('student.attendance.index')->with('success', 'Presensi masuk berhasil dicatat menggunakan waktu server.');
    }

    public function markShiftOff(Request $request): RedirectResponse
    {
        $student = $request->user();
        $placement = $student->activePlacement()->with('company')->first();

        if (! $placement) {
            return back()->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        $this->attendanceService->markShiftOff($student, $placement, $data['notes'] ?? null);

        return redirect()->route('student.attendance.index')
            ->with('success', 'Hari ini berhasil ditandai sebagai Libur Shift (Off).');
    }

    public function cancelShiftOff(Request $request): RedirectResponse
    {
        $student = $request->user();
        $placement = $student->activePlacement()->with('company')->first();

        if (! $placement) {
            return back()->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        $this->attendanceService->cancelShiftOff($student, $placement);

        return redirect()->route('student.attendance.index')
            ->with('success', 'Status Libur Shift hari ini dibatalkan. Silakan lakukan presensi masuk.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $student = $request->user();
        $placement = $student->activePlacement()->with('company')->first();

        if (! $placement) {
            return back()->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        $validated = $this->validateAttendancePayload($request);

        $this->attendanceService->checkOut(
            $student,
            $placement,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (float) $validated['accuracy'],
            $validated['photo_data']
        );

        return redirect()->route('student.attendance.index')->with('success', 'Presensi pulang berhasil dicatat menggunakan waktu server.');
    }

    /**
     * Wajib foto selfie live dari kamera (tidak menerima unggah berkas/galeri).
     *
     * @return array{latitude: mixed, longitude: mixed, accuracy: mixed, photo_data: string, company_shift_id?: mixed}
     */
    private function validateAttendancePayload(Request $request, bool $allowShift = false): array
    {
        $rules = [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0.1'],
            'photo_data' => ['required', 'string', 'starts_with:data:image/'],
        ];

        if ($allowShift) {
            $rules['company_shift_id'] = ['nullable', 'integer', 'exists:company_shifts,id'];
        }

        return $request->validate($rules, [
            'latitude.required' => 'Koordinat GPS wajib tersedia.',
            'longitude.required' => 'Koordinat GPS wajib tersedia.',
            'accuracy.required' => 'Nilai akurasi GPS wajib tersedia.',
            'photo_data.required' => 'Foto selfie live dari kamera wajib diambil terlebih dahulu.',
            'photo_data.starts_with' => 'Presensi wajib menggunakan foto selfie langsung dari kamera.',
            'company_shift_id.exists' => 'Shift kerja yang dipilih tidak ditemukan.',
        ]);
    }
}
