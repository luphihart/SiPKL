@extends('layouts.app')

@section('title', 'Penempatan Siswa PKL')

@section('content')
@php
    $activePeriod = $periods->firstWhere('is_active', true) ?? $periods->first();
    $periodMeta = $periods->mapWithKeys(fn ($p) => [
        $p->id => [
            'start_date' => $p->start_date->toDateString(),
            'end_date' => $p->end_date->toDateString(),
        ],
    ]);
    $studentsJson = $students->map(fn ($s) => [
        'id' => (int) $s->id,
        'name' => $s->name,
        'nis' => $s->studentProfile?->nis ?? '-',
        'class_id' => $s->studentProfile?->school_class_id ? (int) $s->studentProfile->school_class_id : null,
        'class_name' => $s->studentProfile?->schoolClass?->name ?? 'Tanpa Kelas',
    ])->values();
@endphp

<div class="grid grid-cols-1 gap-6 xl:grid-cols-12"
     x-data="placementManager({
         periods: @js($periodMeta),
         placedByPeriod: @js($placedByPeriod),
         students: @js($studentsJson),
         initialPeriodId: @js((string) old('internship_period_id', $activePeriod?->id ?? '')),
         initialStart: @js((string) old('start_date', $activePeriod?->start_date?->toDateString() ?? now()->toDateString())),
         initialEnd: @js((string) old('end_date', $activePeriod?->end_date?->toDateString() ?? now()->addMonths(3)->toDateString()))
     })"
     @keydown.escape.window="editOpen = false">

    {{-- Form Plotting Massal Siswa --}}
    <div class="xl:col-span-5 surface-card rounded-2xl p-5 h-fit">
        <div class="flex items-center justify-between gap-2 mb-4">
            <h2 class="text-base font-bold text-slate-900">Plotting Massal Siswa</h2>
            <span class="rounded-full bg-brand-soft px-2.5 py-1 text-xs font-bold text-brand tabular-nums"
                  x-text="selectedIds.length + ' dipilih'"></span>
        </div>

        <form method="POST" action="{{ route('admin.placements.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Periode PKL *</label>
                <select name="internship_period_id" x-model="periodId" @change="onPeriodChange()" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Perusahaan / Mitra Industri *</label>
                <select name="company_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">-- Pilih Perusahaan --</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}" @selected(old('company_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pembimbing</label>
                    <select name="school_supervisor_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">-- Pilih Guru --</option>
                        @foreach($schoolSupervisors as $g)
                            <option value="{{ $g->id }}" @selected(old('school_supervisor_id') == $g->id)>{{ $g->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pembimbing Industri</label>
                    <select name="industry_supervisor_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">-- Pilih Industri --</option>
                        @foreach($industrySupervisors as $ind)
                            <option value="{{ $ind->id }}" @selected(old('industry_supervisor_id') == $ind->id)>{{ $ind->name }} ({{ $ind->supervisorProfile?->company?->name ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mulai *</label>
                    <input type="date" name="start_date" x-model="startDate" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Selesai *</label>
                    <input type="date" name="end_date" x-model="endDate" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Penugasan Persetujuan Izin</label>
                <select name="leave_approver_role" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="school_supervisor">Guru Pembimbing</option>
                    <option value="industry_supervisor">Pembimbing Industri</option>
                    <option value="both" selected>Keduanya (Guru / Industri)</option>
                </select>
            </div>

            {{-- Multi-select Checklist Siswa --}}
            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="text-xs font-bold text-slate-900">Pilih Siswa (Bisa Banyak) *</label>
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" @click="selectAllFiltered()" class="font-semibold text-brand hover:underline cursor-pointer">Pilih Semua</button>
                        <span class="text-slate-300">|</span>
                        <button type="button" @click="clearSelection()" class="font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">Reset</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <select x-model="classFilter" class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        <option value="">Semua Kelas</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" x-model="studentSearch" placeholder="Cari nama / NIS..."
                           class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" x-model="hidePlaced" class="rounded border-slate-300">
                    Sembunyikan siswa yang sudah ditempatkan di periode ini
                </label>

                <div class="max-h-56 overflow-y-auto rounded-xl border border-slate-200 bg-white divide-y divide-slate-100">
                    <template x-for="st in filteredStudents" :key="st.id">
                        <label class="flex items-center justify-between gap-2 px-3 py-2 text-xs transition"
                               :class="isPlaced(st.id) ? 'bg-slate-50 opacity-60 cursor-not-allowed' : 'hover:bg-blue-50/50 cursor-pointer'">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <input type="checkbox"
                                       :value="st.id"
                                       :checked="selectedIds.includes(st.id)"
                                       :disabled="isPlaced(st.id)"
                                       @change="toggleStudent(st.id)"
                                       class="rounded border-slate-300">
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-slate-900" x-text="st.name"></div>
                                    <div class="truncate text-slate-500" x-text="'NIS ' + st.nis + ' · ' + st.class_name"></div>
                                </div>
                            </div>
                            <span x-show="isPlaced(st.id)" class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Sudah</span>
                        </label>
                    </template>
                    <div x-show="filteredStudents.length === 0" class="p-4 text-center text-xs text-slate-400">
                        Tidak ada siswa yang sesuai filter (atau semua siswa sudah ditempatkan).
                    </div>
                </div>

                {{-- Hidden inputs untuk seluruh siswa terpilih (termasuk yang tersembunyi oleh filter) --}}
                <template x-for="sid in selectedIds" :key="'hidden-' + sid">
                    <input type="hidden" name="student_ids[]" :value="sid">
                </template>
            </div>

            <input type="hidden" name="status" value="active">
            <button type="submit" :disabled="selectedIds.length === 0"
                    class="w-full rounded-xl btn-brand px-4 py-2.5 text-sm font-bold disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                <span x-text="selectedIds.length > 0 ? ('Simpan Penempatan (' + selectedIds.length + ' Siswa)') : 'Pilih Siswa Terlebih Dahulu'"></span>
            </button>
        </form>
    </div>

    {{-- Daftar Penempatan --}}
    <div class="xl:col-span-7 surface-card rounded-2xl p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="text-base font-bold text-slate-900">Daftar Penempatan ({{ $placements->total() }})</h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <select name="period_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                    <option value="">Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected(request('period_id') == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
                <select name="company_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                    <option value="">Semua Perusahaan</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}" @selected(request('company_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        {{-- Mobile Card List (< sm) --}}
        <div class="space-y-3 sm:hidden">
            @forelse($placements as $pl)
                @php
                    $plPayload = [
                        'update_url' => route('admin.placements.update', $pl),
                        'student_name' => $pl->student->name,
                        'company_id' => $pl->company_id,
                        'school_supervisor_id' => $pl->school_supervisor_id,
                        'industry_supervisor_id' => $pl->industry_supervisor_id,
                        'start_date' => $pl->start_date->toDateString(),
                        'end_date' => $pl->end_date->toDateString(),
                        'leave_approver_role' => $pl->leave_approver_role,
                        'status' => $pl->status->value,
                        'notes' => $pl->notes,
                    ];
                @endphp
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-sm font-bold text-slate-900">{{ $pl->student->name }}</div>
                            <div class="text-xs text-slate-500">{{ $pl->student->studentProfile?->nis }} &middot; {{ $pl->student->studentProfile?->schoolClass?->name }}</div>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $pl->status->badgeClass() }}">{{ $pl->status->label() }}</span>
                    </div>
                    <div class="text-xs text-slate-700">
                        <div class="font-semibold text-slate-900">{{ $pl->company->name }}</div>
                        <div>Guru: {{ $pl->schoolSupervisor?->name ?? '-' }} &middot; Industri: {{ $pl->industrySupervisor?->name ?? '-' }}</div>
                        <div class="text-slate-500">{{ $pl->start_date->format('d/m/Y') }} &ndash; {{ $pl->end_date->format('d/m/Y') }}</div>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-slate-200/70 pt-2 text-xs">
                        <button type="button" @click='openEdit(@json($plPayload))' class="font-semibold text-brand cursor-pointer">Edit</button>
                        <form method="POST" action="{{ route('admin.placements.destroy', $pl) }}" class="inline" onsubmit="return confirm('Hapus penempatan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="font-semibold text-rose-600 cursor-pointer">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-400">Belum ada penempatan siswa.</p>
            @endforelse
        </div>

        {{-- Desktop Table (>= sm) --}}
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-3">Siswa</th>
                        <th class="py-2.5 px-3">Perusahaan &amp; Pembimbing</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($placements as $pl)
                        @php
                            $plPayload = [
                                'update_url' => route('admin.placements.update', $pl),
                                'student_name' => $pl->student->name,
                                'company_id' => $pl->company_id,
                                'school_supervisor_id' => $pl->school_supervisor_id,
                                'industry_supervisor_id' => $pl->industry_supervisor_id,
                                'start_date' => $pl->start_date->toDateString(),
                                'end_date' => $pl->end_date->toDateString(),
                                'leave_approver_role' => $pl->leave_approver_role,
                                'status' => $pl->status->value,
                                'notes' => $pl->notes,
                            ];
                        @endphp
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="font-semibold text-slate-900">{{ $pl->student->name }}</div>
                                <div class="text-xs text-slate-500">{{ $pl->student->studentProfile?->nis }} &middot; {{ $pl->student->studentProfile?->schoolClass?->name }}</div>
                                <div class="text-xs text-slate-500">{{ $pl->start_date->format('d/m/Y') }} &ndash; {{ $pl->end_date->format('d/m/Y') }}</div>
                            </td>
                            <td class="py-3 px-3 text-xs text-slate-700">
                                <div class="font-semibold text-slate-900">{{ $pl->company->name }}</div>
                                <div>Guru: {{ $pl->schoolSupervisor?->name ?? '-' }}</div>
                                <div>Industri: {{ $pl->industrySupervisor?->name ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-3 text-xs whitespace-nowrap">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 font-semibold {{ $pl->status->badgeClass() }}">{{ $pl->status->label() }}</span>
                            </td>
                            <td class="py-3 pl-3 text-right whitespace-nowrap">
                                <button type="button" @click='openEdit(@json($plPayload))' class="text-xs font-semibold text-brand hover:underline mr-2 cursor-pointer">Edit</button>
                                <form method="POST" action="{{ route('admin.placements.destroy', $pl) }}" class="inline" onsubmit="return confirm('Hapus penempatan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada penempatan siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $placements->links() }}</div>
    </div>

    {{-- Modal Pop-up Edit Penempatan --}}
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div @click.outside="editOpen = false" class="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Edit Penempatan Siswa</h3>
                    <p class="text-xs text-slate-500" x-text="editStudentName"></p>
                </div>
                <button type="button" @click="editOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">&times;</button>
            </div>
            <form method="POST" :action="editAction" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Perusahaan / Industri *</label>
                    <select name="company_id" x-model="editForm.company_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach($companies as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pembimbing</label>
                        <select name="school_supervisor_id" x-model="editForm.school_supervisor_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">-- Tidak ada --</option>
                            @foreach($schoolSupervisors as $g)
                                <option value="{{ $g->id }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pembimbing Industri</label>
                        <select name="industry_supervisor_id" x-model="editForm.industry_supervisor_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">-- Tidak ada --</option>
                            @foreach($industrySupervisors as $ind)
                                <option value="{{ $ind->id }}">{{ $ind->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai *</label>
                        <input type="date" name="start_date" x-model="editForm.start_date" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Selesai *</label>
                        <input type="date" name="end_date" x-model="editForm.end_date" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Persetujuan Izin</label>
                        <select name="leave_approver_role" x-model="editForm.leave_approver_role" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="school_supervisor">Guru Pembimbing</option>
                            <option value="industry_supervisor">Pembimbing Industri</option>
                            <option value="both">Keduanya (Guru / Industri)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                        <select name="status" x-model="editForm.status" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach($statuses as $st)
                                <option value="{{ $st->value }}">{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                    <textarea name="notes" rows="2" x-model="editForm.notes" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" @click="editOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-sm font-semibold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function placementManager(cfg) {
        return {
            periods: cfg.periods || {},
            placedByPeriod: cfg.placedByPeriod || {},
            students: cfg.students || [],
            periodId: String(cfg.initialPeriodId || ''),
            startDate: cfg.initialStart || '',
            endDate: cfg.initialEnd || '',
            classFilter: '',
            studentSearch: '',
            hidePlaced: true,
            selectedIds: [],

            editOpen: false,
            editAction: '',
            editStudentName: '',
            editForm: {
                company_id: '', school_supervisor_id: '', industry_supervisor_id: '',
                start_date: '', end_date: '', leave_approver_role: 'both', status: 'active', notes: ''
            },

            isPlaced(studentId) {
                const list = this.placedByPeriod[this.periodId] || [];
                return list.includes(studentId);
            },
            get filteredStudents() {
                const q = this.studentSearch.trim().toLowerCase();
                return this.students.filter((st) => {
                    if (this.hidePlaced && this.isPlaced(st.id)) return false;
                    if (this.classFilter && String(st.class_id || '') !== String(this.classFilter)) return false;
                    if (q !== '' && !st.name.toLowerCase().includes(q) && !String(st.nis).toLowerCase().includes(q)) return false;
                    return true;
                });
            },
            onPeriodChange() {
                const meta = this.periods[this.periodId];
                if (meta) {
                    this.startDate = meta.start_date;
                    this.endDate = meta.end_date;
                }
                // Hapus pilihan siswa yang ternyata sudah ditempatkan di periode baru
                this.selectedIds = this.selectedIds.filter((id) => !this.isPlaced(id));
            },
            toggleStudent(id) {
                if (this.isPlaced(id)) return;
                if (this.selectedIds.includes(id)) {
                    this.selectedIds = this.selectedIds.filter((x) => x !== id);
                } else {
                    this.selectedIds = [...this.selectedIds, id];
                }
            },
            selectAllFiltered() {
                const add = this.filteredStudents.filter((st) => !this.isPlaced(st.id)).map((st) => st.id);
                this.selectedIds = Array.from(new Set([...this.selectedIds, ...add]));
            },
            clearSelection() {
                this.selectedIds = [];
            },
            openEdit(pl) {
                this.editAction = pl.update_url;
                this.editStudentName = pl.student_name;
                this.editForm = {
                    company_id: String(pl.company_id || ''),
                    school_supervisor_id: pl.school_supervisor_id ? String(pl.school_supervisor_id) : '',
                    industry_supervisor_id: pl.industry_supervisor_id ? String(pl.industry_supervisor_id) : '',
                    start_date: pl.start_date || '',
                    end_date: pl.end_date || '',
                    leave_approver_role: pl.leave_approver_role || 'both',
                    status: pl.status || 'active',
                    notes: pl.notes || ''
                };
                this.editOpen = true;
            }
        };
    }
</script>
@endpush
@endsection
