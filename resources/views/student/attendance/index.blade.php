@extends('layouts.app')

@section('title', 'Presensi Selfie + GPS')

@section('content')
@if(! $placement)
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800">
        Anda belum memiliki penempatan PKL aktif sehingga belum dapat melakukan presensi.
    </div>
@else
    @php
        $company = $placement->company;
        $attendance = $context['attendance'];
        $schedule = $context['schedule'];
        $holiday = $context['holiday'];
        $exemptLeave = $context['exempt_leave'];
        $windows = $context['windows'];
        $isShiftMode = (bool) ($context['is_shift_mode'] ?? false);
        $shifts = $context['shifts'] ?? collect();
        $shiftWindows = $context['shift_windows'] ?? [];
        $recommendedShiftId = $context['recommended_shift_id'] ?? null;
        $weeklyOffUsed = (int) ($context['weekly_off_used'] ?? 0);
        $weeklyOffLimit = (int) ($context['weekly_off_limit'] ?? 0);
        $isShiftOffToday = $attendance && $attendance->status === \App\Enums\AttendanceStatus::ShiftOff;
        $hasActiveWorkday = $isShiftMode ? $shifts->isNotEmpty() : ($schedule && $schedule->is_workday);
        $canAttendToday = ! $holiday && ! $exemptLeave && ! $isShiftOffToday && $hasActiveWorkday;
        $isCompleteToday = $attendance && $attendance->check_in_at && $attendance->check_out_at;
    @endphp
    <div class="space-y-5 max-w-4xl mx-auto"
         x-data="attendanceCamera({
             companyLat: {{ (float) $company->latitude }},
             companyLng: {{ (float) $company->longitude }},
             radius: {{ (int) $company->radius_meters }},
             maxAccuracy: {{ (int) $maxGpsAccuracy }},
             serverTs: {{ $context['server_now']->timestamp * 1000 }},
             selectedShiftId: {{ $recommendedShiftId ? (int) $recommendedShiftId : 'null' }},
             canAutoStartCamera: {{ ($canAttendToday && ! $isCompleteToday) ? 'true' : 'false' }},
             faceDetectionEnabled: {{ $faceDetectionEnabled ? 'true' : 'false' }},
             faceLivenessMode: '{{ $faceLivenessMode }}',
             wasmUrl: '{{ asset('vendor/mediapipe/wasm') }}',
             detectorModelUrl: '{{ asset('vendor/mediapipe/models/blaze_face_short_range.tflite') }}',
             landmarkerModelUrl: '{{ asset('vendor/mediapipe/models/face_landmarker.task') }}'
         })">

        {{-- 1. PALING ATAS: Kartu Kamera Selfie Live & Aksi Presensi --}}
        <div class="surface-card rounded-3xl p-4 sm:p-6 space-y-4">
            {{-- Header Ringkas: Perusahaan + Jam Server Live --}}
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="truncate text-base font-bold text-slate-900">{{ $company->name }}</h2>
                    <p class="text-xs text-slate-500">
                        @if($isShiftMode)
                            @if($attendance && $attendance->shift_name_snapshot)
                                {{ $attendance->shift_name_snapshot }} &middot; {{ substr((string) $attendance->shift_start_snapshot, 0, 5) }}&ndash;{{ substr((string) $attendance->shift_end_snapshot, 0, 5) }}{{ $attendance->shift_is_overnight ? ' (+1 hari)' : '' }}
                            @else
                                Mode Shift &amp; Libur Bergilir
                            @endif
                        @elseif($schedule && $schedule->is_workday)
                            Jam kerja {{ substr($schedule->start_time, 0, 5) }}&ndash;{{ substr($schedule->end_time, 0, 5) }}
                        @else
                            Hari Libur
                        @endif
                    </p>
                </div>
                <div class="shrink-0 rounded-xl bg-slate-900 px-3 py-1.5 text-right text-white">
                    <div class="font-mono text-sm font-bold tabular-nums" x-text="serverClock"></div>
                    <div class="text-xs text-slate-400">WIB</div>
                </div>
            </div>

            {{-- Status Hari Libur / Izin / Libur Shift / Selesai --}}
            @if($holiday)
                <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm font-medium text-sky-800">
                    Hari ini libur ({{ $holiday->name }}). Presensi tidak diperlukan.
                </div>
            @elseif($exemptLeave)
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
                    Pengajuan <strong>{{ $exemptLeave->type->label() }}</strong> Anda telah disetujui hari ini. Presensi masuk dibebaskan.
                </div>
            @elseif($isShiftOffToday)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-violet-200 bg-violet-50 p-4 text-sm text-violet-900">
                    <div>
                        <div class="font-bold">Hari ini ditandai sebagai Libur Shift (Off).</div>
                        @if($attendance->correction_reason && $attendance->correction_reason !== 'Libur Shift (Off)')
                            <div class="text-xs text-violet-700 mt-0.5">{{ $attendance->correction_reason }}</div>
                        @endif
                    </div>
                    @if(! $attendance->is_manual)
                        <form method="POST" action="{{ route('student.attendance.shift-off.cancel') }}" onsubmit="return confirm('Batalkan Libur Shift hari ini agar bisa melakukan presensi masuk?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-xl border border-violet-300 bg-white px-3 py-1.5 text-xs font-bold text-violet-800 hover:bg-violet-100 cursor-pointer">
                                Batalkan Off
                            </button>
                        </form>
                    @endif
                </div>
            @elseif($isShiftMode && $shifts->isEmpty())
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    Daftar shift untuk perusahaan ini belum diatur oleh Admin Sekolah.
                </div>
            @elseif(! $isShiftMode && (! $schedule || ! $schedule->is_workday))
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                    Hari ini bukan hari kerja sesuai jadwal perusahaan.
                </div>
            @elseif($isCompleteToday)
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">
                    Presensi masuk &amp; pulang hari ini sudah lengkap. Terima kasih!
                </div>
            @endif

            {{-- Pemilih Shift & Opsi Libur Shift (khusus Perusahaan Mode Shift sebelum Check-in) --}}
            @if($canAttendToday && $isShiftMode && (! $attendance || ! $attendance->check_in_at))
                <div class="space-y-2.5" x-data="{ showOffForm: false }">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-600">Pilih Shift</span>
                        @if($weeklyOffLimit > 0)
                            <button type="button" @click="showOffForm = !showOffForm"
                                    class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer">
                                <span class="h-1.5 w-1.5 rounded-full bg-violet-500"></span>
                                <span x-text="showOffForm ? 'Tutup' : 'Libur Shift (Off)'"></span>
                            </button>
                        @endif
                    </div>

                    @php
                        $shiftGridClass = $shifts->count() >= 3 ? 'grid-cols-2 sm:grid-cols-3' : ($shifts->count() === 2 ? 'grid-cols-2' : 'grid-cols-1');
                    @endphp
                    <div class="grid gap-2 {{ $shiftGridClass }}">
                        @foreach($shifts as $sh)
                            @php $isOpen = $shiftWindows[$sh->id]['is_open_now'] ?? false; @endphp
                            <button type="button" @click="selectedShiftId = {{ $sh->id }}"
                                    :class="selectedShiftId === {{ $sh->id }}
                                        ? 'border-brand bg-brand/5 ring-1 ring-brand/30 shadow-xs'
                                        : 'border-slate-200/90 bg-slate-50/50 hover:bg-white hover:border-slate-300'"
                                    class="relative flex flex-col justify-between rounded-2xl border px-3.5 py-2.5 text-left transition cursor-pointer">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="truncate text-xs font-bold"
                                          :class="selectedShiftId === {{ $sh->id }} ? 'text-brand' : 'text-slate-800'">
                                        {{ $sh->name }}
                                    </span>
                                    <span x-show="selectedShiftId === {{ $sh->id }}"
                                          class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-brand text-[10px] font-bold text-white">
                                        &#10003;
                                    </span>
                                    @if($isOpen)
                                        <span x-show="selectedShiftId !== {{ $sh->id }}" class="h-2 w-2 shrink-0 rounded-full bg-emerald-500" title="Sedang buka"></span>
                                    @endif
                                </div>
                                <div class="mt-1 flex items-center justify-between gap-1">
                                    <span class="font-mono text-[11px] font-medium text-slate-500 tabular-nums">{{ $sh->timeRangeLabel() }}</span>
                                    @if($isOpen)
                                        <span class="rounded-full bg-emerald-100/90 px-2 py-0.5 text-[11px] font-bold text-emerald-700">Buka</span>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>

                    @if($weeklyOffLimit > 0)
                        <div x-show="showOffForm" x-cloak x-transition class="rounded-2xl border border-slate-200 bg-slate-50/80 p-3 space-y-2">
                            @if($weeklyOffUsed >= $weeklyOffLimit)
                                <p class="text-xs font-medium text-rose-700">
                                    Jatah Libur Shift minggu ini sudah terpakai ({{ $weeklyOffUsed }}/{{ $weeklyOffLimit }} hari).
                                </p>
                            @else
                                <div class="flex items-center justify-between text-[11px] text-slate-600">
                                    <span class="font-semibold text-slate-800">Tandai Libur Shift (Off) Hari Ini</span>
                                    <span class="font-medium">Sisa {{ $weeklyOffLimit - $weeklyOffUsed }}/{{ $weeklyOffLimit }} minggu ini</span>
                                </div>
                                <form method="POST" action="{{ route('student.attendance.shift-off') }}"
                                      onsubmit="return confirm('Tandai hari ini sebagai Libur Shift (Off)?')"
                                      class="flex flex-col sm:flex-row gap-2">
                                    @csrf
                                    <input type="text" name="notes" placeholder="Catatan singkat (opsional)"
                                           class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800 cursor-pointer whitespace-nowrap">
                                        Konfirmasi Libur Shift
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            {{-- Kamera Selfie Live Oval Wajah (otomatis aktif jika masih perlu check-in atau check-out) --}}
            @if($canAttendToday && ! $isCompleteToday)
                <div class="space-y-3">
                    {{-- Panggung Kamera Gelap + Bingkai Oval Wajah --}}
                    <div class="relative overflow-hidden rounded-3xl bg-slate-950 px-4 pt-3.5 pb-4 ring-1 ring-slate-900/15 flex flex-col items-center gap-3.5">
                        {{-- Efek cahaya halus di latar kamera --}}
                        <div class="pointer-events-none absolute -top-16 left-1/2 h-44 w-64 -translate-x-1/2 rounded-full opacity-20 blur-3xl transition-colors duration-300"
                             :class="faceHaloBg"></div>

                        {{-- Baris Atas: Pill GPS & Kalibrasi --}}
                        <div class="relative z-10 w-full flex items-center justify-between gap-2">
                            <div class="inline-flex min-w-0 items-center gap-1.5 rounded-full bg-white/10 border border-white/10 px-3 py-1 text-xs font-semibold text-white backdrop-blur-sm">
                                <span class="h-2 w-2 shrink-0 rounded-full"
                                      :class="gpsValid ? 'bg-emerald-400' : (lat !== null ? 'bg-rose-400' : 'bg-amber-400 animate-pulse')"></span>
                                <span class="truncate" x-text="gpsStatusLabel"></span>
                            </div>
                            <button type="button" @click="refreshGps(true)"
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-white/10 border border-white/10 px-2.5 py-1 text-xs font-semibold text-white hover:bg-white/20 backdrop-blur-sm transition cursor-pointer">
                                <span x-show="gpsCalibrating" class="h-1.5 w-1.5 rounded-full bg-sky-400 animate-ping"></span>
                                <span x-text="gpsCalibrating ? 'Kalibrasi...' : 'Kalibrasi GPS'"></span>
                            </button>
                        </div>

                        {{-- Bingkai Kamera Bentuk Oval Menyerupai Wajah --}}
                        <div class="relative z-10 my-0.5 flex items-center justify-center">
                            {{-- Ring Cahaya Dinamis Luar --}}
                            <div class="relative p-1.5 transition-all duration-300"
                                 :class="faceOvalRingClass"
                                 style="border-radius: 50% 50% 47% 47% / 43% 43% 57% 57%;">
                                {{-- Viewport Oval Kamera --}}
                                <div x-ref="ovalBox"
                                     class="relative overflow-hidden bg-slate-900 w-[224px] h-[292px] sm:w-[248px] sm:h-[322px] flex items-center justify-center shadow-inner"
                                     style="border-radius: 50% 50% 47% 47% / 43% 43% 57% 57%;">
                                    <video x-ref="video" autoplay playsinline muted
                                           class="h-full w-full object-cover scale-x-[-1]"
                                           x-show="!capturedPhoto && cameraActive"></video>
                                    <img :src="capturedPhoto" alt="Pratinjau Selfie"
                                         class="h-full w-full object-cover"
                                         x-show="capturedPhoto" x-cloak>

                                    {{-- Garis Panduan Siluet Wajah Halus di dalam Oval (hilang setelah foto diambil) --}}
                                    <svg x-show="cameraActive && !capturedPhoto" x-cloak
                                         viewBox="0 0 220 286"
                                         class="pointer-events-none absolute inset-0 h-full w-full p-3 transition-opacity duration-300"
                                         :class="faceReady ? 'opacity-25' : 'opacity-65'"
                                         fill="none">
                                        {{-- Kontur oval bagian dalam --}}
                                        <path d="M110 16 C162 16, 198 62, 198 130 C198 202, 160 266, 110 266 C60 266, 22 202, 22 130 C22 62, 58 16, 110 16 Z"
                                              stroke="currentColor" stroke-width="1.5" stroke-dasharray="6 6"
                                              :class="faceSvgStrokeClass"/>
                                        {{-- Garis bantu level mata halus --}}
                                        <line x1="68" y1="122" x2="92" y2="122" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" class="text-white/35"/>
                                        <line x1="128" y1="122" x2="152" y2="122" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" class="text-white/35"/>
                                    </svg>

                                    {{-- Lencana Foto Siap Dikirim --}}
                                    <div x-show="capturedPhoto" x-cloak
                                         class="pointer-events-none absolute bottom-3 left-1/2 -translate-x-1/2 inline-flex items-center gap-1 rounded-full bg-emerald-600/95 px-3 py-1 text-[11px] font-bold text-white shadow-md">
                                        <span>&#10003;</span>
                                        <span>Foto Siap</span>
                                    </div>

                                    {{-- Loading Saat Kamera Otomatis Diaktifkan --}}
                                    <div x-show="cameraStarting && !cameraActive && !capturedPhoto" x-cloak
                                         class="text-center px-5 text-slate-300 text-xs">
                                        <div class="mx-auto mb-2.5 h-8 w-8 rounded-full border-2 border-white/25 border-t-white animate-spin"></div>
                                        <div class="font-semibold text-white">Mengaktifkan kamera...</div>
                                        <div class="mt-0.5 text-[11px] text-slate-400">Izinkan akses kamera bila diminta</div>
                                    </div>

                                    {{-- Fallback jika kamera belum aktif / izin ditolak --}}
                                    <div x-show="!cameraStarting && !cameraActive && !capturedPhoto" x-cloak
                                         class="text-center px-6 text-slate-300 text-xs">
                                        <div class="mx-auto mb-2.5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10 text-white">
                                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                                        </div>
                                        <span class="leading-relaxed">Tekan tombol di bawah untuk mengaktifkan kamera selfie.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Baris Bawah: Status Panduan Wajah & Liveness --}}
                        <div class="relative z-10 min-h-[28px] flex items-center justify-center">
                            <div x-show="cameraActive && !capturedPhoto" x-cloak
                                 class="inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-xs font-semibold text-white shadow-md backdrop-blur-sm transition-colors duration-200"
                                 :class="!faceDetectionEnabled || faceFallback ? 'bg-white/12 border border-white/10' : (faceReady ? 'bg-emerald-600/95' : (faceCount > 1 ? 'bg-rose-600/95' : 'bg-white/12 border border-white/10'))">
                                <span class="h-2 w-2 shrink-0 rounded-full"
                                      :class="!faceDetectionEnabled || faceFallback ? 'bg-emerald-400' : (faceReady ? 'bg-white' : (faceModelLoading ? 'bg-sky-400 animate-pulse' : (faceCount === 1 ? 'bg-amber-400 animate-pulse' : 'bg-rose-400')))"></span>
                                <span x-text="faceDetectionEnabled ? faceStatusLabel : 'Posisikan wajah tepat di dalam bingkai oval'"></span>
                            </div>
                            <div x-show="capturedPhoto" x-cloak
                                 class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 border border-emerald-400/30 px-3.5 py-1 text-xs font-semibold text-emerald-200">
                                <span>Foto selfie berhasil diambil — lanjutkan kirim presensi.</span>
                            </div>
                        </div>
                    </div>
                    <canvas x-ref="canvas" class="hidden"></canvas>

                    <p x-show="faceWarning" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800" x-text="faceWarning"></p>
                    <p x-show="cameraError" x-cloak class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700" x-text="cameraError"></p>
                    <p x-show="gpsError" x-cloak class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700" x-text="gpsError"></p>

                    {{-- Kontrol Kamera + Tombol Kirim Presensi --}}
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <button type="button" @click="startCamera()" x-show="!cameraActive && !capturedPhoto" x-cloak
                                :disabled="cameraStarting"
                                class="flex-1 rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white hover:bg-slate-800 disabled:opacity-60 transition cursor-pointer">
                            <span x-text="cameraStarting ? 'Mengaktifkan Kamera...' : 'Aktifkan Kamera Live'"></span>
                        </button>
                        <button type="button" @click="capture()" x-show="cameraActive && !capturedPhoto" x-cloak
                                :disabled="faceDetectionEnabled && !faceFallback && !faceReady"
                                class="flex-1 rounded-xl btn-brand px-4 py-3 text-sm font-bold disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                            <span x-text="captureButtonLabel"></span>
                        </button>
                        <button type="button" @click="retake()" x-show="capturedPhoto" x-cloak
                                class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Foto Ulang
                        </button>

                        @if(! $attendance || ! $attendance->check_in_at)
                            <form method="POST" action="{{ route('student.attendance.check-in') }}" class="flex-1" x-show="capturedPhoto" x-cloak>
                                @csrf
                                <input type="hidden" name="latitude" :value="lat">
                                <input type="hidden" name="longitude" :value="lng">
                                <input type="hidden" name="accuracy" :value="accuracy">
                                <input type="hidden" name="photo_data" :value="capturedPhoto">
                                @if($isShiftMode)
                                    <input type="hidden" name="company_shift_id" :value="selectedShiftId">
                                @endif
                                <button type="submit" :disabled="!capturedPhoto || lat === null"
                                        class="w-full rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer">
                                    Kirim Presensi Masuk
                                </button>
                            </form>
                        @elseif(! $attendance->check_out_at)
                            <form method="POST" action="{{ route('student.attendance.check-out') }}" class="flex-1" x-show="capturedPhoto" x-cloak>
                                @csrf
                                <input type="hidden" name="latitude" :value="lat">
                                <input type="hidden" name="longitude" :value="lng">
                                <input type="hidden" name="accuracy" :value="accuracy">
                                <input type="hidden" name="photo_data" :value="capturedPhoto">
                                <button type="submit" :disabled="!capturedPhoto || lat === null"
                                        class="w-full rounded-xl btn-brand px-5 py-3 text-sm font-bold disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                                    Kirim Presensi Pulang
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Strip Ringkas Masuk & Pulang Hari Ini --}}
            <div class="grid grid-cols-2 gap-3 pt-1">
                <div class="flex items-center justify-between rounded-xl border px-3.5 py-2.5 {{ $attendance?->check_in_at ? 'border-emerald-200 bg-emerald-50/70' : 'border-slate-200 bg-slate-50' }}">
                    <span class="text-xs font-semibold text-slate-500">Masuk</span>
                    <span class="font-mono text-sm font-bold tabular-nums {{ $attendance?->check_in_at ? 'text-emerald-700' : 'text-slate-400' }}">
                        {{ $attendance?->check_in_at?->format('H:i') ?? '--:--' }}
                    </span>
                </div>
                <div class="flex items-center justify-between rounded-xl border px-3.5 py-2.5 {{ $attendance?->check_out_at ? 'border-brand/30 bg-brand-soft' : 'border-slate-200 bg-slate-50' }}">
                    <span class="text-xs font-semibold text-slate-500">Pulang</span>
                    <span class="font-mono text-sm font-bold tabular-nums {{ $attendance?->check_out_at ? 'text-brand' : 'text-slate-400' }}">
                        {{ $attendance?->check_out_at?->format('H:i') ?? '--:--' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- 2. Info Ringkas Lokasi, Jendela & GPS (Collapsible agar tidak memenuhi layar HP) --}}
        <div class="surface-card rounded-2xl px-4 py-3.5" x-data="{ showDetail: false }">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-slate-700">
                    <span>Jarak: <strong class="tabular-nums" :class="distance !== null && distance <= radius ? 'text-emerald-700' : 'text-rose-700'" x-text="distance !== null ? (formatDistance(distance) + ' / ' + radius + ' m') : '-'"></strong></span>
                    <span>Akurasi: <strong class="tabular-nums" :class="accuracy && accuracy <= maxAccuracy ? 'text-emerald-700' : 'text-rose-700'" x-text="accuracy ? (Math.round(accuracy) + ' m') : '-'"></strong></span>
                    @if($windows)
                        <span class="hidden sm:inline">Waktu Masuk: <strong class="tabular-nums text-slate-900">{{ $windows['check_in_open']->format('H:i') }}&ndash;{{ $windows['check_in_close']->format('H:i') }}</strong></span>
                    @endif
                </div>
                <button type="button" @click="showDetail = !showDetail" class="font-semibold text-brand hover:underline cursor-pointer">
                    <span x-text="showDetail ? 'Sembunyikan' : 'Detail Lokasi'"></span>
                </button>
            </div>

            <div x-show="showDetail" x-cloak class="mt-3 border-t border-slate-100 pt-3 grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                <div class="rounded-xl bg-slate-50 p-2.5">
                    <div class="text-slate-500">Waktu Masuk</div>
                    <div class="font-bold text-slate-900 tabular-nums">{{ $windows ? $windows['check_in_open']->format('H:i').' - '.$windows['check_in_close']->format('H:i') : '-' }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 p-2.5">
                    <div class="text-slate-500">Pulang Mulai</div>
                    <div class="font-bold text-slate-900 tabular-nums">{{ $windows ? $windows['end_time']->format('H:i').' WIB' : '-' }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 p-2.5">
                    <div class="text-slate-500">Batas Radius / GPS</div>
                    <div class="font-bold text-slate-900 tabular-nums">{{ $company->radius_meters }}m / &le;{{ $maxGpsAccuracy }}m</div>
                </div>
                <div class="rounded-xl bg-slate-50 p-2.5">
                    <div class="text-slate-500">Koordinat Anda</div>
                    <div class="font-mono font-semibold text-slate-900 truncate" x-text="lat !== null ? (lat.toFixed(5) + ', ' + lng.toFixed(5)) : '-'"></div>
                </div>
            </div>
        </div>

        {{-- 3. Riwayat Presensi (Card rapi di mobile, Tabel penuh rapi di desktop — tanpa terpotong) --}}
        <div class="surface-card rounded-2xl p-4 sm:p-5">
            <div class="flex items-center justify-between mb-3.5">
                <h3 class="text-base font-bold text-slate-900">Riwayat Presensi</h3>
                @if(method_exists($history, 'total'))
                    <span class="text-xs font-medium text-slate-500">{{ $history->total() }} catatan</span>
                @endif
            </div>

            {{-- Mobile Card List (< sm) --}}
            <div class="space-y-2.5 sm:hidden">
                @forelse($history as $att)
                    <div class="rounded-xl border border-slate-200/90 bg-slate-50/60 p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-sm font-bold text-slate-900">
                                {{ $att->attendance_date->translatedFormat('D, d M Y') }}
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if($att->shift_name_snapshot)
                                    <span class="rounded-full bg-violet-50 border border-violet-200 px-2 py-0.5 text-[11px] font-semibold text-violet-700">{{ $att->shift_name_snapshot }}</span>
                                @endif
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $att->status->badgeClass() }}">
                                    {{ $att->status->label() }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div class="rounded-lg bg-white border border-slate-200/70 px-2.5 py-1.5 flex items-center justify-between">
                                <span class="text-slate-500">Masuk</span>
                                <span class="font-mono font-semibold text-slate-900 tabular-nums">
                                    {{ $att->check_in_at?->format('H:i') ?? '--:--' }}
                                    @if($att->late_minutes > 0)<span class="text-amber-600"> +{{ $att->late_minutes }}m</span>@endif
                                </span>
                            </div>
                            <div class="rounded-lg bg-white border border-slate-200/70 px-2.5 py-1.5 flex items-center justify-between">
                                <span class="text-slate-500">Pulang</span>
                                <span class="font-mono font-semibold text-slate-900 tabular-nums">
                                    {{ $att->check_out_at?->format('H:i') ?? '--:--' }}
                                </span>
                            </div>
                        </div>

                        @if($att->check_in_photo_path || $att->check_out_photo_path)
                            <div class="flex flex-wrap items-center gap-2 pt-0.5 text-xs">
                                @if($att->check_in_photo_path)
                                    <a href="{{ route('files.attendance', [$att, 'check_in']) }}" target="_blank"
                                       class="inline-flex items-center gap-1 rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand">
                                        Foto Masuk
                                    </a>
                                @endif
                                @if($att->check_out_photo_path)
                                    <a href="{{ route('files.attendance', [$att, 'check_out']) }}" target="_blank"
                                       class="inline-flex items-center gap-1 rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand">
                                        Foto Pulang
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">Belum ada riwayat presensi.</p>
                @endforelse
            </div>

            {{-- Desktop Table (>= sm) --}}
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-2.5 pr-4 whitespace-nowrap">Tanggal</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">Masuk</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">Pulang</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">Status</th>
                            <th class="py-2.5 pl-3 text-right whitespace-nowrap">Foto Selfie</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($history as $att)
                            <tr>
                                <td class="py-3 pr-4 font-semibold text-slate-900 whitespace-nowrap">{{ $att->attendance_date->translatedFormat('D, d M Y') }}</td>
                                <td class="py-3 px-3 text-xs font-mono font-medium text-slate-700 tabular-nums whitespace-nowrap">
                                    {{ $att->check_in_at?->format('H:i') ?? '--:--' }}
                                    @if($att->late_minutes > 0)<span class="font-sans text-amber-600 font-semibold">(+{{ $att->late_minutes }}m)</span>@endif
                                </td>
                                <td class="py-3 px-3 text-xs font-mono font-medium text-slate-700 tabular-nums whitespace-nowrap">
                                    {{ $att->check_out_at?->format('H:i') ?? '--:--' }}
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $att->status->badgeClass() }}">{{ $att->status->label() }}</span>
                                    @if($att->shift_name_snapshot)
                                        <span class="ml-1 rounded-full bg-violet-50 border border-violet-200 px-2 py-0.5 text-[11px] font-semibold text-violet-700">{{ $att->shift_name_snapshot }}</span>
                                    @endif
                                </td>
                                <td class="py-3 pl-3 text-right text-xs whitespace-nowrap space-x-1.5">
                                    @if($att->check_in_photo_path)
                                        <a href="{{ route('files.attendance', [$att, 'check_in']) }}" target="_blank" class="inline-flex rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand hover:opacity-85">Masuk</a>
                                    @endif
                                    @if($att->check_out_photo_path)
                                        <a href="{{ route('files.attendance', [$att, 'check_out']) }}" target="_blank" class="inline-flex rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand hover:opacity-85">Pulang</a>
                                    @endif
                                    @if(! $att->check_in_photo_path && ! $att->check_out_photo_path)
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada riwayat presensi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($history, 'links'))
                <div class="mt-4">{{ $history->links() }}</div>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
        function attendanceCamera(cfg) {
            return {
                lat: null, lng: null, accuracy: null, distance: null,
                gpsError: null, cameraError: null,
                gpsWatchId: null, gpsCalibrating: false, gpsCalibrateTimer: null, gpsBestAt: 0, gpsSamples: 0,
                radius: cfg.radius, maxAccuracy: cfg.maxAccuracy,
                selectedShiftId: cfg.selectedShiftId ?? null,
                cameraActive: false, cameraStarting: false, capturedPhoto: '', stream: null,
                canAutoStartCamera: Boolean(cfg.canAutoStartCamera),
                serverTs: cfg.serverTs,
                serverClock: '{{ $context['server_now']->format('H:i:s') }}',
                faceDetectionEnabled: Boolean(cfg.faceDetectionEnabled),
                faceLivenessMode: cfg.faceLivenessMode || 'none',
                faceModelLoading: false,
                faceFallback: false,
                faceWarning: null,
                faceCount: 0,
                faceTooSmall: false,
                faceOffCenter: false,
                faceLivenessPassed: false,
                faceReady: false,
                faceGuard: null,
                detectRafId: null,
                lastDetectTs: 0,
                get gpsValid() {
                    return this.lat !== null && this.distance !== null && this.distance <= this.radius && this.accuracy !== null && this.accuracy <= this.maxAccuracy;
                },
                get faceOvalRingClass() {
                    if (this.capturedPhoto) return 'ring-[3.5px] ring-emerald-400 shadow-[0_0_28px_rgba(52,211,153,0.35)]';
                    if (!this.cameraActive) return 'ring-2 ring-white/20';
                    if (!this.faceDetectionEnabled || this.faceFallback) return 'ring-[3px] ring-white/60 shadow-[0_0_24px_rgba(255,255,255,0.12)]';
                    if (this.faceReady) return 'ring-[3.5px] ring-emerald-400 shadow-[0_0_32px_rgba(52,211,153,0.4)]';
                    if (this.faceCount > 1) return 'ring-[3.5px] ring-rose-400 shadow-[0_0_28px_rgba(251,113,133,0.35)]';
                    if (this.faceCount === 1) return 'ring-[3.5px] ring-amber-400 shadow-[0_0_24px_rgba(251,191,36,0.28)]';
                    return 'ring-[3px] ring-white/45';
                },
                get faceSvgStrokeClass() {
                    if (!this.faceDetectionEnabled || this.faceFallback) return 'text-white/60';
                    if (this.faceReady) return 'text-emerald-300';
                    if (this.faceCount > 1) return 'text-rose-300';
                    if (this.faceCount === 1) return 'text-amber-300';
                    return 'text-white/55';
                },
                get faceHaloBg() {
                    if (this.capturedPhoto || this.faceReady) return 'bg-emerald-400';
                    if (this.faceCount > 1) return 'bg-rose-400';
                    if (this.faceCount === 1) return 'bg-amber-400';
                    return 'bg-sky-400';
                },
                get faceStatusLabel() {
                    if (this.faceModelLoading) return 'Menyiapkan pendeteksi wajah...';
                    if (this.faceFallback) return 'Posisikan wajah di dalam bingkai oval';
                    if (this.faceCount === 0) return 'Posisikan wajah Anda di dalam bingkai oval';
                    if (this.faceCount > 1) return 'Terdeteksi lebih dari 1 wajah';
                    if (this.faceTooSmall) return 'Dekatkan wajah ke bingkai oval';
                    if (this.faceOffCenter) return 'Posisikan wajah tepat di tengah oval';
                    if (this.faceLivenessMode !== 'none' && !this.faceLivenessPassed) {
                        if (this.faceLivenessMode === 'blink') return 'Wajah tepat — silakan KEDIPKAN MATA';
                        if (this.faceLivenessMode === 'smile') return 'Wajah tepat — silakan TERSENYUM';
                        return 'Wajah tepat — KEDIPKAN MATA atau TERSENYUM';
                    }
                    return this.faceLivenessMode !== 'none' ? 'Wajah & liveness terverifikasi' : 'Wajah tepat di bingkai — siap foto';
                },
                get captureButtonLabel() {
                    if (!this.faceDetectionEnabled || this.faceFallback || this.faceReady) return 'Ambil Foto Selfie';
                    if (this.faceModelLoading) return 'Memuat Pendeteksi Wajah...';
                    if (this.faceCount === 0) return 'Posisikan Wajah di Dalam Oval...';
                    if (this.faceCount > 1) return 'Pastikan Hanya 1 Wajah di Kamera';
                    if (this.faceTooSmall) return 'Dekatkan Wajah ke Kamera';
                    if (this.faceOffCenter) return 'Tengahkan Wajah di Bingkai Oval';
                    if (this.faceLivenessMode === 'blink') return 'Kedipkan Mata untuk Verifikasi';
                    if (this.faceLivenessMode === 'smile') return 'Tersenyum untuk Verifikasi';
                    return 'Kedipkan Mata atau Tersenyum';
                },
                formatDistance(m) {
                    if (m >= 1000) return (m / 1000).toFixed(1) + ' km';
                    return m + ' m';
                },
                get gpsStatusLabel() {
                    if (this.lat === null) return 'Mengkalibrasi GPS...';
                    const acc = Math.round(this.accuracy);
                    if (this.accuracy > this.maxAccuracy) {
                        return (this.gpsCalibrating ? 'Mengkalibrasi' : 'Akurasi rendah') + ' (±' + acc + 'm)';
                    }
                    if (this.distance > this.radius) return 'Di luar radius (' + this.formatDistance(this.distance) + ' · ±' + acc + 'm)';
                    return 'Dalam radius (' + this.formatDistance(this.distance) + ' · ±' + acc + 'm)';
                },
                init() {
                    this.refreshGps(false);
                    if (this.canAutoStartCamera) {
                        this.$nextTick(() => this.startCamera());
                    }
                    const cleanup = () => {
                        this.stopGpsWatch();
                        this.stopCamera();
                    };
                    window.addEventListener('beforeunload', cleanup);
                    window.addEventListener('pagehide', cleanup);
                    setInterval(() => {
                        this.serverTs += 1000;
                        const d = new Date(this.serverTs);
                        this.serverClock = d.toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' }).replace(/\./g, ':');
                    }, 1000);
                },
                stopGpsWatch() {
                    if (this.gpsWatchId !== null && navigator.geolocation) {
                        navigator.geolocation.clearWatch(this.gpsWatchId);
                        this.gpsWatchId = null;
                    }
                    if (this.gpsCalibrateTimer) {
                        clearTimeout(this.gpsCalibrateTimer);
                        this.gpsCalibrateTimer = null;
                    }
                    this.gpsCalibrating = false;
                },
                refreshGps(forceReset = false) {
                    this.gpsError = null;
                    if (!navigator.geolocation) {
                        this.gpsError = 'Browser tidak mendukung Geolocation.';
                        return;
                    }

                    this.stopGpsWatch();

                    if (forceReset) {
                        // Saat user menekan Kalibrasi GPS ulang, izinkan pembacaan baru mengambil alih
                        this.gpsBestAt = 0;
                        this.gpsSamples = 0;
                    }

                    this.gpsCalibrating = true;

                    // Gunakan watchPosition agar chip GPS sempat mengunci satelit (bukan hanya 1x fix kasar tower/Wi-Fi)
                    this.gpsWatchId = navigator.geolocation.watchPosition(
                        (pos) => {
                            const newLat = pos.coords.latitude;
                            const newLng = pos.coords.longitude;
                            const newAcc = pos.coords.accuracy;
                            const nowMs = Date.now();
                            this.gpsSamples += 1;

                            const isStale = (nowMs - this.gpsBestAt) > 20000;
                            const isBetter = this.accuracy === null || newAcc <= this.accuracy;
                            const isHighPrecision = newAcc <= 25;

                            // Tolak lonjakan sinyal kasar (mis. sudah 120m lalu tiba-tiba loncat ke 500m dari tower/Wi-Fi)
                            if (this.lat === null || isBetter || isHighPrecision || isStale) {
                                this.lat = newLat;
                                this.lng = newLng;
                                this.accuracy = newAcc;
                                this.distance = this.haversine(newLat, newLng, cfg.companyLat, cfg.companyLng);
                                this.gpsBestAt = nowMs;
                            }

                            // Jika sudah mengunci satelit presisi tinggi (<= 20m) & minimal 2 sampel, hentikan watch agar hemat baterai
                            if (this.accuracy !== null && this.accuracy <= 20 && this.gpsSamples >= 2) {
                                this.stopGpsWatch();
                            }
                        },
                        (err) => {
                            if (this.lat === null) {
                                this.gpsError = 'Gagal mendapatkan lokasi GPS: ' + err.message;
                            }
                            this.stopGpsWatch();
                        },
                        { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
                    );

                    // Batas waktu kalibrasi aktif 15 detik agar baterai tetap hemat
                    this.gpsCalibrateTimer = setTimeout(() => {
                        this.stopGpsWatch();
                    }, 15000);
                },
                haversine(lat1, lon1, lat2, lon2) {
                    const R = 6371000, toRad = d => d * Math.PI / 180;
                    const dLat = toRad(lat2 - lat1), dLon = toRad(lon2 - lon1);
                    const a = Math.sin(dLat/2)**2 + Math.cos(toRad(lat1))*Math.cos(toRad(lat2))*Math.sin(dLon/2)**2;
                    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)) * 10) / 10;
                },
                async startCamera() {
                    if (this.cameraStarting || this.cameraActive) return;
                    this.cameraStarting = true;
                    this.cameraError = null;
                    this.faceWarning = null;
                    this.faceCount = 0;
                    this.faceTooSmall = false;
                    this.faceOffCenter = false;
                    this.faceLivenessPassed = false;
                    this.faceReady = !this.faceDetectionEnabled;

                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        this.cameraStarting = false;
                        this.cameraError = 'Perangkat/browser tidak mendukung akses kamera live. Pastikan akses melalui HTTPS atau localhost.';
                        return;
                    }
                    try {
                        this.stream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 960 } },
                            audio: false
                        });
                        if (this.$refs.video) {
                            this.$refs.video.srcObject = this.stream;
                            await this.$refs.video.play().catch(() => {});
                        }
                        this.cameraActive = true;
                        this.cameraStarting = false;

                        if (this.faceDetectionEnabled) {
                            await this.initFaceGuard();
                        }
                    } catch (e) {
                        this.cameraStarting = false;
                        this.cameraError = 'Izin kamera belum aktif atau kamera tidak ditemukan (' + e.message + '). Izinkan akses kamera lalu tekan Aktifkan Kamera Live.';
                    }
                },
                async initFaceGuard() {
                    this.faceModelLoading = true;
                    this.faceFallback = false;
                    try {
                        const cacheKey = '__sipklFaceGuard_' + this.faceLivenessMode;
                        if (!window[cacheKey]) {
                            window[cacheKey] = await window.loadFaceGuard({
                                livenessMode: this.faceLivenessMode,
                                wasmUrl: cfg.wasmUrl,
                                detectorModelUrl: cfg.detectorModelUrl,
                                landmarkerModelUrl: cfg.landmarkerModelUrl,
                            });
                        }
                        this.faceGuard = window[cacheKey];
                        this.faceGuard.resetLiveness();
                        this.faceModelLoading = false;
                        this.runFaceLoop();
                    } catch (e) {
                        this.faceModelLoading = false;
                        this.faceFallback = true;
                        this.faceReady = true;
                        this.faceWarning = 'Pendeteksi wajah tidak didukung di perangkat ini; kamera berjalan dalam mode standar.';
                    }
                },
                runFaceLoop() {
                    if (!this.cameraActive || !this.faceGuard) return;
                    const step = (ts) => {
                        if (!this.cameraActive || !this.faceGuard) return;
                        if (ts - this.lastDetectTs >= 120) {
                            this.lastDetectTs = ts;
                            const video = this.$refs.video;
                            const res = this.faceGuard.detect(video, ts);
                            const offCenter = this.isFaceOffCenter(video, res);
                            this.faceCount = res.faceCount;
                            this.faceTooSmall = res.tooSmall;
                            this.faceOffCenter = offCenter;
                            this.faceLivenessPassed = res.livenessPassed;
                            this.faceReady = res.ready && !offCenter;
                        }
                        this.detectRafId = requestAnimationFrame(step);
                    };
                    this.detectRafId = requestAnimationFrame(step);
                },
                isFaceOffCenter(video, res) {
                    if (!res.box || res.faceCount !== 1 || !video || !video.videoWidth || !video.videoHeight) {
                        return false;
                    }
                    const boxEl = this.$refs.ovalBox;
                    const ovalW = boxEl?.clientWidth || 240;
                    const ovalH = boxEl?.clientHeight || 312;

                    // Petakan bounding box wajah ke area visible object-cover di dalam bingkai oval
                    const scale = Math.max(ovalW / video.videoWidth, ovalH / video.videoHeight);
                    const renderedW = video.videoWidth * scale;
                    const renderedH = video.videoHeight * scale;
                    const offsetX = (ovalW - renderedW) / 2;
                    const offsetY = (ovalH - renderedH) / 2;

                    const w = res.box.width * renderedW;
                    const h = res.box.height * renderedH;
                    const rawX = res.box.x * renderedW + offsetX;
                    const x = ovalW - rawX - w; // mirror horizontal
                    const y = res.box.y * renderedH + offsetY;

                    const cx = (x + w / 2) / ovalW;
                    const cy = (y + h / 2) / ovalH;

                    return cx < 0.22 || cx > 0.78 || cy < 0.18 || cy > 0.82;
                },
                capture() {
                    if (this.faceDetectionEnabled && !this.faceFallback && !this.faceReady) {
                        return;
                    }
                    const v = this.$refs.video, c = this.$refs.canvas;
                    const srcW = v.videoWidth || 640;
                    const srcH = v.videoHeight || 480;

                    // Potong proporsional rasio portrait 3:4 sesuai tampilan bingkai oval agar wajah terpusat jelas
                    const targetRatio = 3 / 4;
                    const srcRatio = srcW / srcH;
                    let cropW = srcW, cropH = srcH, cropX = 0, cropY = 0;
                    if (srcRatio > targetRatio) {
                        cropW = Math.round(srcH * targetRatio);
                        cropX = Math.round((srcW - cropW) / 2);
                    } else {
                        cropH = Math.round(srcW / targetRatio);
                        cropY = Math.round((srcH - cropH) / 2);
                    }

                    const outH = Math.min(640, cropH);
                    const outW = Math.max(1, Math.round(outH * targetRatio));
                    c.width = outW;
                    c.height = outH;
                    const ctx = c.getContext('2d');
                    ctx.save();
                    ctx.translate(c.width, 0);
                    ctx.scale(-1, 1);
                    ctx.drawImage(v, cropX, cropY, cropW, cropH, 0, 0, c.width, c.height);
                    ctx.restore();

                    // Cek cepat agar foto tidak gelap pekat / kamera tertutup
                    try {
                        const sample = ctx.getImageData(0, 0, c.width, c.height).data;
                        let lumSum = 0, count = 0;
                        for (let i = 0; i < sample.length; i += 64) {
                            lumSum += 0.299 * sample[i] + 0.587 * sample[i + 1] + 0.114 * sample[i + 2];
                            count++;
                        }
                        if (count > 0 && (lumSum / count) < 16) {
                            this.cameraError = 'Foto terlalu gelap atau kamera tertutup. Pastikan pencahayaan cukup lalu coba lagi.';
                            return;
                        }
                    } catch {}

                    this.cameraError = null;
                    // Kompresi ringan portrait 480x640 JPEG 0.72 (~20-38 KB/foto)
                    this.capturedPhoto = c.toDataURL('image/jpeg', 0.72);
                    this.stopCamera();
                },
                stopCamera() {
                    if (this.detectRafId) {
                        cancelAnimationFrame(this.detectRafId);
                        this.detectRafId = null;
                    }
                    if (this.stream) {
                        this.stream.getTracks().forEach(t => t.stop());
                        this.stream = null;
                    }
                    this.cameraActive = false;
                    this.cameraStarting = false;
                },
                retake() {
                    this.capturedPhoto = '';
                    this.faceGuard?.resetLiveness();
                    this.startCamera();
                }
            };
        }
    </script>
    @endpush
@endif
@endsection
