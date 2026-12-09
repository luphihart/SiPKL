<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_admin_pages_render_without_errors(): void
    {
        $admin = User::where('email', 'admin@sipkl.sch.id')->firstOrFail();

        $urls = [
            '/',
            '/profil',
            '/pengumuman',
            '/chat',
            '/notifikasi',
            '/admin/pengguna',
            '/admin/pengguna/import-siswa',
            '/admin/jurusan',
            '/admin/kelas',
            '/admin/perusahaan',
            '/admin/jadwal-kerja',
            '/admin/hari-libur',
            '/admin/periode-pkl',
            '/admin/penempatan',
            '/admin/presensi',
            '/admin/pertanyaan-monitoring',
            '/admin/kategori-penilaian',
            '/admin/pengaturan',
            '/admin/audit-log',
            '/pembimbingan/siswa',
            '/pembimbingan/presensi',
            '/pembimbingan/jurnal',
            '/pembimbingan/izin',
            '/pembimbingan/monitoring',
            '/pembimbingan/kunjungan',
            '/pembimbingan/penilaian',
            '/laporan',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_all_student_pages_render_without_errors(): void
    {
        $student = User::where('email', 'siswa@sipkl.sch.id')->firstOrFail();

        $urls = [
            '/',
            '/profil',
            '/pengumuman',
            '/chat',
            '/notifikasi',
            '/siswa/presensi',
            '/siswa/jurnal',
            '/siswa/jurnal/buat',
            '/siswa/izin',
            '/siswa/performa',
            '/siswa/kartu-siswa',
        ];

        foreach ($urls as $url) {
            $this->actingAs($student)->get($url)->assertOk();
        }

        $this->actingAs($student)->get('/pembimbingan/presensi')->assertForbidden();
    }

    public function test_all_supervisor_pages_render_without_errors(): void
    {
        $guru = User::where('email', 'guru@sipkl.sch.id')->firstOrFail();
        $industri = User::where('email', 'industri@sipkl.sch.id')->firstOrFail();

        $urls = [
            '/',
            '/profil',
            '/pengumuman',
            '/chat',
            '/notifikasi',
            '/pembimbingan/siswa',
            '/pembimbingan/presensi',
            '/pembimbingan/jurnal',
            '/pembimbingan/izin',
            '/pembimbingan/monitoring',
            '/pembimbingan/penilaian',
            '/laporan',
        ];

        foreach ([$guru, $industri] as $sup) {
            foreach ($urls as $url) {
                $this->actingAs($sup)->get($url)->assertOk();
            }
        }

        // Kunjungan Pembimbing khusus Guru Pembimbing & Admin (Industri ditolak 403)
        $this->actingAs($guru)->get('/pembimbingan/kunjungan')->assertOk();
        $this->actingAs($industri)->get('/pembimbingan/kunjungan')->assertForbidden();
    }
}
