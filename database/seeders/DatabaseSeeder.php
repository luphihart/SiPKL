<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\DailyJournal;
use App\Models\Holiday;
use App\Models\InternshipPeriod;
use App\Models\InternshipPlacement;
use App\Models\Major;
use App\Models\MonitoringQuestion;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\SupervisorProfile;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pengaturan Aplikasi & Branding Default
        $defaultSettings = [
            ['key' => 'app_name', 'value' => 'SiPKL', 'group' => 'branding'],
            ['key' => 'app_tagline', 'value' => 'Sistem Informasi Praktik Kerja Lapangan SMK', 'group' => 'branding'],
            ['key' => 'theme_primary', 'value' => '#2563eb', 'group' => 'branding'],
            ['key' => 'theme_accent', 'value' => '#0f172a', 'group' => 'branding'],
            ['key' => 'school_name', 'value' => 'SMK Negeri 1 Nusantara', 'group' => 'school'],
            ['key' => 'school_npsn', 'value' => '20219123', 'group' => 'school'],
            ['key' => 'school_address', 'value' => 'Jl. Merdeka Pendidikan No. 45, Jakarta Pusat', 'group' => 'school'],
            ['key' => 'school_phone', 'value' => '(021) 555-0199', 'group' => 'school'],
            ['key' => 'school_email', 'value' => 'humas@smkn1nusantara.sch.id', 'group' => 'school'],
            ['key' => 'school_website', 'value' => 'www.smkn1nusantara.sch.id', 'group' => 'school'],
            ['key' => 'principal_name', 'value' => 'Drs. H. Ahmad Fauzi, M.Pd.', 'group' => 'school'],
            ['key' => 'principal_nip', 'value' => '19680512 199403 1 004', 'group' => 'school'],
            ['key' => 'coordinator_name', 'value' => 'Budi Santoso, S.Pd., M.Kom.', 'group' => 'school'],
            ['key' => 'coordinator_nip', 'value' => '19820415 201001 1 008', 'group' => 'school'],
            ['key' => 'attendance_checkin_open_before', 'value' => '60', 'group' => 'attendance'],
            ['key' => 'attendance_checkin_close_after', 'value' => '180', 'group' => 'attendance'],
            ['key' => 'attendance_checkout_close_after', 'value' => '180', 'group' => 'attendance'],
            ['key' => 'attendance_max_gps_accuracy', 'value' => '150', 'group' => 'attendance'],
            ['key' => 'attendance_face_detection_enabled', 'value' => '1', 'group' => 'attendance'],
            ['key' => 'attendance_face_liveness_mode', 'value' => 'none', 'group' => 'attendance'],
            ['key' => 'attendance_photo_retention_days', 'value' => '30', 'group' => 'attendance'],
            ['key' => 'assessment_school_weight', 'value' => '40', 'group' => 'assessment'],
            ['key' => 'assessment_industry_weight', 'value' => '60', 'group' => 'assessment'],
            ['key' => 'card_header_color', 'value' => '#1d4ed8', 'group' => 'student_card'],
            ['key' => 'card_accent_color', 'value' => '#0284c7', 'group' => 'student_card'],
            ['key' => 'card_footer_text', 'value' => 'Kartu Peserta PKL Resmi. Wajib dibawa selama kegiatan di dunia usaha/industri.', 'group' => 'student_card'],
        ];

        foreach ($defaultSettings as $setting) {
            AppSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }
        AppSetting::clearCache();

        // 2. Pertanyaan Monitoring Bawaan (5 aspek sesuai spesifikasi)
        $questions = [
            ['question_text' => 'Kehadiran dan kedisiplinan', 'description' => 'Ketepatan waktu hadir, kepatuhan terhadap tata tertib dan jadwal kerja perusahaan.', 'sort_order' => 1],
            ['question_text' => 'Tanggung jawab', 'description' => 'Kesungguhan dalam menyelesaikan tugas yang diberikan serta menjaga peralatan kerja.', 'sort_order' => 2],
            ['question_text' => 'Sikap dan etika kerja', 'description' => 'Sopan santun, komunikasi profesional, dan kemampuan bekerja sama dalam tim.', 'sort_order' => 3],
            ['question_text' => 'Penguasaan kompetensi', 'description' => 'Kemampuan teknis dan penerapan ilmu kejuruan pada pekerjaan nyata di industri.', 'sort_order' => 4],
            ['question_text' => 'Inisiatif dan kemandirian', 'description' => 'Keaktifan belajar, proaktif mencari solusi, dan kemandirian saat bekerja.', 'sort_order' => 5],
        ];

        foreach ($questions as $q) {
            MonitoringQuestion::firstOrCreate(
                ['question_text' => $q['question_text']],
                $q + ['is_active' => true]
            );
        }

        // 4. Jadwal Kerja Default Global (Senin-Jumat 08:00-16:00, Sabtu-Minggu libur)
        for ($day = 1; $day <= 7; $day++) {
            $isWorkday = $day <= 5;
            WorkSchedule::firstOrCreate(
                ['company_id' => null, 'day_of_week' => $day],
                [
                    'is_workday' => $isWorkday,
                    'start_time' => $isWorkday ? '08:00:00' : null,
                    'end_time' => $isWorkday ? '16:00:00' : null,
                    'late_tolerance_minutes' => 15,
                    'check_in_open_before_minutes' => 60,
                    'check_in_close_after_minutes' => 180,
                    'check_out_close_after_minutes' => 180,
                ]
            );
        }

        // 5. Jurusan & Kelas
        $rpl = Major::firstOrCreate(['code' => 'RPL'], ['name' => 'Rekayasa Perangkat Lunak', 'description' => 'Pengembangan aplikasi web, mobile, dan basis data.']);
        $tkj = Major::firstOrCreate(['code' => 'TKJ'], ['name' => 'Teknik Komputer dan Jaringan', 'description' => 'Infrastruktur jaringan, server, dan keamanan siber.']);
        $akl = Major::firstOrCreate(['code' => 'AKL'], ['name' => 'Akuntansi dan Keuangan Lembaga', 'description' => 'Pengelolaan keuangan dan akuntansi bisnis.']);

        // 5b. Tujuan Pembelajaran (TP 1-4) & Indikator Penilaian (termasuk TP 3 per Jurusan)
        $this->call(AssessmentObjectiveSeeder::class);

        $classRpl1 = SchoolClass::firstOrCreate(
            ['major_id' => $rpl->id, 'name' => 'XI RPL 1', 'academic_year' => '2026/2027'],
            ['grade_level' => 'XI', 'is_active' => true]
        );
        SchoolClass::firstOrCreate(
            ['major_id' => $rpl->id, 'name' => 'XI RPL 2', 'academic_year' => '2026/2027'],
            ['grade_level' => 'XI', 'is_active' => true]
        );
        SchoolClass::firstOrCreate(
            ['major_id' => $tkj->id, 'name' => 'XI TKJ 1', 'academic_year' => '2026/2027'],
            ['grade_level' => 'XI', 'is_active' => true]
        );
        SchoolClass::firstOrCreate(
            ['major_id' => $akl->id, 'name' => 'XI AKL 1', 'academic_year' => '2026/2027'],
            ['grade_level' => 'XI', 'is_active' => true]
        );

        // 6. Perusahaan Mitra Industri
        $company1 = Company::firstOrCreate(
            ['name' => 'PT Nusantara Digital Solusi'],
            [
                'industry_type' => 'Teknologi Informasi & Software House',
                'address' => 'Jl. Jend. Sudirman Kav. 25, Jakarta Selatan',
                'phone' => '(021) 5290-8811',
                'email' => 'hrd@nusantaradigital.co.id',
                'contact_person' => 'Rendra Wijaya',
                'latitude' => -6.2087634,
                'longitude' => 106.8218102,
                'radius_meters' => 150,
                'max_gps_accuracy_meters' => 150,
                'is_active' => true,
            ]
        );

        Company::firstOrCreate(
            ['name' => 'CV Karya Mandiri Teknologi'],
            [
                'industry_type' => 'Jaringan & Integrasi Sistem',
                'address' => 'Jl. Gatot Subroto No. 88, Jakarta Selatan',
                'phone' => '(021) 8370-4422',
                'email' => 'kontak@karyamandiritech.id',
                'contact_person' => 'Dian Kusuma',
                'latitude' => -6.2297280,
                'longitude' => 106.8295180,
                'radius_meters' => 120,
                'max_gps_accuracy_meters' => 120,
                'is_active' => true,
            ]
        );

        // 7. Pengguna 4 Peran (Password default demo: password123)
        $admin = User::firstOrCreate(
            ['email' => 'admin@sipkl.sch.id'],
            [
                'name' => 'Admin Sekolah',
                'password' => Hash::make('password123'),
                'role' => UserRole::Admin,
                'phone' => '081200000001',
                'is_active' => true,
            ]
        );

        $schoolSupervisor = User::firstOrCreate(
            ['email' => 'guru@sipkl.sch.id'],
            [
                'name' => 'Budi Santoso, S.Pd.',
                'password' => Hash::make('password123'),
                'role' => UserRole::SchoolSupervisor,
                'phone' => '081200000002',
                'is_active' => true,
            ]
        );
        SupervisorProfile::firstOrCreate(
            ['user_id' => $schoolSupervisor->id],
            ['nip_or_id' => '198204152010011008', 'position' => 'Guru Produktif RPL', 'company_id' => null]
        );

        $industrySupervisor = User::firstOrCreate(
            ['email' => 'industri@sipkl.sch.id'],
            [
                'name' => 'Rendra Wijaya',
                'password' => Hash::make('password123'),
                'role' => UserRole::IndustrySupervisor,
                'phone' => '081200000003',
                'is_active' => true,
            ]
        );
        SupervisorProfile::firstOrCreate(
            ['user_id' => $industrySupervisor->id],
            ['nip_or_id' => 'IND-NDS-012', 'position' => 'Engineering Lead', 'company_id' => $company1->id]
        );

        $student1 = User::firstOrCreate(
            ['email' => 'siswa@sipkl.sch.id'],
            [
                'name' => 'Andi Pratama',
                'password' => Hash::make('password123'),
                'role' => UserRole::Student,
                'phone' => '081200000004',
                'is_active' => true,
            ]
        );
        StudentProfile::firstOrCreate(
            ['user_id' => $student1->id],
            [
                'nis' => '24251001',
                'nisn' => '0081234561',
                'major_id' => $rpl->id,
                'school_class_id' => $classRpl1->id,
                'gender' => 'L',
                'address' => 'Jl. Kebon Jeruk No. 12, Jakarta Barat',
                'parent_phone' => '081299990001',
            ]
        );

        $student2 = User::firstOrCreate(
            ['email' => 'dewi@sipkl.sch.id'],
            [
                'name' => 'Dewi Lestari',
                'password' => Hash::make('password123'),
                'role' => UserRole::Student,
                'phone' => '081200000005',
                'is_active' => true,
            ]
        );
        StudentProfile::firstOrCreate(
            ['user_id' => $student2->id],
            [
                'nis' => '24251002',
                'nisn' => '0081234562',
                'major_id' => $rpl->id,
                'school_class_id' => $classRpl1->id,
                'gender' => 'P',
                'address' => 'Jl. Kemanggisan Raya No. 8, Jakarta Barat',
                'parent_phone' => '081299990002',
            ]
        );

        // 8. Periode PKL & Penempatan Aktif
        $period = InternshipPeriod::firstOrCreate(
            ['name' => 'PKL Gelombang 1 Tahun 2026/2027'],
            [
                'academic_year' => '2026/2027',
                'start_date' => now()->subDays(30)->toDateString(),
                'end_date' => now()->addDays(90)->toDateString(),
                'is_active' => true,
            ]
        );

        $placement1 = InternshipPlacement::firstOrCreate(
            ['internship_period_id' => $period->id, 'student_id' => $student1->id],
            [
                'company_id' => $company1->id,
                'school_supervisor_id' => $schoolSupervisor->id,
                'industry_supervisor_id' => $industrySupervisor->id,
                'start_date' => $period->start_date,
                'end_date' => $period->end_date,
                'leave_approver_role' => 'both',
                'status' => PlacementStatus::Active,
            ]
        );

        InternshipPlacement::firstOrCreate(
            ['internship_period_id' => $period->id, 'student_id' => $student2->id],
            [
                'company_id' => $company1->id,
                'school_supervisor_id' => $schoolSupervisor->id,
                'industry_supervisor_id' => $industrySupervisor->id,
                'start_date' => $period->start_date,
                'end_date' => $period->end_date,
                'leave_approver_role' => 'school_supervisor',
                'status' => PlacementStatus::Active,
            ]
        );

        // 9. Hari Libur Contoh
        Holiday::firstOrCreate(
            ['date' => now()->addDays(18)->toDateString(), 'name' => 'Hari Libur Nasional'],
            ['scope' => 'national', 'company_id' => null]
        );

        // 10. Contoh Data Presensi & Jurnal Hari Kerja Sebelumnya
        $yesterdayWorkday = now()->subDay();
        if ($yesterdayWorkday->isWeekend()) {
            $yesterdayWorkday = $yesterdayWorkday->previousWeekday();
        }

        Attendance::firstOrCreate(
            ['placement_id' => $placement1->id, 'attendance_date' => $yesterdayWorkday->toDateString()],
            [
                'student_id' => $student1->id,
                'status' => AttendanceStatus::Present,
                'check_in_at' => $yesterdayWorkday->copy()->setTime(7, 52),
                'check_in_lat' => $company1->latitude,
                'check_in_lng' => $company1->longitude,
                'check_in_accuracy' => 15.0,
                'check_in_distance_m' => 12.4,
                'check_out_at' => $yesterdayWorkday->copy()->setTime(16, 5),
                'check_out_lat' => $company1->latitude,
                'check_out_lng' => $company1->longitude,
                'check_out_accuracy' => 18.0,
                'check_out_distance_m' => 14.1,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'is_manual' => false,
            ]
        );

        DailyJournal::firstOrCreate(
            ['placement_id' => $placement1->id, 'journal_date' => $yesterdayWorkday->toDateString()],
            [
                'student_id' => $student1->id,
                'title' => 'Integrasi Modul Autentikasi dan Pengujian API',
                'activity_description' => 'Mempelajari struktur proyek Laravel di perusahaan, menyiapkan environment lokal, dan membantu pengujian endpoint autentikasi bersama mentor industri.',
                'competencies_learned' => 'Manajemen Git, Laravel Routing, Pengujian HTTP Request',
                'status' => JournalStatus::Submitted,
                'submitted_at' => $yesterdayWorkday->copy()->setTime(16, 15),
            ]
        );

        // 11. Pengumuman Awal
        Announcement::firstOrCreate(
            ['title' => 'Selamat Datang di SiPKL Gelombang 1'],
            [
                'author_id' => $admin->id,
                'body' => "Selamat melaksanakan Praktik Kerja Lapangan.\n\nPastikan seluruh siswa melakukan presensi masuk dan pulang tepat waktu menggunakan foto selfie dan GPS di lokasi industri, serta mengisi jurnal harian setiap selesai jam kerja.",
                'target_scope' => 'all',
                'is_pinned' => true,
                'published_at' => now(),
            ]
        );
    }
}
