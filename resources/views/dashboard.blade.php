@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $hour = (int) now()->format('H');
    $firstName = explode(' ', trim($user->name))[0];

    $greetingsByTime = match (true) {
        $hour < 11 => ["Selamat pagi, {$firstName}!", "Semangat pagi, {$firstName}!", "Halo, {$firstName}!"],
        $hour < 15 => ["Selamat siang, {$firstName}!", "Tetap semangat, {$firstName}!", "Halo, {$firstName}!"],
        $hour < 18 => ["Selamat sore, {$firstName}!", "Sore produktif, {$firstName}!", "Halo, {$firstName}!"],
        default => ["Selamat malam, {$firstName}!", "Halo, {$firstName}!"],
    };
    $greetingLine = $greetingsByTime[array_rand($greetingsByTime)];

    $motivations = match (true) {
        $user->isStudent() => [
            'Satu langkah kecil hari ini, bekal besar untuk nanti.',
            'Hadir tepat waktu, catat progres, terus berkembang.',
            'Jangan ragu bertanya dan mencoba hal baru hari ini.',
            'Fokus pada progres — pengalaman terbaik dimulai di sini.',
        ],
        $user->isAdmin() => [
            'Semua data dan ritme PKL siap dipantau hari ini.',
            'Koordinasi rapi, operasional PKL berjalan lancar.',
        ],
        $user->isSchoolSupervisor() => [
            'Setiap arahan hari ini membantu siswa melangkah lebih jauh.',
            'Pantau progres dan review jurnal siswa bimbingan Anda.',
        ],
        default => [
            'Terima kasih telah berbagi pengalaman dunia kerja kepada siswa.',
            'Pantau kehadiran dan perkembangan peserta di industri Anda.',
        ],
    };
    $motivationLine = $motivations[array_rand($motivations)];
@endphp

