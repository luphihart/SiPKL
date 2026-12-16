@extends('layouts.app')

@section('title', 'Presensi Siswa')

@section('content')
@php
    $unrecordedPayload = $unrecorded->map(fn ($pl) => [
        'placement_id' => $pl->id,
        'student_name' => $pl->student->name,
        'nis' => $pl->student->studentProfile?->nis ?? '-',
        'class_name' => $pl->student->studentProfile?->schoolClass?->name ?? '-',
        'company_name' => $pl->company->name,
        'is_shift' => $pl->company->isShiftMode(),
    ])->values();
@endphp

<div class="space-y-5"
     x-data="{
         tab: 'recorded',
         unrecordedItems: @js($unrecordedPayload),
         unrecordedSearch: '',
         unrecordedPage: 1,
         unrecordedPerPage: 15,
         get filteredUnrecorded() {
             const q = this.unrecordedSearch.trim().toLowerCase();
             if (!q) return this.unrecordedItems;
             return this.unrecordedItems.filter(u =>
                 (u.student_name + ' ' + u.nis + ' ' + u.class_name + ' ' + u.company_name).toLowerCase().includes(q)
             );
         },
         get totalUnrecordedPages() {
             return Math.max(1, Math.ceil(this.filteredUnrecorded.length / this.unrecordedPerPage));
         },
         get pagedUnrecorded() {
             const start = (this.unrecordedPage - 1) * this.unrecordedPerPage;
             return this.filteredUnrecorded.slice(start, start + this.unrecordedPerPage);
         }
     }">

    {{-- Ringkasan Harian + Filter --}}
    <div class="surface-card rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="grid grid-cols-3 gap-3 text-center">
            <div class="rounded-xl bg-emerald-50/90 border border-emerald-100 py-2.5 px-2">
                <div class="text-lg sm:text-xl font-bold text-emerald-700 tabular-nums">{{ $summary['present_or_late'] }}</div>
                <div class="text-[11px] font-semibold text-emerald-700">Hadir / Telat</div>
            </div>
            <div class="rounded-xl bg-sky-50/90 border border-sky-100 py-2.5 px-2">
                <div class="text-lg sm:text-xl font-bold text-sky-700 tabular-nums">{{ $summary['leave_or_off'] }}</div>
                <div class="text-[11px] font-semibold text-sky-700">Izin / Sakit / Off</div>
            </div>
            <button type="button" @click="tab = 'unrecorded'" class="rounded-xl bg-amber-50/90 border border-amber-200 py-2.5 px-2 hover:bg-amber-100/70 transition cursor-pointer">
                <div class="text-lg sm:text-xl font-bold text-amber-800 tabular-nums">{{ $summary['unrecorded'] }}</div>
                <div class="text-[11px] font-semibold text-amber-800">Belum Tercatat</div>
            </button>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="date" name="date" value="{{ $date->toDateString() }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            @if($companies->count() > 1)
                <select name="company_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Perusahaan</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}" @selected(request('company_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            @endif
            <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama siswa atau NIS..." class="w-full sm:w-52 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">Tampilkan</button>
            @if(request()->hasAny(['company_id', 'status', 'q']) || request('date'))
                <a href="{{ route('supervisor.attendances.index') }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Hari Ini</a>
            @endif
        </form>
    </div>

    {{-- Daftar Presensi (Tab Sudah Tercatat & Belum Tercatat) --}}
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
                    <span class="ml-1 rounded-full px-1.5 py-0.5 text-xs {{ $unrecorded->isNotEmpty() ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600' }}">
                        {{ $unrecorded->count() }}
                    </span>
                </button>
            </div>
            <div class="text-xs font-semibold text-slate-500">
                {{ $date->translatedFormat('l, d F Y') }}
            </div>
        </div>

        {{-- TAB 1: Sudah Tercatat --}}
        <div x-show="tab === 'recorded'" class="space-y-3">
            {{-- Mobile Card List (< sm) --}}
            <div class="space-y-2.5 sm:hidden">
                @forelse($attendances as $att)
                    <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900">{{ $att->student->name }}</div>
                                <div class="text-xs text-slate-500">{{ $att->placement?->company?->name ?? '-' }} &middot; {{ $att->student->studentProfile?->schoolClass?->name ?? '-' }}</div>
                            </div>
                            <div class="flex flex-col items-end gap-1 shrink-0">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $att->status->badgeClass() }}">{{ $att->status->label() }}</span>
                                @if($att->shift_name_snapshot)
                                    <span class="rounded-full bg-violet-50 border border-violet-200 px-2 py-0.5 text-[11px] font-semibold text-violet-700">{{ $att->shift_name_snapshot }}</span>
                                @endif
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
                                <span class="font-mono font-semibold text-slate-900 tabular-nums">{{ $att->check_out_at?->format('H:i') ?? '--:--' }}</span>
                            </div>
                        </div>
                        @if($att->correction_reason)
                            <div class="text-xs text-amber-700">{{ $att->correction_reason }}</div>
                        @endif
                        @if($att->check_in_photo_path || $att->check_out_photo_path || auth()->user()->isAdmin())
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5 text-xs">
                                <div class="flex flex-wrap gap-2">
                                    @if($att->check_in_photo_path)
                                        <a href="{{ route('files.attendance', [$att, 'check_in']) }}" target="_blank" class="rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand">Foto Masuk</a>
                                    @endif
                                    @if($att->check_out_photo_path)
                                        <a href="{{ route('files.attendance', [$att, 'check_out']) }}" target="_blank" class="rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand">Foto Pulang</a>
                                    @endif
                                </div>
                                @if(auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('admin.attendances.destroy', $att) }}" class="inline"
                                          onsubmit="return confirm('Hapus catatan presensi {{ addslashes($att->student->name) }} tanggal {{ $att->attendance_date->format('d/m/Y') }}? Foto selfie terkait juga akan dihapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">Belum ada presensi siswa bimbingan pada tanggal ini.</p>
                @endforelse
            </div>

            {{-- Desktop Table (>= sm) --}}
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-2.5 pr-3">Siswa &amp; Perusahaan</th>
                            <th class="py-2.5 px-3">Masuk / Pulang</th>
                            <th class="py-2.5 px-3">Status &amp; Shift</th>
                            <th class="py-2.5 px-3">Keterangan</th>
                            <th class="py-2.5 pl-3 text-right">{{ auth()->user()->isAdmin() ? 'Foto / Aksi' : 'Foto Selfie' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attendances as $att)
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-slate-900">{{ $att->student->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $att->placement?->company?->name ?? '-' }} &middot; {{ $att->student->studentProfile?->schoolClass?->name ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-3 text-xs font-mono font-semibold text-slate-700 whitespace-nowrap tabular-nums">
                                    {{ $att->check_in_at?->format('H:i') ?? '--:--' }}
                                    @if($att->late_minutes > 0)<span class="font-sans text-amber-600">(+{{ $att->late_minutes }}m)</span>@endif
                                    <span class="text-slate-300">/</span>
                                    {{ $att->check_out_at?->format('H:i') ?? '--:--' }}
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $att->status->badgeClass() }}">{{ $att->status->label() }}</span>
                                    @if($att->shift_name_snapshot)
                                        <span class="ml-1 rounded-full bg-violet-50 border border-violet-200 px-2 py-0.5 text-[11px] font-semibold text-violet-700">{{ $att->shift_name_snapshot }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-xs text-slate-500">
                                    @if($att->check_in_distance_m !== null)
                                        <div>Jarak {{ $att->check_in_distance_m }}m</div>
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
                                        <a href="{{ route('files.attendance', [$att, 'check_in']) }}" target="_blank" class="rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand hover:opacity-85">Masuk</a>
                                    @endif
                                    @if($att->check_out_photo_path)
                                        <a href="{{ route('files.attendance', [$att, 'check_out']) }}" target="_blank" class="rounded-lg bg-brand-soft px-2.5 py-1 font-semibold text-brand hover:opacity-85">Pulang</a>
                                    @endif
                                    @if(! $att->check_in_photo_path && ! $att->check_out_photo_path && ! auth()->user()->isAdmin())
                                        <span class="text-slate-500">-</span>
                                    @endif
                                    @if(auth()->user()->isAdmin())
                                        <form method="POST" action="{{ route('admin.attendances.destroy', $att) }}" class="inline"
                                              onsubmit="return confirm('Hapus catatan presensi {{ addslashes($att->student->name) }} tanggal {{ $att->attendance_date->format('d/m/Y') }}? Foto selfie terkait juga akan dihapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada presensi siswa bimbingan pada tanggal ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $attendances->links() }}</div>
        </div>

        {{-- TAB 2: Belum Tercatat --}}
        <div x-show="tab === 'unrecorded'" x-cloak class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <input type="text" x-model="unrecordedSearch" @input="unrecordedPage = 1"
                       placeholder="Cari siswa, NIS, kelas, atau perusahaan..."
                       class="w-full sm:w-72 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs">
                <div class="text-xs text-slate-500" x-text="'Menampilkan ' + pagedUnrecorded.length + ' dari ' + filteredUnrecorded.length + ' siswa'"></div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-2.5 pr-3">Siswa</th>
                            <th class="py-2.5 px-3 hidden sm:table-cell">Kelas</th>
                            <th class="py-2.5 pl-3">Perusahaan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="u in pagedUnrecorded" :key="u.placement_id">
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-slate-900" x-text="u.student_name"></div>
                                    <div class="text-xs text-slate-500" x-text="'NIS ' + u.nis + ' · ' + u.class_name"></div>
                                </td>
                                <td class="py-3 px-3 text-xs text-slate-600 hidden sm:table-cell" x-text="u.class_name"></td>
                                <td class="py-3 pl-3 text-xs text-slate-700">
                                    <span x-text="u.company_name"></span>
                                    <span x-show="u.is_shift" class="ml-1 rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700">Shift</span>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredUnrecorded.length === 0">
                            <td colspan="3" class="py-8 text-center text-sm text-slate-500">
                                Semua siswa bimbingan sudah tercatat presensinya pada tanggal ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div x-show="totalUnrecordedPages > 1" class="flex items-center justify-between pt-2 text-xs">
                <button type="button" @click="if (unrecordedPage > 1) unrecordedPage--" :disabled="unrecordedPage <= 1"
                        class="rounded-lg border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 disabled:opacity-40 cursor-pointer">
                    Sebelumnya
                </button>
                <span class="text-slate-500" x-text="'Halaman ' + unrecordedPage + ' / ' + totalUnrecordedPages"></span>
                <button type="button" @click="if (unrecordedPage < totalUnrecordedPages) unrecordedPage++" :disabled="unrecordedPage >= totalUnrecordedPages"
                        class="rounded-lg border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 disabled:opacity-40 cursor-pointer">
                    Berikutnya
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
