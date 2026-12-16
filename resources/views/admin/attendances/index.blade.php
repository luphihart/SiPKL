@extends('layouts.app')

@section('title', 'Presensi & Koreksi')

@section('content')
@php
    $unrecordedJson = $unrecorded->map(fn ($pl) => [
        'placement_id' => (int) $pl->id,
        'student_name' => $pl->student->name,
        'nis' => $pl->student->studentProfile?->nis ?? '-',
        'class_name' => $pl->student->studentProfile?->schoolClass?->name ?? '-',
        'company_name' => $pl->company->name,
    ])->values();

    $placementOptions = $activePlacements->map(function ($pl) {
        $nis = $pl->student->studentProfile?->nis;
        $className = $pl->student->studentProfile?->schoolClass?->name;
        $metaParts = array_filter([
            $nis ? "NIS {$nis}" : null,
            $className,
            $pl->company->name,
        ]);

        return [
            'value' => $pl->id,
            'label' => $pl->student->name,
            'meta' => implode(' · ', $metaParts),
            'search' => trim($pl->student->name.' '.($nis ?? '').' '.($className ?? '').' '.$pl->company->name),
        ];
    })->values()->all();
    $attendancePayloads = $attendances->getCollection()->mapWithKeys(fn ($att) => [
        $att->id => [
            'correct_url' => route('admin.attendances.correct', $att),
            'student_name' => $att->student->name,
            'status' => $att->status->value,
            'check_in_time' => $att->check_in_at?->format('H:i') ?? '',
            'check_out_time' => $att->check_out_at?->format('H:i') ?? '',
            'correction_reason' => $att->correction_reason ?? '',
        ],
    ]);
@endphp

