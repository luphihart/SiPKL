@php
    $isIndustry = $evaluatorRole === 'industry_supervisor';
    $authUser = auth()->user();
    $isSchoolRepresentingIndustry = $isIndustry && $authUser->isSchoolSupervisor();
    $showEvidenceUpload = $isIndustry && ($authUser->isSchoolSupervisor() || $authUser->isAdmin());
    $roleTitle = $isSchoolRepresentingIndustry
        ? 'Input Nilai Industri (TP 1–2 — Mewakili DUDI)'
        : ($isIndustry ? 'Penilaian Pembimbing Industri (TP 1–2)' : 'Penilaian Guru Pembimbing (TP 3–4)');
    $notesLabel = $isIndustry ? 'Catatan Pembimbing Industri' : 'Catatan Guru Pembimbing';
    $currentNotes = $isIndustry ? $assessment->industry_notes : $assessment->school_notes;
    $hasAnyIndicator = $objectiveGroups->contains(fn ($g) => $g['indicators']->isNotEmpty());

    $initialScoreMap = [];
    $groupIndicatorIds = [];
    foreach ($objectiveGroups as $g) {
        $tpId = $g['objective']->id;
        $groupIndicatorIds[$tpId] = [];
        foreach ($g['indicators'] as $ind) {
            $groupIndicatorIds[$tpId][] = $ind->id;
            $saved = $existingScores->get($ind->id);
            $val = old("scores.{$ind->id}.score", $saved?->score);
            $initialScoreMap[$ind->id] = $val !== null && $val !== '' ? (string) $val : '';
        }
    }
@endphp

