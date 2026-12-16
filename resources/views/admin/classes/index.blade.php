@extends('layouts.app')

@section('title', 'Data Kelas')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3"
     x-data="{
         editOpen: false,
         editAction: '',
         editForm: { major_id: '', name: '', grade_level: 'XI', academic_year: '', is_active: true },
         openEdit(c) {
             this.editAction = c.update_url;
             this.editForm = {
                 major_id: String(c.major_id || ''),
                 name: c.name || '',
                 grade_level: c.grade_level || 'XI',
                 academic_year: c.academic_year || '',
                 is_active: !!c.is_active
             };
             this.editOpen = true;
         }
     }"
     @keydown.escape.window="editOpen = false">

    <div class="surface-card rounded-2xl p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Tambah Kelas</h2>
        <form method="POST" action="{{ route('admin.classes.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jurusan</label>
                <select name="major_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach($majors as $m)
                        <option value="{{ $m->id }}">{{ $m->code }} - {{ $m->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kelas</label>
                <input type="text" name="name" required placeholder="XI RPL 1" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tingkat</label>
                    <select name="grade_level" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="X">X</option>
                        <option value="XI" selected>XI</option>
                        <option value="XII">XII</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Ajaran</label>
                    <input type="text" name="academic_year" value="2026/2027" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <button type="submit" class="w-full rounded-xl btn-brand px-4 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Kelas</button>
        </form>
    </div>

    <div class="lg:col-span-2 surface-card rounded-2xl p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Daftar Kelas</h2>
        <div class="space-y-2.5 sm:hidden">
            @forelse($classes as $c)
                @php
                    $classPayload = [
                        'update_url' => route('admin.classes.update', $c),
                        'major_id' => $c->major_id, 'name' => $c->name, 'grade_level' => $c->grade_level,
                        'academic_year' => $c->academic_year, 'is_active' => $c->is_active,
                    ];
                @endphp
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-sm font-bold text-slate-900">{{ $c->name }}</div>
                            <div class="text-xs text-slate-500">{{ $c->major?->code }} &mdash; {{ $c->major?->name }}</div>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $c->student_profiles_count }} siswa</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200/70 pt-2 text-xs">
                        <span class="text-slate-500">TA {{ $c->academic_year }}</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click='openEdit(@json($classPayload))' class="btn-secondary px-3 py-1 text-xs">Edit</button>
                            <form method="POST" action="{{ route('admin.classes.destroy', $c) }}" class="inline" onsubmit="return confirm('Hapus kelas ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger-soft px-3 py-1 text-xs">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">Belum ada data kelas.</p>
            @endforelse
        </div>
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">Kelas</th>
                        <th class="py-2 px-3">Jurusan</th>
                        <th class="py-2 px-3">Tahun Ajaran</th>
                        <th class="py-2 px-3">Siswa</th>
                        <th class="py-2 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($classes as $c)
                        @php
                            $classPayload = [
                                'update_url' => route('admin.classes.update', $c),
                                'major_id' => $c->major_id, 'name' => $c->name, 'grade_level' => $c->grade_level,
                                'academic_year' => $c->academic_year, 'is_active' => $c->is_active,
                            ];
                        @endphp
                        <tr>
                            <td class="py-3 pr-3 font-semibold text-slate-900">
                                {{ $c->name }}
                                @if(! $c->is_active)<span class="ml-1 rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Nonaktif</span>@endif
                            </td>
                            <td class="py-3 px-3 text-slate-700">{{ $c->major?->code }} &mdash; {{ $c->major?->name }}</td>
                            <td class="py-3 px-3 text-slate-700">{{ $c->academic_year }}</td>
                            <td class="py-3 px-3 text-xs text-slate-700">{{ $c->student_profiles_count }} siswa</td>
                            <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                                <button type="button" @click='openEdit(@json($classPayload))' class="btn-secondary px-2.5 py-1 text-xs">Edit</button>
                                <form method="POST" action="{{ route('admin.classes.destroy', $c) }}" class="inline" onsubmit="return confirm('Hapus kelas ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger-soft px-2.5 py-1 text-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada data kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Pop-up Edit Kelas --}}
    <div x-show="editOpen" x-cloak class="modal-backdrop">
        <div @click.outside="editOpen = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900">Edit Kelas</h3>
                <button type="button" @click="editOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" :action="editAction" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jurusan *</label>
                    <select name="major_id" x-model="editForm.major_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach($majors as $m)
                            <option value="{{ $m->id }}">{{ $m->code }} - {{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kelas *</label>
                    <input type="text" name="name" x-model="editForm.name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tingkat</label>
                        <select name="grade_level" x-model="editForm.grade_level" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="X">X</option>
                            <option value="XI">XI</option>
                            <option value="XII">XII</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Ajaran *</label>
                        <input type="text" name="academic_year" x-model="editForm.academic_year" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="rounded border-slate-300">
                    Kelas aktif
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
