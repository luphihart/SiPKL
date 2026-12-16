@extends('layouts.app')

@section('title', 'Jadwal Kerja & Shift')

@section('content')
<div x-data="{
        addShiftOpen: false,
        editShiftOpen: false,
        editShift: {
            url: '',
            name: '',
            start_time: '07:00',
            end_time: '15:00',
            late_tolerance_minutes: 15,
            check_in_open_before_minutes: 60,
            check_in_close_after_minutes: 180,
            check_out_close_after_minutes: 180,
            is_active: true
        },
        openEditShift(sh) {
            this.editShift = { ...sh };
            this.editShiftOpen = true;
        }
    }"
    @keydown.escape.window="addShiftOpen = false; editShiftOpen = false"
    class="space-y-5">

    {{-- 1. Pemilih Lingkup & Pengaturan Mode Jadwal --}}
    <div class="surface-card rounded-2xl p-5 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2.5">
                <label class="text-xs font-bold uppercase tracking-wider text-slate-500">Lingkup Jadwal</label>
                <select name="company_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-800">
                    <option value="">Default Global (Semua Perusahaan)</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}" @selected($selectedCompanyId === $c->id)>
                            {{ $c->name }}{{ $c->isShiftMode() ? ' (Mode Shift)' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>

            @if($selectedCompany)
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $selectedCompany->isShiftMode() ? 'bg-brand-soft text-brand' : 'bg-slate-100 text-slate-700' }}">
                    {{ $selectedCompany->isShiftMode() ? 'Sistem Shift & Libur Bergilir' : 'Jam Tetap (Reguler)' }}
                </span>
            @endif
        </div>

        @if($selectedCompany)
            <form method="POST" action="{{ route('admin.work-schedules.mode', $selectedCompany) }}"
                  x-data="{ mode: '{{ $selectedCompany->work_schedule_mode }}' }"
                  class="border-t border-slate-100 pt-4 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label class="flex items-start gap-3 rounded-2xl border p-3.5 cursor-pointer transition"
                           :class="mode === 'regular' ? 'border-brand bg-brand/5 ring-1 ring-brand/20' : 'border-slate-200 hover:bg-slate-50'">
                        <input type="radio" name="work_schedule_mode" value="regular" x-model="mode" class="mt-0.5">
                        <div class="text-xs">
                            <div class="font-bold text-slate-900">Jam Tetap (Reguler)</div>
                            <div class="text-slate-500 mt-0.5">Jadwal seragam Senin–Minggu untuk semua siswa.</div>
                        </div>
                    </label>
                    <label class="flex items-start gap-3 rounded-2xl border p-3.5 cursor-pointer transition"
                           :class="mode === 'shift' ? 'border-brand bg-brand/5 ring-1 ring-brand/20' : 'border-slate-200 hover:bg-slate-50'">
                        <input type="radio" name="work_schedule_mode" value="shift" x-model="mode" class="mt-0.5">
                        <div class="text-xs">
                            <div class="font-bold text-slate-900">Sistem Shift &amp; Libur Bergilir</div>
                            <div class="text-slate-500 mt-0.5">Siswa pilih shift saat absen &amp; bisa menandai Libur Shift (Off).</div>
                        </div>
                    </label>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                            <input type="checkbox" name="ignore_national_holidays" value="1" @checked($selectedCompany->ignore_national_holidays) class="rounded border-slate-300">
                            <span>Tetap masuk saat Hari Libur Nasional</span>
                        </label>

                        <div x-show="mode === 'shift'" x-cloak class="inline-flex items-center gap-2 text-xs">
                            <span class="font-semibold text-slate-700">Jatah Libur Shift:</span>
                            <input type="number" name="max_weekly_off_days" value="{{ old('max_weekly_off_days', $selectedCompany->max_weekly_off_days) }}" min="0" max="7" required
                                   class="w-16 rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-center text-xs font-bold">
                            <span class="text-slate-500">hari / minggu</span>
                        </div>
                        <input type="hidden" name="max_weekly_off_days" value="{{ $selectedCompany->max_weekly_off_days }}" x-bind:disabled="mode === 'shift'">
                    </div>

                    <button type="submit" class="rounded-xl btn-brand px-4 py-2 text-xs font-bold text-white cursor-pointer">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        @endif
    </div>

    {{-- 2A. DAFTAR SHIFT PERUSAHAAN (Mode Shift) --}}
    @if($selectedCompany && $selectedCompany->isShiftMode())
        <div class="surface-card rounded-2xl p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Daftar Shift — {{ $selectedCompany->name }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Shift dengan jam pulang lebih awal dari jam masuk (mis. 22:00–06:00) otomatis dihitung lintas hari.</p>
                </div>
                <button type="button" @click="addShiftOpen = true"
                        class="inline-flex items-center gap-1.5 rounded-xl btn-brand px-3.5 py-2 text-xs font-bold text-white cursor-pointer">
                    + Tambah Shift
                </button>
            </div>

            {{-- Mobile Card List (< sm) --}}
            <div class="space-y-3 sm:hidden">
                @forelse($selectedCompany->shifts as $shift)
                    @php
                        $sampleWin = $shift->computeWindowsForDate(now());
                        $shiftJson = [
                            'url' => route('admin.work-schedules.shifts.update', $shift),
                            'name' => $shift->name,
                            'start_time' => substr($shift->start_time, 0, 5),
                            'end_time' => substr($shift->end_time, 0, 5),
                            'late_tolerance_minutes' => $shift->late_tolerance_minutes,
                            'check_in_open_before_minutes' => $shift->check_in_open_before_minutes,
                            'check_in_close_after_minutes' => $shift->check_in_close_after_minutes,
                            'check_out_close_after_minutes' => $shift->check_out_close_after_minutes,
                            'is_active' => (bool) $shift->is_active,
                        ];
                    @endphp
                    <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2.5 {{ $shift->is_active ? '' : 'opacity-60' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="text-sm font-bold text-slate-900">{{ $shift->name }}</div>
                                <div class="mt-0.5 font-mono text-xs font-semibold text-slate-700 tabular-nums">{{ substr($shift->start_time, 0, 5) }} &ndash; {{ substr($shift->end_time, 0, 5) }} WIB</div>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $shift->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $shift->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 tabular-nums">
                            @if($shift->is_overnight)
                                <span class="rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">Lintas Hari (+1)</span>
                            @endif
                            <span>Telat: <strong>{{ $shift->late_tolerance_minutes }} mnt</strong></span>
                            <span>&middot;</span>
                            <span>Masuk: <strong class="font-mono text-slate-800">{{ $sampleWin['check_in_open']->format('H:i') }}&ndash;{{ $sampleWin['check_in_close']->format('H:i') }}</strong></span>
                            <span>&middot;</span>
                            <span>Pulang: <strong class="font-mono text-slate-800">{{ $sampleWin['end_time']->format('H:i') }}&ndash;{{ $sampleWin['check_out_close']->format('H:i') }}</strong></span>
                        </div>
                        <div class="flex items-center justify-end gap-2 border-t border-slate-200/70 pt-2.5">
                            <button type="button" @click="openEditShift(@js($shiftJson))" class="btn-secondary">Edit</button>
                            <form method="POST" action="{{ route('admin.work-schedules.shifts.destroy', $shift) }}" class="inline"
                                  onsubmit="return confirm('Hapus shift {{ $shift->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger-soft">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">
                        Belum ada shift. Klik <strong>+ Tambah Shift</strong> untuk menambahkan jadwal shift perusahaan.
                    </p>
                @endforelse
            </div>

            {{-- Desktop Table (>= sm) --}}
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-2.5 pr-3">Nama Shift</th>
                            <th class="py-2.5 px-3">Jam Kerja</th>
                            <th class="py-2.5 px-3">Toleransi Telat</th>
                            <th class="py-2.5 px-3">Waktu Absen (Otomatis)</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($selectedCompany->shifts as $shift)
                            @php
                                $sampleWin = $shift->computeWindowsForDate(now());
                                $shiftJson = [
                                    'url' => route('admin.work-schedules.shifts.update', $shift),
                                    'name' => $shift->name,
                                    'start_time' => substr($shift->start_time, 0, 5),
                                    'end_time' => substr($shift->end_time, 0, 5),
                                    'late_tolerance_minutes' => $shift->late_tolerance_minutes,
                                    'check_in_open_before_minutes' => $shift->check_in_open_before_minutes,
                                    'check_in_close_after_minutes' => $shift->check_in_close_after_minutes,
                                    'check_out_close_after_minutes' => $shift->check_out_close_after_minutes,
                                    'is_active' => (bool) $shift->is_active,
                                ];
                            @endphp
                            <tr class="{{ $shift->is_active ? '' : 'opacity-55' }}">
                                <td class="py-3.5 pr-3">
                                    <div class="font-bold text-slate-900">{{ $shift->name }}</div>
                                    @if($shift->is_overnight)
                                        <span class="mt-0.5 inline-block rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">Lintas Hari (+1)</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 font-mono text-xs font-bold text-slate-800 whitespace-nowrap tabular-nums">
                                    {{ substr($shift->start_time, 0, 5) }} &ndash; {{ substr($shift->end_time, 0, 5) }} WIB
                                </td>
                                <td class="py-3.5 px-3 text-xs font-semibold text-slate-700 whitespace-nowrap">
                                    {{ $shift->late_tolerance_minutes }} menit
                                </td>
                                <td class="py-3.5 px-3 text-xs text-slate-600">
                                    <div class="flex flex-wrap gap-x-3 gap-y-0.5 tabular-nums">
                                        <span>Masuk: <strong class="font-mono text-slate-800">{{ $sampleWin['check_in_open']->format('H:i') }}&ndash;{{ $sampleWin['check_in_close']->format('H:i') }}</strong></span>
                                        <span>Pulang: <strong class="font-mono text-slate-800">{{ $sampleWin['end_time']->format('H:i') }}&ndash;{{ $sampleWin['check_out_close']->format('H:i') }}</strong></span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $shift->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $shift->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" @click="openEditShift(@js($shiftJson))" class="btn-secondary">Edit</button>
                                    <form method="POST" action="{{ route('admin.work-schedules.shifts.destroy', $shift) }}" class="inline"
                                          onsubmit="return confirm('Hapus shift {{ $shift->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger-soft">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-sm text-slate-500">
                                    Belum ada shift. Klik <strong>+ Tambah Shift</strong> untuk menambahkan jadwal shift perusahaan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Tambah Shift --}}
        <div x-show="addShiftOpen" x-cloak class="modal-backdrop">
            <div @click.away="addShiftOpen = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Tambah Shift Baru</h3>
                    <button type="button" @click="addShiftOpen = false" class="text-slate-500 hover:text-slate-600 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
                </div>
                <form method="POST" action="{{ route('admin.work-schedules.shifts.store', $selectedCompany) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Shift *</label>
                        <input type="text" name="name" required placeholder="mis. Shift Pagi / Shift Malam" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Masuk *</label>
                            <input type="time" name="start_time" value="07:00" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Pulang *</label>
                            <input type="time" name="end_time" value="15:00" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Toleransi Terlambat (menit)</label>
                            <input type="number" name="late_tolerance_minutes" value="15" min="0" max="240" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Buka Absen Sebelum Masuk (menit)</label>
                            <input type="number" name="check_in_open_before_minutes" value="60" min="0" max="360" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Akhir Absen Masuk (menit)</label>
                            <input type="number" name="check_in_close_after_minutes" value="180" min="0" max="480" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Akhir Absen Pulang (menit)</label>
                            <input type="number" name="check_out_close_after_minutes" value="180" min="0" max="480" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addShiftOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
                        <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-xs font-bold text-white cursor-pointer">Simpan Shift</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Shift --}}
        <div x-show="editShiftOpen" x-cloak class="modal-backdrop">
            <div @click.away="editShiftOpen = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Edit Shift</h3>
                    <button type="button" @click="editShiftOpen = false" class="text-slate-500 hover:text-slate-600 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
                </div>
                <form method="POST" :action="editShift.url" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Shift *</label>
                        <input type="text" name="name" x-model="editShift.name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Masuk *</label>
                            <input type="time" name="start_time" x-model="editShift.start_time" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Pulang *</label>
                            <input type="time" name="end_time" x-model="editShift.end_time" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Toleransi Terlambat (menit)</label>
                            <input type="number" name="late_tolerance_minutes" x-model="editShift.late_tolerance_minutes" min="0" max="240" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Buka Absen Sebelum Masuk (menit)</label>
                            <input type="number" name="check_in_open_before_minutes" x-model="editShift.check_in_open_before_minutes" min="0" max="360" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Akhir Absen Masuk (menit)</label>
                            <input type="number" name="check_in_close_after_minutes" x-model="editShift.check_in_close_after_minutes" min="0" max="480" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Akhir Absen Pulang (menit)</label>
                            <input type="number" name="check_out_close_after_minutes" x-model="editShift.check_out_close_after_minutes" min="0" max="480" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="editShift.is_active" class="rounded border-slate-300">
                        <span>Shift Aktif</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editShiftOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 cursor-pointer">Batal</button>
                        <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-xs font-bold text-white cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        {{-- 2B. JADWAL REGULER (Senin–Minggu) --}}
        <div class="surface-card rounded-2xl p-5">
            <form method="POST" action="{{ route('admin.work-schedules.save') }}">
                @csrf
                <input type="hidden" name="company_id" value="{{ $selectedCompanyId }}">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="py-2.5 pr-3">Hari</th>
                                <th class="py-2.5 px-2">Hari Kerja</th>
                                <th class="py-2.5 px-2">Jam Masuk</th>
                                <th class="py-2.5 px-2">Jam Pulang</th>
                                <th class="py-2.5 px-2">Toleransi Telat (mnt)</th>
                                <th class="py-2.5 px-2">Buka Absen (mnt sblm)</th>
                                <th class="py-2.5 px-2">Batas Masuk (mnt stlh)</th>
                                <th class="py-2.5 pl-2">Batas Pulang (mnt stlh)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($days as $schedule)
                                @php $d = $schedule->day_of_week; @endphp
                                <tr>
                                    <td class="py-3 pr-3 font-semibold text-slate-900">{{ \App\Models\WorkSchedule::dayName($d) }}</td>
                                    <td class="py-3 px-2">
                                        <input type="checkbox" name="days[{{ $d }}][is_workday]" value="1" @checked($schedule->is_workday) class="rounded border-slate-300">
                                    </td>
                                    <td class="py-3 px-2">
                                        <input type="time" name="days[{{ $d }}][start_time]" value="{{ $schedule->start_time ? substr($schedule->start_time, 0, 5) : '08:00' }}" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    </td>
                                    <td class="py-3 px-2">
                                        <input type="time" name="days[{{ $d }}][end_time]" value="{{ $schedule->end_time ? substr($schedule->end_time, 0, 5) : '16:00' }}" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    </td>
                                    <td class="py-3 px-2">
                                        <input type="number" name="days[{{ $d }}][late_tolerance_minutes]" value="{{ $schedule->late_tolerance_minutes }}" min="0" max="240" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    </td>
                                    <td class="py-3 px-2">
                                        <input type="number" name="days[{{ $d }}][check_in_open_before_minutes]" value="{{ $schedule->check_in_open_before_minutes }}" min="0" max="360" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    </td>
                                    <td class="py-3 px-2">
                                        <input type="number" name="days[{{ $d }}][check_in_close_after_minutes]" value="{{ $schedule->check_in_close_after_minutes }}" min="0" max="480" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    </td>
                                    <td class="py-3 pl-2">
                                        <input type="number" name="days[{{ $d }}][check_out_close_after_minutes]" value="{{ $schedule->check_out_close_after_minutes }}" min="0" max="480" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-5">
                    <button type="submit" class="rounded-xl btn-brand px-5 py-2.5 text-sm font-semibold text-white cursor-pointer">
                        Simpan Jadwal Kerja
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