<div x-data="{
        scores: @js($initialScoreMap),
        groups: @js($groupIndicatorIds),
        tpAvg(tpId) {
            const ids = this.groups[tpId] || [];
            const vals = ids.map(id => parseFloat(this.scores[id])).filter(v => !isNaN(v));
            if (!vals.length) return null;
            return (vals.reduce((a, b) => a + b, 0) / vals.length).toFixed(2);
        },
        roleAvg() {
            const avgs = Object.keys(this.groups).map(tpId => parseFloat(this.tpAvg(tpId))).filter(v => !isNaN(v));
            if (!avgs.length) return null;
            return (avgs.reduce((a, b) => a + b, 0) / avgs.length).toFixed(2);
        }
    }" class="space-y-5">

    @if(! $hasAnyIndicator)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
            Belum ada indikator aktif untuk {{ $roleTitle }}
            @if(! $isIndustry && $placement->student->studentProfile?->major)
                (Jurusan <strong>{{ $placement->student->studentProfile->major->name }}</strong>)
            @endif.
            Hubungi Admin Sekolah untuk melengkapi Tujuan &amp; Indikator Penilaian.
        </div>
    @else
        <form method="POST" action="{{ route('supervisor.assessments.save', $placement) }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <input type="hidden" name="evaluator_role" value="{{ $evaluatorRole }}">

            @if($isSchoolRepresentingIndustry)
                <div class="rounded-2xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs text-amber-900">
                    <strong>Mode Mewakili Pembimbing Industri:</strong> Gunakan formulir ini apabila Pembimbing Industri mengisi nilai secara manual saat kunjungan penarikan. Anda juga dapat melampirkan foto/scan lembar nilai berstempel secara opsional di bagian bawah.
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/90 bg-slate-50/70 px-4 py-3">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">{{ $roleTitle }}</h2>
                    @if(! $isIndustry && $placement->student->studentProfile?->major)
                        <div class="mt-0.5 text-xs text-slate-500">
                            Konsentrasi Keahlian Siswa: <strong class="text-indigo-700">{{ $placement->student->studentProfile->major->code }} — {{ $placement->student->studentProfile->major->name }}</strong>
                        </div>
                    @endif
                </div>
                <div class="text-right">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Rata-rata Sementara</div>
                    <div class="text-xl font-bold text-brand tabular-nums" x-text="roleAvg() ?? '-'"></div>
                </div>
            </div>

            @foreach($objectiveGroups as $group)
                @php
                    $tp = $group['objective'];
                    $inds = $group['indicators'];
                    $savedNote = $existingRemarks->get($tp->id);
                    $remarkVal = old("objective_remarks.{$tp->id}", $savedNote?->remarks);
                @endphp

                @if($inds->isNotEmpty())
                    <div class="surface-card rounded-2xl overflow-hidden border border-slate-200/90">
                        {{-- Header TP --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-100/90 border-b border-slate-200 px-4 py-3">
                            <div class="flex items-center gap-2.5">
                                <span class="rounded-lg bg-slate-900 px-2.5 py-0.5 text-xs font-bold text-white">TP {{ $tp->displayCode() }}</span>
                                <h3 class="text-sm font-bold text-slate-900">{{ $tp->name }}</h3>
                            </div>
                            <div class="text-xs font-semibold text-slate-600">
                                Rata-rata TP: <span class="font-bold text-slate-900 tabular-nums" x-text="tpAvg({{ $tp->id }}) ?? '-'"></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-12">
                            {{-- Daftar Indikator & Input Nilai --}}
                            <div class="lg:col-span-8 divide-y divide-slate-100">
                                @foreach($inds as $idx => $ind)
                                    <div class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50/70 transition">
                                        <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                            <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-bold text-slate-600">
                                                {{ $ind->code ?: ($tp->displayCode().'.'.($idx + 1)) }}
                                            </span>
                                            <label for="ind-{{ $ind->id }}" class="text-xs sm:text-sm text-slate-800 leading-snug cursor-pointer">
                                                {{ $ind->name }}
                                            </label>
                                        </div>
                                        <div class="shrink-0 w-24">
                                            <input id="ind-{{ $ind->id }}"
                                                   type="number"
                                                   step="0.5"
                                                   min="0"
                                                   max="100"
                                                   name="scores[{{ $ind->id }}][score]"
                                                   x-model="scores[{{ $ind->id }}]"
                                                   required
                                                   placeholder="0–100"
                                                   class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-center text-sm font-bold text-slate-900 tabular-nums focus:border-brand focus:ring-2 focus:ring-brand/20">
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Kolom Keterangan per TP (selaras kolom Keterangan kanan pada contoh) --}}
                            <div class="lg:col-span-4 border-t lg:border-t-0 lg:border-l border-slate-200 bg-slate-50/50 p-4 flex flex-col">
                                <label for="remark-tp-{{ $tp->id }}" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Keterangan TP {{ $tp->displayCode() }} (Opsional)
                                </label>
                                <textarea id="remark-tp-{{ $tp->id }}"
                                          name="objective_remarks[{{ $tp->id }}]"
                                          rows="4"
                                          placeholder="Tambahkan keterangan capaian untuk TP {{ $tp->displayCode() }}..."
                                          class="w-full flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800">{{ $remarkVal }}</textarea>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach

            {{-- Catatan Umum Penilai --}}
            <div class="surface-card rounded-2xl p-4 sm:p-5 space-y-2">
                <label for="notes-{{ $evaluatorRole }}" class="block text-xs font-bold text-slate-800">
                    {{ $notesLabel }}
                </label>
                <textarea id="notes-{{ $evaluatorRole }}"
                          name="notes"
                          rows="3"
                          placeholder="Tuliskan catatan, saran, atau evaluasi umum bagi siswa..."
                          class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800">{{ old('evaluator_role') === $evaluatorRole ? old('notes', $currentNotes) : $currentNotes }}</textarea>
            </div>

            {{-- Unggah Bukti Foto/Scan Lembar Nilai Berstempel (Opsional) --}}
            @if($showEvidenceUpload)
                <div class="surface-card rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="industry-evidence-{{ $evaluatorRole }}" class="block text-xs font-bold text-slate-800">
                            Foto Bukti Lembar Nilai Berstempel Industri
                            <span class="font-normal text-slate-500">(Opsional)</span>
                        </label>
                        @if($assessment->hasIndustryEvidence())
                            <a href="{{ route('files.assessment-evidence', $assessment) }}" target="_blank"
                               class="inline-flex items-center gap-1 rounded-lg bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-200">
                                Lihat Bukti Tersimpan ({{ \Illuminate\Support\Str::limit($assessment->industry_evidence_name ?? 'Bukti', 28) }})
                            </a>
                        @endif
                    </div>
                    <input id="industry-evidence-{{ $evaluatorRole }}"
                           type="file"
                           name="industry_evidence"
                           accept=".jpg,.jpeg,.png,.webp"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                    <p class="text-[11px] text-slate-500">Opsional — 1 foto JPG, PNG, atau WebP (maks. 10 MB).</p>
                </div>
            @endif

            <div class="flex justify-end">
                <button type="submit"
                        class="w-full sm:w-auto rounded-xl {{ $isIndustry ? 'bg-slate-900 hover:bg-slate-800' : 'btn-brand' }} px-6 py-2.5 text-sm font-bold text-white cursor-pointer">
                    Simpan {{ $roleTitle }}
                </button>
            </div>
        </form>
    @endif
</div>