<div class="space-y-6">
    {{-- Sculptural Hero Greeting Banner --}}
    <div class="hero-mesh relative overflow-hidden rounded-3xl px-6 py-6 sm:px-8 sm:py-7 text-white">
        <div class="pointer-events-none absolute inset-0 grid-pattern opacity-45"></div>
        <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="max-w-xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-sky-200 backdrop-blur-xs">
                    <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                    @if($user->isStudent() && isset($placement) && $placement)
                        <span class="text-white/40">&middot;</span>
                        <span class="font-semibold text-white">{{ $placement->company->name }}</span>
                    @endif
                </div>
                <h2 class="mt-3 font-display text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    {{ $greetingLine }}
                </h2>
                <p class="mt-1 text-sm text-slate-300">
                    {{ $motivationLine }}
                </p>
                @if($user->isStudent() && (! isset($placement) || ! $placement))
                    <p class="mt-2 inline-flex rounded-lg bg-amber-400/15 border border-amber-300/30 px-2.5 py-1 text-xs font-medium text-amber-200">
                        Belum ada penempatan PKL aktif — hubungi Admin Sekolah.
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap gap-2.5">
                @if($user->isStudent() && isset($placement) && $placement)
                    <a href="{{ route('student.attendance.index') }}" class="rounded-xl btn-brand px-4 py-2.5 text-xs sm:text-sm font-bold">
                        Presensi
                    </a>
                    <a href="{{ route('student.journals.create') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-white/20 transition backdrop-blur-xs">
                        + Tulis Jurnal
                    </a>
                @elseif($user->isAdmin())
                    <a href="{{ route('admin.attendances.index') }}" class="rounded-xl btn-brand px-4 py-2.5 text-xs sm:text-sm font-bold">
                        Presensi
                    </a>
                    <a href="{{ route('reports.index') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-white/20 transition backdrop-blur-xs">
                        Laporan
                    </a>
                @else
                    <a href="{{ route('supervisor.journals.index') }}" class="rounded-xl btn-brand px-4 py-2.5 text-xs sm:text-sm font-bold">
                        Review Jurnal
                    </a>
                    <a href="{{ route('supervisor.monitorings.index') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-white/20 transition backdrop-blur-xs">
                        + Monitoring
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if($user->isAdmin())
        {{-- Admin Interactive Bento KPIs --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <a href="{{ route('admin.placements.index') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Siswa Aktif</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-soft text-brand group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-slate-900 tabular-nums">{{ $stats['students'] }}</div>
                <div class="mt-1 text-xs font-medium text-slate-500">{{ $stats['active_placements'] }} penempatan</div>
            </a>

            <a href="{{ route('admin.attendances.index') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Presensi Hari Ini</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-emerald-600 tabular-nums">{{ $stats['today_attendances'] }}</div>
                <div class="mt-1 text-xs font-semibold text-amber-600">{{ $stats['unrecorded_today'] }} belum tercatat</div>
            </a>

            <a href="{{ route('supervisor.journals.index') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Antrean</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600 group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-slate-900 tabular-nums">{{ $stats['pending_leaves'] + $stats['submitted_journals'] }}</div>
                <div class="mt-1 text-xs font-medium text-slate-500">{{ $stats['pending_leaves'] }} izin &middot; {{ $stats['submitted_journals'] }} jurnal</div>
            </a>

            <a href="{{ route('supervisor.assessments.index') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Siap Finalisasi</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-indigo-600 tabular-nums">{{ $stats['ready_to_finalize'] }}</div>
                <div class="mt-1 text-xs font-medium text-slate-500">{{ $stats['companies'] }} mitra</div>
            </a>
        </div>

        @include('partials.dashboard-attendance-map')

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 surface-card rounded-2xl p-5 sm:p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-display text-base font-bold text-slate-900">Presensi Terbaru</h3>
                    <a href="{{ route('admin.attendances.index') }}" class="rounded-xl bg-brand-soft px-3 py-1.5 text-xs font-bold text-brand hover:opacity-85 transition">Semua &rarr;</a>
                </div>
                {{-- Mobile Card List (< sm) --}}
                <div class="space-y-2.5 sm:hidden">
                    @forelse($recentAttendances as $att)
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-3.5 space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-slate-900 truncate">{{ $att->student->name }}</div>
                                    <div class="text-xs text-slate-500 truncate">{{ $att->placement?->company?->name ?? '-' }}</div>
                                </div>
                                <span class="shrink-0 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $att->status->badgeClass() }}">{{ $att->status->label() }}</span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-slate-600 pt-1 border-t border-slate-200/70 tabular-nums">
                                <span>{{ $att->attendance_date->format('d/m/Y') }}</span>
                                <span class="font-mono font-semibold text-slate-800">{{ $att->check_in_at?->format('H:i') ?? '--:--' }} <span class="text-slate-300">/</span> {{ $att->check_out_at?->format('H:i') ?? '--:--' }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-slate-500">Belum ada presensi.</p>
                    @endforelse
                </div>

                {{-- Desktop Table (>= sm) --}}
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="py-2.5 pr-3">Siswa</th>
                                <th class="py-2.5 px-3">Perusahaan</th>
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 px-3">Masuk / Pulang</th>
                                <th class="py-2.5 pl-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentAttendances as $att)
                                <tr>
                                    <td class="py-3 pr-3 font-semibold text-slate-900">{{ $att->student->name }}</td>
                                    <td class="py-3 px-3 text-xs text-slate-600">{{ $att->placement?->company?->name ?? '-' }}</td>
                                    <td class="py-3 px-3 text-xs text-slate-600 tabular-nums">{{ $att->attendance_date->format('d/m/Y') }}</td>
                                    <td class="py-3 px-3 text-xs font-mono font-semibold text-slate-700 tabular-nums">
                                        {{ $att->check_in_at?->format('H:i') ?? '--:--' }} <span class="text-slate-300">/</span> {{ $att->check_out_at?->format('H:i') ?? '--:--' }}
                                    </td>
                                    <td class="py-3 pl-3">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $att->status->badgeClass() }}">{{ $att->status->label() }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-8 text-center text-sm text-slate-500">Belum ada presensi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @include('partials.dashboard-announcements')
        </div>

    @elseif($user->isStudent())
        {{-- Student Interactive Bento KPIs --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <a href="{{ route('student.attendance.index') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Hadir</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-emerald-600 tabular-nums">{{ $stats['present_days'] }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ $stats['late_days'] }} terlambat</div>
            </a>

            <a href="{{ route('student.journals.index') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Jurnal</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600 group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25v14.25"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-sky-600 tabular-nums">{{ $stats['approved_journals'] }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ $stats['pending_journals'] }} proses</div>
            </a>

            <a href="{{ route('student.leaves.index') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Izin</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600 group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-amber-600 tabular-nums">{{ $stats['pending_leaves'] }}</div>
                <div class="mt-1 text-xs text-slate-500">Menunggu</div>
            </a>

            <a href="{{ route('student.performance') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Nilai Akhir</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872"/></svg>
                    </span>
                </div>
                @if($stats['final_score'] !== null)
                    <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-indigo-600 tabular-nums">{{ number_format($stats['final_score'], 1) }}</div>
                    <div class="mt-1 text-xs text-slate-500">Final</div>
                @else
                    <div class="mt-3 font-display text-lg sm:text-xl font-bold text-indigo-600 whitespace-nowrap">Belum Final</div>
                    <div class="mt-1 text-xs text-slate-500">Menunggu finalisasi</div>
                @endif
            </a>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 surface-card rounded-2xl p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <h3 class="font-display text-base font-bold text-slate-900">Jurnal Terbaru</h3>
                    <a href="{{ route('student.journals.index') }}" class="shrink-0 rounded-xl bg-brand-soft px-3 py-1.5 text-xs font-bold text-brand hover:opacity-85 transition">Semua &rarr;</a>
                </div>
                <div class="space-y-2.5">
                    @forelse($recentJournals as $journal)
                        <a href="{{ route('student.journals.show', $journal) }}"
                           class="group block rounded-2xl border border-slate-200/80 bg-slate-50/50 px-4 py-3.5 hover:border-brand/40 hover:bg-white transition-all">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-medium text-slate-500">{{ $journal->journal_date->translatedFormat('l, d M Y') }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $journal->status->badgeClass() }}">
                                    {{ $journal->status->label() }}
                                </span>
                            </div>
                            <h4 class="mt-1.5 text-sm font-bold text-slate-900 leading-snug group-hover:text-brand transition-colors">
                                {{ $journal->title }}
                            </h4>
                        </a>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 py-8 px-4 text-center">
                            <p class="text-sm font-medium text-slate-500">Belum ada jurnal.</p>
                            <a href="{{ route('student.journals.create') }}" class="mt-3 inline-flex rounded-xl btn-brand px-4 py-2 text-xs font-bold">+ Tulis Jurnal</a>
                        </div>
                    @endforelse
                </div>
            </div>

            @include('partials.dashboard-announcements')
        </div>

    @else
        {{-- Supervisor Interactive Bento KPIs --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <a href="{{ route('supervisor.students.index') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Siswa Bimbingan</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-soft text-brand group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-slate-900 tabular-nums">{{ $stats['students'] }}</div>
                <div class="mt-1 text-xs text-slate-500">Aktif</div>
            </a>

            <div class="bento-card rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Presensi Hari Ini</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-emerald-600 tabular-nums">{{ $stats['today_present'] }}</div>
                <div class="mt-1 text-xs text-slate-500">Tercatat</div>
            </div>

            <a href="{{ route('supervisor.journals.index') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Review Jurnal</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600 group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25v14.25"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-sky-600 tabular-nums">{{ $stats['journals_to_review'] }}</div>
                <div class="mt-1 text-xs text-slate-500">Menunggu</div>
            </a>

            <a href="{{ route('supervisor.leaves.index') }}" class="bento-card group rounded-2xl p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Pengajuan Izin</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600 group-hover:scale-105 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-3xl sm:text-4xl font-bold text-amber-600 tabular-nums">{{ $stats['pending_leaves'] }}</div>
                <div class="mt-1 text-xs text-slate-500">Menunggu</div>
            </a>
        </div>

        @include('partials.dashboard-attendance-map')

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 space-y-6">
                <div class="surface-card rounded-2xl p-5 sm:p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-display text-base font-bold text-slate-900">Jurnal Menunggu Review</h3>
                        <a href="{{ route('supervisor.journals.index') }}" class="rounded-xl bg-brand-soft px-3 py-1.5 text-xs font-bold text-brand">Semua &rarr;</a>
                    </div>
                    <div class="space-y-2.5">
                        @forelse($pendingJournals as $j)
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/50 px-4 py-3.5 hover:border-brand/40 hover:bg-white transition">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-slate-500">{{ $j->journal_date->translatedFormat('d M Y') }} &middot; {{ $j->placement?->company?->name }}</span>
                                    <a href="{{ route('supervisor.journals.index', ['open' => $j->id]) }}" class="rounded-xl bg-slate-900 px-3 py-1 text-xs font-semibold text-white hover:bg-slate-800">Review</a>
                                </div>
                                <div class="mt-1.5 text-sm font-bold text-slate-900 leading-snug">{{ $j->student->name }} &mdash; {{ $j->title }}</div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-sm text-slate-500">Tidak ada antrean jurnal.</p>
                        @endforelse
                    </div>
                </div>

                <div class="surface-card rounded-2xl p-5 sm:p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-display text-base font-bold text-slate-900">Pengajuan Izin Menunggu</h3>
                        <a href="{{ route('supervisor.leaves.index') }}" class="rounded-xl bg-brand-soft px-3 py-1.5 text-xs font-bold text-brand">Semua &rarr;</a>
                    </div>
                    <div class="space-y-2.5">
                        @forelse($pendingLeaves as $lv)
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200/70 bg-slate-50/60 p-3.5">
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-slate-900">{{ $lv->student->name }} &middot; {{ $lv->type->label() }}</div>
                                    <div class="text-xs text-slate-500">{{ $lv->start_date->format('d/m/Y') }}@if(!$lv->start_date->isSameDay($lv->end_date)) – {{ $lv->end_date->format('d/m/Y') }}@endif &middot; {{ \Illuminate\Support\Str::limit($lv->reason, 60) }}</div>
                                </div>
                                <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Menunggu</span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-sm text-slate-500">Tidak ada antrean izin.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            @include('partials.dashboard-announcements')
        </div>
    @endif
</div>
@endsection
