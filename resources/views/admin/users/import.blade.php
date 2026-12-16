@extends('layouts.app')

@section('title', 'Import Siswa (XLSX / CSV)')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="surface-card rounded-2xl p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Unggah Berkas Siswa</h2>
                <p class="text-xs text-slate-500">Jika ditemukan 1 kesalahan pada baris mana pun, seluruh import dibatalkan otomatis (all-or-nothing).</p>
            </div>
            <a href="{{ route('admin.users.import.template') }}" class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                Unduh Template XLSX
            </a>
        </div>

        <form method="POST" action="{{ route('admin.users.import.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-6 text-center">
                <input type="file" name="file" accept=".xlsx,.csv" required class="mx-auto block text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-brand file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white">
                <p class="mt-2 text-xs text-slate-500">Format: .xlsx atau .csv &middot; Maksimal 1.000 baris data &middot; Ukuran maks 5 MB</p>
            </div>

            <div class="text-xs text-slate-700 bg-slate-50 rounded-xl p-4 border border-slate-200">
                <div class="font-semibold text-slate-900 mb-1">Kolom header yang didukung:</div>
                <code class="text-xs text-slate-900">name, email, nis, nisn, major_code, class_name, gender, phone, password</code>
                <p class="mt-1 text-slate-500">Jika kolom <code>password</code> dikosongkan, kata sandi awal otomatis menggunakan <code>nis</code> siswa.</p>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-xl btn-brand px-5 py-2.5 text-sm font-semibold text-white cursor-pointer">
                    Validasi & Import Sekarang
                </button>
                <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Kembali</a>
            </div>
        </form>
    </div>

    @if(session('import_errors'))
        <div class="rounded-2xl border border-rose-200 bg-white p-6 shadow-xs">
            <h3 class="text-sm font-bold text-rose-700 mb-3">Rincian Kesalahan Import (0 data disimpan)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-rose-200 text-rose-800 uppercase">
                        <tr>
                            <th class="py-2 pr-3 w-24">Baris</th>
                            <th class="py-2">Kesalahan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-100">
                        @foreach(session('import_errors') as $err)
                            <tr>
                                <td class="py-2 pr-3 font-bold text-rose-700">{{ $err['row'] > 0 ? 'Baris #'.$err['row'] : 'File' }}</td>
                                <td class="py-2 text-slate-700">{{ implode(' | ', $err['messages']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="surface-card rounded-2xl p-6">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Referensi Kode Jurusan & Nama Kelas Aktif</h3>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach($majors as $m)
                <div class="rounded-xl border border-slate-200 p-3 text-xs">
                    <div class="font-bold text-slate-900">{{ $m->code }} &mdash; {{ $m->name }}</div>
                    <div class="mt-1 text-slate-500">
                        Kelas: {{ $m->schoolClasses->pluck('name')->implode(', ') ?: 'Belum ada kelas' }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
