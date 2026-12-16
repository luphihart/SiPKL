@extends('layouts.app')

@section('title', 'Periode PKL')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3"
     x-data="{
         editOpen: false,
         editAction: '',
         editForm: { name: '', academic_year: '', start_date: '', end_date: '', is_active: false },
         openEdit(p) {
             this.editAction = p.update_url;
             this.editForm = {
                 name: p.name || '',
                 academic_year: p.academic_year || '',
                 start_date: p.start_date || '',
                 end_date: p.end_date || '',
                 is_active: !!p.is_active
             };
             this.editOpen = true;
         }
     }"
     @keydown.escape.window="editOpen = false">

    <div class="surface-card rounded-2xl p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Tambah Periode PKL</h2>
        <form method="POST" action="{{ route('admin.periods.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Periode</label>
                <input type="text" name="name" required placeholder="PKL Gelombang 2 2026/2027" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Ajaran</label>
                <input type="text" name="academic_year" value="2026/2027" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai</label>
                    <input type="date" name="start_date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Selesai</label>
                    <input type="date" name="end_date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300">
                Jadikan periode aktif sekarang
            </label>
            <button type="submit" class="w-full rounded-xl btn-brand px-4 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Periode</button>
        </form>
    </div>

    <div class="lg:col-span-2 surface-card rounded-2xl p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Daftar Periode PKL</h2>
        <div class="space-y-2.5 sm:hidden">
            @forelse($periods as $p)
                @php
                    $periodPayload = [
                        'update_url' => route('admin.periods.update', $p),
                        'name' => $p->name, 'academic_year' => $p->academic_year,
                        'start_date' => $p->start_date->toDateString(), 'end_date' => $p->end_date->toDateString(),
                        'is_active' => $p->is_active,
                    ];
                @endphp
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-sm font-bold text-slate-900">{{ $p->name }}</div>
                            <div class="text-xs text-slate-500">TA {{ $p->academic_year }} &middot; {{ $p->start_date->format('d/m/Y') }} &ndash; {{ $p->end_date->format('d/m/Y') }}</div>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $p->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                            {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200/70 pt-2 text-xs">
                        <span class="text-slate-600">{{ $p->placements_count }} siswa</span>
                        <div class="flex items-center gap-1.5">
                            @if(! $p->is_active)
                                <form method="POST" action="{{ route('admin.periods.activate', $p) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-xl border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition">Aktifkan</button>
                                </form>
                            @endif
                            <button type="button" @click='openEdit(@json($periodPayload))' class="btn-secondary px-2.5 py-1 text-xs">Edit</button>
                            <form method="POST" action="{{ route('admin.periods.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus periode ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger-soft px-2.5 py-1 text-xs">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">Belum ada periode PKL.</p>
            @endforelse
        </div>
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">Periode</th>
                        <th class="py-2 px-3">Rentang Tanggal</th>
                        <th class="py-2 px-3">Peserta</th>
                        <th class="py-2 px-3">Status</th>
                        <th class="py-2 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($periods as $p)
                        @php
                            $periodPayload = [
                                'update_url' => route('admin.periods.update', $p),
                                'name' => $p->name, 'academic_year' => $p->academic_year,
                                'start_date' => $p->start_date->toDateString(), 'end_date' => $p->end_date->toDateString(),
                                'is_active' => $p->is_active,
                            ];
                        @endphp
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="font-semibold text-slate-900">{{ $p->name }}</div>
                                <div class="text-xs text-slate-500">TA {{ $p->academic_year }}</div>
                            </td>
                            <td class="py-3 px-3 text-xs text-slate-700">{{ $p->start_date->format('d/m/Y') }} &ndash; {{ $p->end_date->format('d/m/Y') }}</td>
                            <td class="py-3 px-3 text-xs text-slate-700">{{ $p->placements_count }} siswa</td>
                            <td class="py-3 px-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $p->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                                @if(! $p->is_active)
                                    <form method="POST" action="{{ route('admin.periods.activate', $p) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-xl border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition">Aktifkan</button>
                                    </form>
                                @endif
                                <button type="button" @click='openEdit(@json($periodPayload))' class="btn-secondary px-2.5 py-1 text-xs">Edit</button>
                                <form method="POST" action="{{ route('admin.periods.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus periode ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger-soft px-2.5 py-1 text-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada periode PKL.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Pop-up Edit Periode PKL --}}
    <div x-show="editOpen" x-cloak class="modal-backdrop">
        <div @click.outside="editOpen = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900">Edit Periode PKL</h3>
                <button type="button" @click="editOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" :action="editAction" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Periode *</label>
                    <input type="text" name="name" x-model="editForm.name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Ajaran *</label>
                    <input type="text" name="academic_year" x-model="editForm.academic_year" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai *</label>
                        <input type="date" name="start_date" x-model="editForm.start_date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Selesai *</label>
                        <input type="date" name="end_date" x-model="editForm.end_date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="rounded border-slate-300">
                    Periode aktif
                </label>
                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" @click="editOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
