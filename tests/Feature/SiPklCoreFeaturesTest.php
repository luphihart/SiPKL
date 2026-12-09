<?php

namespace Tests\Feature;

use App\Enums\AssessmentStatus;
use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\AppSetting;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\Attendance;
use App\Models\Conversation;
use App\Models\DailyJournal;
use App\Models\InternshipPlacement;
use App\Models\LeaveRequest;
use App\Models\MonitoringQuestion;
use App\Models\StudentMonitoring;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiPklCoreFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $schoolSup;
    private User $industrySup;
    private User $student1;
    private User $student2;
    private InternshipPlacement $placement1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@sipkl.sch.id')->firstOrFail();
        $this->schoolSup = User::where('email', 'guru@sipkl.sch.id')->firstOrFail();
        $this->industrySup = User::where('email', 'industri@sipkl.sch.id')->firstOrFail();
        $this->student1 = User::where('email', 'siswa@sipkl.sch.id')->firstOrFail();
        $this->student2 = User::where('email', 'dewi@sipkl.sch.id')->firstOrFail();
        $this->placement1 = $this->student1->activePlacement()->with('company')->firstOrFail();
    }

    public function test_authentication_and_role_access_boundaries(): void
    {
        $this->get('/')->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'admin@sipkl.sch.id',
            'password' => 'password123',
        ])->assertRedirect('/');

        $this->actingAs($this->admin)->get('/admin/pengguna')->assertOk();

        // Siswa tidak boleh mengakses area admin
        $this->actingAs($this->student1)->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($this->student1)->get('/siswa/presensi')->assertOk();

        // Akun nonaktif ditolak login
        $this->student2->update(['is_active' => false]);
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dewi@sipkl.sch.id',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_student_import_all_or_nothing_csv(): void
    {
        // 1. File dengan 1 baris salah -> 0 siswa tersimpan
        $badCsv = implode("\n", [
            'name,email,nis,nisn,major_code,class_name,gender,phone,password',
            'Siswa Valid,valid.import@sipkl.sch.id,990001,00990001,RPL,XI RPL 1,L,0811111,secret123',
            'Siswa Salah,invalid.import@sipkl.sch.id,990002,00990002,TIDAKADA,XI RPL 1,P,0811112,secret123',
        ]);

        $badFile = UploadedFile::fake()->createWithContent('bad_students.csv', $badCsv);
        $this->actingAs($this->admin)
            ->post('/admin/pengguna/import-siswa', ['file' => $badFile])
            ->assertRedirect()
            ->assertSessionHas('import_errors');

        $this->assertDatabaseMissing('users', ['email' => 'valid.import@sipkl.sch.id']);

        // 2. File valid semua -> semua tersimpan atomik
        $goodCsv = implode("\n", [
            'name,email,nis,nisn,major_code,class_name,gender,phone,password',
            'Siswa Import 1,imp1@sipkl.sch.id,990101,00990101,RPL,XI RPL 1,L,0811111,secret123',
            'Siswa Import 2,imp2@sipkl.sch.id,990102,00990102,RPL,XI RPL 2,P,0811112,',
        ]);

        $goodFile = UploadedFile::fake()->createWithContent('good_students.csv', $goodCsv);
        $this->actingAs($this->admin)
            ->post('/admin/pengguna/import-siswa', ['file' => $goodFile])
            ->assertRedirect('/admin/pengguna?role=student');

        $this->assertDatabaseHas('users', ['email' => 'imp1@sipkl.sch.id', 'role' => UserRole::Student->value]);
        $this->assertDatabaseHas('users', ['email' => 'imp2@sipkl.sch.id', 'role' => UserRole::Student->value]);
        $this->assertDatabaseHas('student_profiles', ['nis' => '990102']);
    }

    public function test_company_import_all_or_nothing_csv_and_template(): void
    {
        // 1. Unduh template XLSX
        $this->actingAs($this->admin)
            ->get('/admin/perusahaan/import/template')
            ->assertOk();

        // 2. File dengan 1 baris koordinat tidak valid -> 0 perusahaan tersimpan
        $badCsv = implode("\n", [
            'name,industry_type,address,phone,email,contact_person,latitude,longitude,radius_meters,max_gps_accuracy_meters',
            'PT Sukses Abadi,IT,Jl. Merdeka 1,021111,hr@sukses.id,Budi,-6.2000,106.8166,150,120',
            'PT Koordinat Salah,IT,Jl. Merdeka 2,021222,hr@salah.id,Ani,999.0000,106.8166,150,120',
        ]);

        $badFile = UploadedFile::fake()->createWithContent('bad_companies.csv', $badCsv);
        $this->actingAs($this->admin)
            ->post('/admin/perusahaan/import', ['file' => $badFile])
            ->assertRedirect()
            ->assertSessionHas('company_import_errors');

        $this->assertDatabaseMissing('companies', ['name' => 'PT Sukses Abadi']);

        // 3. File valid semua -> tersimpan atomik
        $goodCsv = implode("\n", [
            'name,industry_type,address,phone,email,contact_person,latitude,longitude,radius_meters,max_gps_accuracy_meters',
            'PT Sukses Abadi,IT,Jl. Merdeka 1,021111,hr@sukses.id,Budi,-6.2000,106.8166,150,120',
            'CV Cipta Karya,Manufaktur,Jl. Sudirman 2,021333,info@cipta.id,Sari,-6.2100,106.8200,200,100',
        ]);

        $goodFile = UploadedFile::fake()->createWithContent('good_companies.csv', $goodCsv);
        $this->actingAs($this->admin)
            ->post('/admin/perusahaan/import', ['file' => $goodFile])
            ->assertRedirect('/admin/perusahaan');

        $this->assertDatabaseHas('companies', ['name' => 'PT Sukses Abadi', 'radius_meters' => 150]);
        $this->assertDatabaseHas('companies', ['name' => 'CV Cipta Karya', 'radius_meters' => 200]);
    }

    public function test_attendance_gps_radius_accuracy_private_photo_and_early_checkout_rules(): void
    {
        Storage::fake('local');
        $company = $this->placement1->company;

        // Pastikan hari kerja Senin pukul 08:05 WIB
        $monday = Carbon::now('Asia/Jakarta')->next(Carbon::MONDAY)->setTime(8, 5, 0);
        // Pastikan tanggal penempatan mencakup hari Senin ini
        $this->placement1->update([
            'start_date' => $monday->copy()->subDays(10)->toDateString(),
            'end_date' => $monday->copy()->addDays(30)->toDateString(),
        ]);

        Carbon::setTestNow($monday);

        // Buat payload base64 JPEG valid (simulasi capture kamera live)
        $img = imagecreatetruecolor(120, 120);
        ob_start();
        imagejpeg($img, null, 85);
        $jpegBytes = ob_get_clean();
        imagedestroy($img);
        $liveSelfieDataUri = 'data:image/jpeg;base64,'.base64_encode($jpegBytes);

        // 0. Tolak jika hanya unggah file tanpa foto live kamera
        $this->actingAs($this->student1)->post('/siswa/presensi/masuk', [
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
            'accuracy' => 12,
            'photo_file' => UploadedFile::fake()->image('galeri.jpg', 300, 300),
        ])->assertSessionHasErrors('photo_data');

        // 1. Tolak jika di luar radius (jarak ~1.1 km)
        $this->actingAs($this->student1)->post('/siswa/presensi/masuk', [
            'latitude' => $company->latitude + 0.01,
            'longitude' => $company->longitude,
            'accuracy' => 15,
            'photo_data' => $liveSelfieDataUri,
        ])->assertSessionHasErrors('gps');

        // 2. Tolak jika akurasi GPS buruk (> max_gps_accuracy_meters)
        $this->actingAs($this->student1)->post('/siswa/presensi/masuk', [
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
            'accuracy' => 500,
            'photo_data' => $liveSelfieDataUri,
        ])->assertSessionHasErrors('gps');

        // 3. Sukses check-in di dalam radius & akurasi baik dengan foto live kamera
        $this->actingAs($this->student1)->post('/siswa/presensi/masuk', [
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
            'accuracy' => 12,
            'photo_data' => $liveSelfieDataUri,
        ])->assertRedirect('/siswa/presensi');

        $attendance = Attendance::where('placement_id', $this->placement1->id)
            ->whereDate('attendance_date', $monday->toDateString())
            ->firstOrFail();

        $this->assertEquals(AttendanceStatus::Present, $attendance->status);
        $this->assertNotNull($attendance->check_in_photo_path);
        Storage::disk('local')->assertExists($attendance->check_in_photo_path);

        // Policy file privat: pemilik & pembimbing boleh akses, siswa lain ditolak (403)
        $this->actingAs($this->student1)->get("/files/attendances/{$attendance->id}/check_in")->assertOk();
        $this->actingAs($this->schoolSup)->get("/files/attendances/{$attendance->id}/check_in")->assertOk();
        $this->actingAs($this->student2)->get("/files/attendances/{$attendance->id}/check_in")->assertForbidden();

        // 4. Tolak check-out sebelum jam pulang (14:00 < 16:00)
        Carbon::setTestNow($monday->copy()->setTime(14, 0, 0));
        $this->actingAs($this->student1)->post('/siswa/presensi/pulang', [
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
            'accuracy' => 10,
            'photo_data' => $liveSelfieDataUri,
        ])->assertSessionHasErrors('attendance');

        // 5. Sukses check-out pada jam pulang normal (16:05 >= 16:00)
        Carbon::setTestNow($monday->copy()->setTime(16, 5, 0));
        $this->actingAs($this->student1)->post('/siswa/presensi/pulang', [
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
            'accuracy' => 10,
            'photo_data' => $liveSelfieDataUri,
        ])->assertRedirect('/siswa/presensi');

        $attendance->refresh();
        $this->assertNotNull($attendance->check_out_at);
        $this->assertEquals(0, $attendance->early_leave_minutes);

        Carbon::setTestNow();
    }

    public function test_approved_sick_leave_exempts_attendance_and_only_valid_leave_types_allowed(): void
    {
        Storage::fake('local');
        $tuesday = Carbon::now('Asia/Jakarta')->next(Carbon::TUESDAY);
        $this->placement1->update([
            'start_date' => $tuesday->copy()->subDays(10)->toDateString(),
            'end_date' => $tuesday->copy()->addDays(30)->toDateString(),
        ]);

        // Wajib lampirkan bukti & alasan minimal 5 huruf (pesan Bahasa Indonesia, bukan validation.*)
        $this->actingAs($this->student1)->post('/siswa/izin', [
            'type' => LeaveType::Sick->value,
            'start_date' => $tuesday->toDateString(),
            'end_date' => $tuesday->toDateString(),
            'reason' => 'ijin',
        ])->assertSessionHasErrors(['reason', 'attachment']);

        // Ajukan sakit lengkap dengan lampiran bukti -> setujui -> otomatis tercatat status Sick di attendances
        $this->actingAs($this->student1)->post('/siswa/izin', [
            'type' => LeaveType::Sick->value,
            'start_date' => $tuesday->toDateString(),
            'end_date' => $tuesday->toDateString(),
            'reason' => 'Demam tinggi disertai surat dokter',
            'attachment' => UploadedFile::fake()->image('surat_dokter.jpg', 400, 400),
        ])->assertRedirect('/siswa/izin');

        $sickLeave = LeaveRequest::latest('id')->firstOrFail();
        $this->assertNotNull($sickLeave->attachment_path);

        $this->actingAs($this->industrySup)->post("/pembimbingan/izin/{$sickLeave->id}/keputusan", [
            'decision' => 'approve',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'placement_id' => $this->placement1->id,
            'status' => AttendanceStatus::Sick->value,
            'leave_request_id' => $sickLeave->id,
        ]);

        // Jenis terlambat & pulang cepat sudah dihapus -> ditolak validasi
        $this->actingAs($this->student1)->post('/siswa/izin', [
            'type' => 'late',
            'start_date' => $tuesday->copy()->addDay()->toDateString(),
            'reason' => 'Coba terlambat',
            'attachment' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasErrors('type');

        $this->actingAs($this->student1)->post('/siswa/izin', [
            'type' => 'early_leave',
            'start_date' => $tuesday->copy()->addDay()->toDateString(),
            'reason' => 'Coba pulang cepat',
            'attachment' => UploadedFile::fake()->image('bukti2.jpg'),
        ])->assertSessionHasErrors('type');

        // Pengajuan izin yang dibatalkan siswa langsung dihapus permanen dari database & berkas privatnya
        $this->actingAs($this->student1)->post('/siswa/izin', [
            'type' => LeaveType::Permission->value,
            'start_date' => $tuesday->copy()->addDays(2)->toDateString(),
            'end_date' => $tuesday->copy()->addDays(2)->toDateString(),
            'reason' => 'Keperluan keluarga mendadak',
            'attachment' => UploadedFile::fake()->image('surat_ortu.jpg', 300, 300),
        ])->assertRedirect('/siswa/izin');

        $pendingLeave = LeaveRequest::where('type', LeaveType::Permission->value)->latest('id')->firstOrFail();
        $attachmentPath = $pendingLeave->attachment_path;
        Storage::disk('local')->assertExists($attachmentPath);

        $this->actingAs($this->student1)->patch("/siswa/izin/{$pendingLeave->id}/batal")->assertRedirect();
        $this->assertDatabaseMissing('leave_requests', ['id' => $pendingLeave->id]);
        Storage::disk('local')->assertMissing($attachmentPath);
    }

    public function test_journal_workflow_and_approved_locking(): void
    {
        // Jurnal tanpa foto wajib ditolak
        $this->actingAs($this->student1)->post('/siswa/jurnal', [
            'journal_date' => now()->toDateString(),
            'title' => 'Pengembangan Fitur Laporan',
            'activity_description' => 'Mengerjakan query rekap laporan bulanan dan format PDF.',
            'action' => 'submit',
        ])->assertSessionHasErrors('attachments');

        // Lebih dari 1 foto jurnal harus ditolak (maksimal 1 foto)
        $this->actingAs($this->student1)->post('/siswa/jurnal', [
            'journal_date' => now()->toDateString(),
            'title' => 'Pengembangan Fitur Laporan',
            'activity_description' => 'Mengerjakan query rekap laporan bulanan dan format PDF.',
            'action' => 'submit',
            'attachments' => [
                UploadedFile::fake()->image('j1.jpg', 200, 200),
                UploadedFile::fake()->image('j2.jpg', 200, 200),
            ],
        ])->assertSessionHasErrors('attachments');

        // Siswa buat draf -> submit -> revisi -> submit ulang -> approved -> terkunci (403)
        $this->actingAs($this->student1)->post('/siswa/jurnal', [
            'journal_date' => now()->toDateString(),
            'title' => 'Pengembangan Fitur Laporan',
            'activity_description' => 'Mengerjakan query rekap laporan bulanan dan format PDF.',
            'action' => 'submit',
            'attachments' => [
                UploadedFile::fake()->image('jurnal-awal.jpg', 200, 200),
            ],
        ])->assertRedirect('/siswa/jurnal');

        $journal = DailyJournal::where('title', 'Pengembangan Fitur Laporan')->firstOrFail();
        $this->assertEquals(JournalStatus::Submitted, $journal->status);
        $this->assertEquals(1, $journal->attachments()->count());

        // Pembimbing minta revisi
        $this->actingAs($this->schoolSup)->post("/pembimbingan/jurnal/{$journal->id}/review", [
            'action' => 'needs_revision',
            'notes' => 'Tambahkan rincian kompetensi yang dipelajari.',
        ])->assertRedirect();

        $journal->refresh();
        $this->assertEquals(JournalStatus::NeedsRevision, $journal->status);

        // Siswa revisi & kirim ulang (ganti foto lama dengan 1 foto baru -> tetap 1 lampiran)
        $this->actingAs($this->student1)->put("/siswa/jurnal/{$journal->id}", [
            'journal_date' => $journal->journal_date->toDateString(),
            'title' => 'Pengembangan Fitur Laporan (Revisi)',
            'activity_description' => 'Mengerjakan query rekap laporan bulanan, optimasi indeks, dan format PDF.',
            'competencies_learned' => 'SQL Aggregation & DomPDF',
            'action' => 'submit',
            'attachments' => [
                UploadedFile::fake()->image('jurnal-revisi.jpg', 200, 200),
            ],
        ])->assertRedirect('/siswa/jurnal');

        $this->assertEquals(1, $journal->attachments()->count());

        // Pembimbing setujui
        $this->actingAs($this->industrySup)->post("/pembimbingan/jurnal/{$journal->id}/review", [
            'action' => 'approved',
            'notes' => 'Bagus dan rapi.',
        ])->assertRedirect();

        $journal->refresh();
        $this->assertEquals(JournalStatus::Approved, $journal->status);

        // Jurnal approved TIDAK bisa diubah siswa
        $this->actingAs($this->student1)->get("/siswa/jurnal/{$journal->id}/edit")->assertForbidden();
        $this->actingAs($this->student1)->put("/siswa/jurnal/{$journal->id}", [
            'journal_date' => $journal->journal_date->toDateString(),
            'title' => 'Coba Ubah',
            'activity_description' => 'Seharusnya ditolak 403.',
            'action' => 'draft',
        ])->assertForbidden();
    }

    public function test_monitoring_question_snapshot_and_max_1_photo(): void
    {
        Storage::fake('local');
        $questions = MonitoringQuestion::where('is_active', true)->orderBy('sort_order')->get();
        $firstQ = $questions->first();
        $originalText = $firstQ->question_text;

        $answers = [];
        foreach ($questions as $q) {
            $answers[$q->id] = ['rating' => 'good', 'notes' => 'Sangat baik'];
        }

        // Monitoring tanpa foto wajib ditolak
        $this->actingAs($this->schoolSup)->post('/pembimbingan/monitoring', [
            'placement_id' => $this->placement1->id,
            'monitoring_date' => now()->toDateString(),
            'overall_rating' => 'good',
            'progress_notes' => 'Perkembangan sangat baik.',
            'answers' => $answers,
        ])->assertSessionHasErrors('photos');

        // 2 foto harus ditolak (maksimal 1 foto)
        $twoPhotos = [
            UploadedFile::fake()->image('mon1.jpg', 200, 200),
            UploadedFile::fake()->image('mon2.jpg', 200, 200),
        ];

        $this->actingAs($this->schoolSup)->post('/pembimbingan/monitoring', [
            'placement_id' => $this->placement1->id,
            'monitoring_date' => now()->toDateString(),
            'overall_rating' => 'good',
            'progress_notes' => 'Perkembangan sangat baik.',
            'answers' => $answers,
            'photos' => $twoPhotos,
        ])->assertSessionHasErrors('photos');

        // Simpan monitoring valid dengan 1 foto
        $this->actingAs($this->schoolSup)->post('/pembimbingan/monitoring', [
            'placement_id' => $this->placement1->id,
            'monitoring_date' => now()->toDateString(),
            'overall_rating' => 'good',
            'progress_notes' => 'Siswa aktif dan disiplin.',
            'obstacles' => 'Tidak ada kendala berarti.',
            'follow_up' => 'Lanjutkan proyek akhir.',
            'answers' => $answers,
            'photos' => [
                UploadedFile::fake()->image('ok1.jpg', 200, 200),
            ],
        ])->assertRedirect('/pembimbingan/monitoring');

        $monitoring = StudentMonitoring::with(['answers', 'attachments'])->latest()->firstOrFail();
        $this->assertEquals(1, $monitoring->attachments->count());

        // Admin mengubah dan menonaktifkan pertanyaan master -> snapshot tetap menyimpan teks asli
        $firstQ->update(['question_text' => 'Teks Baru Berubah', 'is_active' => false]);

        $this->assertEquals(
            $originalText,
            $monitoring->fresh('answers')->answers->firstWhere('monitoring_question_id', $firstQ->id)->question_text_snapshot
        );
    }

    public function test_weighted_assessment_finalization_and_student_visibility(): void
    {
        $service = app(\App\Services\AssessmentService::class);
        $schoolGroups = $service->getObjectivesWithIndicatorsForPlacement($this->placement1, 'school_supervisor');
        $industryGroups = $service->getObjectivesWithIndicatorsForPlacement($this->placement1, 'industry_supervisor');

        // Pastikan TP 1-2 milik Pembimbing Industri dan TP 3-4 milik Guru Pembimbing
        $this->assertEquals(['1', '2'], $industryGroups->map(fn ($g) => $g['objective']->code)->values()->all());
        $this->assertEquals(['3', '4'], $schoolGroups->map(fn ($g) => $g['objective']->code)->values()->all());

        // Pastikan isolasi tampilan form sesuai peran: Industri hanya lihat TP 1-2, Guru hanya lihat TP 3-4 (+ indikator RPL)
        $this->actingAs($this->industrySup)->get("/pembimbingan/penilaian/{$this->placement1->id}")
            ->assertOk()
            ->assertSee('Menerapkan soft skills yang dibutuhkan dalam dunia kerja')
            ->assertSee('Menerapkan hard skills yang ada pada dunia kerja')
            ->assertDontSee('Penyiapan Kemandirian Kewirausahaan');

        $this->actingAs($this->schoolSup)->get("/pembimbingan/penilaian/{$this->placement1->id}")
            ->assertOk()
            ->assertSee('Pengembangan hard skills sesuai Konsentrasi Keahlian di sekolah')
            ->assertSee('Menganalisis kebutuhan sistem dan alur bisnis aplikasi')
            ->assertSee('Penyiapan Kemandirian Kewirausahaan')
            ->assertDontSee('Menerapkan soft skills yang dibutuhkan dalam dunia kerja');

        // Isi nilai Guru Pembimbing: TP 3 semua 80, TP 4 semua 90 -> rata-rata Guru = (80 + 90) / 2 = 85.00
        $schoolScores = [];
        $schoolRemarks = [];
        foreach ($schoolGroups as $group) {
            $tp = $group['objective'];
            $val = $tp->code === '3' ? 80 : 90;
            $schoolRemarks[$tp->id] = "Keterangan TP {$tp->code} bagus.";
            foreach ($group['indicators'] as $ind) {
                $schoolScores[$ind->id] = ['score' => $val];
            }
        }

        // Isi nilai Pembimbing Industri: TP 1 semua 92, TP 2 semua 98 -> rata-rata Industri = (92 + 98) / 2 = 95.00
        $industryScores = [];
        $industryRemarks = [];
        foreach ($industryGroups as $group) {
            $tp = $group['objective'];
            $val = $tp->code === '1' ? 92 : 98;
            $industryRemarks[$tp->id] = "Keterangan TP {$tp->code} sangat memuaskan.";
            foreach ($group['indicators'] as $ind) {
                $industryScores[$ind->id] = ['score' => $val];
            }
        }

        $this->actingAs($this->schoolSup)->post("/pembimbingan/penilaian/{$this->placement1->id}/simpan", [
            'scores' => $schoolScores,
            'objective_remarks' => $schoolRemarks,
            'notes' => 'Konsisten mengisi jurnal.',
        ])->assertRedirect();

        $this->actingAs($this->industrySup)->post("/pembimbingan/penilaian/{$this->placement1->id}/simpan", [
            'scores' => $industryScores,
            'objective_remarks' => $industryRemarks,
            'notes' => 'Kompetensi teknis memuaskan.',
        ])->assertRedirect();

        $assessment = Assessment::with('objectiveNotes')->where('placement_id', $this->placement1->id)->firstOrFail();
        $this->assertEquals(AssessmentStatus::InReview, $assessment->status);
        $this->assertEquals(85.0, $assessment->school_score_total);
        $this->assertEquals(95.0, $assessment->industry_score_total);
        $this->assertCount(4, $assessment->objectiveNotes);

        // Sebelum final, siswa TIDAK melihat nilai akhir
        $this->actingAs($this->student1)->get('/siswa/performa')
            ->assertOk()
            ->assertSee('belum difinalisasi');

        // Admin memfinalisasi (40% * 85 + 60% * 95 = 34 + 57 = 91.00 -> Predikat A)
        $this->actingAs($this->admin)->post("/pembimbingan/penilaian/{$assessment->id}/finalisasi")
            ->assertRedirect();

        $assessment->refresh();
        $this->assertEquals(AssessmentStatus::Finalized, $assessment->status);
        $this->assertEquals(91.0, $assessment->final_score);
        $this->assertEquals('A', $assessment->grade_letter);

        // Setelah final, siswa melihat nilai akhir & keterangan TP serta dapat mengunduh PDF
        $this->actingAs($this->student1)->get('/siswa/performa')
            ->assertOk()
            ->assertSee('91.00')
            ->assertSee('Keterangan TP 1 sangat memuaskan.');

        $pdfAdmin = $this->actingAs($this->admin)->get("/pembimbingan/penilaian/{$this->placement1->id}/pdf");
        $pdfAdmin->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfAdmin->getContent());

        $pdfStudent = $this->actingAs($this->student1)->get('/siswa/performa/penilaian-pdf');
        $pdfStudent->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfStudent->getContent());

        // Admin menambah & menghapus indikator baru pada TP 3
        $tp3 = AssessmentCategory::where('code', '3')->firstOrFail();
        $this->actingAs($this->admin)->post("/admin/kategori-penilaian/{$tp3->id}/indikator", [
            'code' => '3.99',
            'name' => 'Indikator Tambahan Uji',
        ])->assertRedirect()->assertSessionHas('success');

        $added = \App\Models\AssessmentIndicator::where('code', '3.99')->firstOrFail();
        $this->actingAs($this->admin)->delete("/admin/indikator-penilaian/{$added->id}")
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('assessment_indicators', ['id' => $added->id]);
    }

    public function test_announcements_chat_reports_card_and_pwa_manifest(): void
    {
        // Pengumuman & status baca
        $this->actingAs($this->admin)->post('/pengumuman', [
            'title' => 'Pengumuman Penting Uji',
            'body' => 'Mohon melengkapi jurnal sebelum akhir bulan.',
            'target_scope' => 'all',
        ])->assertRedirect('/pengumuman');

        $ann = Announcement::where('title', 'Pengumuman Penting Uji')->firstOrFail();
        $this->actingAs($this->student1)->get("/pengumuman/{$ann->id}")->assertOk();
        $this->assertDatabaseHas('announcement_reads', [
            'announcement_id' => $ann->id,
            'user_id' => $this->student1->id,
        ]);

        // Chat pribadi 1-on-1 & proteksi Policy non-peserta
        $this->actingAs($this->student1)->post('/chat/start', ['recipient_id' => $this->schoolSup->id])->assertRedirect();
        $conv = Conversation::firstOrFail();

        $this->actingAs($this->student1)->post("/chat/{$conv->id}/send", ['body' => 'Halo Pak, izin bertanya.'])->assertRedirect();
        $this->assertDatabaseHas('messages', ['conversation_id' => $conv->id, 'body' => 'Halo Pak, izin bertanya.']);

        // Siswa lain tidak boleh mengirim ke percakapan orang lain
        $this->actingAs($this->student2)->post("/chat/{$conv->id}/send", ['body' => 'Menyusup'])->assertForbidden();

        // Siswa tidak boleh menutup percakapan (khusus Admin)
        $this->actingAs($this->student1)->patch("/chat/{$conv->id}/close")->assertForbidden();

        // Admin memulai chat dengan siswa -> tutup chat -> pesan ditolak -> buka kembali -> kirim sukses
        $this->actingAs($this->admin)->post('/chat/start', ['recipient_id' => $this->student1->id])->assertRedirect();
        $adminConv = Conversation::latest('id')->firstOrFail();

        $this->actingAs($this->admin)->patch("/chat/{$adminConv->id}/close")->assertRedirect();
        $this->assertTrue($adminConv->fresh()->isClosed());

        $this->actingAs($this->student1)->post("/chat/{$adminConv->id}/send", ['body' => 'Coba saat tutup'])->assertForbidden();
        $this->actingAs($this->admin)->post("/chat/{$adminConv->id}/send", ['body' => 'Coba saat tutup'])->assertForbidden();

        $this->actingAs($this->admin)->patch("/chat/{$adminConv->id}/reopen")->assertRedirect();
        $this->assertFalse($adminConv->fresh()->isClosed());
        $this->actingAs($this->student1)->post("/chat/{$adminConv->id}/send", ['body' => 'Kirim lagi setelah dibuka'])->assertRedirect();

        // Laporan PDF & CSV
        $this->actingAs($this->admin)->get('/laporan/presensi?period_type=monthly&date='.now()->toDateString().'&format=csv')
            ->assertOk();
        $this->actingAs($this->admin)->get('/laporan/presensi?period_type=monthly&date='.now()->toDateString().'&format=pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Laporan jurnal detail per siswa PDF + blok tanda tangan
        $this->actingAs($this->schoolSup)->get("/laporan/jurnal/{$this->placement1->id}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Kartu Siswa Portrait 2:3 HTML & PDF
        $this->actingAs($this->student1)->get('/siswa/kartu-siswa')->assertOk();
        $this->actingAs($this->student1)->get('/siswa/kartu-siswa/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // PWA Manifest
        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertJsonStructure(['name', 'short_name', 'start_url', 'display', 'icons']);
    }

    public function test_dashboard_attendance_map_scoping_by_role(): void
    {
        $company2 = \App\Models\Company::where('name', 'CV Karya Mandiri Teknologi')->firstOrFail();
        $period = \App\Models\InternshipPeriod::where('is_active', true)->firstOrFail();

        $otherGuru = User::create([
            'name' => 'Guru Lain',
            'email' => 'guru.lain@sipkl.sch.id',
            'password' => bcrypt('password123'),
            'role' => UserRole::SchoolSupervisor,
            'is_active' => true,
        ]);

        $otherStudent = User::create([
            'name' => 'Siswa Industri Lain',
            'email' => 'siswa.lain@sipkl.sch.id',
            'password' => bcrypt('password123'),
            'role' => UserRole::Student,
            'is_active' => true,
        ]);

        $otherPlacement = InternshipPlacement::create([
            'internship_period_id' => $period->id,
            'student_id' => $otherStudent->id,
            'company_id' => $company2->id,
            'school_supervisor_id' => $otherGuru->id,
            'industry_supervisor_id' => null,
            'start_date' => $period->start_date,
            'end_date' => $period->end_date,
            'leave_approver_role' => 'both',
            'status' => \App\Enums\PlacementStatus::Active,
        ]);

        Attendance::create([
            'placement_id' => $otherPlacement->id,
            'student_id' => $otherStudent->id,
            'attendance_date' => today()->toDateString(),
            'status' => AttendanceStatus::Present,
            'check_in_at' => now(),
            'check_in_lat' => $company2->latitude,
            'check_in_lng' => $company2->longitude,
            'check_in_accuracy' => 12,
            'check_in_distance_m' => 5,
        ]);

        Attendance::updateOrCreate(
            ['placement_id' => $this->placement1->id, 'attendance_date' => today()->toDateString()],
            [
                'student_id' => $this->student1->id,
                'status' => AttendanceStatus::Present,
                'check_in_at' => now(),
                'check_in_lat' => $this->placement1->company->latitude,
                'check_in_lng' => $this->placement1->company->longitude,
                'check_in_accuracy' => 10,
                'check_in_distance_m' => 8,
            ]
        );

        // Admin melihat semua siswa pada peta
        $this->actingAs($this->admin)->get('/')
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('Siswa Industri Lain');

        // Guru pembimbing 1 hanya melihat siswa yang diampu
        $this->actingAs($this->schoolSup)->get('/')
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertDontSee('Siswa Industri Lain');

        // Pembimbing industri 1 hanya melihat siswa di industrinya
        $this->actingAs($this->industrySup)->get('/')
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertDontSee('Siswa Industri Lain');
    }

    public function test_bulk_student_placement_plotting(): void
    {
        $period = \App\Models\InternshipPeriod::where('is_active', true)->firstOrFail();
        $company2 = \App\Models\Company::where('name', 'CV Karya Mandiri Teknologi')->firstOrFail();

        $sA = User::create([
            'name' => 'Siswa Massal A',
            'email' => 'massal.a@sipkl.sch.id',
            'password' => bcrypt('password123'),
            'role' => UserRole::Student,
            'is_active' => true,
        ]);
        $sB = User::create([
            'name' => 'Siswa Massal B',
            'email' => 'massal.b@sipkl.sch.id',
            'password' => bcrypt('password123'),
            'role' => UserRole::Student,
            'is_active' => true,
        ]);

        // Plotting 2 siswa baru + 1 siswa yang sudah ditempatkan -> 2 masuk, 1 dilewati aman
        $this->actingAs($this->admin)->post('/admin/penempatan', [
            'internship_period_id' => $period->id,
            'student_ids' => [$sA->id, $sB->id, $this->student1->id],
            'company_id' => $company2->id,
            'school_supervisor_id' => $this->schoolSup->id,
            'start_date' => $period->start_date->toDateString(),
            'end_date' => $period->end_date->toDateString(),
            'leave_approver_role' => 'both',
            'status' => 'active',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('internship_placements', [
            'internship_period_id' => $period->id,
            'student_id' => $sA->id,
            'company_id' => $company2->id,
        ]);
        $this->assertDatabaseHas('internship_placements', [
            'internship_period_id' => $period->id,
            'student_id' => $sB->id,
            'company_id' => $company2->id,
        ]);
    }

    public function test_sync_national_holidays_by_year_and_idempotency(): void
    {
        // Bersihkan seed hari libur dinamis agar jumlah tahun 2026 selalu deterministik di tanggal mana pun
        \App\Models\Holiday::whereYear('date', 2026)->where('scope', 'national')->delete();

        // Simulasikan API eksternal gagal -> otomatis pakai dataset resmi SKB 3 Menteri bawaan
        \Illuminate\Support\Facades\Http::fake([
            '*' => \Illuminate\Support\Facades\Http::response([], 503),
        ]);

        // Sinkron pertama kali untuk 2026 (tanpa cuti bersama = 17 hari libur nasional)
        $this->actingAs($this->admin)->post('/admin/hari-libur/sinkron', [
            'year' => 2026,
        ])->assertRedirect(route('admin.holidays.index', ['year' => 2026]))
            ->assertSessionHas('success');

        $countFirst = \App\Models\Holiday::whereYear('date', 2026)
            ->where('scope', 'national')
            ->count();
        $this->assertEquals(17, $countFirst);

        // Sinkron ulang tahun yang sama -> tidak boleh membuat duplikat
        $this->actingAs($this->admin)->post('/admin/hari-libur/sinkron', [
            'year' => 2026,
        ])->assertRedirect(route('admin.holidays.index', ['year' => 2026]))
            ->assertSessionHas('success');

        $countSecond = \App\Models\Holiday::whereYear('date', 2026)
            ->where('scope', 'national')
            ->count();
        $this->assertEquals(17, $countSecond);

        // Sinkron dengan Cuti Bersama -> total bertambah menjadi 25 tanggal
        $this->actingAs($this->admin)->post('/admin/hari-libur/sinkron', [
            'year' => 2026,
            'include_collective_leave' => '1',
        ])->assertRedirect(route('admin.holidays.index', ['year' => 2026]))
            ->assertSessionHas('success');

        $countWithCollective = \App\Models\Holiday::whereYear('date', 2026)
            ->where('scope', 'national')
            ->count();
        $this->assertEquals(25, $countWithCollective);
    }

    public function test_security_and_logic_audit_regression_guards(): void
    {
        Storage::fake('local');

        // 1. Base64 HTML payload yang menyamar sebagai image/jpeg harus ditolak (pencegahan Stored XSS)
        $monday = Carbon::now('Asia/Jakarta')->next(Carbon::MONDAY)->setTime(8, 5, 0);
        $this->placement1->update([
            'start_date' => $monday->copy()->subDays(10)->toDateString(),
            'end_date' => $monday->copy()->addDays(30)->toDateString(),
        ]);
        Carbon::setTestNow($monday);
        $fakeHtmlPayload = 'data:image/jpeg;base64,'.base64_encode(str_repeat('<script>alert(1)</script>', 10));
        $this->actingAs($this->student1)->post('/siswa/presensi/masuk', [
            'latitude' => $this->placement1->company->latitude,
            'longitude' => $this->placement1->company->longitude,
            'accuracy' => 10,
            'photo_data' => $fakeHtmlPayload,
        ])->assertSessionHasErrors('photo');
        Carbon::setTestNow();

        // 2. Jurnal Draft tidak boleh direview pembimbing, dan NeedsRevision tidak boleh diturunkan jadi Draft agar dihapus
        $this->actingAs($this->student1)->post('/siswa/jurnal', [
            'journal_date' => now()->toDateString(),
            'title' => 'Draf Rahasia Siswa',
            'activity_description' => 'Catatan sementara yang belum dikirim ke pembimbing.',
            'action' => 'draft',
            'attachments' => [
                UploadedFile::fake()->image('draft-rahasia.jpg', 200, 200),
            ],
        ])->assertRedirect('/siswa/jurnal');

        $draftJournal = DailyJournal::where('title', 'Draf Rahasia Siswa')->firstOrFail();
        $this->actingAs($this->schoolSup)->post("/pembimbingan/jurnal/{$draftJournal->id}/review", [
            'action' => 'approved',
        ])->assertForbidden();

        // Kirim lalu minta revisi -> coba simpan sebagai draft -> status tetap NeedsRevision & delete ditolak
        $draftJournal->update(['status' => JournalStatus::NeedsRevision]);
        $this->actingAs($this->student1)->put("/siswa/jurnal/{$draftJournal->id}", [
            'journal_date' => $draftJournal->journal_date->toDateString(),
            'title' => 'Draf Rahasia Siswa',
            'activity_description' => 'Mencoba menurunkan status ke draft agar bisa dihapus.',
            'action' => 'draft',
        ])->assertRedirect('/siswa/jurnal');

        $this->assertEquals(JournalStatus::NeedsRevision, $draftJournal->fresh()->status);
        $this->actingAs($this->student1)->delete("/siswa/jurnal/{$draftJournal->id}")->assertForbidden();

        // 3. Pembimbing industri bisa menerbitkan pengumuman cakupan 'company' tanpa mengirim target_company_id,
        //    dan siswa di perusahaan tersebut bisa membukanya (200 OK)
        $this->actingAs($this->industrySup)->post('/pengumuman', [
            'title' => 'Info Briefing Pagi Industri',
            'body' => 'Seluruh peserta PKL wajib hadir briefing pukul 07.45 WIB.',
            'target_scope' => 'company',
        ])->assertRedirect('/pengumuman');

        $industryAnnouncement = \App\Models\Announcement::where('title', 'Info Briefing Pagi Industri')->firstOrFail();
        $this->actingAs($this->student1)->get("/pengumuman/{$industryAnnouncement->id}")->assertOk();

        // 4. Ekspor CSV presensi harian bekerja pada SQLite & menetralkan formula Excel (=, +, -, @)
        $this->student1->update(['name' => '=CMD|Andi']);
        $todayStr = now()->toDateString();
        Attendance::updateOrCreate(
            ['placement_id' => $this->placement1->id, 'attendance_date' => $todayStr],
            ['student_id' => $this->student1->id, 'status' => AttendanceStatus::Present]
        );

        $csvResponse = $this->actingAs($this->admin)->get("/laporan/presensi?period_type=daily&date={$todayStr}&format=csv");
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString("'=CMD|Andi", $csvContent);

        // 5. Admin tidak boleh menonaktifkan atau mengubah peran akunnya sendiri (anti self-lockout)
        $this->actingAs($this->admin)->put("/admin/pengguna/{$this->admin->id}", [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => UserRole::Admin->value,
            'is_active' => 0,
        ])->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->is_active);

        // 6. User::activePlacement tetap mengembalikan penempatan aktif meski ada penempatan batal/selesai yang lebih baru
        $otherPeriod = \App\Models\InternshipPeriod::create([
            'name' => 'Periode Mendatang',
            'academic_year' => '2027/2028',
            'start_date' => now()->addYear()->toDateString(),
            'end_date' => now()->addYear()->addMonths(3)->toDateString(),
            'is_active' => false,
        ]);
        \App\Models\InternshipPlacement::create([
            'internship_period_id' => $otherPeriod->id,
            'student_id' => $this->student1->id,
            'company_id' => $this->placement1->company_id,
            'start_date' => now()->addYear()->toDateString(),
            'end_date' => now()->addYear()->addMonths(3)->toDateString(),
            'status' => \App\Enums\PlacementStatus::Cancelled,
            'leave_approver_role' => 'both',
        ]);
        $this->assertEquals($this->placement1->id, $this->student1->fresh()->activePlacement?->id);
    }

    public function test_supervisor_visit_crud_access_and_sppd_pdf(): void
    {
        Storage::fake('local');

        $company = $this->placement1->company;

        // 1. Pembimbing industri & siswa ditolak akses ke Kunjungan Pembimbing
        $this->actingAs($this->industrySup)->get('/pembimbingan/kunjungan')->assertForbidden();
        $this->actingAs($this->student1)->get('/pembimbingan/kunjungan')->assertForbidden();

        // 2. Guru pembimbing mencatat kunjungan Monitoring Siswa
        $this->actingAs($this->schoolSup)->post('/pembimbingan/kunjungan', [
            'activity_type' => \App\Enums\VisitActivityType::Monitoring->value,
            'visit_date' => '2026-11-20',
            'duration_days' => 1,
            'nip' => '198810172022211008',
            'rank_grade' => 'Penata Muda / IIIa',
            'company_id' => $company->id,
            'issue_city' => 'Pati',
            'activity_report' => 'Telah dilakukan Monitoring murid PKL periode 1 September 2026 - 31 Desember 2026 di '.$company->name,
            'photo' => UploadedFile::fake()->image('kunjungan.jpg', 800, 600),
        ])->assertRedirect('/pembimbingan/kunjungan')->assertSessionHas('success');

        $visit = \App\Models\SupervisorVisit::latest('id')->firstOrFail();
        $this->assertEquals($company->name, $visit->destination_name);
        $this->assertEquals('1 (satu) Hari', $visit->durationLabel());
        Storage::disk('local')->assertExists($visit->photo_path);

        // 3. Guru & Admin dapat membuka foto privat & mencetak SPPD PDF; Industri & Siswa ditolak 403
        $this->actingAs($this->schoolSup)->get("/files/visits/{$visit->id}")->assertOk();
        $this->actingAs($this->admin)->get("/files/visits/{$visit->id}")->assertOk();
        $this->actingAs($this->industrySup)->get("/files/visits/{$visit->id}")->assertForbidden();

        $this->actingAs($this->schoolSup)->get("/pembimbingan/kunjungan/{$visit->id}/sppd")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin)->get("/pembimbingan/kunjungan/{$visit->id}/sppd")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin)->get('/pembimbingan/kunjungan')
            ->assertOk()
            ->assertSee($company->name)
            ->assertSee($this->schoolSup->name);

        // 4. Penjajakan ke perusahaan baru (tanpa company_id) + hapus membersihkan file privat
        $this->actingAs($this->schoolSup)->post('/pembimbingan/kunjungan', [
            'activity_type' => \App\Enums\VisitActivityType::Exploration->value,
            'visit_date' => '2026-11-22',
            'duration_days' => 2,
            'destination_name' => 'Win Art Foto & Video',
            'destination_address' => 'Jl. Kendeng Barat I No.3A, Semarang',
            'issue_city' => 'Pati',
            'activity_report' => 'Penjajakan kerja sama tempat PKL untuk periode berikutnya.',
            'photo' => UploadedFile::fake()->image('penjajakan.jpg', 600, 600),
        ])->assertRedirect('/pembimbingan/kunjungan');

        $explorationVisit = \App\Models\SupervisorVisit::where('destination_name', 'Win Art Foto & Video')->firstOrFail();
        $this->assertEquals('2 (dua) Hari', $explorationVisit->durationLabel());
        $explorationPhoto = $explorationVisit->photo_path;

        $this->actingAs($this->schoolSup)->delete("/pembimbingan/kunjungan/{$explorationVisit->id}")
            ->assertRedirect('/pembimbingan/kunjungan');
        $this->assertDatabaseMissing('supervisor_visits', ['id' => $explorationVisit->id]);
        Storage::disk('local')->assertMissing($explorationPhoto);
    }

    public function test_assessment_import_bulk_and_single_sheet_templates(): void
    {
        // 1. Template XLSX massal & per siswa dapat diunduh
        $this->actingAs($this->industrySup)->get('/pembimbingan/penilaian/import/template')
            ->assertOk()
            ->assertHeader('content-disposition');

        $this->actingAs($this->schoolSup)->get("/pembimbingan/penilaian/{$this->placement1->id}/import/template")
            ->assertOk()
            ->assertHeader('content-disposition');

        // 2. Import massal gagal (all-or-nothing) bila nilai di luar rentang 0-100
        $nis1 = $this->student1->studentProfile->nis;
        $badCsv = implode("\n", [
            'nis,1.1,1.2,1.3,1.4,1.5,1.6,1.7,1.8,1.9,2.1,2.2,2.3,keterangan_tp_1,keterangan_tp_2,catatan_pembimbing_industri',
            "{$nis1},120,90,90,90,90,90,90,90,90,95,95,95,Bagus,Mantap,Catatan industri",
        ]);
        $badFile = UploadedFile::fake()->createWithContent('bad_scores.csv', $badCsv);
        $this->actingAs($this->industrySup)->post('/pembimbingan/penilaian/import', [
            'file' => $badFile,
        ])->assertRedirect('/pembimbingan/penilaian')->assertSessionHas('import_errors');

        $this->assertDatabaseMissing('assessments', ['placement_id' => $this->placement1->id]);

        // 3. Import massal valid oleh Pembimbing Industri (TP 1 = 90, TP 2 = 96 -> rata-rata Industri = 93.00)
        // Baris kedua (siswa2) dibiarkan kosong nilainya -> harus dilewati dengan aman
        $nis2 = User::where('email', 'dewi@sipkl.sch.id')->firstOrFail()->studentProfile->nis;
        $goodBulkCsv = implode("\n", [
            'nis,nama_siswa,1.1 - Komunikasi,1.2,1.3,1.4,1.5,1.6,1.7,1.8,1.9,2.1,2.2,2.3,Keterangan TP 1,Keterangan TP 2,Catatan Pembimbing Industri',
            "{$nis1},Andi Pratama,90,90,90,90,90,90,90,90,90,96,96,96,Soft skill sangat baik,Hard skill memuaskan,Siap kerja di industri",
            "{$nis2},Dewi Lestari,,,,,,,,,,,,,,,",
        ]);
        $goodBulkFile = UploadedFile::fake()->createWithContent('industri_tp1_2.csv', $goodBulkCsv);
        $this->actingAs($this->industrySup)->post('/pembimbingan/penilaian/import', [
            'file' => $goodBulkFile,
        ])->assertRedirect('/pembimbingan/penilaian')->assertSessionHas('success');

        $assessment = Assessment::with('objectiveNotes')->where('placement_id', $this->placement1->id)->firstOrFail();
        $this->assertEquals(93.0, $assessment->industry_score_total);
        $this->assertEquals('Siap kerja di industri', $assessment->industry_notes);
        $this->assertEquals('Soft skill sangat baik', $assessment->objectiveNotes->firstWhere('objective_code_snapshot', '1')?->remarks);

        // 4. Import lembar vertikal 1 siswa (format persis tabel contoh) oleh Guru Pembimbing (TP 3 = 82, TP 4 = 88 -> rata-rata Guru = 85.00)
        $verticalCsv = implode("\n", [
            'Nama Siswa,:,Andi Pratama',
            'NIS,:,'.$nis1,
            'No.,Kode,Tujuan Pembelajaran/Indikator,Nilai,Keterangan',
            '3,,Pengembangan hard skills sesuai Konsentrasi Keahlian di sekolah,,Kompetensi RPL baik',
            ',3.1.,Menganalisis kebutuhan sistem,82,',
            ',3.2.,Merancang basis data,82,',
            ',3.3.,Mengembangkan antarmuka pengguna,82,',
            ',3.4.,Menerapkan pemrograman backend,82,',
            ',3.5.,Melakukan pengujian dan dokumentasi,82,',
            '4,,Penyiapan Kemandirian Kewirausahaan,,SWOT sangat jelas',
            ',4.1,Mampu menganalisa SWOT tempat PKL,88,',
            ',4.2,Mampu membuat rencana usaha mandiri,88,',
            ',4.3,Mampu menganalisa SWOT usaha yang akan dibuat,88,',
            ',,Catatan Guru Pembimbing,Terus tingkatkan portofolio,',
        ]);
        $verticalFile = UploadedFile::fake()->createWithContent('guru_tp3_4.csv', $verticalCsv);
        $this->actingAs($this->schoolSup)->post("/pembimbingan/penilaian/{$this->placement1->id}/import", [
            'file' => $verticalFile,
        ])->assertRedirect("/pembimbingan/penilaian/{$this->placement1->id}")->assertSessionHas('success');

        $assessment->refresh();
        $this->assertEquals(85.0, $assessment->school_score_total);
        $this->assertEquals('Terus tingkatkan portofolio', $assessment->school_notes);
        // Nilai akhir: 40% * 85 + 60% * 93 = 34 + 55.8 = 89.80 (Predikat B)
        $this->assertEquals(89.8, $assessment->final_score);
        $this->assertEquals('B', $assessment->grade_letter);
    }

    public function test_school_supervisor_can_enter_industry_scores_with_stamped_evidence(): void
    {
        Storage::fake('local');

        $service = app(\App\Services\AssessmentService::class);
        $industryGroups = $service->getObjectivesWithIndicatorsForPlacement($this->placement1, 'industry_supervisor');

        $industryScores = [];
        $industryRemarks = [];
        foreach ($industryGroups as $group) {
            $industryRemarks[$group['objective']->id] = 'Diisi dari lembar berstempel DUDI';
            foreach ($group['indicators'] as $ind) {
                $industryScores[$ind->id] = ['score' => 90];
            }
        }

        // 1. Tab mode=industry terbuka untuk Guru Pembimbing
        $this->actingAs($this->schoolSup)->get("/pembimbingan/penilaian/{$this->placement1->id}?mode=industry")
            ->assertOk()
            ->assertSee('Mode Mewakili Pembimbing Industri')
            ->assertSee('Menerapkan soft skills yang dibutuhkan dalam dunia kerja');

        // 2. Guru Pembimbing input TP 1-2 TANPA foto bukti -> langsung berhasil (bukti bersifat opsional)
        $this->actingAs($this->schoolSup)->post("/pembimbingan/penilaian/{$this->placement1->id}/simpan", [
            'evaluator_role' => 'industry_supervisor',
            'scores' => $industryScores,
            'objective_remarks' => $industryRemarks,
            'notes' => 'Diserahkan langsung saat penarikan.',
        ])->assertRedirect("/pembimbingan/penilaian/{$this->placement1->id}")
            ->assertSessionHas('success');

        $assessment = Assessment::where('placement_id', $this->placement1->id)->firstOrFail();
        $this->assertTrue($assessment->industry_entered_by_school);
        $this->assertEquals(90.0, $assessment->industry_score_total);
        $this->assertNull($assessment->industry_evidence_path);

        // 3. Guru Pembimbing tetap bisa melampirkan foto bukti secara opsional & file tersimpan privat
        foreach ($industryScores as $indId => $item) {
            $industryScores[$indId] = ['score' => 92];
        }
        $this->actingAs($this->schoolSup)->post("/pembimbingan/penilaian/{$this->placement1->id}/simpan", [
            'evaluator_role' => 'industry_supervisor',
            'scores' => $industryScores,
            'objective_remarks' => $industryRemarks,
            'notes' => 'Dilengkapi foto bukti.',
            'industry_evidence' => UploadedFile::fake()->image('lembar-berstempel.jpg', 800, 1000),
        ])->assertRedirect("/pembimbingan/penilaian/{$this->placement1->id}")
            ->assertSessionHas('success');

        $assessment->refresh();
        $this->assertEquals(92.0, $assessment->industry_score_total);
        $this->assertNotNull($assessment->industry_evidence_path);
        Storage::disk('local')->assertExists($assessment->industry_evidence_path);

        // 4. Admin & Guru dapat membuka bukti privat; Siswa (sebelum final) ditolak 403
        $this->actingAs($this->admin)->get("/files/assessments/{$assessment->id}/bukti-industri")->assertOk();
        $this->actingAs($this->schoolSup)->get("/files/assessments/{$assessment->id}/bukti-industri")->assertOk();
        $this->actingAs($this->student1)->get("/files/assessments/{$assessment->id}/bukti-industri")->assertForbidden();

        // 5. Guru Pembimbing dapat mengunduh template massal & mengimport Excel/CSV TP 1-2 untuk SEMUA siswa bimbingannya sekaligus
        $this->actingAs($this->schoolSup)->get('/pembimbingan/penilaian/import/template?scope_role=industry_supervisor')
            ->assertOk()
            ->assertHeader('content-disposition');

        $nis1 = $this->student1->studentProfile->nis;
        $student2 = User::where('email', 'dewi@sipkl.sch.id')->firstOrFail();
        $nis2 = $student2->studentProfile->nis;

        $bulkIndustryCsv = implode("\n", [
            'nis,1.1,1.2,1.3,1.4,1.5,1.6,1.7,1.8,1.9,2.1,2.2,2.3,Keterangan TP 1,Keterangan TP 2,Catatan Pembimbing Industri',
            "{$nis1},88,88,88,88,88,88,88,88,88,94,94,94,Baik sekali,Kompeten,Rekomendasi DUDI",
            "{$nis2},84,84,84,84,84,84,84,84,84,90,90,90,Disiplin,Terampil,Cukup baik",
        ]);
        $bulkFile = UploadedFile::fake()->createWithContent('guru_import_industri_semua_siswa.csv', $bulkIndustryCsv);

        $this->actingAs($this->schoolSup)->post('/pembimbingan/penilaian/import', [
            'scope_role' => 'industry_supervisor',
            'file' => $bulkFile,
        ])->assertRedirect('/pembimbingan/penilaian')->assertSessionHas('success');

        $assessment->refresh();
        $this->assertEquals(91.0, $assessment->industry_score_total); // (88 + 94) / 2
        $this->assertTrue($assessment->industry_entered_by_school);

        $assessment2 = Assessment::where('student_id', $student2->id)->firstOrFail();
        $this->assertEquals(87.0, $assessment2->industry_score_total); // (84 + 90) / 2
        $this->assertTrue($assessment2->industry_entered_by_school);
    }

    public function test_company_shift_mode_overnight_and_weekly_shift_off(): void
    {
        Storage::fake('local');

        $company = $this->placement1->company;
        $student2 = User::where('email', 'dewi@sipkl.sch.id')->firstOrFail();
        $placement2 = InternshipPlacement::where('student_id', $student2->id)->firstOrFail();

        // 1. Admin mengaktifkan Mode Shift (tetap masuk libur nasional, maks 1 hari Libur Shift/minggu)
        $this->actingAs($this->admin)->put("/admin/jadwal-kerja/mode/{$company->id}", [
            'work_schedule_mode' => 'shift',
            'ignore_national_holidays' => '1',
            'max_weekly_off_days' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $company->refresh();
        $this->assertTrue($company->isShiftMode());
        $this->assertTrue($company->ignore_national_holidays);

        // Tambah Shift Malam lintas hari (22:00 - 06:00)
        $this->actingAs($this->admin)->post("/admin/jadwal-kerja/shift/{$company->id}", [
            'name' => 'Shift Malam',
            'start_time' => '22:00',
            'end_time' => '06:00',
            'late_tolerance_minutes' => 15,
            'check_in_open_before_minutes' => 60,
            'check_in_close_after_minutes' => 120,
            'check_out_close_after_minutes' => 180,
        ])->assertRedirect()->assertSessionHas('success');

        $shiftPagi = \App\Models\CompanyShift::where('company_id', $company->id)->where('name', 'Shift Pagi')->firstOrFail();
        $shiftSiang = \App\Models\CompanyShift::where('company_id', $company->id)->where('name', 'Shift Siang')->firstOrFail();
        $shiftMalam = \App\Models\CompanyShift::where('company_id', $company->id)->where('name', 'Shift Malam')->firstOrFail();
        $this->assertTrue($shiftMalam->is_overnight);

        // Pastikan periode penempatan mencakup hari Minggu & Senin pekan depan + tambahkan Hari Libur Nasional pada hari Minggu tsb
        $sunday = Carbon::now('Asia/Jakarta')->next(Carbon::SUNDAY);
        $this->placement1->update([
            'start_date' => $sunday->copy()->subDays(10)->toDateString(),
            'end_date' => $sunday->copy()->addDays(30)->toDateString(),
        ]);
        $placement2->update([
            'start_date' => $sunday->copy()->subDays(10)->toDateString(),
            'end_date' => $sunday->copy()->addDays(30)->toDateString(),
        ]);
        \App\Models\Holiday::firstOrCreate(
            ['date' => $sunday->toDateString(), 'name' => 'Libur Nasional Uji Shift'],
            ['scope' => 'national', 'company_id' => null]
        );

        $fakeImg = UploadedFile::fake()->image('shift_selfie.jpg', 120, 120);
        $liveSelfie = 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($fakeImg->getRealPath()));

        // 2. Anti-curang: pukul 07:10 tidak boleh memilih Shift Siang (14:00)
        Carbon::setTestNow($sunday->copy()->setTime(7, 10, 0));
        $this->actingAs($this->student1)->post('/siswa/presensi/masuk', [
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
            'accuracy' => 12,
            'photo_data' => $liveSelfie,
            'company_shift_id' => $shiftSiang->id,
        ])->assertSessionHasErrors('attendance');

        // 3. Siswa 1 masuk Shift Pagi di hari Minggu + tanggal merah (diizinkan karena mode shift & ignore_national_holidays)
        $this->actingAs($this->student1)->post('/siswa/presensi/masuk', [
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
            'accuracy' => 12,
            'photo_data' => $liveSelfie,
            'company_shift_id' => $shiftPagi->id,
        ])->assertRedirect('/siswa/presensi')->assertSessionHas('success');

        $att1 = Attendance::where('placement_id', $this->placement1->id)
            ->whereDate('attendance_date', $sunday->toDateString())
            ->firstOrFail();
        $this->assertEquals(AttendanceStatus::Present, $att1->status);
        $this->assertEquals('Shift Pagi', $att1->shift_name_snapshot);

        // 4. Siswa 2 di perusahaan yang SAMA masuk Shift Malam pukul 22:10, lalu pulang BESOK PAGI pukul 06:10 (lintas hari!)
        Carbon::setTestNow($sunday->copy()->setTime(22, 10, 0));
        $this->actingAs($student2)->post('/siswa/presensi/masuk', [
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
            'accuracy' => 12,
            'photo_data' => $liveSelfie,
            'company_shift_id' => $shiftMalam->id,
        ])->assertRedirect('/siswa/presensi')->assertSessionHas('success');

        $monday = $sunday->copy()->addDay();
        Carbon::setTestNow($monday->copy()->setTime(6, 10, 0));
        $this->actingAs($student2)->post('/siswa/presensi/pulang', [
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
            'accuracy' => 12,
            'photo_data' => $liveSelfie,
        ])->assertRedirect('/siswa/presensi')->assertSessionHas('success');

        $att2 = Attendance::where('placement_id', $placement2->id)
            ->whereDate('attendance_date', $sunday->toDateString())
            ->firstOrFail();
        $this->assertNotNull($att2->check_out_at);
        $this->assertEquals('Shift Malam', $att2->shift_name_snapshot);
        $this->assertTrue($att2->shift_is_overnight);

        // 5. Libur Shift (Off) & batas kuota 1x/minggu + fitur batalkan
        Carbon::setTestNow($monday->copy()->setTime(8, 0, 0));
        $this->actingAs($this->student1)->post('/siswa/presensi/libur-shift', [
            'notes' => 'Jadwal off rutin Senin',
        ])->assertRedirect('/siswa/presensi')->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'placement_id' => $this->placement1->id,
            'status' => AttendanceStatus::ShiftOff->value,
        ]);

        // Hari Selasa di minggu yang sama -> ditolak karena batas 1 hari/minggu sudah habis
        $tuesday = $monday->copy()->addDay();
        Carbon::setTestNow($tuesday->copy()->setTime(8, 0, 0));
        $this->actingAs($this->student1)->post('/siswa/presensi/libur-shift')
            ->assertSessionHasErrors('attendance');

        // Kembali ke Senin: batalkan Libur Shift -> terhapus bersih
        Carbon::setTestNow($monday->copy()->setTime(8, 5, 0));
        $this->actingAs($this->student1)->delete('/siswa/presensi/libur-shift')
            ->assertRedirect('/siswa/presensi')->assertSessionHas('success');

        $this->assertDatabaseMissing('attendances', [
            'placement_id' => $this->placement1->id,
            'status' => AttendanceStatus::ShiftOff->value,
        ]);

        Carbon::setTestNow();
    }

    public function test_attendance_selfie_compression_and_old_photo_pruning(): void
    {
        Storage::fake('local');

        $fileService = app(\App\Services\PrivateFileService::class);

        // 1. Uji kompresi otomatis sisi server (gambar besar 1200x900 -> diperkecil <= 640px)
        $largeImg = UploadedFile::fake()->image('large_selfie.png', 1200, 900);
        $largeDataUri = 'data:image/png;base64,'.base64_encode((string) file_get_contents($largeImg->getRealPath()));
        $storedPath = $fileService->storeBase64Image($largeDataUri, 'attendances/test');
        Storage::disk('local')->assertExists($storedPath);

        if (function_exists('getimagesizefromstring') && function_exists('imagecreatefromstring')) {
            $savedBin = Storage::disk('local')->get($storedPath);
            $dim = getimagesizefromstring($savedBin);
            $this->assertLessThanOrEqual(640, max($dim[0], $dim[1]));
        }

        // 2. Siapkan 2 catatan presensi: 45 hari lalu (lama) dan 5 hari lalu (baru)
        $oldIn = $fileService->storeBase64Image($largeDataUri, 'attendances/old');
        $oldOut = $fileService->storeBase64Image($largeDataUri, 'attendances/old');
        $newIn = $fileService->storeBase64Image($largeDataUri, 'attendances/new');

        $oldAtt = Attendance::create([
            'placement_id' => $this->placement1->id,
            'student_id' => $this->student1->id,
            'attendance_date' => now()->subDays(45)->toDateString(),
            'status' => AttendanceStatus::Present,
            'check_in_at' => now()->subDays(45)->setTime(7, 55),
            'check_in_photo_path' => $oldIn,
            'check_out_at' => now()->subDays(45)->setTime(16, 5),
            'check_out_photo_path' => $oldOut,
            'is_manual' => false,
        ]);

        $newAtt = Attendance::create([
            'placement_id' => $this->placement1->id,
            'student_id' => $this->student1->id,
            'attendance_date' => now()->subDays(5)->toDateString(),
            'status' => AttendanceStatus::Present,
            'check_in_at' => now()->subDays(5)->setTime(7, 55),
            'check_in_photo_path' => $newIn,
            'is_manual' => false,
        ]);

        // 3. Admin klik Bersihkan Foto > 30 hari -> hanya foto 45 hari lalu yang terhapus; riwayat presensi tetap utuh
        $this->actingAs($this->admin)->post('/admin/pengaturan/bersihkan-foto-presensi', [
            'days' => 30,
        ])->assertRedirect()->assertSessionHas('success');

        Storage::disk('local')->assertMissing($oldIn);
        Storage::disk('local')->assertMissing($oldOut);
        Storage::disk('local')->assertExists($newIn);

        $oldAtt->refresh();
        $this->assertEquals(AttendanceStatus::Present, $oldAtt->status);
        $this->assertNotNull($oldAtt->check_in_at);
        $this->assertNull($oldAtt->check_in_photo_path);
        $this->assertNull($oldAtt->check_out_photo_path);

        // 4. Command terjadwal dapat membersihkan foto > 3 hari
        $this->artisan('sipkl:prune-attendance-photos', ['--days' => 3])
            ->assertExitCode(0);

        Storage::disk('local')->assertMissing($newIn);
        $this->assertNull($newAtt->fresh()->check_in_photo_path);

        // 5. Foto unggahan (jurnal/izin/kunjungan) ukuran besar 2000x1500 ikut terkompresi <= 1280px + diberi watermark
        $bigUpload = UploadedFile::fake()->image('kunjungan_hd.png', 2000, 1500);
        $storedUpload = $fileService->storeUploadedFile($bigUpload, 'visits/test', [
            'SiPKL • KUNJUNGAN (Monitoring Siswa) • Budi Santoso',
            '09 Des 2026 • PT Nusantara Digital Solusi',
        ]);
        $this->assertEquals('image/jpeg', $storedUpload['mime_type']);
        Storage::disk('local')->assertExists($storedUpload['path']);

        if (function_exists('imagecreatefromstring')) {
            $bin = Storage::disk('local')->get($storedUpload['path']);
            $img = imagecreatefromstring($bin);
            $w = imagesx($img);
            $h = imagesy($img);
            $this->assertLessThanOrEqual(1280, max($w, $h));
            // Bagian paling bawah memiliki bar watermark gelap (lebih gelap dibanding bagian atas gambar uji)
            $bottomRgb = imagecolorat($img, 10, $h - 5);
            $bLum = ((($bottomRgb >> 16) & 0xFF) + (($bottomRgb >> 8) & 0xFF) + ($bottomRgb & 0xFF)) / 3;
            imagedestroy($img);
            $this->assertLessThan(200, $bLum);
        }

        // 6. Lampiran non-gambar (PDF) tetap disimpan utuh tanpa disentuh GD
        $pdfUpload = UploadedFile::fake()->create('surat_dokter.pdf', 50, 'application/pdf');
        $storedPdf = $fileService->storeUploadedFile($pdfUpload, 'leaves/test');
        $this->assertEquals('application/pdf', $storedPdf['mime_type']);
        Storage::disk('local')->assertExists($storedPdf['path']);
    }

    public function test_admin_can_delete_attendance_journal_and_leave_with_cleanup(): void
    {
        Storage::fake('local');

        // 1. Buat data presensi dengan foto selfie masuk & pulang
        $inPath = 'attendances/del_in.jpg';
        $outPath = 'attendances/del_out.jpg';
        Storage::disk('local')->put($inPath, 'dummy-in');
        Storage::disk('local')->put($outPath, 'dummy-out');

        $attendance = Attendance::create([
            'placement_id' => $this->placement1->id,
            'student_id' => $this->student1->id,
            'attendance_date' => now()->subDays(2)->toDateString(),
            'status' => AttendanceStatus::Present,
            'check_in_at' => now()->subDays(2)->setTime(8, 0),
            'check_out_at' => now()->subDays(2)->setTime(16, 0),
            'check_in_photo_path' => $inPath,
            'check_out_photo_path' => $outPath,
            'is_manual' => false,
        ]);

        // 2. Buat jurnal berstatus Approved dengan lampiran foto
        $this->actingAs($this->student1)->post('/siswa/jurnal', [
            'journal_date' => now()->subDay()->toDateString(),
            'title' => 'Jurnal Untuk Dihapus Admin',
            'activity_description' => 'Menguji penghapusan jurnal beserta berkas fotonya oleh admin.',
            'action' => 'submit',
            'attachments' => [
                UploadedFile::fake()->image('hapus-jurnal.jpg', 300, 300),
            ],
        ])->assertRedirect('/siswa/jurnal');

        $journal = DailyJournal::with('attachments')->where('title', 'Jurnal Untuk Dihapus Admin')->firstOrFail();
        $journal->update(['status' => JournalStatus::Approved]);
        $journalPhoto = $journal->attachments->first()->file_path;
        Storage::disk('local')->assertExists($journalPhoto);

        // 3. Buat pengajuan sakit & setujui (otomatis membuat 1 baris presensi Sick)
        $wednesday = Carbon::now('Asia/Jakarta')->next(Carbon::WEDNESDAY);
        $this->placement1->update([
            'start_date' => $wednesday->copy()->subDays(10)->toDateString(),
            'end_date' => $wednesday->copy()->addDays(20)->toDateString(),
        ]);

        $this->actingAs($this->student1)->post('/siswa/izin', [
            'type' => LeaveType::Sick->value,
            'start_date' => $wednesday->toDateString(),
            'end_date' => $wednesday->toDateString(),
            'reason' => 'Sakit flu disertai surat dokter',
            'attachment' => UploadedFile::fake()->image('hapus-izin.jpg', 300, 300),
        ])->assertRedirect('/siswa/izin');

        $leave = LeaveRequest::latest('id')->firstOrFail();
        $leavePhoto = $leave->attachment_path;
        Storage::disk('local')->assertExists($leavePhoto);

        $this->actingAs($this->industrySup)->post("/pembimbingan/izin/{$leave->id}/keputusan", [
            'decision' => 'approve',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'leave_request_id' => $leave->id,
            'status' => AttendanceStatus::Sick->value,
        ]);

        // 4. Non-admin (guru pembimbing, pembimbing industri, siswa) tidak boleh menghapus
        foreach ([$this->schoolSup, $this->industrySup, $this->student1] as $nonAdmin) {
            $this->actingAs($nonAdmin)->delete("/admin/presensi/{$attendance->id}")->assertForbidden();
            $this->actingAs($nonAdmin)->delete("/admin/jurnal/{$journal->id}")->assertForbidden();
            $this->actingAs($nonAdmin)->delete("/admin/izin/{$leave->id}")->assertForbidden();
        }

        // 5. Admin menghapus presensi -> record & foto selfie terhapus
        $this->actingAs($this->admin)->delete("/admin/presensi/{$attendance->id}")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('attendances', ['id' => $attendance->id]);
        Storage::disk('local')->assertMissing($inPath);
        Storage::disk('local')->assertMissing($outPath);

        // 6. Admin menghapus jurnal (termasuk yang sudah Approved) -> record & lampiran foto terhapus
        $this->actingAs($this->admin)->delete("/admin/jurnal/{$journal->id}")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('daily_journals', ['id' => $journal->id]);
        Storage::disk('local')->assertMissing($journalPhoto);

        // 7. Admin menghapus izin/sakit yang disetujui -> record izin, foto bukti & presensi otomatis terkait ikut terhapus
        $this->actingAs($this->admin)->delete("/admin/izin/{$leave->id}")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('leave_requests', ['id' => $leave->id]);
        $this->assertDatabaseMissing('attendances', ['leave_request_id' => $leave->id]);
        Storage::disk('local')->assertMissing($leavePhoto);
    }

    public function test_two_page_student_card_website_setting_and_photo_upload(): void
    {
        Storage::fake('public');

        // 1. Admin mengatur website, alamat, dan telepon sekolah
        \App\Models\AppSetting::setValue('school_name', 'SMK Negeri 2 Pati', 'school');
        \App\Models\AppSetting::setValue('school_address', 'Jl. Raya Pati-Kudus Km. 3, Pati', 'school');
        \App\Models\AppSetting::setValue('school_phone', '(0295) 381234', 'school');
        \App\Models\AppSetting::setValue('school_website', 'www.smkn2pati.sch.id', 'school');
        \App\Models\AppSetting::setValue('card_footer_text', 'Kartu Peserta PKL Resmi. Wajib dibawa selama kegiatan di dunia usaha/industri.', 'student_card');

        // 2. Siswa mengunggah pas foto langsung dari menu Kartu Siswa
        $this->actingAs($this->student1)->post('/siswa/kartu-siswa/foto', [
            'photo' => UploadedFile::fake()->image('pas_foto.jpg', 600, 800),
        ])->assertRedirect('/siswa/kartu-siswa')->assertSessionHas('success');

        $this->student1->refresh();
        $this->assertNotNull($this->student1->avatar_path);
        Storage::disk('public')->assertExists($this->student1->avatar_path);

        // 3. Halaman preview Kartu Siswa menampilkan 2 halaman beserta seluruh elemen yang diminta
        $cardPage = $this->actingAs($this->student1)->get('/siswa/kartu-siswa');
        $cardPage->assertOk();
        $cardPage->assertSee('KARTU PESERTA PKL');
        $cardPage->assertSee('SMK Negeri 2 Pati');
        $cardPage->assertSee('NIS. '.$this->student1->studentProfile->nis);
        $cardPage->assertSee('NAMA YANG BERSANGKUTAN PADA KARTU INI ADALAH SISWA PRAKTIK KERJA LAPANGAN (PKL) DARI SMK NEGERI 2 PATI');
        $cardPage->assertSee('KARTU INI BERLAKU MULAI');
        $cardPage->assertSee('CONTACT');
        $cardPage->assertSee('Jl. Raya Pati-Kudus Km. 3, Pati');
        $cardPage->assertSee('(0295) 381234');
        $cardPage->assertSee('www.smkn2pati.sch.id');
        $cardPage->assertSee('Kartu Peserta PKL Resmi. Wajib dibawa selama kegiatan di dunia usaha/industri.');

        // 4. PDF Kartu Siswa valid dan tepat 2 halaman
        $pdfResp = $this->actingAs($this->student1)->get('/siswa/kartu-siswa/pdf');
        $pdfResp->assertOk();
        $pdfBytes = $pdfResp->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertStringContainsString('/Count 2', $pdfBytes);
    }

    public function test_admin_can_export_attendance_selfie_photos_zip_with_nis_name_date_format(): void
    {
        Storage::fake('local');

        $recentDate = now()->subDays(2);
        $oldDate = now()->subDays(45);

        $recentIn = 'attendances/export_recent_in.jpg';
        $recentOut = 'attendances/export_recent_out.jpg';
        $oldIn = 'attendances/export_old_in.jpg';

        Storage::disk('local')->put($recentIn, 'recent-in-binary');
        Storage::disk('local')->put($recentOut, 'recent-out-binary');
        Storage::disk('local')->put($oldIn, 'old-in-binary');

        Attendance::create([
            'placement_id' => $this->placement1->id,
            'student_id' => $this->student1->id,
            'attendance_date' => $recentDate->toDateString(),
            'status' => AttendanceStatus::Present,
            'check_in_at' => $recentDate->copy()->setTime(7, 55),
            'check_out_at' => $recentDate->copy()->setTime(16, 5),
            'check_in_photo_path' => $recentIn,
            'check_out_photo_path' => $recentOut,
            'is_manual' => false,
        ]);

        Attendance::create([
            'placement_id' => $this->placement1->id,
            'student_id' => $this->student1->id,
            'attendance_date' => $oldDate->toDateString(),
            'status' => AttendanceStatus::Present,
            'check_in_at' => $oldDate->copy()->setTime(8, 0),
            'check_in_photo_path' => $oldIn,
            'is_manual' => false,
        ]);

        // 1. Non-admin ditolak 403
        foreach ([$this->student1, $this->schoolSup, $this->industrySup] as $nonAdmin) {
            $this->actingAs($nonAdmin)->post('/admin/pengaturan/unduh-foto-presensi', [
                'range' => '7',
            ])->assertForbidden();
        }

        // 2. Rentang kosong mengembalikan pesan error & tetap di tab storage
        $this->actingAs($this->admin)->post('/admin/pengaturan/unduh-foto-presensi', [
            'range' => 'custom',
            'start_date' => now()->subDays(20)->toDateString(),
            'end_date' => now()->subDays(10)->toDateString(),
        ])->assertRedirect()->assertSessionHas('error')->assertSessionHas('settings_tab', 'storage');

        // 3. Admin mengunduh foto 7 hari terakhir -> ZIP hanya berisi foto 2 hari lalu dengan format NIS-Nama-tanggal bulan tahun
        $resp = $this->actingAs($this->admin)->post('/admin/pengaturan/unduh-foto-presensi', [
            'range' => '7',
        ]);
        $resp->assertOk();

        $file = $resp->baseResponse->getFile();
        $zipPath = $file->getPathname();

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entries[] = $zip->getNameIndex($i);
        }
        $zip->close();
        @unlink($zipPath);

        $nis = $this->student1->studentProfile->nis;
        $name = $this->student1->name;
        $dateIndo = $recentDate->locale('id')->translatedFormat('d F Y');

        $this->assertCount(2, $entries);
        $this->assertContains("{$nis}-{$name}-{$dateIndo}-Masuk.jpg", $entries);
        $this->assertContains("{$nis}-{$name}-{$dateIndo}-Pulang.jpg", $entries);
    }
}
