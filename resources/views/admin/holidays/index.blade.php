@extends('layouts.app')

@section('title', 'Hari Libur')

@section('content')
<div class="space-y-6"
     x-data="{
         scope: 'national',
         syncing: false,
         editOpen: false,
         editAction: '',
         editForm: { date: '', name: '', scope: 'national', company_id: '' },
         openEdit(h) {
             this.editAction = h.update_url;
             this.editForm = {
                 date: h.date || '',
                 name: h.name || '',
                 scope: h.scope || 'national',
                 company_id: h.company_id ? String(h.company_id) : ''
             };
             this.editOpen = true;
         }
     }"
     @keydown.escape.window="editOpen = false">

    {{-- Baris Sinkronisasi Hari Libur Nasional --}}
    <div class="surface-card rounded-2xl p-4 sm:p-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <h2 class="text-base font-bold text-slate-900">Sinkronisasi Libur Nasional</h2>
        <form method="POST"
              action="{{ route('admin.holidays.sync') }}"
              @submit="syncing = true"
              class="flex flex-wrap items-center gap-3">
            @csrf
            <div class="flex items-center gap-2">
                <label for="sync_year" class="text-xs font-semibold text-slate-700">Tahun</label>
                <select id="sync_year" name="year" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-900">
                    @foreach($yearOptions as $yr)
                        <option value="{{ $yr }}" @selected(($selectedYear ?? $currentYear) === $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer select-none">
                <input type="checkbox" name="include_collective_leave" value="1" class="rounded border-slate-300 text-brand">
                <span>Sertakan Cuti Bersama</span>
            </label>
            <button type="submit"
                    :disabled="syncing"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 cursor-pointer">
                <svg class="h-4 w-4" :class="syncing ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/>
                </svg>
                <span x-text="syncing ? 'Menyinkronkan...' : 'Sinkron Libur Nasional'">Sinkron Libur Nasional</span>
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="surface-card rounded-2xl p-5 h-fit">
            <h2 class="text-base font-bold text-slate-900 mb-4">Tambah Hari Libur</h2>
            <form method="POST" action="{{ route('admin.holidays.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
                    <input type="date" name="date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Hari Libur</label>
                    <input type="text" name="name" required placeholder="Hari Kemerdekaan RI" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cakupan</label>
                    <select name="scope" x-model="scope" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="national">Libur Nasional</option>
                        <option value="school">Libur Sekolah</option>
                        <option value="company">Libur Perusahaan Tertentu</option>
                    </select>
                </div>
                <div x-show="scope === 'company'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Perusahaan</label>
                    <select name="company_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Pilih Perusahaan --</option>
                        @foreach($companies as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="w-full rounded-xl btn-brand px-4 py-2 text-sm font-semibold cursor-pointer">Simpan Hari Libur</button>
            </form>
        </div>

        <div class="lg:col-span-2 surface-card rounded-2xl p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h2 class="text-base font-bold text-slate-900">Daftar Hari Libur ({{ $holidays->total() }})</h2>
                <form method="GET" class="flex items-center gap-2">
                    <select name="year" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">
                        <option value="">Semua Tahun</option>
                        @foreach($yearOptions as $yr)
                            <option value="{{ $yr }}" @selected($selectedYear === $yr)>Tahun {{ $yr }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            {{-- Mobile Card List (< sm) --}}
            <div class="space-y-3 sm:hidden">
                @forelse($holidays as $h)
                    @php
                        $holidayPayload = [
                            'update_url' => route('admin.holidays.update', $h),
                            'date' => $h->date->toDateString(),
                            'name' => $h->name,
                            'scope' => $h->scope,
                            'company_id' => $h->company_id,
                        ];
                    @endphp
                    <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900">{{ $h->name }}</div>
                                <div class="text-xs font-medium text-slate-500 mt-0.5">{{ $h->date->translatedFormat('D, d M Y') }}</div>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $h->scope === 'national' ? 'bg-brand-soft text-brand' : ($h->scope === 'school' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-700') }}">
                                {{ $h->scopeLabel() }}
                            </span>
                        </div>
                        @if($h->company)
                            <div class="text-xs text-slate-600">{{ $h->company->name }}</div>
                        @endif
                        <div class="flex items-center justify-end gap-2 border-t border-slate-200/70 pt-2.5">
                            <button type="button" @click='openEdit(@json($holidayPayload))' class="btn-secondary">Edit</button>
                            <form method="POST" action="{{ route('admin.holidays.destroy', $h) }}" class="inline" onsubmit="return confirm('Hapus hari libur ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger-soft">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">Belum ada hari libur terdaftar{{ $selectedYear ? " untuk tahun {$selectedYear}" : '' }}.</p>
                @endforelse
            </div>

            {{-- Desktop Table (>= sm) --}}
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Tanggal</th>
                            <th class="py-2 px-3">Keterangan</th>
                            <th class="py-2 px-3">Cakupan</th>
                            <th class="py-2 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($holidays as $h)
                            @php
                                $holidayPayload = [
                                    'update_url' => route('admin.holidays.update', $h),
                                    'date' => $h->date->toDateString(),
                                    'name' => $h->name,
                                    'scope' => $h->scope,
                                    'company_id' => $h->company_id,
                                ];
                            @endphp
                            <tr>
                                <td class="py-3 pr-3 font-medium text-slate-900 whitespace-nowrap">{{ $h->date->translatedFormat('D, d M Y') }}</td>
                                <td class="py-3 px-3 text-slate-900">{{ $h->name }}</td>
                                <td class="py-3 px-3 text-xs text-slate-700 whitespace-nowrap">
                                    <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $h->scope === 'national' ? 'bg-brand-soft text-brand' : ($h->scope === 'school' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-700') }}">
                                        {{ $h->scopeLabel() }}
                                    </span>
                                    @if($h->company)<div class="mt-0.5 text-slate-500">{{ $h->company->name }}</div>@endif
                                </td>
                                <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" @click='openEdit(@json($holidayPayload))' class="btn-secondary">Edit</button>
                                    <form method="POST" action="{{ route('admin.holidays.destroy', $h) }}" class="inline" onsubmit="return confirm('Hapus hari libur ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger-soft">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-slate-500">Belum ada hari libur terdaftar{{ $selectedYear ? " untuk tahun {$selectedYear}" : '' }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $holidays->links() }}</div>
        </div>
    </div>

    {{-- Modal Pop-up Edit Hari Libur --}}
    <div x-show="editOpen" x-cloak class="modal-backdrop">
        <div @click.outside="editOpen = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900">Edit Hari Libur</h3>
                <button type="button" @click="editOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" :action="editAction" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal *</label>
                    <input type="date" name="date" x-model="editForm.date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Hari Libur *</label>
                    <input type="text" name="name" x-model="editForm.name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cakupan</label>
                    <select name="scope" x-model="editForm.scope" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="national">Libur Nasional</option>
                        <option value="school">Libur Sekolah</option>
                        <option value="company">Libur Perusahaan Tertentu</option>
                    </select>
                </div>
                <div x-show="editForm.scope === 'company'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Perusahaan *</label>
                    <select name="company_id" x-model="editForm.company_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Pilih Perusahaan --</option>
                        @foreach($companies as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" @click="editOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-sm font-semibold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
