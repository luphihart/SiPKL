@extends('layouts.app')

@section('title', 'Perusahaan / Mitra Industri')

@section('content')
<div class="space-y-6"
     x-data="{
         editOpen: false,
         importOpen: {{ session('company_import_errors') ? 'true' : 'false' }},
         editAction: '',
         editForm: {
             name: '', industry_type: '', address: '', phone: '', email: '', contact_person: '',
             latitude: '', longitude: '', radius_meters: 150, max_gps_accuracy_meters: 150, is_active: true
         },
         createLat: '{{ old('latitude', '-6.2000000') }}',
         createLng: '{{ old('longitude', '106.8166660') }}',
         splitCoords(raw, target) {
             const txt = String(raw || '').trim();
             const match = txt.match(/(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/);
             if (match) {
                 if (target === 'create') {
                     this.createLat = match[1];
                     this.createLng = match[2];
                 } else {
                     this.editForm.latitude = match[1];
                     this.editForm.longitude = match[2];
                 }
             }
         },
         openEdit(c) {
             this.editAction = c.update_url;
             this.editForm = {
                 name: c.name || '',
                 industry_type: c.industry_type || '',
                 address: c.address || '',
                 phone: c.phone || '',
                 email: c.email || '',
                 contact_person: c.contact_person || '',
                 latitude: c.latitude ?? '',
                 longitude: c.longitude ?? '',
                 radius_meters: c.radius_meters ?? 150,
                 max_gps_accuracy_meters: c.max_gps_accuracy_meters ?? 150,
                 is_active: !!c.is_active
             };
             this.editOpen = true;
         }
     }"
     @keydown.escape.window="editOpen = false; importOpen = false">

    <div class="surface-card rounded-2xl p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="flex flex-1 flex-wrap items-center gap-2">
            <input type="text"
                   name="q"
                   value="{{ $search }}"
                   placeholder="Cari nama, bidang, alamat, atau PIC..."
                   class="w-full sm:w-72 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400">
            <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                <option value="">Semua Status</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </select>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer">
                Filter
            </button>
            @if($search !== '' || $status !== '')
                <a href="{{ route('admin.companies.index') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Reset
                </a>
            @endif
        </form>

        <button type="button" @click="importOpen = true" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
            Import Perusahaan (XLSX / CSV)
        </button>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="surface-card rounded-2xl p-5">
            <h2 class="text-base font-bold text-slate-900 mb-4">Tambah Perusahaan</h2>
            <form method="POST" action="{{ route('admin.companies.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bidang Industri</label>
                    <input type="text" name="industry_type" value="{{ old('industry_type') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap *</label>
                    <textarea name="address" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('address') }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kontak PIC</label>
                        <input type="text" name="contact_person" value="{{ old('contact_person') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Latitude *</label>
                        <input type="text" inputmode="decimal" name="latitude" x-model="createLat" @paste.debounce.10ms="splitCoords($event.target.value, 'create')" @input="splitCoords($event.target.value, 'create')" required placeholder="-6.7423287" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Longitude *</label>
                        <input type="text" inputmode="decimal" name="longitude" x-model="createLng" required placeholder="111.0233622" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <p class="text-[11px] text-slate-500 -mt-1.5">Bisa langsung paste <code>lat, lng</code> dari Google Maps.</p>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Radius (meter) *</label>
                        <input type="number" name="radius_meters" value="{{ old('radius_meters', 150) }}" min="10" max="5000" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Maks Akurasi GPS (m) *</label>
                        <input type="number" name="max_gps_accuracy_meters" value="{{ old('max_gps_accuracy_meters', 150) }}" min="10" max="1000" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="w-full rounded-xl btn-brand px-4 py-2 text-sm font-semibold cursor-pointer">Simpan Perusahaan</button>
            </form>
        </div>

        <div class="xl:col-span-2 surface-card rounded-2xl p-5">
            <h2 class="text-base font-bold text-slate-900 mb-4">Daftar Perusahaan ({{ $companies->total() }})</h2>
            {{-- Mobile Card List (< sm) --}}
            <div class="space-y-2.5 sm:hidden">
                @forelse($companies as $c)
                    @php
                        $companyPayload = [
                            'update_url' => route('admin.companies.update', $c),
                            'name' => $c->name, 'industry_type' => $c->industry_type, 'address' => $c->address,
                            'phone' => $c->phone, 'email' => $c->email, 'contact_person' => $c->contact_person,
                            'latitude' => $c->latitude, 'longitude' => $c->longitude,
                            'radius_meters' => $c->radius_meters, 'max_gps_accuracy_meters' => $c->max_gps_accuracy_meters,
                            'is_active' => $c->is_active,
                        ];
                    @endphp
                    <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900">{{ $c->name }}</div>
                                <div class="text-xs text-slate-500 line-clamp-2">{{ $c->address }}</div>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold {{ $c->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                {{ $c->placements_count }} siswa
                            </span>
                        </div>
                        <div class="text-xs text-slate-600">
                            <span class="font-mono">{{ $c->latitude }}, {{ $c->longitude }}</span> &middot; Radius {{ $c->radius_meters }}m
                        </div>
                        <div class="flex items-center justify-end gap-1.5 border-t border-slate-200/70 pt-2">
                            <button type="button" @click='openEdit(@json($companyPayload))' class="btn-secondary px-3 py-1 text-xs">Edit</button>
                            <form method="POST" action="{{ route('admin.companies.destroy', $c) }}" class="inline" onsubmit="return confirm('Hapus perusahaan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger-soft px-3 py-1 text-xs">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">
                        {{ ($search !== '' || $status !== '') ? 'Tidak ada perusahaan yang cocok dengan pencarian Anda.' : 'Belum ada data perusahaan.' }}
                    </p>
                @endforelse
            </div>

            {{-- Desktop Table (>= sm) --}}
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Perusahaan</th>
                            <th class="py-2 px-3">Koordinat &amp; Geofence</th>
                            <th class="py-2 px-3">Penempatan</th>
                            <th class="py-2 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($companies as $c)
                            @php
                                $companyPayload = [
                                    'update_url' => route('admin.companies.update', $c),
                                    'name' => $c->name, 'industry_type' => $c->industry_type, 'address' => $c->address,
                                    'phone' => $c->phone, 'email' => $c->email, 'contact_person' => $c->contact_person,
                                    'latitude' => $c->latitude, 'longitude' => $c->longitude,
                                    'radius_meters' => $c->radius_meters, 'max_gps_accuracy_meters' => $c->max_gps_accuracy_meters,
                                    'is_active' => $c->is_active,
                                ];
                            @endphp
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-semibold text-slate-900">
                                        {{ $c->name }}
                                        @if(! $c->is_active)<span class="ml-1 rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Nonaktif</span>@endif
                                    </div>
                                    <div class="text-xs text-slate-500">{{ $c->address }}</div>
                                </td>
                                <td class="py-3 px-3 text-xs text-slate-700">
                                    <div class="font-mono">{{ $c->latitude }}, {{ $c->longitude }}</div>
                                    <div>Radius: <strong>{{ $c->radius_meters }}m</strong> &middot; Akurasi &le; {{ $c->max_gps_accuracy_meters }}m</div>
                                </td>
                                <td class="py-3 px-3 text-xs text-slate-700">{{ $c->placements_count }} siswa</td>
                                <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" @click='openEdit(@json($companyPayload))' class="btn-secondary px-2.5 py-1 text-xs">Edit</button>
                                    <form method="POST" action="{{ route('admin.companies.destroy', $c) }}" class="inline" onsubmit="return confirm('Hapus perusahaan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger-soft px-2.5 py-1 text-xs">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-500">
                                    {{ ($search !== '' || $status !== '') ? 'Tidak ada perusahaan yang cocok dengan pencarian Anda.' : 'Belum ada data perusahaan.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $companies->links() }}</div>
        </div>
    </div>

    {{-- Modal Pop-up Edit Perusahaan --}}
    <div x-show="editOpen" x-cloak class="modal-backdrop">
        <div @click.outside="editOpen = false" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900">Edit Perusahaan</h3>
                <button type="button" @click="editOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" :action="editAction" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan *</label>
                        <input type="text" name="name" x-model="editForm.name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bidang Industri</label>
                        <input type="text" name="industry_type" x-model="editForm.industry_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kontak PIC</label>
                        <input type="text" name="contact_person" x-model="editForm.contact_person" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon</label>
                        <input type="text" name="phone" x-model="editForm.phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" x-model="editForm.email" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat *</label>
                        <textarea name="address" rows="2" x-model="editForm.address" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Latitude *</label>
                        <input type="text" inputmode="decimal" name="latitude" x-model="editForm.latitude" @paste.debounce.10ms="splitCoords($event.target.value, 'edit')" @input="splitCoords($event.target.value, 'edit')" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Longitude *</label>
                        <input type="text" inputmode="decimal" name="longitude" x-model="editForm.longitude" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <p class="sm:col-span-2 text-[11px] text-slate-500 -mt-1.5">Bisa langsung paste <code>lat, lng</code> dari Google Maps.</p>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Radius Presensi (meter) *</label>
                        <input type="number" name="radius_meters" x-model="editForm.radius_meters" min="10" max="5000" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Maks Akurasi GPS (meter) *</label>
                        <input type="number" name="max_gps_accuracy_meters" x-model="editForm.max_gps_accuracy_meters" min="10" max="1000" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="rounded border-slate-300">
                    Perusahaan aktif
                </label>
                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" @click="editOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-sm font-semibold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Pop-up Import Perusahaan --}}
    <div x-show="importOpen" x-cloak class="modal-backdrop">
        <div @click.outside="importOpen = false" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Import Perusahaan (XLSX / CSV)</h3>
                    <p class="text-xs text-slate-500">Hingga 1.000 baris dengan validasi all-or-nothing</p>
                </div>
                <button type="button" @click="importOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>

            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs">
                <div>
                    <div class="font-semibold text-slate-900">Kolom header yang didukung:</div>
                    <code class="text-xs text-slate-700">name, industry_type, address, phone, email, contact_person, latitude, longitude, radius_meters, max_gps_accuracy_meters</code>
                </div>
                <a href="{{ route('admin.companies.import.template') }}" class="shrink-0 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 font-semibold text-emerald-800 hover:bg-emerald-100">
                    Unduh Template XLSX
                </a>
            </div>

            <form method="POST" action="{{ route('admin.companies.import.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-5 text-center">
                    <input type="file" name="file" accept=".xlsx,.csv" required class="mx-auto block text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white">
                    <p class="mt-2 text-xs text-slate-500">Format: .xlsx atau .csv &middot; Maksimal 1.000 baris &middot; Ukuran maks 5 MB</p>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="importOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 cursor-pointer">Tutup</button>
                    <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 cursor-pointer">Validasi & Import</button>
                </div>
            </form>

            @if(session('company_import_errors'))
                <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-4">
                    <div class="text-xs font-bold text-rose-700 mb-2">Rincian Kesalahan Import (0 perusahaan disimpan):</div>
                    <div class="max-h-48 overflow-y-auto">
                        <table class="w-full text-left text-xs">
                            <tbody class="divide-y divide-rose-200">
                                @foreach(session('company_import_errors') as $err)
                                    <tr>
                                        <td class="py-1.5 pr-3 font-bold text-rose-700 whitespace-nowrap">{{ $err['row'] > 0 ? 'Baris #'.$err['row'] : 'File' }}</td>
                                        <td class="py-1.5 text-slate-700">{{ implode(' | ', $err['messages']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
