# SiPKL — Sistem Informasi Praktik Kerja Lapangan

![Laravel 12](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4.x-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![Alpine.js 3](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=flat-square&logo=alpinedotjs&logoColor=white)
![MediaPipe Vision](https://img.shields.io/badge/MediaPipe-Face_Guard-0097A7?style=flat-square)
![PWA Ready](https://img.shields.io/badge/PWA-Installable-10B981?style=flat-square)

**SiPKL** adalah aplikasi web **Progressive Web App (PWA)** berbasis **Laravel 12** untuk mengelola seluruh siklus **Praktik Kerja Lapangan (PKL)** SMK secara terpadu—menghubungkan **Admin Sekolah**, **Guru Pembimbing**, **Pembimbing Industri (DUDI)**, dan **Siswa PKL** dalam satu platform real-time.

Aplikasi ini dirancang responsif untuk perangkat mobile maupun desktop, dilengkapi presensi **Selfie Live (bingkai oval wajah) + GPS radius + Deteksi Wajah & Liveness lokal**, jurnal harian, pengajuan izin/sakit, monitoring berkala, laporan kunjungan/SPPD 2 halaman, penilaian terstruktur berbasis Tujuan Pembelajaran (TP 1–4), kartu peserta PKL 2 halaman (PDF/PNG/JPG), hingga arsip foto presensi (ZIP) dan pembersihan penyimpanan otomatis.

---

## Fitur Utama

### 1. Admin Sekolah
- **Dashboard & Peta Presensi**: Ringkasan KPI harian (siswa aktif, presensi hari ini, antrean review, penilaian siap finalisasi) dan peta lokasi presensi peserta.
- **Data Master Lengkap**:
  - **Periode PKL**, **Data Jurusan (Konsentrasi Keahlian)**, dan **Data Kelas**.
  - **Pengguna & Import Siswa**: Manajemen akun 4 peran + import siswa massal (`.xlsx` / `.csv`) secara *all-or-nothing* dengan validasi ketat dan template unduhan.
  - **Perusahaan / Mitra Industri**: Pengelolaan titik koordinat (mendukung paste langsung `lat, lng` dari Google Maps), radius presensi, batas akurasi GPS per perusahaan, serta import massal `.xlsx`/`.csv`.
  - **Jadwal Kerja & Shift**: Mendukung mode **Jam Tetap (Reguler)** maupun **Sistem Shift & Libur Bergilir** (multi-shift, shift lintas hari/overnight, jatah Libur Shift mingguan, serta opsi tetap masuk saat libur nasional).
  - **Hari Libur**: Manajemen hari libur sekolah/perusahaan + sinkronisasi otomatis Hari Libur Nasional per tahun.
  - **Penempatan Siswa PKL**: Plotting penempatan siswa secara satuan maupun massal beserta pemilihan Guru Pembimbing, Pembimbing Industri, dan wewenang persetujuan izin.
- **Operasional & Kontrol Data**:
  - **Presensi & Koreksi**: Pantau siswa tercatat & belum tercatat, input presensi manual, koreksi presensi, serta penghapusan data presensi beserta file foto selfie terkait.
  - **Review & Hapus Jurnal / Izin**: Pengawasan jurnal dan pengajuan izin seluruh siswa, termasuk hak hapus khusus Admin (menghapus lampiran privat & membersihkan presensi otomatis yang tertaut pada izin disetujui).
  - **Pertanyaan Monitoring** & **Tujuan & Indikator Penilaian (TP 1–4)**: Konfigurasi aspek monitoring serta rubrik TP 1–4 termasuk indikator TP 3 khusus per Konsentrasi Keahlian.
- **Pengaturan & Branding (5 Tab)**:
  - **Branding & Logo**: Nama aplikasi, tagline, warna tema utama & aksen dinamis, Logo Sekolah (Kop Kiri) dan Logo Kop Kanan (untuk kop PDF nilai).
  - **Identitas Sekolah**: Nama sekolah, NPSN, alamat, telepon, email, website sekolah, serta Kepala Sekolah & Koordinator PKL beserta NIP.
  - **Presensi & Kamera**: Batas waktu buka/tutup absen, maks akurasi GPS default, toggle **Deteksi Wajah Selfie**, pilihan **Cek Liveness** (kedip/senyum), dan **Durasi Simpan Foto Selfie**.
  - **Penilaian & Kartu**: Bobot nilai Guru vs Industri, tanggal & kota TTD PDF nilai, warna & teks footer Kartu Peserta PKL.
  - **Penyimpanan Foto**: Statistik jumlah foto & kapasitas disk, **Unduh Arsip Foto Selfie Presensi (ZIP)** berdasarkan durasi/rentang tanggal dengan format nama `NIS-Nama-Tanggal Bulan Tahun-Masuk/Pulang.jpg`, serta **Bersihkan Foto Lama** secara manual maupun terjadwal (data kehadiran tetap utuh).
- **Laporan & Audit Log**: Ekspor laporan presensi & jurnal (PDF/CSV) dan pencatatan seluruh aktivitas penting pada **Audit Log**.

### 2. Guru Pembimbing
- **Siswa Bimbingan & Presensi Siswa**: Memantau daftar siswa bimbingan beserta status kehadiran harian, jam masuk/pulang, shift, dan foto selfie privat.
- **Review Jurnal Harian**: Meninjau jurnal dan foto dokumentasi siswa, menyetujui (*Disetujui* — otomatis terkunci), atau meminta revisi dengan catatan.
- **Persetujuan Izin / Sakit**: Memproses pengajuan izin/sakit/tugas resmi siswa sesuai pengaturan penempatan (izin disetujui otomatis tercatat di presensi).
- **Monitoring Siswa**: Mencatat evaluasi perkembangan berkala dengan *snapshot* pertanyaan dan lampiran foto dokumentasi.
- **Kunjungan Pembimbing & SPPD PDF**: Mencatat kunjungan (Pengantaran, Monitoring, Penjemputan, Penjajakan) lengkap dengan foto dokumentasi ber-watermark dan mencetak **SPPD 2 halaman (PDF)** siap pakai.
- **Penilaian PKL (TP 1–4)**:
  - Mengisi nilai **TP 3–4** (Guru Pembimbing) serta dapat menginput **nilai Industri TP 1–2 mewakili DUDI** dengan opsi lampiran foto bukti lembar nilai berstempel.
  - Mendukung **Import Nilai Excel/CSV** (massal maupun lembar tunggal per siswa) dan mencetak **Lembar Penilaian 1 Halaman A4 (PDF)** lengkap dengan Kop Surat Sekolah.

### 3. Pembimbing Industri (DUDI)
- Memantau peserta PKL di perusahaan terkait, melihat **Presensi Siswa** beserta foto selfie, mereview **Jurnal Harian**, memproses **Pengajuan Izin**, mencatat **Monitoring Siswa**, serta mengisi/mengimport **Penilaian Industri (TP 1–2)**.

### 4. Siswa PKL
- **Presensi Selfie + GPS**:
  - **Kamera otomatis aktif** saat halaman presensi dibuka dengan **tampilan bingkai oval menyerupai bentuk wajah**, panduan posisi tengah wajah, dan cincin status warna dinamis.
  - **Deteksi Wajah & Liveness Self-Hosted** (berjalan 100% lokal di browser dengan Google MediaPipe Tasks Vision tanpa API pihak ketiga) + pemotongan foto portrait 3:4 otomatis.
  - **Kalibrasi GPS Kontinu (`watchPosition`)** dengan validasi radius perusahaan dan akurasi GPS, dukungan pemilihan shift & penandaan **Libur Shift (Off)** pada perusahaan mode shift.
- **Jurnal Harian**: Menulis draf/mengirim jurnal kegiatan harian (wajib melampirkan 1 foto dokumentasi), revisi jurnal, dan melihat histori review.
- **Pengajuan Izin**: Mengajukan Izin, Sakit, atau Tugas Resmi (wajib melampirkan 1 foto bukti) serta pembatalan jika masih menunggu.
- **Performa & Nilai**: Rekap kehadiran, jurnal, catatan monitoring, serta hasil nilai akhir dan unduh PDF lembar nilai setelah berstatus *Final*.
- **Kartu Peserta PKL (2 Halaman)**:
  - **Halaman 1 (Depan)**: Logo sekolah, judul, nama sekolah, pas foto siswa, nama siswa, NIS, kelas, jurusan, dan teks footer kartu.
  - **Halaman 2 (Belakang)**: Keterangan resmi peserta PKL, masa berlaku (periode PKL), dan kontak sekolah (nama, alamat, telepon, website).
  - Siswa dapat mengunggah/mengganti pas foto langsung dari halaman kartu dan mengunduh kartu dalam format **PDF (2 halaman)**, **PNG HD**, atau **JPG HD** (depan, belakang, atau gabung berdampingan).

### 5. Komunikasi, Media & Keamanan
- **Pengumuman Bertarget**, **Chat Pribadi** antar peran terkait, dan **Notifikasi** terpusat.
- **Pipeline Foto Terpadu**: Seluruh foto (selfie presensi, jurnal, izin/sakit, monitoring, kunjungan, bukti nilai) dibatasi **1 foto (maks 10 MB)**, otomatis diperbaiki orientasi EXIF, dikompresi ringan, diberi **watermark kontekstual** (aplikasi, jenis kegiatan, nama, tanggal, lokasi), dan disimpan pada **penyimpanan privat** yang hanya dapat diakses melalui Laravel Policy.
- **Keamanan Aplikasi**: Otentikasi berbasis sesi + pembatasan peran (*middleware* & *policy*), rate limiting, perlindungan CSRF & Stored XSS (validasi biner gambar), proteksi *CSV Formula Injection*, dan anti *self-lockout* admin.

---

## Tech Stack

| Lapisan | Teknologi |
| --- | --- |
| **Backend Framework** | Laravel `^12.0` (PHP `^8.2`) |
| **Database** | MySQL / MariaDB (produksi & lokal), SQLite (pengujian otomatis) |
| **Frontend Styling** | Tailwind CSS `^4.0` (`@tailwindcss/vite`), Plus Jakarta Sans, Outfit, JetBrains Mono |
| **Interaktivitas UI** | Alpine.js `^3.17`, Vite `^7.0` |
| **Deteksi Wajah & Liveness** | `@mediapipe/tasks-vision` `^1.3` (*self-hosted* WASM + model `.tflite` & `.task` lokal) |
| **Dokumen PDF** | `barryvdh/laravel-dompdf` `^3.1` |
| **Import / Ekspor Excel & CSV** | `openspout/openspout` `^4.28` |
| **Pengolahan Gambar & Arsip** | PHP GD, EXIF, dan `ZipArchive` |
| **PWA** | Dynamic Web Manifest (`/manifest.webmanifest`) & Service Worker (`/sw.js`) |
| **Pengujian Otomatis** | PHPUnit `^11.5` (Feature & UI Smoke Tests) |

---

## Persyaratan Sistem

- **PHP** `>= 8.2` dengan ekstensi aktif: `bcmath`, `ctype`, `exif`, `fileinfo`, `gd`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_mysql` (atau `pdo_sqlite`), `tokenizer`, `xml`, `zip`
- **Composer** `>= 2.x`
- **Node.js** `>= 20.x` dan **NPM**
- **MySQL** `>= 8.0` / **MariaDB** `>= 10.6` (atau SQLite untuk pengembangan cepat)

---

## Cara Instalasi & Menjalankan Lokal

1. **Clone repositori**
   ```bash
   git clone https://github.com/luphihart/SiPKL.git
   cd SiPKL
   ```

2. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Salin dan sesuaikan file konfigurasi `.env`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi database dan zona waktu pada `.env`:
   ```env
   APP_NAME="SiPKL"
   APP_URL=http://127.0.0.1:8000
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sipkl
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan migrasi, seeder data awal, dan tautan storage publik**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Build aset frontend (Vite)**
   ```bash
   npm run build
   ```
   *(Atau jalankan `npm run dev` secara paralel saat pengembangan.)*

6. **Jalankan server aplikasi**
   ```bash
   php artisan serve
   ```
   Buka di browser: `http://127.0.0.1:8000`

> **Catatan Kamera & GPS**: Browser modern mewajibkan **HTTPS** (atau `localhost` / `127.0.0.1` saat pengembangan lokal) agar fitur kamera selfie live dan Geolocation GPS dapat diakses.

---

## Akun Demo Bawaan

Setelah menjalankan `php artisan migrate --seed`, akun demo berikut tersedia (kata sandi semua akun: **`password123`**):

| Peran | Email | Kata Sandi |
| --- | --- | --- |
| **Admin Sekolah** | `admin@sipkl.sch.id` | `password123` |
| **Guru Pembimbing** | `guru@sipkl.sch.id` | `password123` |
| **Pembimbing Industri** | `industri@sipkl.sch.id` | `password123` |
| **Siswa PKL** | `siswa@sipkl.sch.id` | `password123` |

---

## Perintah Artisan & Penjadwalan Otomatis

Aplikasi menyertakan perintah pembersihan foto selfie presensi lama (menghapus berkas foto yang melewati durasi retensi tanpa menghapus data kehadiran):

```bash
# Jalankan sesuai durasi retensi di Pengaturan & Branding
php artisan sipkl:prune-attendance-photos

# Atau tentukan durasi hari secara manual
php artisan sipkl:prune-attendance-photos --days=30
```

Jadwal otomatis harian (`02:00 WIB`) sudah terdaftar di `routes/console.php`. Untuk mengaktifkannya di server produksi, tambahkan cron job Laravel Scheduler:

```cron
* * * * * cd /path/to/SiPKL && php artisan schedule:run >> /dev/null 2>&1
```

---

## Pengujian Otomatis

Seluruh fitur inti, otorisasi peran, presensi/GPS/shift, kompresi & ekspor ZIP foto, kartu siswa 2 halaman, penilaian, SPPD, dan *UI smoke test* diuji otomatis menggunakan PHPUnit:

```bash
php artisan test
```

---

## Struktur Direktori Utama

```text
app/
├── Console/Commands/       # Perintah artisan (sipkl:prune-attendance-photos)
├── Enums/                  # Status & enum peran, presensi, jurnal, izin, kunjungan, nilai
├── Http/Controllers/
│   ├── Admin/              # Master data, jadwal/shift, presensi, pengaturan & branding
│   ├── Auth/               # Autentikasi login/logout
│   ├── Shared/             # Dashboard, pengumuman, chat, notifikasi, laporan, file privat
│   ├── Student/            # Presensi selfie+GPS, jurnal, izin, performa, kartu siswa
│   └── Supervisor/         # Siswa bimbingan, presensi, jurnal, izin, monitoring, kunjungan, nilai
├── Models/                 # Model Eloquent & relasi PKL
├── Policies/               # Otorisasi akses data & berkas privat
└── Services/               # AttendanceService, AssessmentService, PrivateFileService,
                            # AttendancePhotoCleanupService, LeaveService, Import Services
public/vendor/mediapipe/    # Aset WASM & model MediaPipe self-hosted (offline-ready)
resources/
├── css/app.css             # Konfigurasi Tailwind CSS v4 & token tema dinamis
├── js/                     # app.js, face-guard.js, student-card-exporter.js
└── views/                  # Template Blade terorganisir per peran & dokumen PDF
tests/Feature/              # SiPklCoreFeaturesTest & UiSmokeTest
```

---

## Lisensi

Proyek ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
