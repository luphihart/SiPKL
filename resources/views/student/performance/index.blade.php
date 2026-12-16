@extends('layouts.app')

@section('title', 'Performa & Nilai')

@section('content')
<div class="space-y-6">
    {{-- Rekap Kehadiran & Jurnal --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="surface-card rounded-2xl p-5">
            <h2 class="text-base font-bold text-slate-900 mb-4">Ringkasan Kehadiran</h2>
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="rounded-xl border border-emerald-100 bg-emerald-50/80 p-3"><div class="text-xl font-bold text-emerald-700 tabular-nums">{{ $attendanceSummary['present'] }}</div><div class="text-xs font-medium text-emerald-700">Hadir</div></div>
                <div class="rounded-xl border border-amber-100 bg-amber-50/80 p-3"><div class="text-xl font-bold text-amber-700 tabular-nums">{{ $attendanceSummary['late'] }}</div><div class="text-xs font-medium text-amber-700">Terlambat</div></div>
                <div class="rounded-xl border border-sky-100 bg-sky-50/80 p-3"><div class="text-xl font-bold text-sky-700 tabular-nums">{{ $attendanceSummary['excused'] + $attendanceSummary['official_duty'] }}</div><div class="text-xs font-medium text-sky-700">Izin/Tugas</div></div>
                <div class="rounded-xl border border-purple-100 bg-purple-50/80 p-3"><div class="text-xl font-bold text-purple-700 tabular-nums">{{ $attendanceSummary['sick'] }}</div><div class="text-xs font-medium text-purple-700">Sakit</div></div>
                @if(($attendanceSummary['shift_off'] ?? 0) > 0)
                    <div class="rounded-xl border border-violet-100 bg-violet-50/80 p-3"><div class="text-xl font-bold text-violet-700 tabular-nums">{{ $attendanceSummary['shift_off'] }}</div><div class="text-xs font-medium text-violet-700">Libur Shift</div></div>
                @endif
                <div class="rounded-xl border border-rose-100 bg-rose-50/80 p-3"><div class="text-xl font-bold text-rose-700 tabular-nums">{{ $attendanceSummary['absent'] }}</div><div class="text-xs font-medium text-rose-700">Alpa</div></div>
            </div>
        </div>

        <div class="surface-card rounded-2xl p-5">
            <h2 class="text-base font-bold text-slate-900 mb-4">Ringkasan Jurnal Harian</h2>
            <div class="grid grid-cols-2 gap-3 text-center sm:grid-cols-4">
                <div class="rounded-xl border border-emerald-100 bg-emerald-50/80 p-3"><div class="text-xl font-bold text-emerald-700 tabular-nums">{{ $journalSummary['approved'] }}</div><div class="text-xs font-medium text-emerald-700">Disetujui</div></div>
                <div class="rounded-xl border border-sky-100 bg-sky-50/80 p-3"><div class="text-xl font-bold text-sky-700 tabular-nums">{{ $journalSummary['submitted'] }}</div><div class="text-xs font-medium text-sky-700">Direview</div></div>
                <div class="rounded-xl border border-amber-100 bg-amber-50/80 p-3"><div class="text-xl font-bold text-amber-700 tabular-nums">{{ $journalSummary['needs_revision'] }}</div><div class="text-xs font-medium text-amber-700">Revisi</div></div>
                <div class="rounded-xl border border-slate-200 bg-slate-100/80 p-3"><div class="text-xl font-bold text-slate-700 tabular-nums">{{ $journalSummary['draft'] }}</div><div class="text-xs font-medium text-slate-700">Draf</div></div>
            </div>
        </div>
    </div>

    {{-- Nilai Akhir PKL (hanya tampil setelah Finalized) --}}
    <div class="surface-card rounded-2xl p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-bold text-slate-900">Hasil Penilaian Akhir PKL</h2>
            @if($finalAssessment)
                <a href="{{ route('student.assessment.pdf') }}" target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-xl btn-brand px-3.5 py-2 text-xs font-bold text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z"/></svg>
                    Cetak PDF Lembar Nilai
                </a>
            @endif
        </div>

        @if($finalAssessment)
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div class="rounded-2xl border border-brand/20 bg-brand/10 p-4 text-center">
                    <div class="text-xs font-semibold text-brand">Nilai Akhir</div>
                    <div class="mt-1 text-3xl font-bold text-brand tabular-nums">{{ number_format($finalAssessment->final_score, 2) }}</div>
                </div>
                <div class="rounded-2xl bg-emerald-50 p-4 text-center">
                    <div class="text-xs font-semibold text-emerald-700">Predikat</div>
                    <div class="mt-1 text-3xl font-bold text-emerald-700">{{ $finalAssessment->grade_letter }}</div>
                </div>
                <div class="rounded-2xl bg-slate-50 p-4 text-center">
                    <div class="text-xs text-slate-500">Industri TP 1–2 ({{ $finalAssessment->industry_weight_snapshot }}%)</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($finalAssessment->industry_score_total, 2) }}</div>
                </div>
                <div class="rounded-2xl bg-slate-50 p-4 text-center">
                    <div class="text-xs text-slate-500">Guru TP 3–4 ({{ $finalAssessment->school_weight_snapshot }}%)</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($finalAssessment->school_score_total, 2) }}</div>
                </div>
            </div>

            @include('supervisor.assessments._sheet-table', [
                'blocks' => $structuredSheet,
                'assessment' => $finalAssessment,
                'showIndustryNotes' => true,
                'showSchoolNotes' => true,
            ])
        @else
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                Penilaian PKL Anda belum difinalisasi oleh Admin Sekolah. Nilai akan tampil di sini setelah berstatus <strong>Final</strong>.
            </div>
        @endif
    </div>

    {{-- Catatan Monitoring --}}
    <div class="surface-card rounded-2xl p-6">
        <h2 class="text-base font-bold text-slate-900 mb-3">Catatan Monitoring Pembimbing</h2>
        <div class="space-y-3">
            @forelse($monitorings as $m)
                <div class="rounded-xl border border-slate-200 p-4 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900">{{ $m->monitoring_date->translatedFormat('d M Y') }} &middot; {{ $m->monitor->name }}</span>
                        <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $m->overall_rating->badgeClass() }}">{{ $m->overall_rating->label() }}</span>
                    </div>
                    <p class="mt-2 text-slate-700">{{ $m->progress_notes }}</p>
                    @if($m->follow_up)<p class="mt-1 text-slate-500"><strong>Tindak lanjut:</strong> {{ $m->follow_up }}</p>@endif
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada catatan monitoring.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
