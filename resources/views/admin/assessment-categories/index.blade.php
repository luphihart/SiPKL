@extends('layouts.app')

@section('title', 'Tujuan & Indikator Penilaian')

@section('content')
<div x-data="{
        addTpModal: false,
        editTpModal: false,
        editIndModal: false,
        editTp: { id: null, url: '', evaluator_role: 'industry_supervisor', code: '', name: '', description: '', is_major_specific: false, sort_order: 1, is_active: true },
        editInd: { id: null, url: '', major_id: '', code: '', name: '', sort_order: 1, is_active: true },
        openEditTp(tp) {
            this.editTp = { ...tp };
            this.editTpModal = true;
        },
        openEditInd(ind) {
            this.editInd = { ...ind };
            this.editIndModal = true;
        }
    }" class="space-y-6">

    {{-- Header Aksi --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 font-semibold text-emerald-700">
                TP 1–2: Pembimbing Industri ({{ $industryObjectives->where('is_active', true)->count() }} TP)
            </span>
            <span class="rounded-full bg-indigo-50 border border-indigo-200 px-3 py-1 font-semibold text-indigo-700">
                TP 3–4: Guru Pembimbing ({{ $schoolObjectives->where('is_active', true)->count() }} TP)
            </span>
        </div>
        <button type="button" @click="addTpModal = true"
                class="inline-flex items-center gap-2 rounded-xl btn-brand px-4 py-2.5 text-sm font-semibold text-white cursor-pointer">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Tambah Tujuan Pembelajaran
        </button>
    </div>

    {{-- Kelompok Pembimbing Industri & Guru Pembimbing --}}
    @foreach([
        [
            'role' => 'industry_supervisor',
            'title' => 'Pembimbing Industri (DUDI)',
            'badge' => 'bg-emerald-100 text-emerald-800',
            'accent' => 'border-l-4 border-l-emerald-500',
            'objectives' => $industryObjectives,
        ],
        [
            'role' => 'school_supervisor',
            'title' => 'Guru Pembimbing Sekolah',
            'badge' => 'bg-indigo-100 text-indigo-800',
            'accent' => 'border-l-4 border-l-indigo-500',
            'objectives' => $schoolObjectives,
        ],
    ] as $section)
        <div class="space-y-4">
            <div class="flex items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900">{{ $section['title'] }}</h2>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $section['badge'] }}">
                    {{ $section['objectives']->count() }} TP
                </span>
            </div>

            @forelse($section['objectives'] as $tp)
                @php
                    $tpJson = [
                        'id' => $tp->id,
                        'url' => route('admin.assessment-categories.update', $tp),
                        'evaluator_role' => $tp->evaluator_role,
                        'code' => $tp->displayCode(),
                        'name' => $tp->name,
                        'description' => $tp->description ?? '',
                        'is_major_specific' => (bool) $tp->is_major_specific,
                        'sort_order' => $tp->sort_order,
                        'is_active' => (bool) $tp->is_active,
                    ];
                    $defaultMajorTab = $tp->is_major_specific && $majors->isNotEmpty()
                        ? (string) ($selectedMajorId ?: $majors->first()->id)
                        : 'all';
                @endphp

                <div x-data="{ majorTab: '{{ $defaultMajorTab }}' }"
                     class="surface-card rounded-2xl overflow-hidden {{ $section['accent'] }} {{ $tp->is_active ? '' : 'opacity-65' }}">
                    {{-- Header TP --}}
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-lg bg-slate-900 px-2.5 py-0.5 text-xs font-bold text-white">
                                    TP {{ $tp->displayCode() }}
                                </span>
                                <h3 class="text-sm sm:text-base font-bold text-slate-900">{{ $tp->name }}</h3>
                                @if($tp->is_major_specific)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                        Per Konsentrasi Keahlian / Jurusan
                                    </span>
                                @endif
                                @if(! $tp->is_active)
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-600">Nonaktif</span>
                                @endif
                            </div>
                            @if($tp->description)
                                <p class="text-xs text-slate-500">{{ $tp->description }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="openEditTp(@js($tpJson))"
                                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Edit TP
                            </button>
                            <form method="POST" action="{{ route('admin.assessment-categories.destroy', $tp) }}"
                                  onsubmit="return confirm('Hapus TP {{ $tp->displayCode() }} beserta seluruh indikatornya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Tab Filter Jurusan khusus TP per Konsentrasi Keahlian (TP 3) --}}
                    @if($tp->is_major_specific)
                        <div class="flex flex-wrap items-center gap-1.5 border-b border-slate-100 bg-white px-5 py-3">
                            <span class="mr-1 text-xs font-semibold text-slate-500">Jurusan:</span>
                            @foreach($majors as $m)
                                @php $mCount = $tp->indicators->where('major_id', $m->id)->count(); @endphp
                                <button type="button" @click="majorTab = '{{ $m->id }}'"
                                        :class="majorTab === '{{ $m->id }}' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                                    {{ $m->code }} <span class="opacity-75">({{ $mCount }})</span>
                                </button>
                            @endforeach
                            @php $generalCount = $tp->indicators->whereNull('major_id')->count(); @endphp
                            <button type="button" @click="majorTab = 'general'"
                                    :class="majorTab === 'general' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                                Umum / Cadangan <span class="opacity-75">({{ $generalCount }})</span>
                            </button>
                            <button type="button" @click="majorTab = 'all'"
                                    :class="majorTab === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                                Semua ({{ $tp->indicators->count() }})
                            </button>
                        </div>
                    @endif

                    {{-- Daftar Indikator --}}
                    <div class="divide-y divide-slate-100 px-5">
                        @forelse($tp->indicators as $ind)
                            @php
                                $indMajorKey = $ind->major_id ? (string) $ind->major_id : 'general';
                                $indJson = [
                                    'id' => $ind->id,
                                    'url' => route('admin.assessment-indicators.update', $ind),
                                    'major_id' => $ind->major_id ? (string) $ind->major_id : '',
                                    'code' => $ind->code ?? '',
                                    'name' => $ind->name,
                                    'sort_order' => $ind->sort_order,
                                    'is_active' => (bool) $ind->is_active,
                                ];
                            @endphp
                            <div x-show="!{{ $tp->is_major_specific ? 'true' : 'false' }} || majorTab === 'all' || majorTab === '{{ $indMajorKey }}'"
                                 class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm {{ $ind->is_active ? '' : 'opacity-50' }}">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <span class="shrink-0 rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-700">
                                        {{ $ind->code ?: ($tp->displayCode().'.'.$ind->sort_order) }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <span class="text-slate-800">{{ $ind->name }}</span>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                            @if($ind->major)
                                                <span class="rounded bg-indigo-50 px-1.5 py-0.5 text-[11px] font-semibold text-indigo-700">{{ $ind->major->code }} — {{ $ind->major->name }}</span>
                                            @elseif($tp->is_major_specific)
                                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-500">Umum (Cadangan)</span>
                                            @endif
                                            @if(! $ind->is_active)
                                                <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[11px] font-semibold text-rose-600">Nonaktif</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="openEditInd(@js($indJson))"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.assessment-indicators.destroy', $ind) }}"
                                          onsubmit="return confirm('Hapus indikator {{ $ind->code }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="py-5 text-center text-xs text-slate-500">Belum ada indikator pada TP ini.</p>
                        @endforelse
                    </div>

                    {{-- Form Cepat Tambah Indikator --}}
                    <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-3.5">
                        <form method="POST" action="{{ route('admin.assessment-categories.indicators.store', $tp) }}"
                              class="grid grid-cols-1 gap-2.5 sm:grid-cols-12 items-end">
                            @csrf
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kode (opsional)</label>
                                <input type="text" name="code" placeholder="Otomatis ({{ $tp->displayCode() }}.x)"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                            </div>
                            <div class="{{ $tp->is_major_specific ? 'sm:col-span-5' : 'sm:col-span-8' }}">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tambah Indikator Baru *</label>
                                <input type="text" name="name" required placeholder="Tulis uraian indikator penilaian..."
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                            </div>
                            @if($tp->is_major_specific)
                                <div class="sm:col-span-3">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Konsentrasi Keahlian</label>
                                    <select name="major_id" :value="(majorTab !== 'all' && majorTab !== 'general') ? majorTab : ''"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                                        <option value="">Umum (Cadangan)</option>
                                        @foreach($majors as $m)
                                            <option value="{{ $m->id }}">{{ $m->code }} — {{ $m->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="sm:col-span-2">
                                <button type="submit"
                                        class="w-full rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">
                                    + Indikator
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @empty
                <div class="surface-card rounded-2xl p-6 text-center text-sm text-slate-500">
                    Belum ada Tujuan Pembelajaran untuk {{ $section['title'] }}.
                </div>
            @endforelse
        </div>
    @endforeach

    {{-- Modal Tambah Tujuan Pembelajaran --}}
    <div x-show="addTpModal" x-cloak class="modal-backdrop">
        <div @click.away="addTpModal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900">Tambah Tujuan Pembelajaran (TP)</h3>
                <button type="button" @click="addTpModal = false" class="text-slate-500 hover:text-slate-600 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" action="{{ route('admin.assessment-categories.store') }}" class="space-y-3.5">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Penilai *</label>
                        <select name="evaluator_role" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="industry_supervisor">Pembimbing Industri</option>
                            <option value="school_supervisor">Guru Pembimbing Sekolah</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor TP *</label>
                        <input type="text" name="code" required placeholder="mis. 5" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Tujuan Pembelajaran *</label>
                    <input type="text" name="name" required placeholder="Uraian Tujuan Pembelajaran..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan (Opsional)</label>
                        <input type="text" name="description" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan *</label>
                        <input type="number" name="sort_order" value="{{ $industryObjectives->count() + $schoolObjectives->count() + 1 }}" min="1" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_major_specific" value="1" class="rounded border-slate-300">
                    <span>Indikator TP ini dibedakan per <strong>Jurusan / Konsentrasi Keahlian</strong></span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addTpModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan TP</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Tujuan Pembelajaran --}}
    <div x-show="editTpModal" x-cloak class="modal-backdrop">
        <div @click.away="editTpModal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900">Edit Tujuan Pembelajaran</h3>
                <button type="button" @click="editTpModal = false" class="text-slate-500 hover:text-slate-600 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" :action="editTp.url" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Penilai *</label>
                        <select name="evaluator_role" x-model="editTp.evaluator_role" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="industry_supervisor">Pembimbing Industri</option>
                            <option value="school_supervisor">Guru Pembimbing Sekolah</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor TP *</label>
                        <input type="text" name="code" x-model="editTp.code" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Tujuan Pembelajaran *</label>
                    <input type="text" name="name" x-model="editTp.name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan (Opsional)</label>
                        <input type="text" name="description" x-model="editTp.description" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan *</label>
                        <input type="number" name="sort_order" x-model="editTp.sort_order" min="1" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_major_specific" value="1" x-model="editTp.is_major_specific" class="rounded border-slate-300">
                        <span>Per Jurusan / Konsentrasi</span>
                    </label>
                    <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="editTp.is_active" class="rounded border-slate-300">
                        <span>TP Aktif</span>
                    </label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editTpModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Indikator --}}
    <div x-show="editIndModal" x-cloak class="modal-backdrop">
        <div @click.away="editIndModal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900">Edit Indikator Penilaian</h3>
                <button type="button" @click="editIndModal = false" class="text-slate-500 hover:text-slate-600 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" :action="editInd.url" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode *</label>
                        <input type="text" name="code" x-model="editInd.code" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan *</label>
                        <input type="number" name="sort_order" x-model="editInd.sort_order" min="1" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jurusan</label>
                        <select name="major_id" x-model="editInd.major_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Semua / Umum</option>
                            @foreach($majors as $m)
                                <option value="{{ $m->id }}">{{ $m->code }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Uraian Indikator *</label>
                    <textarea name="name" x-model="editInd.name" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="editInd.is_active" class="rounded border-slate-300">
                    <span>Indikator Aktif</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editIndModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-4 py-2 text-xs font-semibold text-white cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