<div class="space-y-5"
     x-data="{
         tab: @js(in_array(request('tab'), ['recorded', 'unrecorded'], true) ? request('tab') : 'recorded'),
         attendancePayloads: @js($attendancePayloads),
         unrecordedAll: @js($unrecordedJson),
         unrecordedSearch: '',
         unrecordedPage: 1,
         perPage: 10,

         manualOpen: false,
         manualStudentLabel: '',

         correctOpen: false,
         correctAction: '',
         correctStudentName: '',
         correctForm: { status: 'present', check_in_time: '', check_out_time: '', correction_reason: '' },

         get filteredUnrecorded() {
             const q = this.unrecordedSearch.trim().toLowerCase();
             if (!q) return this.unrecordedAll;
             return this.unrecordedAll.filter(u =>
                 u.student_name.toLowerCase().includes(q) ||
                 u.nis.toLowerCase().includes(q) ||
                 u.class_name.toLowerCase().includes(q) ||
                 u.company_name.toLowerCase().includes(q)
             );
         },
         get totalUnrecordedPages() {
             return Math.max(1, Math.ceil(this.filteredUnrecorded.length / this.perPage));
         },
         get pagedUnrecorded() {
             const start = (this.unrecordedPage - 1) * this.perPage;
             return this.filteredUnrecorded.slice(start, start + this.perPage);
         },
         openManual(placementId = null, label = '') {
             this.manualStudentLabel = label;
             this.manualOpen = true;
             this.$nextTick(() => {
                 window.dispatchEvent(new CustomEvent('set-manual-placement', {
                     detail: { value: placementId ? String(placementId) : '' }
                 }));
             });
         },
         openCorrect(id) {
             const att = this.attendancePayloads[id];
             if (!att) return;
             this.correctAction = att.correct_url;
             this.correctStudentName = att.student_name;
             this.correctForm = {
                 status: att.status,
                 check_in_time: att.check_in_time || '',
                 check_out_time: att.check_out_time || '',
                 correction_reason: att.correction_reason || ''
             };
             this.correctOpen = true;
         }
     }"
     @keydown.escape.window="manualOpen = false; correctOpen = false">

    {{-- Baris Atas: Ringkasan + Filter + Tombol Input Manual --}}
    <div class="surface-card rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="date" name="date" value="{{ $date->toDateString() }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <select name="company_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Perusahaan</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}" @selected(request('company_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama siswa..." class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm w-full sm:w-48">
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">Tampilkan</button>
            </form>

            <button type="button" @click="openManual()" class="rounded-xl btn-brand px-4 py-2 text-sm font-bold cursor-pointer">
                + Presensi Manual
            </button>
        </div>

        {{-- Strip Peringatan Ringkas (tetap 1 baris rapi meski ratusan siswa belum presensi) --}}
        @if($unrecorded->isNotEmpty())
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-2.5 text-xs">
                <div class="flex items-center gap-2 text-amber-900">
                    <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                    <span><strong>{{ $unrecorded->count() }} siswa aktif</strong> belum memiliki catatan presensi pada {{ $date->translatedFormat('d M Y') }}.</span>
                </div>
                <button type="button" @click="tab = 'unrecorded'" x-show="tab !== 'unrecorded'" class="font-bold text-amber-800 hover:underline cursor-pointer">
                    Lihat Daftar Belum Tercatat &rarr;
                </button>
            </div>
        @endif
    </div>

    {{-- Tab Container Utama: Daftar Presensi vs Belum Tercatat --}}
    <div class="surface-card rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
            <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                <button type="button" @click="tab = 'recorded'"
                        :class="tab === 'recorded' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-900'"
                        class="rounded-lg px-3.5 py-1.5 transition cursor-pointer">
                    Sudah Tercatat ({{ $attendances->total() }})
                </button>
                <button type="button" @click="tab = 'unrecorded'"
                        :class="tab === 'unrecorded' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-900'"
                        class="rounded-lg px-3.5 py-1.5 transition cursor-pointer">
                    Belum Tercatat
                    <span class="ml-1 rounded-full px-1.5 py-0.5 text-xs {{ $unrecorded->isNotEmpty() ? 'bg-rose-100 text-rose-700' : 'bg-slate-200 text-slate-600' }}">
                        {{ $unrecorded->count() }}
                    </span>
                </button>
            </div>

            <div class="text-xs font-medium text-slate-500">
                Tanggal: <strong class="text-slate-900">{{ $date->translatedFormat('l, d M Y') }}</strong>
            </div>
        </div>

        {{-- TAB 1: Daftar Presensi Tercatat --}}
        <div x-show="tab === 'recorded'" x-cloak>
            {{-- Mobile Card List (< sm) --}}
            <div class="space-y-3 sm:hidden">
                @forelse($attendances as $att)
                    <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900">{{ $att->student->name }}</div>
                                <div class="text-xs text-slate-500">{{ $att->placement?->company?->name ?? '-' }}</div>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $att->status->badgeClass() }}">{{ $att->status->label() }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div class="rounded-lg bg-white border border-slate-200/70 px-2.5 py-1.5 flex justify-between">
                                <span class="text-slate-500">Masuk</span>
                                <span class="font-mono font-semibold text-slate-900">{{ $att->check_in_at?->format('H:i') ?? '--:--' }}</span>
                            </div>
                            <div class="rounded-lg bg-white border border-slate-200/70 px-2.5 py-1.5 flex justify-between">
                                <span class="text-slate-500">Pulang</span>
                                <span class="font-mono font-semibold text-slate-900">{{ $att->check_out_at?->format('H:i') ?? '--:--' }}</span>
                            </div>
                        </div>
                        @if($att->correction_reason)
                            <div class="text-xs text-amber-700">Catatan: {{ $att->correction_reason }}</div>
                        @endif
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-2.5 text-xs">
                            <div class="flex gap-1.5">
                                @if($att->check_in_photo_path)
                                    <a href="{{ route('files.attendance', [$att, 'check_in']) }}" target="_blank" class="rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand">Selfie Masuk</a>
                                @endif
                                @if($att->check_out_photo_path)
                                    <a href="{{ route('files.attendance', [$att, 'check_out']) }}" target="_blank" class="rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand">Selfie Pulang</a>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="openCorrect({{ $att->id }})" class="rounded-lg bg-slate-900 px-3 py-1 font-semibold text-white cursor-pointer">Koreksi</button>
                                <form method="POST" action="{{ route('admin.attendances.destroy', $att) }}" class="inline"
                                      onsubmit="return confirm('Hapus catatan presensi {{ addslashes($att->student->name) }} tanggal {{ $att->attendance_date->format('d/m/Y') }}? Foto selfie terkait juga akan dihapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="py-10 text-center text-sm text-slate-500">Belum ada presensi tercatat pada tanggal ini.</p>
                @endforelse
            </div>

            {{-- Desktop Table (>= sm) --}}
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-2.5 pr-3">Siswa &amp; Perusahaan</th>
                            <th class="py-2.5 px-3">Masuk / Pulang</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Keterangan / GPS</th>
                            <th class="py-2.5 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attendances as $att)
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-slate-900">
                                        {{ $att->student->name }}
                                        @if($att->is_manual)<span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Manual</span>@endif
                                    </div>
                                    <div class="text-xs text-slate-500">{{ $att->placement?->company?->name ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-3 text-xs font-mono font-semibold text-slate-700 whitespace-nowrap tabular-nums">
                                    {{ $att->check_in_at?->format('H:i') ?? '--:--' }} <span class="text-slate-300">/</span> {{ $att->check_out_at?->format('H:i') ?? '--:--' }}
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $att->status->badgeClass() }}">{{ $att->status->label() }}</span>
                                    @if($att->shift_name_snapshot)
                                        <span class="ml-1 rounded-full bg-violet-50 border border-violet-200 px-2 py-0.5 text-[11px] font-semibold text-violet-700">{{ $att->shift_name_snapshot }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-xs text-slate-500">
                                    @if($att->check_in_distance_m !== null)
                                        <div>Jarak {{ $att->check_in_distance_m }}m &middot; GPS {{ $att->check_in_accuracy }}m</div>
                                    @endif
                                    @if($att->correction_reason)
                                        <div class="text-amber-700">{{ $att->correction_reason }}</div>
                                    @endif
                                    @if($att->check_in_distance_m === null && ! $att->correction_reason)
                                        -
                                    @endif
                                </td>
                                <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5 text-xs">
                                    @if($att->check_in_photo_path)
                                        <a href="{{ route('files.attendance', [$att, 'check_in']) }}" target="_blank" class="rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand">Masuk</a>
                                    @endif
                                    @if($att->check_out_photo_path)
                                        <a href="{{ route('files.attendance', [$att, 'check_out']) }}" target="_blank" class="rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand">Pulang</a>
                                    @endif
                                    <button type="button" @click="openCorrect({{ $att->id }})" class="rounded-lg bg-slate-900 px-3 py-1 font-semibold text-white hover:bg-slate-800 cursor-pointer">Koreksi</button>
                                    <form method="POST" action="{{ route('admin.attendances.destroy', $att) }}" class="inline"
                                          onsubmit="return confirm('Hapus catatan presensi {{ addslashes($att->student->name) }} tanggal {{ $att->attendance_date->format('d/m/Y') }}? Foto selfie terkait juga akan dihapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada presensi tercatat pada tanggal ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $attendances->links() }}</div>
        </div>

        {{-- TAB 2: Monitoring Presensi Belum Tercatat (Terpaginasi & Dapat Dicari — Tetap Rapi untuk Ratusan Siswa) --}}
        <div x-show="tab === 'unrecorded'" x-cloak class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <input type="text" x-model="unrecordedSearch" @input="unrecordedPage = 1"
                       placeholder="Cari siswa, NIS, kelas, atau perusahaan..."
                       class="w-full sm:w-80 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                <div class="text-xs text-slate-500" x-text="'Menampilkan ' + pagedUnrecorded.length + ' dari ' + filteredUnrecorded.length + ' siswa'"></div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-2.5 pr-3">Siswa</th>
                            <th class="py-2.5 px-3 hidden sm:table-cell">Kelas</th>
                            <th class="py-2.5 px-3">Perusahaan</th>
                            <th class="py-2.5 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="u in pagedUnrecorded" :key="u.placement_id">
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-slate-900" x-text="u.student_name"></div>
                                    <div class="text-xs text-slate-500" x-text="'NIS ' + u.nis"></div>
                                </td>
                                <td class="py-3 px-3 text-xs text-slate-700 hidden sm:table-cell" x-text="u.class_name"></td>
                                <td class="py-3 px-3 text-xs text-slate-700" x-text="u.company_name"></td>
                                <td class="py-3 pl-3 text-right whitespace-nowrap">
                                    <button type="button"
                                            @click="openManual(u.placement_id, u.student_name + ' — ' + u.company_name)"
                                            class="rounded-lg bg-brand-soft px-3 py-1.5 text-xs font-semibold text-brand hover:opacity-85 cursor-pointer">
                                        Catat Manual
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredUnrecorded.length === 0">
                            <td colspan="4" class="py-10 text-center text-sm" :class="unrecordedAll.length === 0 ? 'text-emerald-700' : 'text-slate-500'">
                                <span x-text="unrecordedAll.length === 0 ? 'Semua siswa aktif sudah tercatat presensinya pada tanggal ini.' : 'Tidak ada siswa yang cocok dengan pencarian Anda.'"></span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Pagination Controls Client-Side untuk daftar Belum Tercatat --}}
            <div x-show="totalUnrecordedPages > 1" class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                <button type="button" @click="unrecordedPage = Math.max(1, unrecordedPage - 1)" :disabled="unrecordedPage === 1"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-700 disabled:opacity-40 cursor-pointer">
                    &larr; Sebelumnya
                </button>
                <span class="font-medium text-slate-500" x-text="'Halaman ' + unrecordedPage + ' dari ' + totalUnrecordedPages"></span>
                <button type="button" @click="unrecordedPage = Math.min(totalUnrecordedPages, unrecordedPage + 1)" :disabled="unrecordedPage >= totalUnrecordedPages"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-700 disabled:opacity-40 cursor-pointer">
                    Berikutnya &rarr;
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Pop-up Input Presensi Manual --}}
    <div x-show="manualOpen" x-cloak class="modal-backdrop">
        <div @click.outside="manualOpen = false" class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Input Presensi Manual</h3>
                    <p x-show="manualStudentLabel" class="text-xs text-slate-500" x-text="manualStudentLabel"></p>
                </div>
                <button type="button" @click="manualOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" action="{{ route('admin.attendances.manual') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Siswa / Penempatan *</label>
                    <x-searchable-select
                        name="placement_id"
                        :options="$placementOptions"
                        placeholder="Ketik nama siswa, NIS, kelas, atau perusahaan..."
                        :required="true"
                        sync-event="set-manual-placement"
                        empty-text="Siswa tidak ditemukan."
                    />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal *</label>
                        <input type="date" name="attendance_date" value="{{ $date->toDateString() }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                        <select name="status" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach($statuses as $st)
                                <option value="{{ $st->value }}">{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Masuk</label>
                        <input type="time" name="check_in_time" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Pulang</label>
                        <input type="time" name="check_out_time" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan / Catatan *</label>
                    <textarea name="correction_reason" rows="2" required placeholder="Misal: kendala perangkat/jaringan terkonfirmasi pembimbing" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" @click="manualOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-sm font-semibold cursor-pointer">Simpan Presensi Manual</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Pop-up Koreksi Presensi --}}
    <div x-show="correctOpen" x-cloak class="modal-backdrop">
        <div @click.outside="correctOpen = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Koreksi Presensi</h3>
                    <p class="text-xs text-slate-500" x-text="correctStudentName"></p>
                </div>
                <button type="button" @click="correctOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" :action="correctAction" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                    <select name="status" x-model="correctForm.status" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}">{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Masuk</label>
                        <input type="time" name="check_in_time" x-model="correctForm.check_in_time" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Pulang</label>
                        <input type="time" name="check_out_time" x-model="correctForm.check_out_time" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Koreksi *</label>
                    <textarea name="correction_reason" rows="2" x-model="correctForm.correction_reason" required placeholder="Jelaskan alasan koreksi..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" @click="correctOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-sm font-semibold cursor-pointer">Simpan Koreksi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
