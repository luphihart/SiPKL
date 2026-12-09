@extends('layouts.app')

@section('title', 'Siswa Bimbingan')

@section('content')
<div class="surface-card rounded-2xl p-4 sm:p-5">
    <div class="flex items-center justify-between gap-2 mb-4">
        <h2 class="text-base font-bold text-slate-900">Daftar Siswa Bimbingan</h2>
        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $placements->total() }} siswa</span>
    </div>

    {{-- Mobile Card List (< sm) --}}
    <div class="space-y-3 sm:hidden">
        @forelse($placements as $pl)
            <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-slate-900">{{ $pl->student->name }}</div>
                        <div class="text-xs text-slate-500">NIS {{ $pl->student->studentProfile?->nis ?? '-' }} &middot; {{ $pl->student->studentProfile?->schoolClass?->name ?? '-' }}</div>
                    </div>
                    @if($pl->assessment)
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $pl->assessment->status->badgeClass() }}">{{ $pl->assessment->status->label() }}</span>
                    @else
                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">Belum dinilai</span>
                    @endif
                </div>

                <div class="text-xs font-medium text-slate-700">{{ $pl->company->name }}</div>

                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="rounded-xl bg-white border border-slate-200/70 py-1.5">
                        <div class="font-bold text-slate-900 tabular-nums">{{ $pl->attendances_count }}</div>
                        <div class="text-slate-500">Presensi</div>
                    </div>
                    <div class="rounded-xl bg-white border border-slate-200/70 py-1.5">
                        <div class="font-bold text-slate-900 tabular-nums">{{ $pl->daily_journals_count }}</div>
                        <div class="text-slate-500">Jurnal</div>
                    </div>
                    <div class="rounded-xl bg-white border border-slate-200/70 py-1.5">
                        <div class="font-bold text-slate-900 tabular-nums">{{ $pl->monitorings_count }}</div>
                        <div class="text-slate-500">Monitoring</div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200/70 pt-2.5 text-xs">
                    <a href="{{ route('supervisor.assessments.edit', $pl) }}" class="rounded-lg bg-brand-soft px-3 py-1.5 font-semibold text-brand">Penilaian</a>
                    @if(\Illuminate\Support\Facades\Route::has('reports.student-journal-pdf'))
                        <a href="{{ route('reports.student-journal-pdf', $pl) }}" target="_blank" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-semibold text-slate-700">PDF Jurnal</a>
                    @endif
                </div>
            </div>
        @empty
            <p class="py-8 text-center text-sm text-slate-400">Belum ada siswa bimbingan.</p>
        @endforelse
    </div>

    {{-- Desktop Table (>= sm) --}}
    <div class="hidden sm:block overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="py-2.5 pr-3">Siswa</th>
                    <th class="py-2.5 px-3">Perusahaan &amp; Periode</th>
                    <th class="py-2.5 px-3">Ringkasan</th>
                    <th class="py-2.5 px-3">Penilaian</th>
                    <th class="py-2.5 pl-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($placements as $pl)
                    <tr>
                        <td class="py-3 pr-3">
                            <div class="font-bold text-slate-900">{{ $pl->student->name }}</div>
                            <div class="text-xs text-slate-500">NIS {{ $pl->student->studentProfile?->nis }} &middot; {{ $pl->student->studentProfile?->schoolClass?->name }}</div>
                        </td>
                        <td class="py-3 px-3 text-xs text-slate-700">
                            <div class="font-semibold text-slate-900">{{ $pl->company->name }}</div>
                            <div class="text-slate-500">{{ $pl->period->name }}</div>
                        </td>
                        <td class="py-3 px-3 text-xs text-slate-700 whitespace-nowrap">
                            {{ $pl->attendances_count }} presensi &middot; {{ $pl->daily_journals_count }} jurnal &middot; {{ $pl->monitorings_count }} monitoring
                        </td>
                        <td class="py-3 px-3 text-xs whitespace-nowrap">
                            @if($pl->assessment)
                                <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $pl->assessment->status->badgeClass() }}">{{ $pl->assessment->status->label() }}</span>
                            @else
                                <span class="text-slate-400">Belum dinilai</span>
                            @endif
                        </td>
                        <td class="py-3 pl-3 text-right whitespace-nowrap space-x-2 text-xs">
                            <a href="{{ route('supervisor.assessments.edit', $pl) }}" class="rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand hover:opacity-85">Nilai</a>
                            @if(\Illuminate\Support\Facades\Route::has('reports.student-journal-pdf'))
                                <a href="{{ route('reports.student-journal-pdf', $pl) }}" target="_blank" class="rounded-lg border border-slate-200 px-2.5 py-1 font-semibold text-slate-700 hover:bg-slate-50">PDF Jurnal</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada siswa bimbingan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $placements->links() }}</div>
</div>
@endsection
