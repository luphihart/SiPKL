@extends('layouts.app')

@section('title', 'Pengguna & Import Siswa')

@section('content')
<div class="space-y-6"
     x-data="{
         role: @js((string) old('role', 'student')),
         editOpen: false,
         editAction: '',
         editForm: {
             name: '', email: '', phone: '', password: '', role: 'student', is_active: true,
             nis: '', nisn: '', major_id: '', school_class_id: '', gender: '',
             nip_or_id: '', position: '', company_id: ''
         },
         openEdit(u) {
             this.editAction = u.update_url;
             this.editForm = {
                 name: u.name || '',
                 email: u.email || '',
                 phone: u.phone || '',
                 password: '',
                 role: u.role || 'student',
                 is_active: !!u.is_active,
                 nis: u.nis || '',
                 nisn: u.nisn || '',
                 major_id: u.major_id ? String(u.major_id) : '',
                 school_class_id: u.school_class_id ? String(u.school_class_id) : '',
                 gender: u.gender || '',
                 nip_or_id: u.nip_or_id || '',
                 position: u.position || '',
                 company_id: u.company_id ? String(u.company_id) : ''
             };
             this.editOpen = true;
         }
     }"
     @keydown.escape.window="editOpen = false">

    <div class="surface-card rounded-2xl p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="flex flex-1 flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau NIS..."
                   class="w-full sm:w-64 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
            <select name="role" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Peran</option>
                @foreach($roles as $r)
                    <option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer">Filter</button>
            @if(request('q') || request('role'))
                <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Reset</a>
            @endif
        </form>
        <a href="{{ route('admin.users.import.form') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
            Import Siswa (XLSX / CSV)
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Form Tambah Pengguna --}}
        <div class="surface-card rounded-2xl p-5">
            <h2 class="text-base font-bold text-slate-900 mb-4">Tambah Pengguna Baru</h2>
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Peran</label>
                    <select name="role" x-model="role" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach($roles as $r)
                            <option value="{{ $r->value }}">{{ $r->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                        <input type="password" name="password" required minlength="6" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon / WA</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                {{-- Khusus Siswa --}}
                <div x-show="role === 'student'" x-cloak class="space-y-3 rounded-xl bg-slate-50 p-3 border border-slate-200">
                    <div class="text-xs font-bold text-slate-700">Data Profil Siswa</div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIS *</label>
                            <input type="text" name="nis" value="{{ old('nis') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NISN</label>
                            <input type="text" name="nisn" value="{{ old('nisn') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jurusan *</label>
                        <select name="major_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">-- Pilih Jurusan --</option>
                            @foreach($majors as $m)
                                <option value="{{ $m->id }}" @selected(old('major_id') == $m->id)>{{ $m->code }} - {{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kelas *</label>
                            <select name="school_class_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">
                                <option value="">-- Pilih Kelas --</option>
                                @foreach($classes as $c)
                                    <option value="{{ $c->id }}" @selected(old('school_class_id') == $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">L / P</label>
                            <select name="gender" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">
                                <option value="">-</option>
                                <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Khusus Pembimbing --}}
                <div x-show="role === 'school_supervisor' || role === 'industry_supervisor'" x-cloak class="space-y-3 rounded-xl bg-slate-50 p-3 border border-slate-200">
                    <div class="text-xs font-bold text-slate-700">Data Profil Pembimbing</div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIP / ID Pegawai</label>
                            <input type="text" name="nip_or_id" value="{{ old('nip_or_id') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan</label>
                            <input type="text" name="position" value="{{ old('position') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">
                        </div>
                    </div>
                    <div x-show="role === 'industry_supervisor'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Perusahaan *</label>
                        <select name="company_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">-- Pilih Perusahaan --</option>
                            @foreach($companies as $comp)
                                <option value="{{ $comp->id }}" @selected(old('company_id') == $comp->id)>{{ $comp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
                    Akun aktif
                </label>

                <button type="submit" class="w-full rounded-xl btn-brand px-4 py-2 text-sm font-semibold cursor-pointer">
                    Simpan Pengguna
                </button>
            </form>
        </div>

        {{-- Daftar Pengguna --}}
        <div class="xl:col-span-2 surface-card rounded-2xl p-5">
            <h2 class="text-base font-bold text-slate-900 mb-4">Daftar Pengguna ({{ $users->total() }})</h2>

            {{-- Mobile Card List (< sm) --}}
            <div class="space-y-2.5 sm:hidden">
                @forelse($users as $u)
                    @php
                        $userPayload = [
                            'update_url' => route('admin.users.update', $u),
                            'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone,
                            'role' => $u->role->value, 'is_active' => $u->is_active,
                            'nis' => $u->studentProfile?->nis, 'nisn' => $u->studentProfile?->nisn,
                            'major_id' => $u->studentProfile?->major_id, 'school_class_id' => $u->studentProfile?->school_class_id,
                            'gender' => $u->studentProfile?->gender, 'nip_or_id' => $u->supervisorProfile?->nip_or_id,
                            'position' => $u->supervisorProfile?->position, 'company_id' => $u->supervisorProfile?->company_id,
                        ];
                    @endphp
                    <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900 truncate">{{ $u->name }}</div>
                                <div class="text-xs text-slate-500 truncate">{{ $u->email }}</div>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            <span class="inline-flex rounded-full border px-2 py-0.5 font-semibold {{ $u->role->badgeClass() }}">{{ $u->role->label() }}</span>
                            @if($u->isStudent() && $u->studentProfile)
                                <span class="text-slate-600">NIS {{ $u->studentProfile->nis }} &middot; {{ $u->studentProfile->schoolClass?->name ?? '-' }}</span>
                            @elseif($u->isIndustrySupervisor() && $u->supervisorProfile?->company)
                                <span class="text-slate-600">{{ $u->supervisorProfile->company->name }}</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-end gap-1.5 border-t border-slate-200/70 pt-2">
                            <button type="button" @click='openEdit(@json($userPayload))' class="btn-secondary px-3 py-1 text-xs">Edit</button>
                            @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus pengguna ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger-soft px-3 py-1 text-xs">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">Tidak ada pengguna ditemukan.</p>
                @endforelse
            </div>

            {{-- Desktop Table (>= sm) --}}
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Nama &amp; Email</th>
                            <th class="py-2 px-3">Peran</th>
                            <th class="py-2 px-3">Detail</th>
                            <th class="py-2 px-3">Status</th>
                            <th class="py-2 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($users as $u)
                            @php
                                $userPayload = [
                                    'update_url' => route('admin.users.update', $u),
                                    'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone,
                                    'role' => $u->role->value, 'is_active' => $u->is_active,
                                    'nis' => $u->studentProfile?->nis, 'nisn' => $u->studentProfile?->nisn,
                                    'major_id' => $u->studentProfile?->major_id, 'school_class_id' => $u->studentProfile?->school_class_id,
                                    'gender' => $u->studentProfile?->gender, 'nip_or_id' => $u->supervisorProfile?->nip_or_id,
                                    'position' => $u->supervisorProfile?->position, 'company_id' => $u->supervisorProfile?->company_id,
                                ];
                            @endphp
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $u->email }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold {{ $u->role->badgeClass() }}">{{ $u->role->label() }}</span>
                                </td>
                                <td class="py-3 px-3 text-xs text-slate-700">
                                    @if($u->isStudent() && $u->studentProfile)
                                        NIS: {{ $u->studentProfile->nis }} &middot; {{ $u->studentProfile->schoolClass?->name ?? '-' }}
                                    @elseif($u->isIndustrySupervisor() && $u->supervisorProfile)
                                        {{ $u->supervisorProfile->company?->name ?? '-' }}
                                    @elseif($u->isSchoolSupervisor() && $u->supervisorProfile)
                                        {{ $u->supervisorProfile->nip_or_id ?? '-' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" @click='openEdit(@json($userPayload))' class="btn-secondary px-2.5 py-1 text-xs">Edit</button>
                                    @if($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus pengguna ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger-soft px-2.5 py-1 text-xs">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-500">Tidak ada pengguna ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $users->links() }}</div>
        </div>
    </div>

    {{-- Modal Pop-up Edit Pengguna --}}
    <div x-show="editOpen" x-cloak class="modal-backdrop">
        <div @click.outside="editOpen = false" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900">Edit Pengguna</h3>
                <button type="button" @click="editOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" :action="editAction" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Peran</label>
                        <select name="role" x-model="editForm.role" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @foreach($roles as $r)
                                <option value="{{ $r->value }}">{{ $r->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" x-model="editForm.name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                        <input type="email" name="email" x-model="editForm.email" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon / WA</label>
                        <input type="text" name="phone" x-model="editForm.phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru (kosongkan jika tidak diubah)</label>
                        <input type="password" name="password" x-model="editForm.password" minlength="6" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div x-show="editForm.role === 'student'" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2 rounded-xl bg-slate-50 p-4 border border-slate-200">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIS *</label>
                        <input type="text" name="nis" x-model="editForm.nis" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NISN</label>
                        <input type="text" name="nisn" x-model="editForm.nisn" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jurusan *</label>
                        <select name="major_id" x-model="editForm.major_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">-- Pilih Jurusan --</option>
                            @foreach($majors as $m)
                                <option value="{{ $m->id }}">{{ $m->code }} - {{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kelas *</label>
                        <select name="school_class_id" x-model="editForm.school_class_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                        <select name="gender" x-model="editForm.gender" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">-</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>

                <div x-show="editForm.role === 'school_supervisor' || editForm.role === 'industry_supervisor'" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2 rounded-xl bg-slate-50 p-4 border border-slate-200">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIP / ID Pegawai</label>
                        <input type="text" name="nip_or_id" x-model="editForm.nip_or_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan</label>
                        <input type="text" name="position" x-model="editForm.position" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                    </div>
                    <div x-show="editForm.role === 'industry_supervisor'" class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Perusahaan *</label>
                        <select name="company_id" x-model="editForm.company_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">-- Pilih Perusahaan --</option>
                            @foreach($companies as $comp)
                                <option value="{{ $comp->id }}">{{ $comp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="rounded border-slate-300">
                    Akun aktif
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
