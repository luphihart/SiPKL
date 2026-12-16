@extends('layouts.app')

@section('title', 'Kartu Siswa')

@section('content')
@php
    $cardExportPayload = [
        'studentName' => $student->name,
        'initials' => $student->initials(),
        'nis' => $nis,
        'safeNis' => $safeNis,
        'className' => $className,
        'majorName' => $majorName,
        'periodText' => $periodText,
        'schoolName' => $branding['school_name'],
        'schoolAddress' => $branding['school_address'],
        'schoolPhone' => $branding['school_phone'],
        'schoolWebsite' => $branding['school_website'],
        'schoolLogoUrl' => $branding['school_logo_path'] ? asset('storage/'.$branding['school_logo_path']) : null,
        'avatarUrl' => $student->avatar_path ? asset('storage/'.$student->avatar_path) : null,
        'cardHeaderColor' => $branding['card_header_color'],
        'cardAccentColor' => $branding['card_accent_color'],
        'cardFooterText' => $branding['card_footer_text'],
    ];
@endphp

<div class="max-w-5xl mx-auto space-y-6"
     x-data="{
         cardData: @js($cardExportPayload),
         photoModal: false,
         previewUrl: null,
         pngMenu: false,
         jpgMenu: false,
         exporting: false,
         exportError: '',
         onPickPhoto(e) {
             const file = e.target.files?.[0];
             if (!file) { this.previewUrl = null; return; }
             if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
             this.previewUrl = URL.createObjectURL(file);
         },
         async downloadImage(side, format) {
             this.pngMenu = false;
             this.jpgMenu = false;
             this.exporting = true;
             this.exportError = '';
             try {
                 const mod = await window.loadStudentCardExporter();
                 await mod.exportStudentCard(this.cardData, side, format);
             } catch (err) {
                 this.exportError = 'Gagal membuat gambar kartu. Silakan coba lagi.';
             } finally {
                 this.exporting = false;
             }
         }
     }"
     @keydown.escape.window="photoModal = false; pngMenu = false; jpgMenu = false">

    {{-- Bilah Aksi: Upload Foto & Unduh PDF / PNG / JPG --}}
    <div class="surface-card rounded-2xl p-3.5 sm:p-4 no-print">
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:justify-between sm:gap-3">
            <button type="button"
                    @click="photoModal = true"
                    class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs sm:text-sm font-bold text-slate-800 hover:bg-slate-50 transition cursor-pointer">
                <svg class="h-4 w-4 shrink-0 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>
                </svg>
                <span class="truncate">{{ $student->avatar_path ? 'Ganti Foto' : 'Upload Foto' }}</span>
            </button>

            <div class="contents sm:flex sm:items-center sm:gap-2">
                {{-- Unduh PDF 2 Halaman --}}
                <a href="{{ route('student.card.pdf') }}" target="_blank"
                   class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 rounded-xl btn-brand px-3.5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-xs transition">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                    </svg>
                    <span>Unduh PDF</span>
                </a>

                {{-- Unduh PNG Dropdown --}}
                <div class="relative" @click.outside="pngMenu = false">
                    <button type="button"
                            @click="pngMenu = !pngMenu; jpgMenu = false"
                            :disabled="exporting"
                            class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2.5 text-xs sm:text-sm font-bold text-white hover:bg-slate-800 disabled:opacity-50 transition cursor-pointer">
                        <span>Unduh PNG</span>
                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </button>
                    <div x-show="pngMenu" x-cloak x-transition
                         class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-52 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl z-30 text-xs">
                        <button type="button" @click="downloadImage('both', 'png')" class="w-full rounded-lg px-3 py-2 text-left font-semibold text-slate-800 hover:bg-slate-100 cursor-pointer">
                            Depan &amp; Belakang (Gabung)
                        </button>
                        <button type="button" @click="downloadImage('front', 'png')" class="w-full rounded-lg px-3 py-2 text-left font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                            Halaman 1 (Depan)
                        </button>
                        <button type="button" @click="downloadImage('back', 'png')" class="w-full rounded-lg px-3 py-2 text-left font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                            Halaman 2 (Belakang)
                        </button>
                    </div>
                </div>

                {{-- Unduh JPG Dropdown --}}
                <div class="relative" @click.outside="jpgMenu = false">
                    <button type="button"
                            @click="jpgMenu = !jpgMenu; pngMenu = false"
                            :disabled="exporting"
                            class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs sm:text-sm font-bold text-slate-800 hover:bg-slate-50 disabled:opacity-50 transition cursor-pointer">
                        <span>Unduh JPG</span>
                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </button>
                    <div x-show="jpgMenu" x-cloak x-transition
                         class="absolute right-0 mt-1.5 w-52 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl z-30 text-xs">
                        <button type="button" @click="downloadImage('both', 'jpg')" class="w-full rounded-lg px-3 py-2 text-left font-semibold text-slate-800 hover:bg-slate-100 cursor-pointer">
                            Depan &amp; Belakang (Gabung)
                        </button>
                        <button type="button" @click="downloadImage('front', 'jpg')" class="w-full rounded-lg px-3 py-2 text-left font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                            Halaman 1 (Depan)
                        </button>
                        <button type="button" @click="downloadImage('back', 'jpg')" class="w-full rounded-lg px-3 py-2 text-left font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                            Halaman 2 (Belakang)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div x-show="exportError" x-cloak class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-700" x-text="exportError"></div>

    @if(! $student->avatar_path)
        <div class="rounded-2xl border border-amber-200 bg-amber-50/90 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-900 no-print">
            <span>Foto siswa belum diunggah. Unggah pas foto formal agar tampil pada Kartu Peserta PKL.</span>
            <button type="button" @click="photoModal = true" class="font-bold text-amber-900 underline cursor-pointer">Upload Sekarang &rarr;</button>
        </div>
    @endif

    {{-- Pratinjau 2 Halaman Berdampingan (Depan & Belakang) --}}
    <div class="flex flex-wrap items-start justify-center gap-8 py-2">
        {{-- HALAMAN 1: DEPAN --}}
        <div class="flex flex-col items-center gap-2.5">
            <span class="rounded-full bg-slate-200/80 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-slate-600 no-print">
                Halaman 1 &middot; Depan
            </span>

            <div class="relative flex flex-col overflow-hidden rounded-[26px] border border-slate-200/90 bg-white shadow-2xl shadow-slate-900/15 select-none"
                 style="width: 320px; height: 480px;">
                {{-- Header Gradient Wave --}}
                <div class="relative overflow-hidden px-5 pt-4 pb-11 text-center text-white"
                     style="background: linear-gradient(135deg, {{ $branding['card_header_color'] }}, {{ $branding['card_accent_color'] }}); border-bottom-left-radius: 50% 22px; border-bottom-right-radius: 50% 22px;">
                    <div class="pointer-events-none absolute -top-8 -left-8 h-28 w-28 rounded-full bg-white/10"></div>
                    <div class="pointer-events-none absolute -bottom-10 -right-8 h-36 w-36 rounded-full bg-white/10"></div>
                    <div class="relative z-10 flex flex-col items-center">
                        @if($branding['school_logo_path'])
                            <div class="mb-1.5 flex h-9 w-9 items-center justify-center rounded-xl bg-white/95 p-1 shadow-sm">
                                <img src="{{ asset('storage/'.$branding['school_logo_path']) }}" alt="Logo" class="h-full w-full object-contain">
                            </div>
                        @endif
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-white/95">
                            KARTU PESERTA PKL
                        </div>
                        <div class="mt-0.5 text-[12.5px] font-extrabold uppercase leading-tight tracking-wide text-white">
                            {{ $branding['school_name'] }}
                        </div>
                    </div>
                </div>

                {{-- Foto Siswa (Centered Portrait Frame) --}}
                <div class="relative z-10 -mt-9 flex justify-center">
                    <button type="button"
                            @click="photoModal = true"
                            title="Klik untuk mengganti foto siswa"
                            class="group relative overflow-hidden rounded-2xl border-4 border-white bg-slate-100 shadow-lg transition hover:scale-[1.02] cursor-pointer"
                            style="width: 106px; height: 130px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.18), 0 0 0 2px {{ $branding['card_accent_color'] }}55;">
                        @if($student->avatar_path)
                            <img src="{{ asset('storage/'.$student->avatar_path) }}" alt="{{ $student->name }}" class="h-full w-full object-cover object-top">
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center bg-slate-100 text-slate-500">
                                <span class="text-3xl font-extrabold text-slate-500">{{ $student->initials() }}</span>
                                <span class="mt-1 text-[9px] font-semibold uppercase tracking-wider">Upload Foto</span>
                            </div>
                        @endif
                        <div class="absolute inset-0 flex items-center justify-center bg-slate-900/45 text-[10px] font-bold text-white opacity-0 transition group-hover:opacity-100 no-print">
                            Ganti Foto
                        </div>
                    </button>
                </div>

                {{-- Identitas Siswa Centered --}}
                <div class="flex-1 flex flex-col items-center justify-center px-5 py-2 text-center">
                    <h2 class="text-[15px] font-extrabold uppercase leading-snug tracking-tight text-slate-900">
                        {{ $student->name }}
                    </h2>

                    <div class="mt-1.5 inline-flex rounded-full px-4 py-0.5 text-[11px] font-bold tracking-wide text-white shadow-xs"
                         style="background-color: {{ $branding['card_header_color'] }};">
                        NIS. {{ $nis }}
                    </div>

                    <div class="my-2.5 flex items-center justify-center w-full">
                        <div class="relative h-[2px] w-32 rounded-full bg-slate-200">
                            <div class="absolute left-1/2 top-1/2 h-[3px] w-10 -translate-x-1/2 -translate-y-1/2 rounded-full"
                                 style="background-color: {{ $branding['card_accent_color'] }};"></div>
                        </div>
                    </div>

                    <div class="text-[13px] font-extrabold uppercase tracking-wide text-slate-900">
                        {{ $className }}
                    </div>
                    <div class="mt-0.5 text-[10.5px] font-semibold leading-snug text-slate-600">
                        {{ $majorName }}
                    </div>
                </div>

                {{-- Footer Teks Kartu Siswa (Halaman 1) --}}
                <div class="h-1 w-full shrink-0" style="background-color: {{ $branding['card_accent_color'] }};"></div>
                <div class="shrink-0 px-4 py-2.5 text-center text-[9px] font-medium leading-snug text-white"
                     style="background: linear-gradient(90deg, {{ $branding['card_header_color'] }}, {{ $branding['card_accent_color'] }});">
                    {{ $branding['card_footer_text'] }}
                </div>
            </div>
        </div>

        {{-- HALAMAN 2: BELAKANG --}}
        <div class="flex flex-col items-center gap-2.5">
            <span class="rounded-full bg-slate-200/80 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-slate-600 no-print">
                Halaman 2 &middot; Belakang
            </span>

            <div class="relative flex flex-col overflow-hidden rounded-[26px] border border-slate-200/90 bg-white shadow-2xl shadow-slate-900/15 select-none"
                 style="width: 320px; height: 480px;">
                {{-- Header Gradient Wave --}}
                <div class="relative overflow-hidden px-5 pt-5 pb-6 text-center text-white"
                     style="background: linear-gradient(135deg, {{ $branding['card_header_color'] }}, {{ $branding['card_accent_color'] }}); border-bottom-left-radius: 50% 18px; border-bottom-right-radius: 50% 18px;">
                    <div class="pointer-events-none absolute -top-8 -right-8 h-24 w-24 rounded-full bg-white/10"></div>
                    <div class="relative z-10">
                        <div class="text-[13px] font-extrabold uppercase tracking-[0.12em] text-white">
                            KARTU PESERTA PKL
                        </div>
                        <div class="mt-0.5 text-[9.5px] font-semibold uppercase tracking-wider text-white/85">
                            {{ $branding['school_name'] }}
                        </div>
                    </div>
                </div>

                {{-- Isi Belakang Centered --}}
                <div class="flex-1 flex flex-col items-center justify-between px-5 py-4 text-center">
                    {{-- Keterangan Resmi --}}
                    <div class="w-full rounded-2xl border border-slate-200/90 bg-slate-50/90 px-4 py-3.5">
                        <p class="text-[9.5px] font-bold uppercase leading-relaxed tracking-wide text-slate-800">
                            NAMA YANG BERSANGKUTAN PADA KARTU INI ADALAH SISWA PRAKTIK KERJA LAPANGAN (PKL) DARI {{ mb_strtoupper($branding['school_name']) }} JURUSAN {{ mb_strtoupper($majorName) }}
                        </p>
                    </div>

                    {{-- Masa Berlaku --}}
                    <div class="w-full rounded-2xl px-4 py-3"
                         style="background-color: {{ $branding['card_header_color'] }}12; border: 1px solid {{ $branding['card_header_color'] }}38;">
                        <div class="text-[9px] font-extrabold uppercase tracking-[0.12em]"
                             style="color: {{ $branding['card_header_color'] }};">
                            KARTU INI BERLAKU MULAI
                        </div>
                        <div class="mt-1 text-[11px] font-extrabold leading-snug text-slate-900">
                            {{ $periodText }}
                        </div>
                    </div>

                    {{-- Divider + Contact --}}
                    <div class="w-full pt-2.5 border-t border-slate-200/90 space-y-1">
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.16em]"
                             style="color: {{ $branding['card_header_color'] }};">
                            CONTACT
                        </div>
                        <div class="text-[11.5px] font-extrabold text-slate-900 leading-tight pt-0.5">
                            {{ $branding['school_name'] }}
                        </div>
                        <div class="text-[9.5px] text-slate-600 leading-relaxed px-1">
                            {{ $branding['school_address'] }}
                        </div>
                        @if(! empty($branding['school_phone']))
                            <div class="text-[10px] font-bold text-slate-700 pt-0.5">
                                Telp. {{ $branding['school_phone'] }}
                            </div>
                        @endif
                        @if(! empty($branding['school_website']))
                            <div class="text-[10px] font-bold" style="color: {{ $branding['card_header_color'] }};">
                                {{ $branding['school_website'] }}
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Footer Accent Bar --}}
                <div class="h-1 w-full" style="background-color: {{ $branding['card_accent_color'] }};"></div>
                <div class="h-3.5 w-full" style="background: linear-gradient(90deg, {{ $branding['card_header_color'] }}, {{ $branding['card_accent_color'] }});"></div>
            </div>
        </div>
    </div>

    {{-- Modal Upload / Ganti Foto Siswa --}}
    <div x-show="photoModal" x-cloak
         class="modal-backdrop no-print"
         @click.self="photoModal = false">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900">Upload Foto Siswa</h3>
                <button type="button" @click="photoModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>

            <form method="POST" action="{{ route('student.card.photo') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="flex justify-center">
                    <div class="h-36 w-28 overflow-hidden rounded-2xl border-2 border-slate-200 bg-slate-100 flex items-center justify-center">
                        <template x-if="previewUrl">
                            <img :src="previewUrl" alt="Pratinjau" class="h-full w-full object-cover object-top">
                        </template>
                        <template x-if="!previewUrl">
                            @if($student->avatar_path)
                                <img src="{{ asset('storage/'.$student->avatar_path) }}" alt="{{ $student->name }}" class="h-full w-full object-cover object-top">
                            @else
                                <span class="text-2xl font-bold text-slate-500">{{ $student->initials() }}</span>
                            @endif
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Pilih Pas Foto Siswa * <span class="font-normal text-slate-500">(1 foto JPG/PNG/WebP, maks 10 MB)</span>
                    </label>
                    <input type="file"
                           name="photo"
                           required
                           accept=".jpg,.jpeg,.png,.webp"
                           @change="onPickPhoto($event)"
                           class="w-full text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 py-1.5 file:text-xs file:font-semibold file:text-white">
                    <p class="mt-1.5 text-[11px] text-slate-500">Gunakan pas foto rasio tegak (3×4) agar tampil rapi pada kartu.</p>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" @click="photoModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-xs font-bold text-white cursor-pointer">Simpan Foto</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
