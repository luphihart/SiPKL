<?php

use App\Http\Controllers\Admin\AssessmentCategoryController;
use App\Http\Controllers\Admin\AttendanceManagementController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\InternshipPeriodController;
use App\Http\Controllers\Admin\InternshipPlacementController;
use App\Http\Controllers\Admin\MajorController;
use App\Http\Controllers\Admin\MonitoringQuestionController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkScheduleController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Shared\AnnouncementController;
use App\Http\Controllers\Shared\ChatController;
use App\Http\Controllers\Shared\DashboardController;
use App\Http\Controllers\Shared\NotificationController;
use App\Http\Controllers\Shared\PrivateFileController;
use App\Http\Controllers\Shared\ProfileController;
use App\Http\Controllers\Shared\PwaController;
use App\Http\Controllers\Shared\ReportController;
use App\Http\Controllers\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Student\JournalController as StudentJournalController;
use App\Http\Controllers\Student\LeaveController as StudentLeaveController;
use App\Http\Controllers\Student\PerformanceController as StudentPerformanceController;
use App\Http\Controllers\Supervisor\AssessmentController;
use App\Http\Controllers\Supervisor\AttendanceMonitorController;
use App\Http\Controllers\Supervisor\JournalReviewController;
use App\Http\Controllers\Supervisor\LeaveDecisionController;
use App\Http\Controllers\Supervisor\MonitoringController;
use App\Http\Controllers\Supervisor\StudentListController;
use App\Http\Controllers\Supervisor\SupervisorVisitController;
use Illuminate\Support\Facades\Route;

