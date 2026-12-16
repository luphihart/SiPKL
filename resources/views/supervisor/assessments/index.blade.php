@extends('layouts.app')

@section('title', 'Penilaian Siswa')

@section('content')
@php
    $user = auth()->user();
    $defaultScope = $user->isIndustrySupervisor()
        ? 'industry_supervisor'
        : ($user->isSchoolSupervisor() ? 'school_supervisor' : 'both');
@endphp

<div x-data="{
        importModal: {{ session('import_errors') ? 'true' : 'false' }},
        scopeRole: '{{ $defaultScope }}',
        majorId: '',
        templateUrl() {
            const base = '{{ route('supervisor.assessments.import.template') }}';
            const params = new URLSearchParams();
            params.set('scope_role', this.scopeRole);
            if (this.majorId) params.set('major_id', this.majorId);
            return base + '?' + params.toString();
        }
    }" class="space-y-4">

    @if(session('import_errors'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 space-y-2">
            <div class="font-bold text-rose-900">Detail Kesalahan Import Nilai (All-or-Nothing — belum ada data yang disimpan):</div>
            <ul class="list-disc pl-5 space-y-1">
                @foreach(session('import_errors') as $err)
                    <li>
                        @if($err['row'] > 0)
                            <strong>Baris {{ $err['row'] }}:</strong>
                        @endif
                        {{ implode(' ', $err['messages']) }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="surface-card rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <h2 class="text-base font-bold text-slate-900">Daftar Penilaian PKL</h2>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $placements->total() }} siswa</span>
            </div>

            <div class="flex flex-wrap w-full sm:w-auto items-center gap-2">
                <form method="GET" action="{{ route('supervisor.assessments.index') }}" class="flex flex-1 sm:flex-initial items-center gap-2">
                    <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="Cari nama siswa atau perusahaan..."
                           class="w-full sm:w-56 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                    <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white cursor-pointer">Cari</button>
                    @if(! empty($search))
                        <a href="{{ route('supervisor.assessments.index') }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600">Reset</a>
                    @endif
                </form>

                <button type="button" @click="importModal = true"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                    Import Nilai
                </button>
            </div>
        </div>

        {{-- Mobile Card List (< sm) --}}
        <div class="space-y-3 sm:hidden">
            @forelse($placements as $pl)
                @php $a = $pl->assessment; @endphp
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900">{{ $pl->student->name }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $pl->company->name }} &middot; {{ $pl->student->studentProfile?->schoolClass?->name ?? '-' }}
                                @if($pl->student->studentProfile?->major)
                                    ({{ $pl->student->studentProfile->major->code }})
                                @endif
                            </div>
                        </div>
                        @if($a)
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $a->status->badgeClass() }}">{{ $a->status->label() }}</span>
                        @else
                            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-500">Belum Dimulai</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="rounded-xl bg-white border border-slate-200/70 py-1.5">
                            <div class="font-bold text-slate-900 tabular-nums">{{ $a?->industry_score_total !== null ? number_format($a->industry_score_total, 1) : '-' }}</div>
                            <div class="text-slate-500">TP 1–2</div>
                        </div>
                        <div class="rounded-xl bg-white border border-slate-200/70 py-1.5">
                            <div class="font-bold text-slate-900 tabular-nums">{{ $a?->school_score_total !== null ? number_format($a->school_score_total, 1) : '-' }}</div>
                            <div class="text-slate-500">TP 3–4</div>
                        </div>
                        <div class="rounded-xl bg-white border border-slate-200/70 py-1.5">
                            <div class="font-bold text-brand tabular-nums">{{ $a?->final_score !== null ? number_format($a->final_score, 1).' ('.$a->grade_letter.')' : '-' }}</div>
                            <div class="text-slate-500">Akhir</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-1">
                        <a href="{{ route('supervisor.assessments.edit', $pl) }}" class="col-span-2 rounded-xl btn-brand py-2 text-center text-xs font-bold text-white">
                            {{ $a?->isFinalized() ? 'Lihat Nilai' : 'Input Nilai' }}
                        </a>
                        <a href="{{ route('supervisor.assessments.pdf', $pl) }}" target="_blank" class="rounded-xl border border-slate-200 bg-white py-2 text-center text-xs font-semibold text-slate-700">
                            PDF
                        </a>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">Belum ada data penempatan untuk dinilai.</p>
            @endforelse
        </div>

        {{-- Desktop Table (>= sm) --}}
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-3">Siswa &amp; Perusahaan</th>
                        <th class="py-2.5 px-3">Industri (TP 1–2)</th>
                        <th class="py-2.5 px-3">Guru (TP 3–4)</th>
                        <th class="py-2.5 px-3">Nilai Akhir</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($placements as $pl)
                        @php $a = $pl->assessment; @endphp
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="font-bold text-slate-900">{{ $pl->student->name }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $pl->company->name }} &middot; {{ $pl->student->studentProfile?->schoolClass?->name ?? '-' }}
                                    @if($pl->student->studentProfile?->major)
                                        <span class="ml-1 rounded bg-indigo-50 px-1.5 py-0.5 text-[11px] font-semibold text-indigo-700">{{ $pl->student->studentProfile->major->code }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-700 tabular-nums">
                                <div>{{ $a?->industry_score_total !== null ? number_format($a->industry_score_total, 2) : '-' }}</div>
                                @if($a?->industry_entered_by_school)
                                    <div class="mt-0.5 flex items-center gap-1.5">
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-semibold text-amber-800">Mewakili DUDI</span>
                                        @if($a->hasIndustryEvidence())
                                            <a href="{{ route('files.assessment-evidence', $a) }}" target="_blank" class="text-[11px] font-semibold text-emerald-700 underline">Bukti</a>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-700 tabular-nums">{{ $a?->school_score_total !== null ? number_format($a->school_score_total, 2) : '-' }}</td>
                            <td class="py-3 px-3 font-bold text-slate-900 tabular-nums whitespace-nowrap">
                                @if($a?->final_score !== null)
                                    {{ number_format($a->final_score, 2) }} ({{ $a->grade_letter }})
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                @if($a)
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $a->status->badgeClass() }}">{{ $a->status->label() }}</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-500">Belum Dimulai</span>
                                @endif
                            </td>
                            <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('supervisor.assessments.pdf', $pl) }}" target="_blank"
                                   class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    PDF
                                </a>
                                <a href="{{ route('supervisor.assessments.edit', $pl) }}"
                                   class="rounded-lg btn-brand px-3 py-1.5 text-xs font-semibold text-white">
                                    {{ $a?->isFinalized() ? 'Lihat Nilai' : 'Input / Kelola' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada data penempatan untuk dinilai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $placements->links() }}</div>
    </div>

    {{-- Modal Import Nilai Massal (XLSX / CSV) --}}
    <div x-show="importModal" x-cloak class="modal-backdrop">
        <div @click.away="importModal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900">Import Nilai Massal (XLSX / CSV)</h3>
                <button type="button" @click="importModal = false" class="text-slate-500 hover:text-slate-600 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>

            <form method="POST" action="{{ route('supervisor.assessments.import.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                @if($user->isAdmin() || $user->isSchoolSupervisor())
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cakupan Penilaian</label>
                        <select name="scope_role" x-model="scopeRole" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @if($user->isSchoolSupervisor())
                                <option value="school_supervisor">Guru Pembimbing saja (TP 3–4)</option>
                                <option value="industry_supervisor">Nilai Pembimbing Industri (TP 1–2 — Mewakili DUDI)</option>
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
                    <div class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs text-slate-700">
                        Cakupan aktif: <strong class="text-slate-900">Pembimbing Industri (TP 1 &amp; TP 2)</strong>
                    </div>
                @endif

                <div x-show="scopeRole !== 'industry_supervisor'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Filter Jurusan untuk Template (Opsional — untuk indikator TP 3)</label>
                    <select x-model="majorId" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua Jurusan</option>
                        @foreach($majors as $m)
                            <option value="{{ $m->id }}">{{ $m->code }} — {{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Langkah 1: Unduh Template Terisi --}}
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 space-y-2">
                    <div class="text-xs font-bold text-emerald-900">1. Unduh Template Excel (Sudah Terisi Daftar Siswa)</div>
                    <p class="text-[11px] text-emerald-800">
                        Kolom indikator, keterangan per TP, dan catatan otomatis menyesuaikan TP aktif Anda. Siswa yang belum diisi nilainya pada file akan dilewati otomatis.
                    </p>
                    <a :href="templateUrl()"
                       class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                        Unduh Template XLSX
                    </a>
                </div>

                {{-- Langkah 2: Unggah File --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">2. Unggah File Nilai (.xlsx atau .csv) *</label>
                    <input type="file" name="file" accept=".xlsx,.csv" required
                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="importModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-4 py-2 text-xs font-bold text-white cursor-pointer">Import Nilai</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
