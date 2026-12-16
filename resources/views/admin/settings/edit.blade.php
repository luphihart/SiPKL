@extends('layouts.app')

@section('title', 'Pengaturan & Branding')

@section('content')
@php
    $initialTab = session('settings_tab', 'branding');
    if ($errors->hasAny(['school_name', 'school_npsn', 'school_address', 'school_phone', 'school_email', 'school_website', 'principal_name', 'principal_nip', 'coordinator_name', 'coordinator_nip'])) {
        $initialTab = 'school';
    } elseif ($errors->hasAny(['attendance_checkin_open_before', 'attendance_checkin_close_after', 'attendance_checkout_close_after', 'attendance_max_gps_accuracy', 'attendance_face_detection_enabled', 'attendance_face_liveness_mode', 'attendance_photo_retention_days'])) {
        $initialTab = 'attendance';
    } elseif ($errors->hasAny(['assessment_school_weight', 'assessment_industry_weight', 'assessment_pdf_date', 'assessment_pdf_city', 'card_header_color', 'card_accent_color', 'card_footer_text'])) {
        $initialTab = 'assessment';
    } elseif ($errors->hasAny(['days', 'range', 'start_date', 'end_date'])) {
        $initialTab = 'storage';
    }

    $savedRetention = (int) ($settings['attendance_photo_retention_days'] ?? 30);
    $defaultPruneDays = $savedRetention > 0 ? $savedRetention : 30;
    $livenessMode = old('attendance_face_liveness_mode', $settings['attendance_face_liveness_mode'] ?? 'none');
    $retentionDays = (int) old('attendance_photo_retention_days', $settings['attendance_photo_retention_days'] ?? 30);
@endphp

