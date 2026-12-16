@extends('layouts.app')

@section('title', 'Data Jurusan')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3"
     x-data="{
         editOpen: false,
         editAction: '',
         editForm: { code: '', name: '', description: '', is_active: true },
         openEdit(m) {
             this.editAction = m.update_url;
             this.editForm = {
                 code: m.code || '',
                 name: m.name || '',
                 description: m.description || '',
                 is_active: !!m.is_active
             };
             this.editOpen = true;
         }
     }"
     @keydown.escape.window="editOpen = false">

    <div class="surface-card rounded-2xl p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Tambah Jurusan</h2>
        <form method="POST" action="{{ route('admin.majors.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Jurusan</label>
                <input type="text" name="code" required placeholder="RPL, TKJ, AKL" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Jurusan</label>
                <input type="text" name="name" required placeholder="Rekayasa Perangkat Lunak" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full rounded-xl btn-brand px-4 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Jurusan</button>
        </form>
    </div>

    <div class="lg:col-span-2 surface-card rounded-2xl p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Daftar Jurusan</h2>
        <div class="space-y-2.5 sm:hidden">
            @forelse($majors as $major)
                @php
                    $majorPayload = [
                        'update_url' => route('admin.majors.update', $major),
                        'code' => $major->code, 'name' => $major->name,
                        'description' => $major->description, 'is_active' => $major->is_active,
                    ];
                @endphp
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-sm font-bold text-slate-900">{{ $major->code }} &mdash; {{ $major->name }}</div>
                            @if($major->description)<div class="text-xs text-slate-500 mt-0.5">{{ $major->description }}</div>@endif
                        </div>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200/70 pt-2 text-xs">
                        <span class="text-slate-600">{{ $major->school_classes_count }} kelas &middot; {{ $major->student_profiles_count }} siswa</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click='openEdit(@json($majorPayload))' class="btn-secondary px-3 py-1 text-xs">Edit</button>
                            <form method="POST" action="{{ route('admin.majors.destroy', $major) }}" class="inline" onsubmit="return confirm('Hapus jurusan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger-soft px-3 py-1 text-xs">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">Belum ada data jurusan.</p>
            @endforelse
        </div>
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">Kode</th>
                        <th class="py-2 px-3">Nama Jurusan</th>
                        <th class="py-2 px-3">Kelas / Siswa</th>
                        <th class="py-2 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($majors as $major)
                        @php
                            $majorPayload = [
                                'update_url' => route('admin.majors.update', $major),
                                'code' => $major->code, 'name' => $major->name,
                                'description' => $major->description, 'is_active' => $major->is_active,
                            ];
                        @endphp
                        <tr>
                            <td class="py-3 pr-3 font-bold text-slate-900">{{ $major->code }}</td>
                            <td class="py-3 px-3">
                                <div class="font-medium text-slate-900">
                                    {{ $major->name }}
                                    @if(! $major->is_active)<span class="ml-1 rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Nonaktif</span>@endif
                                </div>
                                @if($major->description)<div class="text-xs text-slate-500">{{ $major->description }}</div>@endif
                            </td>
                            <td class="py-3 px-3 text-xs text-slate-700">{{ $major->school_classes_count }} kelas &middot; {{ $major->student_profiles_count }} siswa</td>
                            <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                                <button type="button" @click='openEdit(@json($majorPayload))' class="btn-secondary px-2.5 py-1 text-xs">Edit</button>
                                <form method="POST" action="{{ route('admin.majors.destroy', $major) }}" class="inline" onsubmit="return confirm('Hapus jurusan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger-soft px-2.5 py-1 text-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada data jurusan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Pop-up Edit Jurusan --}}
    <div x-show="editOpen" x-cloak class="modal-backdrop">
        <div @click.outside="editOpen = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900">Edit Jurusan</h3>
                <button type="button" @click="editOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" :action="editAction" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Jurusan *</label>
                    <input type="text" name="code" x-model="editForm.code" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Jurusan *</label>
                    <input type="text" name="name" x-model="editForm.name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" x-model="editForm.description" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="rounded border-slate-300">
                    Jurusan aktif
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