// PWA Manifest dinamis (mengikuti branding sekolah)
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Halaman Terautentikasi & Aktif
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Profil & Kata Sandi
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // File Privat ber-Policy (foto selfie presensi, lampiran jurnal, bukti izin, foto monitoring)
    Route::prefix('files')->name('files.')->group(function () {
        Route::get('/attendances/{attendance}/{type}', [PrivateFileController::class, 'attendancePhoto'])->name('attendance');
        Route::get('/journals/{attachment}', [PrivateFileController::class, 'journalAttachment'])->name('journal');
        Route::get('/leaves/{leaveRequest}', [PrivateFileController::class, 'leaveAttachment'])->name('leave');
        Route::get('/monitorings/{attachment}', [PrivateFileController::class, 'monitoringAttachment'])->name('monitoring');
        Route::get('/visits/{visit}', [PrivateFileController::class, 'visitPhoto'])->name('visit');
        Route::get('/assessments/{assessment}/bukti-industri', [PrivateFileController::class, 'assessmentIndustryEvidence'])->name('assessment-evidence');
    });

    // Komunikasi Bersama (Semua Peran Aktif)
    Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/pengumuman', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::get('/pengumuman/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
    Route::delete('/pengumuman/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/start', [ChatController::class, 'start'])->name('chat.start');
    Route::post('/chat/{conversation}/send', [ChatController::class, 'send'])->middleware('throttle:chat')->name('chat.send');
    Route::patch('/chat/{conversation}/close', [ChatController::class, 'close'])->name('chat.close');
    Route::patch('/chat/{conversation}/reopen', [ChatController::class, 'reopen'])->name('chat.reopen');
    Route::get('/chat/{conversation}/poll', [ChatController::class, 'poll'])->middleware('throttle:60,1')->name('chat.poll');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifikasi/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Area Khusus Siswa
    Route::middleware('role:student')->prefix('siswa')->name('student.')->group(function () {
        Route::get('/presensi', [StudentAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/presensi/masuk', [StudentAttendanceController::class, 'checkIn'])->middleware('throttle:attendance')->name('attendance.check-in');
        Route::post('/presensi/pulang', [StudentAttendanceController::class, 'checkOut'])->middleware('throttle:attendance')->name('attendance.check-out');
        Route::post('/presensi/libur-shift', [StudentAttendanceController::class, 'markShiftOff'])->middleware('throttle:attendance')->name('attendance.shift-off');
        Route::delete('/presensi/libur-shift', [StudentAttendanceController::class, 'cancelShiftOff'])->middleware('throttle:attendance')->name('attendance.shift-off.cancel');

        Route::get('/jurnal', [StudentJournalController::class, 'index'])->name('journals.index');
        Route::get('/jurnal/buat', [StudentJournalController::class, 'create'])->name('journals.create');
        Route::post('/jurnal', [StudentJournalController::class, 'store'])->middleware('throttle:uploads')->name('journals.store');
        Route::get('/jurnal/{journal}', [StudentJournalController::class, 'show'])->name('journals.show');
        Route::get('/jurnal/{journal}/edit', [StudentJournalController::class, 'edit'])->name('journals.edit');
        Route::put('/jurnal/{journal}', [StudentJournalController::class, 'update'])->middleware('throttle:uploads')->name('journals.update');
        Route::delete('/jurnal/{journal}', [StudentJournalController::class, 'destroy'])->name('journals.destroy');

        Route::get('/izin', [StudentLeaveController::class, 'index'])->name('leaves.index');
        Route::post('/izin', [StudentLeaveController::class, 'store'])->middleware('throttle:uploads')->name('leaves.store');
        Route::patch('/izin/{leaveRequest}/batal', [StudentLeaveController::class, 'cancel'])->name('leaves.cancel');

        Route::get('/performa', [StudentPerformanceController::class, 'index'])->name('performance');
        Route::get('/performa/penilaian-pdf', [StudentPerformanceController::class, 'assessmentPdf'])->name('assessment.pdf');
        Route::get('/kartu-siswa', [StudentPerformanceController::class, 'card'])->name('card');
        Route::post('/kartu-siswa/foto', [StudentPerformanceController::class, 'updateCardPhoto'])->middleware('throttle:uploads')->name('card.photo');
        Route::get('/kartu-siswa/pdf', [StudentPerformanceController::class, 'cardPdf'])->name('card.pdf');
    });

    // Area Pembimbingan (Admin, Guru Pembimbing, Pembimbing Industri)
    Route::middleware('role:admin,school_supervisor,industry_supervisor')->prefix('pembimbingan')->name('supervisor.')->group(function () {
        Route::get('/siswa', [StudentListController::class, 'index'])->name('students.index');
        Route::get('/presensi', [AttendanceMonitorController::class, 'index'])->name('attendances.index');

        Route::get('/jurnal', [JournalReviewController::class, 'index'])->name('journals.index');
        Route::get('/jurnal/{journal}', [JournalReviewController::class, 'show'])->name('journals.show');
        Route::post('/jurnal/{journal}/review', [JournalReviewController::class, 'review'])->name('journals.review');

        Route::get('/izin', [LeaveDecisionController::class, 'index'])->name('leaves.index');
        Route::post('/izin/{leaveRequest}/keputusan', [LeaveDecisionController::class, 'decide'])->name('leaves.decide');

        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitorings.index');
        Route::post('/monitoring', [MonitoringController::class, 'store'])->middleware('throttle:uploads')->name('monitorings.store');
        Route::get('/monitoring/{monitoring}', [MonitoringController::class, 'show'])->name('monitorings.show');
        Route::delete('/monitoring/{monitoring}', [MonitoringController::class, 'destroy'])->name('monitorings.destroy');

        Route::get('/penilaian', [AssessmentController::class, 'index'])->name('assessments.index');
        Route::get('/penilaian/import/template', [AssessmentController::class, 'importTemplate'])->name('assessments.import.template');
        Route::post('/penilaian/import', [AssessmentController::class, 'importStore'])->middleware('throttle:import')->name('assessments.import.store');
        Route::get('/penilaian/{placement}', [AssessmentController::class, 'edit'])->name('assessments.edit');
        Route::get('/penilaian/{placement}/pdf', [AssessmentController::class, 'pdf'])->name('assessments.pdf');
        Route::get('/penilaian/{placement}/import/template', [AssessmentController::class, 'singleImportTemplate'])->name('assessments.single-import.template');
        Route::post('/penilaian/{placement}/import', [AssessmentController::class, 'singleImportStore'])->middleware('throttle:import')->name('assessments.single-import.store');
        Route::post('/penilaian/{placement}/simpan', [AssessmentController::class, 'saveScores'])->name('assessments.save');
        Route::post('/penilaian/{assessment}/finalisasi', [AssessmentController::class, 'finalize'])->name('assessments.finalize');
    });

    // Kunjungan Pembimbing (khusus Admin & Guru Pembimbing -> Laporan SPPD)
    Route::middleware('role:admin,school_supervisor')->prefix('pembimbingan')->name('supervisor.')->group(function () {
        Route::get('/kunjungan', [SupervisorVisitController::class, 'index'])->name('visits.index');
        Route::post('/kunjungan', [SupervisorVisitController::class, 'store'])->middleware('throttle:uploads')->name('visits.store');
        Route::put('/kunjungan/{visit}', [SupervisorVisitController::class, 'update'])->middleware('throttle:uploads')->name('visits.update');
        Route::delete('/kunjungan/{visit}', [SupervisorVisitController::class, 'destroy'])->name('visits.destroy');
        Route::get('/kunjungan/{visit}/sppd', [SupervisorVisitController::class, 'sppd'])->name('visits.sppd');
    });

    // Laporan (Admin, Guru Pembimbing, Pembimbing Industri)
    Route::middleware('role:admin,school_supervisor,industry_supervisor')->prefix('laporan')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/presensi', [ReportController::class, 'attendanceExport'])->name('attendance');
        Route::get('/jurnal/{placement}', [ReportController::class, 'studentJournalReport'])->name('student-journal-pdf');
    });

    // Area Khusus Admin Sekolah
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        // Pengguna & Import Siswa
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/import-siswa', [UserController::class, 'importForm'])->name('users.import.form');
        Route::post('/pengguna/import-siswa', [UserController::class, 'importStore'])->middleware('throttle:import')->name('users.import.store');
        Route::get('/pengguna/import-siswa/template', [UserController::class, 'importTemplate'])->name('users.import.template');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Master Jurusan & Kelas
        Route::get('/jurusan', [MajorController::class, 'index'])->name('majors.index');
        Route::post('/jurusan', [MajorController::class, 'store'])->name('majors.store');
        Route::put('/jurusan/{major}', [MajorController::class, 'update'])->name('majors.update');
        Route::delete('/jurusan/{major}', [MajorController::class, 'destroy'])->name('majors.destroy');

        Route::get('/kelas', [SchoolClassController::class, 'index'])->name('classes.index');
        Route::post('/kelas', [SchoolClassController::class, 'store'])->name('classes.store');
        Route::put('/kelas/{schoolClass}', [SchoolClassController::class, 'update'])->name('classes.update');
        Route::delete('/kelas/{schoolClass}', [SchoolClassController::class, 'destroy'])->name('classes.destroy');

        // Perusahaan, Jadwal Kerja, Hari Libur
        Route::get('/perusahaan', [CompanyController::class, 'index'])->name('companies.index');
        Route::post('/perusahaan', [CompanyController::class, 'store'])->name('companies.store');
        Route::post('/perusahaan/import', [CompanyController::class, 'importStore'])->middleware('throttle:import')->name('companies.import.store');
        Route::get('/perusahaan/import/template', [CompanyController::class, 'importTemplate'])->name('companies.import.template');
        Route::put('/perusahaan/{company}', [CompanyController::class, 'update'])->name('companies.update');
        Route::delete('/perusahaan/{company}', [CompanyController::class, 'destroy'])->name('companies.destroy');

        Route::get('/jadwal-kerja', [WorkScheduleController::class, 'index'])->name('work-schedules.index');
        Route::post('/jadwal-kerja', [WorkScheduleController::class, 'save'])->name('work-schedules.save');
        Route::put('/jadwal-kerja/mode/{company}', [WorkScheduleController::class, 'updateCompanyMode'])->name('work-schedules.mode');
        Route::post('/jadwal-kerja/shift/{company}', [WorkScheduleController::class, 'storeShift'])->name('work-schedules.shifts.store');
        Route::put('/jadwal-kerja/shift/{shift}', [WorkScheduleController::class, 'updateShift'])->name('work-schedules.shifts.update');
        Route::delete('/jadwal-kerja/shift/{shift}', [WorkScheduleController::class, 'destroyShift'])->name('work-schedules.shifts.destroy');

        Route::get('/hari-libur', [HolidayController::class, 'index'])->name('holidays.index');
        Route::post('/hari-libur', [HolidayController::class, 'store'])->name('holidays.store');
        Route::post('/hari-libur/sinkron', [HolidayController::class, 'sync'])->name('holidays.sync');
        Route::put('/hari-libur/{holiday}', [HolidayController::class, 'update'])->name('holidays.update');
        Route::delete('/hari-libur/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');

        // Periode PKL & Penempatan
        Route::get('/periode-pkl', [InternshipPeriodController::class, 'index'])->name('periods.index');
        Route::post('/periode-pkl', [InternshipPeriodController::class, 'store'])->name('periods.store');
        Route::put('/periode-pkl/{period}', [InternshipPeriodController::class, 'update'])->name('periods.update');
        Route::patch('/periode-pkl/{period}/aktifkan', [InternshipPeriodController::class, 'activate'])->name('periods.activate');
        Route::delete('/periode-pkl/{period}', [InternshipPeriodController::class, 'destroy'])->name('periods.destroy');

        Route::get('/penempatan', [InternshipPlacementController::class, 'index'])->name('placements.index');
        Route::post('/penempatan', [InternshipPlacementController::class, 'store'])->name('placements.store');
        Route::put('/penempatan/{placement}', [InternshipPlacementController::class, 'update'])->name('placements.update');
        Route::delete('/penempatan/{placement}', [InternshipPlacementController::class, 'destroy'])->name('placements.destroy');

        // Presensi Manual, Koreksi & Monitoring Belum Tercatat
        Route::get('/presensi', [AttendanceManagementController::class, 'index'])->name('attendances.index');
        Route::post('/presensi/manual', [AttendanceManagementController::class, 'storeManual'])->name('attendances.manual');
        Route::put('/presensi/{attendance}/koreksi', [AttendanceManagementController::class, 'correct'])->name('attendances.correct');
        Route::delete('/presensi/{attendance}', [AttendanceManagementController::class, 'destroy'])->name('attendances.destroy');

        // Hapus Jurnal & Pengajuan Izin (Khusus Admin)
        Route::delete('/jurnal/{journal}', [JournalReviewController::class, 'destroy'])->name('journals.destroy');
        Route::delete('/izin/{leaveRequest}', [LeaveDecisionController::class, 'destroy'])->name('leaves.destroy');

        // Pertanyaan Monitoring & Kategori Penilaian
        Route::get('/pertanyaan-monitoring', [MonitoringQuestionController::class, 'index'])->name('monitoring-questions.index');
        Route::post('/pertanyaan-monitoring', [MonitoringQuestionController::class, 'store'])->name('monitoring-questions.store');
        Route::put('/pertanyaan-monitoring/{monitoringQuestion}', [MonitoringQuestionController::class, 'update'])->name('monitoring-questions.update');

        Route::get('/kategori-penilaian', [AssessmentCategoryController::class, 'index'])->name('assessment-categories.index');
        Route::post('/kategori-penilaian', [AssessmentCategoryController::class, 'store'])->name('assessment-categories.store');
        Route::put('/kategori-penilaian/{assessmentCategory}', [AssessmentCategoryController::class, 'update'])->name('assessment-categories.update');
        Route::delete('/kategori-penilaian/{assessmentCategory}', [AssessmentCategoryController::class, 'destroy'])->name('assessment-categories.destroy');
        Route::post('/kategori-penilaian/{assessmentCategory}/indikator', [AssessmentCategoryController::class, 'storeIndicator'])->name('assessment-categories.indicators.store');
        Route::put('/indikator-penilaian/{indicator}', [AssessmentCategoryController::class, 'updateIndicator'])->name('assessment-indicators.update');
        Route::delete('/indikator-penilaian/{indicator}', [AssessmentCategoryController::class, 'destroyIndicator'])->name('assessment-indicators.destroy');

        // Pengaturan & Audit Log
        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/pengaturan/unduh-foto-presensi', [SettingController::class, 'exportAttendancePhotos'])->name('settings.export-photos');
        Route::post('/pengaturan/bersihkan-foto-presensi', [SettingController::class, 'pruneAttendancePhotos'])->name('settings.prune-photos');
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
