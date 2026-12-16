@extends('layouts.app')

@section('title', 'Penilaian Siswa')
@section('subtitle', $placement->student->name.' — '.$placement->company->name)

@section('content')
@php
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $isIndustry = $user->isIndustrySupervisor();
    $isSchool = $user->isSchoolSupervisor();
    $isFinalized = $assessment->isFinalized();

    $defaultTab = 'summary';
    if ($isAdmin && old('evaluator_role') === 'industry_supervisor') {
        $defaultTab = 'industry';
    } elseif ($isAdmin && old('evaluator_role') === 'school_supervisor') {
        $defaultTab = 'school';
    }
    $schoolMode = ($isSchool && (request('mode') === 'industry' || old('evaluator_role') === 'industry_supervisor'))
        ? 'industry'
        : 'school';

    $defaultScope = $isIndustry
        ? 'industry_supervisor'
        : ($isSchool ? ($schoolMode === 'industry' ? 'industry_supervisor' : 'school_supervisor') : 'both');
@endphp

<div class="space-y-6" x-data="{
        adminTab: '{{ $defaultTab }}',
        singleImportModal: {{ session('single_import_errors') ? 'true' : 'false' }},
        singleScope: '{{ $defaultScope }}',
        singleTemplateUrl() {
            return '{{ route('supervisor.assessments.single-import.template', $placement) }}?scope_role=' + this.singleScope;
        }
    }">
    @if(session('single_import_errors'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 space-y-1.5">
            <div class="font-bold text-rose-900">Import Lembar Nilai Gagal:</div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach(session('single_import_errors') as $errMsg)
                    <li>{{ $errMsg }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    {{-- Identitas Siswa & Aksi --}}
    <div class="surface-card rounded-2xl p-5 space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="grid grid-cols-1 gap-x-8 gap-y-1 text-xs sm:grid-cols-2">
                <div><span class="text-slate-500">Nama Siswa:</span> <strong class="text-slate-900">{{ $placement->student->name }}</strong></div>
                <div><span class="text-slate-500">NIS / Kelas:</span> <strong class="text-slate-900">{{ $placement->student->studentProfile?->nis ?? '-' }} &middot; {{ $placement->student->studentProfile?->schoolClass?->name ?? '-' }}</strong></div>
                <div><span class="text-slate-500">Konsentrasi Keahlian:</span> <strong class="text-indigo-700">{{ $placement->student->studentProfile?->major?->name ?? '-' }}</strong></div>
                <div><span class="text-slate-500">Industri / Tempat PKL:</span> <strong class="text-slate-900">{{ $placement->company->name }}</strong></div>
                <div><span class="text-slate-500">Pembimbing Industri:</span> <strong class="text-slate-900">{{ $placement->industrySupervisor?->name ?? '-' }}</strong></div>
                <div><span class="text-slate-500">Guru Pembimbing:</span> <strong class="text-slate-900">{{ $placement->schoolSupervisor?->name ?? '-' }}</strong></div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $assessment->status->badgeClass() }}">{{ $assessment->status->label() }}</span>
                @if(! $isFinalized)
                    <button type="button" @click="singleImportModal = true"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                        Import Excel
                    </button>
                @endif
                <a href="{{ route('supervisor.assessments.pdf', $placement) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    <svg class="h-4 w-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z"/></svg>
                    Cetak PDF
                </a>
                @can('finalize', $assessment)
                    <form method="POST" action="{{ route('supervisor.assessments.finalize', $assessment) }}"
                          onsubmit="return confirm('Finalisasi penilaian ini? Setelah final, nilai terkunci dan langsung dapat dilihat siswa.')">
                        @csrf
                        <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                            Finalisasi Nilai
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        {{-- Ringkasan Angka --}}
        <div class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-3">
            <div class="rounded-xl bg-emerald-50/70 border border-emerald-100 px-4 py-3">
                <div class="flex flex-wrap items-center justify-between gap-1">
                    <div class="text-xs font-medium text-emerald-800">Pembimbing Industri — TP 1–2 ({{ $assessment->industry_weight_snapshot }}%)</div>
                    @if($assessment->industry_entered_by_school)
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">Diinput Guru mewakili DUDI</span>
                    @endif
                </div>
                <div class="mt-0.5 flex items-baseline justify-between gap-2">
                    <div class="text-2xl font-bold text-slate-900 tabular-nums">
                        {{ $assessment->industry_score_total !== null ? number_format($assessment->industry_score_total, 2) : '-' }}
                    </div>
                    @if($assessment->hasIndustryEvidence())
                        <a href="{{ route('files.assessment-evidence', $assessment) }}" target="_blank"
                           class="text-xs font-semibold text-emerald-700 underline hover:text-emerald-900">
                            Lihat Bukti Berstempel
                        </a>
                    @endif
                </div>
            </div>
            <div class="rounded-xl bg-indigo-50/70 border border-indigo-100 px-4 py-3">
                <div class="text-xs font-medium text-indigo-800">Guru Pembimbing — TP 3–4 ({{ $assessment->school_weight_snapshot }}%)</div>
                <div class="mt-0.5 text-2xl font-bold text-slate-900 tabular-nums">
                    {{ $assessment->school_score_total !== null ? number_format($assessment->school_score_total, 2) : '-' }}
                </div>
            </div>
            <div class="rounded-xl bg-brand/10 border border-brand/20 px-4 py-3">
                <div class="text-xs font-semibold text-brand">Nilai Akhir &amp; Predikat</div>
                <div class="mt-0.5 text-2xl font-bold text-brand tabular-nums">
                    {{ $assessment->final_score !== null ? number_format($assessment->final_score, 2).' ('.$assessment->grade_letter.')' : '-' }}
                </div>
            </div>
        </div>
    </div>

    {{-- AREA PEMBIMBING INDUSTRI: HANYA TP 1 & TP 2 --}}
    @if($isIndustry)
        @if(! $isFinalized)
            @include('supervisor.assessments._role-form', [
                'evaluatorRole' => 'industry_supervisor',
                'objectiveGroups' => $industryObjectives,
            ])
        @else
            @php $industryBlocks = array_values(array_filter($structuredSheet, fn ($b) => $b['evaluator_role'] === 'industry_supervisor')); @endphp
            <div class="surface-card rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Hasil Penilaian Pembimbing Industri (TP 1–2)</h2>
                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Terkunci (Final)</span>
                </div>
                @include('supervisor.assessments._sheet-table', ['blocks' => $industryBlocks, 'showIndustryNotes' => true, 'showSchoolNotes' => false])
            </div>
        @endif

    {{-- AREA GURU PEMBIMBING: DEFAULT TP 3-4, PLUS TAB OPSIONAL INPUT TP 1-2 MEWAKILI DUDI + BUKTI BERSTEMPEL --}}
    @elseif($isSchool)
        @if(! $isFinalized)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('supervisor.assessments.edit', $placement) }}"
                   class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $schoolMode === 'school' ? 'btn-brand text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                    Penilaian Guru (TP 3–4)
                </a>
                <a href="{{ route('supervisor.assessments.edit', [$placement, 'mode' => 'industry']) }}"
                   class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $schoolMode === 'industry' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                    Input Nilai Industri (TP 1–2 — Mewakili DUDI)
                </a>
            </div>

            @if($schoolMode === 'industry')
                @include('supervisor.assessments._role-form', [
                    'evaluatorRole' => 'industry_supervisor',
                    'objectiveGroups' => $industryObjectives,
                ])
            @else
                @include('supervisor.assessments._role-form', [
                    'evaluatorRole' => 'school_supervisor',
                    'objectiveGroups' => $schoolObjectives,
                ])
            @endif
        @else
            <div class="surface-card rounded-2xl p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-slate-900">Hasil Penilaian PKL (Final)</h2>
                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Terkunci (Final)</span>
                </div>
                @include('supervisor.assessments._sheet-table', ['blocks' => $structuredSheet, 'showIndustryNotes' => true, 'showSchoolNotes' => true])
            </div>
        @endif

    {{-- AREA ADMIN SEKOLAH: RINGKASAN GABUNGAN TP 1-4 + TAB INPUT/KOREKSI --}}
    @elseif($isAdmin)
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="adminTab = 'summary'"
                    :class="adminTab === 'summary' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50'"
                    class="rounded-xl px-4 py-2 text-xs font-bold transition cursor-pointer">
                Ringkasan Lengkap (TP 1–4)
            </button>
            @if(! $isFinalized)
                <button type="button" @click="adminTab = 'industry'"
                        :class="adminTab === 'industry' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50'"
                        class="rounded-xl px-4 py-2 text-xs font-bold transition cursor-pointer">
                    Input / Edit Industri (TP 1–2)
                </button>
                <button type="button" @click="adminTab = 'school'"
                        :class="adminTab === 'school' ? 'btn-brand text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50'"
                        class="rounded-xl px-4 py-2 text-xs font-bold transition cursor-pointer">
                    Input / Edit Guru (TP 3–4)
                </button>
            @endif
        </div>

        <div x-show="adminTab === 'summary'" class="surface-card rounded-2xl p-5 space-y-4">
            <h2 class="text-base font-bold text-slate-900">Lembar Penilaian Gabungan (TP 1–4)</h2>
            @include('supervisor.assessments._sheet-table', ['blocks' => $structuredSheet, 'showIndustryNotes' => true, 'showSchoolNotes' => true])
        </div>

        @if(! $isFinalized)
            <div x-show="adminTab === 'industry'" x-cloak>
                @include('supervisor.assessments._role-form', [
                    'evaluatorRole' => 'industry_supervisor',
                    'objectiveGroups' => $industryObjectives,
                ])
            </div>
            <div x-show="adminTab === 'school'" x-cloak>
                @include('supervisor.assessments._role-form', [
                    'evaluatorRole' => 'school_supervisor',
                    'objectiveGroups' => $schoolObjectives,
                ])
            </div>
        @endif
    @endif

    {{-- Modal Import Lembar Nilai 1 Siswa (Format Tabel Vertikal persis Contoh) --}}
    @if(! $isFinalized)
        <div x-show="singleImportModal" x-cloak class="modal-backdrop">
            <div @click.away="singleImportModal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Import Lembar Nilai — {{ $placement->student->name }}</h3>
                    <button type="button" @click="singleImportModal = false" class="text-slate-500 hover:text-slate-600 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
                </div>

                <form method="POST" action="{{ route('supervisor.assessments.single-import.store', $placement) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    @if($isAdmin || $isSchool)
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Cakupan Penilaian</label>
                            <select name="scope_role" x-model="singleScope" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                @if($isSchool)
                                    <option value="school_supervisor">Guru Pembimbing saja (TP 3–4)</option>
                                    <option value="industry_supervisor">Mewakili Pembimbing Industri (TP 1–2)</option>
                                    <option value="both">Lengkap — Industri (TP 1–2) &amp; Guru (TP 3–4)</option>
                                @else
                                    <option value="both">Lengkap — Industri (TP 1–2) &amp; Guru (TP 3–4)</option>
                                    <option value="industry_supervisor">Pembimbing Industri saja (TP 1–2)</option>
                                    <option value="school_supervisor">Guru Pembimbing saja (TP 3–4)</option>
                                @endif
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="scope_role" value="{{ $defaultScope }}">
                    @endif

                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 space-y-2">
                        <div class="text-xs font-bold text-emerald-900">1. Unduh Template Lembar Penilaian (Format Vertikal)</div>
                        <p class="text-[11px] text-emerald-800">
                            Format tabel sesuai lembar penilaian PKL (No., Kode, Tujuan Pembelajaran/Indikator, Nilai, Keterangan, dan Catatan).
                        </p>
                        <a :href="singleTemplateUrl()"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                            Unduh Template XLSX
                        </a>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">2. Unggah File Excel / CSV (.xlsx / .csv) *</label>
                        <input type="file" name="file" accept=".xlsx,.csv" required
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                    </div>

                    @if($isSchool || $isAdmin)
                        <div x-show="singleScope !== 'school_supervisor'" x-cloak>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                3. Foto Bukti Lembar Berstempel Industri
                                <span class="font-normal text-slate-500">(Opsional, 1 foto JPG/PNG/WebP, maks 10 MB)</span>
                            </label>
                            <input type="file" name="industry_evidence" accept=".jpg,.jpeg,.png,.webp"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-amber-700 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        </div>
                    @endif

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="singleImportModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
                        <button type="submit" class="rounded-xl btn-brand px-4 py-2 text-xs font-bold text-white cursor-pointer">Import Lembar Nilai</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
