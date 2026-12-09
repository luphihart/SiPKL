<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\AttendancePhotoCleanupService;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingController extends Controller
{
    public function __construct(
        private readonly AttendancePhotoCleanupService $photoCleanup
    ) {}

    public function edit(): View
    {
        $settings = AppSetting::allCached();
        $retentionDays = (int) ($settings['attendance_photo_retention_days'] ?? 30);

        return view('admin.settings.edit', [
            'settings' => $settings,
            'photoStats' => $this->photoCleanup->getStats($retentionDays),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:60'],
            'app_tagline' => ['required', 'string', 'max:160'],
            'theme_primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'school_name' => ['required', 'string', 'max:150'],
            'school_npsn' => ['nullable', 'string', 'max:30'],
            'school_address' => ['required', 'string', 'max:300'],
            'school_phone' => ['nullable', 'string', 'max:40'],
            'school_email' => ['nullable', 'email', 'max:120'],
            'school_website' => ['nullable', 'string', 'max:150'],
            'principal_name' => ['nullable', 'string', 'max:150'],
            'principal_nip' => ['nullable', 'string', 'max:50'],
            'coordinator_name' => ['nullable', 'string', 'max:150'],
            'coordinator_nip' => ['nullable', 'string', 'max:50'],
            'school_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
            'kop_right_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
            'attendance_checkin_open_before' => ['required', 'integer', 'min:0', 'max:360'],
            'attendance_checkin_close_after' => ['required', 'integer', 'min:0', 'max:480'],
            'attendance_checkout_close_after' => ['required', 'integer', 'min:0', 'max:480'],
            'attendance_max_gps_accuracy' => ['required', 'integer', 'min:10', 'max:1000'],
            'attendance_face_detection_enabled' => ['nullable', 'boolean'],
            'attendance_face_liveness_mode' => ['required', 'in:none,blink_or_smile,blink,smile'],
            'attendance_photo_retention_days' => ['required', 'integer', 'in:0,7,14,30,60,90,180'],
            'assessment_school_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'assessment_industry_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'assessment_pdf_date' => ['nullable', 'date'],
            'assessment_pdf_city' => ['nullable', 'string', 'max:80'],
            'card_header_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'card_accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'card_footer_text' => ['required', 'string', 'max:250'],
        ]);

        if (((float) $data['assessment_school_weight'] + (float) $data['assessment_industry_weight']) <= 0) {
            return back()->withInput()->withErrors([
                'assessment_school_weight' => 'Total bobot penilaian sekolah dan industri harus lebih besar dari 0.',
            ]);
        }

        $groups = [
            'app_name' => 'branding', 'app_tagline' => 'branding', 'theme_primary' => 'branding', 'theme_accent' => 'branding',
            'school_name' => 'school', 'school_npsn' => 'school', 'school_address' => 'school', 'school_phone' => 'school',
            'school_email' => 'school', 'school_website' => 'school', 'principal_name' => 'school', 'principal_nip' => 'school', 'coordinator_name' => 'school', 'coordinator_nip' => 'school',
            'attendance_checkin_open_before' => 'attendance', 'attendance_checkin_close_after' => 'attendance',
            'attendance_checkout_close_after' => 'attendance', 'attendance_max_gps_accuracy' => 'attendance',
            'attendance_face_detection_enabled' => 'attendance', 'attendance_face_liveness_mode' => 'attendance',
            'attendance_photo_retention_days' => 'attendance',
            'assessment_school_weight' => 'assessment', 'assessment_industry_weight' => 'assessment',
            'assessment_pdf_date' => 'assessment', 'assessment_pdf_city' => 'assessment',
            'card_header_color' => 'student_card', 'card_accent_color' => 'student_card', 'card_footer_text' => 'student_card',
        ];

        $oldLogo = null;
        $newLogoPath = null;
        if ($request->hasFile('school_logo')) {
            $oldLogo = AppSetting::getValue('school_logo_path');
            $newLogoPath = $request->file('school_logo')->store('branding', 'public');
        }

        $oldRightLogo = null;
        $newRightLogoPath = null;
        if ($request->hasFile('kop_right_logo')) {
            $oldRightLogo = AppSetting::getValue('kop_right_logo_path');
            $newRightLogoPath = $request->file('kop_right_logo')->store('branding', 'public');
        }

        $data['attendance_face_detection_enabled'] = $request->boolean('attendance_face_detection_enabled') ? '1' : '0';

        DB::transaction(function () use ($groups, $data, $newLogoPath, $newRightLogoPath) {
            foreach ($groups as $key => $group) {
                AppSetting::setValue($key, $data[$key] ?? '', $group);
            }

            if ($newLogoPath) {
                AppSetting::setValue('school_logo_path', $newLogoPath, 'branding');
            }
            if ($newRightLogoPath) {
                AppSetting::setValue('kop_right_logo_path', $newRightLogoPath, 'branding');
            }
        });

        if ($newLogoPath && $oldLogo && $oldLogo !== $newLogoPath) {
            Storage::disk('public')->delete($oldLogo);
        }
        if ($newRightLogoPath && $oldRightLogo && $oldRightLogo !== $newRightLogoPath) {
            Storage::disk('public')->delete($oldRightLogo);
        }

        AuditLogService::log('settings.updated', 'Admin memperbarui pengaturan branding, sekolah, presensi, bobot nilai, dan kartu siswa.');

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }

    public function pruneAttendancePhotos(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:3650'],
        ], [
            'days.min' => 'Pilih durasi minimal 1 hari untuk membersihkan foto lama.',
        ]);

        $days = (int) $data['days'];
        $result = $this->photoCleanup->pruneOlderThan($days, $request->user());

        if ($result['deleted_photos'] === 0) {
            return back()->with('settings_tab', 'storage')
                ->with('success', "Tidak ada foto selfie presensi yang lebih lama dari {$days} hari.");
        }

        $freed = AttendancePhotoCleanupService::formatBytes($result['freed_bytes']);

        return back()->with('settings_tab', 'storage')->with(
            'success',
            "Berhasil menghapus {$result['deleted_photos']} foto selfie lama (hemat {$freed}). Data riwayat presensi tetap tersimpan utuh."
        );
    }

    public function exportAttendancePhotos(Request $request): BinaryFileResponse|RedirectResponse
    {
        $data = $request->validate([
            'range' => ['required', 'in:7,14,30,60,90,180,all,custom'],
            'start_date' => ['required_if:range,custom', 'nullable', 'date'],
            'end_date' => ['required_if:range,custom', 'nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'start_date.required_if' => 'Tanggal mulai wajib diisi untuk rentang tanggal kustom.',
            'end_date.required_if' => 'Tanggal selesai wajib diisi untuk rentang tanggal kustom.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $startDate = null;
        $endDate = null;

        if ($data['range'] === 'custom') {
            $startDate = Carbon::parse($data['start_date'])->startOfDay();
            $endDate = Carbon::parse($data['end_date'])->endOfDay();
        } elseif ($data['range'] !== 'all') {
            $days = (int) $data['range'];
            $endDate = now()->endOfDay();
            $startDate = now()->subDays(max(0, $days - 1))->startOfDay();
        }

        $export = $this->photoCleanup->createPhotosZip($startDate, $endDate, $request->user());

        if (! $export) {
            return back()->with('settings_tab', 'storage')
                ->withInput()
                ->with('error', 'Tidak ada foto selfie presensi yang tersimpan pada durasi waktu tersebut.');
        }

        return response()->download($export['zip_path'], $export['download_name'])
            ->deleteFileAfterSend(true);
    }
}