<div x-data="{ tab: '{{ $initialTab }}' }" class="max-w-6xl mx-auto grid grid-cols-1 gap-6 lg:grid-cols-12 items-start">
    {{-- Navigasi Kategori Pengaturan --}}
    <aside class="lg:col-span-3 surface-card rounded-2xl p-2.5 lg:sticky lg:top-20">
        <div class="flex gap-1.5 overflow-x-auto lg:flex-col lg:overflow-visible">
            @foreach([
                ['id' => 'branding', 'label' => 'Branding & Logo', 'desc' => 'Nama, warna & logo kop'],
                ['id' => 'school', 'label' => 'Identitas Sekolah', 'desc' => 'Profil, alamat & pejabat'],
                ['id' => 'attendance', 'label' => 'Presensi & Kamera', 'desc' => 'GPS, wajah & retensi foto'],
                ['id' => 'assessment', 'label' => 'Penilaian & Kartu', 'desc' => 'Bobot, PDF & kartu siswa'],
                ['id' => 'storage', 'label' => 'Penyimpanan Foto', 'desc' => 'Kapasitas & bersih-bersih'],
            ] as $item)
                <button type="button" @click="tab = '{{ $item['id'] }}'"
                        :class="tab === '{{ $item['id'] }}'
                            ? 'bg-slate-900 text-white shadow-xs'
                            : 'text-slate-700 hover:bg-slate-100/90'"
                        class="shrink-0 lg:w-full rounded-xl px-3.5 py-2.5 text-left transition cursor-pointer">
                    <div class="text-xs font-bold whitespace-nowrap">{{ $item['label'] }}</div>
                    <div class="hidden lg:block text-[11px] mt-0.5"
                         :class="tab === '{{ $item['id'] }}' ? 'text-slate-300' : 'text-slate-500'">
                        {{ $item['desc'] }}
                    </div>
                </button>
            @endforeach
        </div>
    </aside>

    {{-- Konten Pengaturan --}}
    <div class="lg:col-span-9 space-y-5">
        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" x-show="tab !== 'storage'">
            @csrf
            @method('PUT')

            {{-- TAB 1: BRANDING & LOGO --}}
            <div x-show="tab === 'branding'" class="surface-card rounded-2xl p-5 sm:p-6 space-y-6">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900">Branding &amp; Logo</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Aplikasi *</label>
                        <input type="text" name="app_name" value="{{ old('app_name', $settings['app_name'] ?? 'SiPKL') }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tagline Aplikasi *</label>
                        <input type="text" name="app_tagline" value="{{ old('app_tagline', $settings['app_tagline'] ?? '') }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 border-t border-slate-100 pt-5">
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                        <div>
                            <div class="text-xs font-semibold text-slate-800">Warna Tema Utama</div>
                            <div class="text-[11px] font-mono text-slate-500">{{ old('theme_primary', $settings['theme_primary'] ?? '#2563eb') }}</div>
                        </div>
                        <input type="color" name="theme_primary" value="{{ old('theme_primary', $settings['theme_primary'] ?? '#2563eb') }}" class="h-9 w-16 rounded-lg border border-slate-300 bg-white p-0.5 cursor-pointer">
                    </div>
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                        <div>
                            <div class="text-xs font-semibold text-slate-800">Warna Aksen</div>
                            <div class="text-[11px] font-mono text-slate-500">{{ old('theme_accent', $settings['theme_accent'] ?? '#0f172a') }}</div>
                        </div>
                        <input type="color" name="theme_accent" value="{{ old('theme_accent', $settings['theme_accent'] ?? '#0f172a') }}" class="h-9 w-16 rounded-lg border border-slate-300 bg-white p-0.5 cursor-pointer">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 border-t border-slate-100 pt-5">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-2.5">
                        <label class="block text-xs font-bold text-slate-800">Logo Sekolah / Kop Kiri</label>
                        <input type="file" name="school_logo" accept="image/*" class="w-full text-xs text-slate-700 file:mr-2.5 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 py-1.5 file:text-xs file:font-semibold file:text-white">
                        <p class="text-[11px] text-slate-500">1 foto PNG/JPG/WebP, maks 10 MB.</p>
                        @if(! empty($settings['school_logo_path']))
                            <div class="flex items-center gap-2.5 pt-1 text-xs text-emerald-700 font-medium">
                                <img src="{{ asset('storage/'.$settings['school_logo_path']) }}" alt="Logo Sekolah" class="h-11 w-11 rounded-xl border border-slate-200 object-contain bg-white p-1">
                                <span>Logo kiri tersimpan</span>
                            </div>
                        @endif
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-2.5">
                        <label class="block text-xs font-bold text-slate-800">Logo Kop Kanan <span class="font-normal text-slate-500">(Opsional)</span></label>
                        <input type="file" name="kop_right_logo" accept="image/*" class="w-full text-xs text-slate-700 file:mr-2.5 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 py-1.5 file:text-xs file:font-semibold file:text-white">
                        <p class="text-[11px] text-slate-500">Mis. Logo Tut Wuri Handayani untuk Kop PDF nilai (maks 10 MB).</p>
                        @if(! empty($settings['kop_right_logo_path']))
                            <div class="flex items-center gap-2.5 pt-1 text-xs text-emerald-700 font-medium">
                                <img src="{{ asset('storage/'.$settings['kop_right_logo_path']) }}" alt="Logo Kop Kanan" class="h-11 w-11 rounded-xl border border-slate-200 object-contain bg-white p-1">
                                <span>Logo kanan tersimpan</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- TAB 2: IDENTITAS SEKOLAH --}}
            <div x-show="tab === 'school'" x-cloak class="surface-card rounded-2xl p-5 sm:p-6 space-y-6">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900">Identitas Sekolah &amp; Pejabat</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Sekolah *</label>
                        <input type="text" name="school_name" value="{{ old('school_name', $settings['school_name'] ?? '') }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NPSN</label>
                        <input type="text" name="school_npsn" value="{{ old('school_npsn', $settings['school_npsn'] ?? '') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap Sekolah *</label>
                        <input type="text" name="school_address" value="{{ old('school_address', $settings['school_address'] ?? '') }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon Sekolah</label>
                        <input type="text" name="school_phone" value="{{ old('school_phone', $settings['school_phone'] ?? '') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Sekolah</label>
                        <input type="email" name="school_email" value="{{ old('school_email', $settings['school_email'] ?? '') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Website Sekolah</label>
                        <input type="text" name="school_website" value="{{ old('school_website', $settings['school_website'] ?? '') }}" placeholder="mis. www.smkn1nusantara.sch.id" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-5 space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Pejabat Penandatangan</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kepala Sekolah</label>
                            <input type="text" name="principal_name" value="{{ old('principal_name', $settings['principal_name'] ?? '') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIP Kepala Sekolah</label>
                            <input type="text" name="principal_nip" value="{{ old('principal_nip', $settings['principal_nip'] ?? '') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Koordinator PKL</label>
                            <input type="text" name="coordinator_name" value="{{ old('coordinator_name', $settings['coordinator_name'] ?? '') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIP Koordinator PKL</label>
                            <input type="text" name="coordinator_nip" value="{{ old('coordinator_nip', $settings['coordinator_nip'] ?? '') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-mono">
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 3: PRESENSI, GPS & KAMERA --}}
            <div x-show="tab === 'attendance'" x-cloak class="surface-card rounded-2xl p-5 sm:p-6 space-y-6">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900">Presensi, GPS &amp; Kamera Selfie</h2>
                </div>

                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Batas Waktu &amp; Akurasi GPS Default</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Buka Absen Masuk Sebelum Jam Kerja (menit)</label>
                            <input type="number" name="attendance_checkin_open_before" value="{{ old('attendance_checkin_open_before', $settings['attendance_checkin_open_before'] ?? 60) }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Akhir Absen Masuk Setelah Jam Masuk (menit)</label>
                            <input type="number" name="attendance_checkin_close_after" value="{{ old('attendance_checkin_close_after', $settings['attendance_checkin_close_after'] ?? 180) }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Akhir Absen Pulang Setelah Jam Pulang (menit)</label>
                            <input type="number" name="attendance_checkout_close_after" value="{{ old('attendance_checkout_close_after', $settings['attendance_checkout_close_after'] ?? 180) }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Maks Akurasi GPS Default (meter)</label>
                            <input type="number" name="attendance_max_gps_accuracy" value="{{ old('attendance_max_gps_accuracy', $settings['attendance_max_gps_accuracy'] ?? 150) }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-5 space-y-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Verifikasi Wajah &amp; Retensi Foto</h3>

                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 cursor-pointer">
                        <input type="checkbox" name="attendance_face_detection_enabled" value="1"
                               @checked(old('attendance_face_detection_enabled', $settings['attendance_face_detection_enabled'] ?? '1') == '1')
                               class="mt-0.5 rounded border-slate-300">
                        <span class="text-xs text-slate-700">
                            <strong class="block text-slate-900">Aktifkan Deteksi Wajah Selfie</strong>
                            Kamera wajib mendeteksi 1 wajah manusia yang jelas sebelum siswa dapat mengambil foto presensi.
                        </span>
                    </label>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Cek Liveness Tambahan (Opsional)</label>
                            <select name="attendance_face_liveness_mode" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                                <option value="none" @selected($livenessMode === 'none')>Tidak aktif — Deteksi wajah saja</option>
                                <option value="blink_or_smile" @selected($livenessMode === 'blink_or_smile')>Wajib Kedip Mata atau Senyum</option>
                                <option value="blink" @selected($livenessMode === 'blink')>Wajib Kedip Mata</option>
                                <option value="smile" @selected($livenessMode === 'smile')>Wajib Senyum</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Durasi Simpan Foto Selfie Presensi</label>
                            <select name="attendance_photo_retention_days" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                                <option value="0" @selected($retentionDays === 0)>Simpan permanen (jangan hapus otomatis)</option>
                                <option value="7" @selected($retentionDays === 7)>7 hari</option>
                                <option value="14" @selected($retentionDays === 14)>14 hari</option>
                                <option value="30" @selected($retentionDays === 30)>30 hari / 1 bulan (Disarankan)</option>
                                <option value="60" @selected($retentionDays === 60)>60 hari / 2 bulan</option>
                                <option value="90" @selected($retentionDays === 90)>90 hari / 3 bulan</option>
                                <option value="180" @selected($retentionDays === 180)>180 hari / 1 semester</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 4: PENILAIAN & KARTU SISWA --}}
            <div x-show="tab === 'assessment'" x-cloak class="surface-card rounded-2xl p-5 sm:p-6 space-y-6">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900">Penilaian PKL &amp; Kartu Siswa</h2>
                </div>

                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Bobot Nilai &amp; Lembar PDF Penilaian</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bobot Guru Pembimbing — TP 3–4 (%)</label>
                            <input type="number" step="0.5" name="assessment_school_weight" value="{{ old('assessment_school_weight', $settings['assessment_school_weight'] ?? 40) }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bobot Pembimbing Industri — TP 1–2 (%)</label>
                            <input type="number" step="0.5" name="assessment_industry_weight" value="{{ old('assessment_industry_weight', $settings['assessment_industry_weight'] ?? 60) }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal TTD PDF Nilai <span class="font-normal text-slate-500">(Opsional)</span></label>
                            <input type="date" name="assessment_pdf_date" value="{{ old('assessment_pdf_date', $settings['assessment_pdf_date'] ?? '') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                            <p class="mt-1 text-[11px] text-slate-500">Kosongkan agar otomatis mengikuti tanggal selesai PKL siswa.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kota TTD PDF Nilai <span class="font-normal text-slate-500">(Opsional)</span></label>
                            <input type="text" name="assessment_pdf_city" value="{{ old('assessment_pdf_city', $settings['assessment_pdf_city'] ?? '') }}" placeholder="mis. Pati" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-5 space-y-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Desain Kartu Peserta PKL</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                            <div>
                                <div class="text-xs font-semibold text-slate-800">Warna Header Kartu</div>
                                <div class="text-[11px] font-mono text-slate-500">{{ old('card_header_color', $settings['card_header_color'] ?? '#1d4ed8') }}</div>
                            </div>
                            <input type="color" name="card_header_color" value="{{ old('card_header_color', $settings['card_header_color'] ?? '#1d4ed8') }}" class="h-9 w-16 rounded-lg border border-slate-300 bg-white p-0.5 cursor-pointer">
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                            <div>
                                <div class="text-xs font-semibold text-slate-800">Warna Aksen Kartu</div>
                                <div class="text-[11px] font-mono text-slate-500">{{ old('card_accent_color', $settings['card_accent_color'] ?? '#0284c7') }}</div>
                            </div>
                            <input type="color" name="card_accent_color" value="{{ old('card_accent_color', $settings['card_accent_color'] ?? '#0284c7') }}" class="h-9 w-16 rounded-lg border border-slate-300 bg-white p-0.5 cursor-pointer">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Teks Footer Kartu Siswa *</label>
                        <textarea name="card_footer_text" rows="2" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">{{ old('card_footer_text', $settings['card_footer_text'] ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Bar Simpan Bersama (untuk Tab 1-4) --}}
            <div class="mt-4 flex items-center justify-between gap-3 rounded-2xl border border-slate-200/90 bg-white/90 px-5 py-3.5 shadow-xs">
                <span class="text-xs text-slate-500">Perubahan pada semua tab disimpan sekaligus.</span>
                <button type="submit" class="rounded-xl btn-brand px-5 py-2.5 text-sm font-bold text-white shadow-xs cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>

        {{-- TAB 5: PENYIMPANAN & PEMBERSIHAN FOTO (Form Terpisah) --}}
        <div x-show="tab === 'storage'" x-cloak class="surface-card rounded-2xl p-5 sm:p-6 space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-900">Penyimpanan &amp; Pembersihan Foto Selfie</h2>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="text-xs text-slate-500">Foto Selfie Tersimpan</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ $photoStats['total_photos'] }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="text-xs text-slate-500">Total Kapasitas Disk</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ \App\Services\AttendancePhotoCleanupService::formatBytes($photoStats['total_bytes']) }}</div>
                </div>
                <div class="rounded-2xl border {{ $photoStats['expired_photos'] > 0 ? 'border-amber-200 bg-amber-50/70' : 'border-emerald-200 bg-emerald-50/60' }} p-4">
                    <div class="text-xs {{ $photoStats['expired_photos'] > 0 ? 'text-amber-800' : 'text-emerald-700' }}">
                        {{ $savedRetention > 0 ? "Melewati {$savedRetention} Hari" : 'Hapus Otomatis' }}
                    </div>
                    <div class="mt-1 text-2xl font-bold {{ $photoStats['expired_photos'] > 0 ? 'text-amber-900' : 'text-emerald-800' }} tabular-nums">
                        {{ $savedRetention > 0 ? $photoStats['expired_photos'] : 'Nonaktif' }}
                    </div>
                    <button type="button" @click="tab = 'attendance'"
                            class="mt-1 text-[11px] font-semibold underline {{ $photoStats['expired_photos'] > 0 ? 'text-amber-800' : 'text-emerald-700' }} cursor-pointer">
                        {{ $savedRetention > 0 ? 'Ubah durasi di Presensi & Kamera' : 'Simpan permanen · ubah durasi' }}
                    </button>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-xs text-slate-600 leading-relaxed">
                Seluruh foto unggahan (selfie presensi, jurnal, izin/sakit, kunjungan) otomatis dikompresi dan diberi watermark. Anda dapat <strong>mengunduh arsip foto selfie (ZIP)</strong> sebagai cadangan sebelum membersihkan foto lama—catatan jam masuk, jam pulang, status, dan lokasi presensi tetap utuh.
            </div>

            {{-- Unduh Arsip Foto Selfie Presensi (ZIP) --}}
            <div class="rounded-2xl border border-slate-200/90 bg-white p-4 sm:p-5 space-y-3.5"
                 x-data="{ exportRange: @js(old('range', '30')) }">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Unduh Arsip Foto Selfie Presensi (ZIP)</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Format penamaan otomatis: <span class="font-mono text-slate-700">NIS-Nama-Tanggal Bulan Tahun-Masuk/Pulang.jpg</span>
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.settings.export-photos') }}" class="space-y-3">
                    @csrf
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="w-full sm:w-auto">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Durasi Waktu Presensi</label>
                            <select name="range" x-model="exportRange" class="w-full sm:w-64 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                                <option value="7">7 hari terakhir</option>
                                <option value="14">14 hari terakhir</option>
                                <option value="30">30 hari terakhir (1 bulan)</option>
                                <option value="60">60 hari terakhir (2 bulan)</option>
                                <option value="90">90 hari terakhir (3 bulan)</option>
                                <option value="180">180 hari terakhir (1 semester)</option>
                                <option value="all">Semua foto tersimpan</option>
                                <option value="custom">Rentang tanggal kustom...</option>
                            </select>
                        </div>

                        <template x-if="exportRange === 'custom'">
                            <div class="flex flex-wrap items-end gap-2.5 w-full sm:w-auto">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Dari Tanggal *</label>
                                    <input type="date" name="start_date" value="{{ old('start_date', now()->subDays(29)->toDateString()) }}" required
                                           class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sampai Tanggal *</label>
                                    <input type="date" name="end_date" value="{{ old('end_date', now()->toDateString()) }}" required
                                           class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                            </div>
                        </template>

                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl btn-brand px-5 py-2.5 text-sm font-bold text-white shadow-xs cursor-pointer">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                            </svg>
                            <span>Unduh Arsip Foto (ZIP)</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Pembersihan Foto Selfie Lama --}}
            <div class="rounded-2xl border border-rose-200/80 bg-rose-50/35 p-4 sm:p-5 space-y-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Bersihkan Foto Selfie Lama</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Menghapus file foto lama dari server secara permanen; data kehadiran tetap tersimpan.</p>
                </div>

                <form method="POST" action="{{ route('admin.settings.prune-photos') }}"
                      onsubmit="return confirm('Hapus semua file foto selfie presensi yang lebih lama dari durasi terpilih? Data jam & status presensi tetap aman dan utuh.')"
                      class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hapus Foto Lebih Lama Dari</label>
                        <select name="days" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                            @foreach([7 => '7 hari', 14 => '14 hari', 30 => '30 hari (1 bulan)', 60 => '60 hari (2 bulan)', 90 => '90 hari (3 bulan)', 180 => '180 hari (6 bulan)'] as $dVal => $dLabel)
                                <option value="{{ $dVal }}" @selected($defaultPruneDays === $dVal)>{{ $dLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-rose-700 transition cursor-pointer">
                        Bersihkan Foto Lama Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
