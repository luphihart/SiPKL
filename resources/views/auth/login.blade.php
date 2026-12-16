@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="relative min-h-screen flex flex-col bg-slate-50 overflow-x-hidden lg:items-center lg:justify-center lg:px-8 lg:py-8"
     x-data="{
         email: @js((string) old('email', '')),
         password: '',
         showPass: false,
         submitting: false,
         ts: {{ now()->timestamp * 1000 }},
         clockStr: '{{ now()->format('H:i') }}',
         init() {
             setInterval(() => {
                 this.ts += 1000;
                 const d = new Date(this.ts);
                 this.clockStr = d.toLocaleTimeString('id-ID', {
                     timeZone: 'Asia/Jakarta',
                     hour12: false,
                     hour: '2-digit',
                     minute: '2-digit'
                 }).replace(/\./g, ':');
             }, 1000);
         }
     }">

    {{-- Latar Belakang Luminos & Pola Halus (Desktop >= lg) --}}
    <div class="pointer-events-none fixed inset-0 z-0 hidden overflow-hidden lg:block">
        <div class="absolute -top-32 -left-24 h-96 w-96 rounded-full opacity-[0.14] blur-3xl" style="background: var(--brand-primary);"></div>
        <div class="absolute -bottom-36 -right-24 h-[28rem] w-[28rem] rounded-full opacity-[0.12] blur-3xl" style="background: var(--brand-accent);"></div>
        <div class="absolute inset-0 opacity-[0.35]" style="background-image: radial-gradient(rgba(15, 23, 42, 0.08) 1px, transparent 1px); background-size: 24px 24px;"></div>
    </div>

    {{-- Mobile App-Style Hero Header (< lg) --}}
    <div class="relative z-10 overflow-hidden rounded-b-[2.25rem] px-5 pt-6 pb-20 text-white shadow-lg lg:hidden"
         style="background: linear-gradient(155deg, color-mix(in srgb, var(--brand-primary) 88%, #020617) 0%, var(--brand-primary) 52%, color-mix(in srgb, var(--brand-accent) 82%, #020617) 100%);">

        {{-- Aksen Geometris & Cahaya Lembut --}}
        <div class="pointer-events-none absolute -top-16 -right-14 h-52 w-52 rounded-full border border-white/15 bg-white/[0.06]"></div>
        <div class="pointer-events-none absolute -bottom-20 -left-16 h-56 w-56 rounded-full border border-white/10 bg-white/[0.05]"></div>
        <div class="pointer-events-none absolute top-10 left-1/2 -translate-x-1/2 h-40 w-72 rounded-full bg-white/15 blur-3xl"></div>
        <div class="pointer-events-none absolute inset-0 opacity-20" style="background-image: radial-gradient(rgba(255,255,255,0.32) 1px, transparent 1px); background-size: 20px 20px;"></div>

        <div class="relative z-10 mx-auto max-w-md">
            {{-- Top Bar: Badge Portal & Jam WIB --}}
            <div class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/12 px-3 py-1 text-[11px] font-semibold text-white/95 backdrop-blur-xs">
                    <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                    Portal Resmi PKL
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/12 px-3 py-1 font-mono text-[11px] font-semibold text-white backdrop-blur-xs tabular-nums">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-300"></span>
                    </span>
                    <span x-text="clockStr + ' WIB'">{{ now()->format('H:i') }} WIB</span>
                </span>
            </div>

            {{-- Identitas Sekolah Terpusat --}}
            <div class="mt-6 flex flex-col items-center text-center">
                @if($branding['school_logo_path'])
                    <div class="flex h-[4.5rem] w-[4.5rem] items-center justify-center rounded-2xl bg-white p-2 shadow-[0_14px_32px_-8px_rgba(2,6,23,0.35)] ring-4 ring-white/20">
                        <img src="{{ asset('storage/'.$branding['school_logo_path']) }}" alt="Logo Sekolah" class="h-full w-full object-contain">
                    </div>
                @else
                    <div class="flex h-[4.5rem] w-[4.5rem] items-center justify-center rounded-2xl bg-white/15 font-display text-2xl font-extrabold tracking-tight text-white shadow-lg ring-4 ring-white/20 backdrop-blur-xs">
                        {{ strtoupper(substr($branding['app_name'], 0, 2)) }}
                    </div>
                @endif

                <h1 class="mt-3.5 font-display text-2xl font-extrabold tracking-tight text-white">
                    {{ $branding['app_name'] }}
                </h1>
                <p class="mt-0.5 text-sm font-medium text-white/85">
                    {{ $branding['school_name'] }}
                </p>

                {{-- Pil Fitur Ringkas --}}
                <div class="mt-4 flex flex-wrap items-center justify-center gap-1.5">
                    <span class="inline-flex items-center gap-1 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-medium text-white/95 backdrop-blur-xs">
                        <svg class="h-3 w-3 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                        Selfie &amp; GPS
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-medium text-white/95 backdrop-blur-xs">
                        <svg class="h-3 w-3 text-sky-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25v14.25"/></svg>
                        Jurnal Harian
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-medium text-white/95 backdrop-blur-xs">
                        <svg class="h-3 w-3 text-amber-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Penilaian
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Kartu Login Terpadu (Mobile Floating Sheet / Desktop Centered Split Card) --}}
    <div class="relative z-20 -mt-11 mx-4 sm:mx-auto sm:w-full sm:max-w-md overflow-hidden rounded-[1.75rem] border border-slate-200/80 bg-white shadow-[0_20px_50px_-16px_rgba(15,23,42,0.16)] lg:mt-0 lg:mx-0 lg:max-w-[980px] lg:rounded-3xl lg:shadow-[0_24px_64px_-24px_rgba(15,23,42,0.16)] lg:grid lg:grid-cols-12">

        {{-- Panel Kiri: Identitas Sekolah & Ringkasan Layanan (Desktop >= lg) --}}
        <div class="relative hidden lg:col-span-6 lg:flex lg:flex-col lg:justify-between overflow-hidden p-10 text-white"
             style="background: linear-gradient(155deg, color-mix(in srgb, var(--brand-primary) 84%, #020617) 0%, color-mix(in srgb, var(--brand-primary) 64%, #0f172a) 55%, color-mix(in srgb, var(--brand-accent) 78%, #020617) 100%);">

            {{-- Aksen Geometris Lembut --}}
            <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full border border-white/15 bg-white/[0.04]"></div>
            <div class="pointer-events-none absolute -bottom-28 -left-20 h-80 w-80 rounded-full border border-white/10 bg-white/[0.03]"></div>
            <div class="pointer-events-none absolute inset-0 opacity-20" style="background-image: radial-gradient(rgba(255,255,255,0.28) 1px, transparent 1px); background-size: 22px 22px;"></div>

            {{-- Header Brand + Jam Server WIB --}}
            <div class="relative z-10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if($branding['school_logo_path'])
                        <img src="{{ asset('storage/'.$branding['school_logo_path']) }}" alt="Logo Sekolah" class="h-11 w-11 shrink-0 rounded-2xl bg-white object-contain p-1.5 shadow-md">
                    @else
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25 font-display text-base font-bold tracking-tight text-white">
                            {{ strtoupper(substr($branding['app_name'], 0, 2)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="truncate font-display text-base font-bold tracking-tight text-white">{{ $branding['app_name'] }}</div>
                        <div class="truncate text-xs font-medium text-white/75">{{ $branding['school_name'] }}</div>
                    </div>
                </div>

                <div class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold text-white/95 backdrop-blur-xs tabular-nums">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-300"></span>
                    </span>
                    <span x-text="clockStr + ' WIB'">{{ now()->format('H:i') }} WIB</span>
                </div>
            </div>

            {{-- Konten Utama Showcase --}}
            <div class="relative z-10 my-8 space-y-6">
                <div class="space-y-2.5">
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold text-white/90">
                        Portal Resmi Praktik Kerja Lapangan
                    </div>
                    <h2 class="font-display text-3xl font-bold tracking-tight leading-[1.18] text-white">
                        Satu pintu pengelolaan PKL yang tertib dan transparan.
                    </h2>
                    <p class="text-sm leading-relaxed text-white/80">
                        {{ $branding['app_tagline'] }}. Terhubung untuk Admin Sekolah, Guru Pembimbing, Pembimbing Industri, dan Siswa.
                    </p>
                </div>

                {{-- Daftar Fitur Utama Ringkas --}}
                <div class="space-y-2.5">
                    <div class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3 backdrop-blur-xs">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-white">Presensi Selfie &amp; Validasi GPS</div>
                            <div class="text-xs text-white/75">Deteksi wajah, radius lokasi, dan shift otomatis</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3 backdrop-blur-xs">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25v14.25m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292"/></svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-white">Jurnal Harian &amp; Monitoring Industri</div>
                            <div class="text-xs text-white/75">Review cepat pembimbing lengkap dengan foto bukti</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3 backdrop-blur-xs">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-white">Kartu Peserta, SPPD &amp; Nilai Akhir</div>
                            <div class="text-xs text-white/75">Laporan rekap PDF/CSV &amp; lembar penilaian resmi</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Panel Kiri --}}
            <div class="relative z-10 flex items-center justify-between gap-3 border-t border-white/15 pt-4 text-xs text-white/75">
                <span class="truncate">{{ $branding['school_address'] ?: $branding['school_name'] }}</span>
                <span class="shrink-0 font-semibold text-white/90">&copy; {{ date('Y') }}</span>
            </div>
        </div>

        {{-- Panel Kanan: Form Login Bersih --}}
        <div class="lg:col-span-6 flex flex-col justify-center px-6 py-7 sm:p-9 lg:p-11">
            {{-- Judul Form --}}
            <div class="text-center lg:text-left">
                <div class="hidden lg:inline-flex items-center gap-2 rounded-full bg-brand-soft px-3 py-1 text-xs font-bold text-brand">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                    Portal Masuk
                </div>
                <h2 class="font-display text-xl sm:text-2xl lg:mt-3 lg:text-[1.7rem] font-bold tracking-tight text-slate-900">
                    Masuk ke Akun Anda
                </h2>
                <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">
                    Gunakan email dan kata sandi yang terdaftar di {{ $branding['school_name'] }}.
                </p>
            </div>

            {{-- Notifikasi Sukses / Error --}}
            @if(session('success'))
                <div class="mt-5 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-xs font-medium text-emerald-800">
                    <svg class="h-4 w-4 shrink-0 text-emerald-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mt-5 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs font-medium text-rose-700">
                    <svg class="h-4 w-4 shrink-0 text-rose-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            {{-- Form Autentikasi --}}
            <form method="POST" action="{{ route('login.attempt') }}" @submit="submitting = true" class="mt-5 lg:mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                        </span>
                        <input id="email"
                               name="email"
                               type="email"
                               x-model="email"
                               required
                               autofocus
                               autocomplete="email"
                               placeholder="Masukkan email terdaftar"
                               class="w-full rounded-2xl border border-slate-300/90 bg-white pl-10 pr-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                        </span>
                        <input id="password"
                               name="password"
                               :type="showPass ? 'text' : 'password'"
                               x-model="password"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan kata sandi"
                               class="w-full rounded-2xl border border-slate-300/90 bg-white pl-10 pr-11 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand">
                        <button type="button"
                                @click="showPass = !showPass"
                                class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition cursor-pointer"
                                :aria-label="showPass ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                :title="showPass ? 'Sembunyikan' : 'Tampilkan'">
                            <svg x-show="!showPass" class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <svg x-show="showPass" x-cloak class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-0.5">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand">
                        <span>Tetap masuk di perangkat ini</span>
                    </label>
                </div>

                <button type="submit"
                        :disabled="submitting"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-2xl btn-brand px-4 py-3.5 text-sm font-bold active:scale-[0.99] disabled:opacity-70 cursor-pointer">
                    <span x-text="submitting ? 'Memverifikasi...' : @js('Masuk ke '.$branding['app_name'])">Masuk ke {{ $branding['app_name'] }}</span>
                    <svg x-show="!submitting" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </button>
            </form>

            {{-- Bantuan Akun --}}
            <div class="mt-6 rounded-2xl border border-slate-100 bg-slate-50/80 px-4 py-3 text-center text-xs leading-relaxed text-slate-500">
                Belum memiliki akun atau lupa kata sandi?<br>
                Hubungi <span class="font-semibold text-slate-700">Admin Sekolah</span> atau <span class="font-semibold text-slate-700">Koordinator PKL</span>.
            </div>
        </div>
    </div>

    {{-- Footer Bawah Kartu --}}
    <p class="relative z-10 mt-6 pb-6 lg:pb-0 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} {{ $branding['school_name'] }} &middot; {{ $branding['app_name'] }}
    </p>
</div>
@endsection
