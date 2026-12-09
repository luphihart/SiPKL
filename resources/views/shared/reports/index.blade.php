@extends('layouts.app')

@section('title', 'Laporan PDF & CSV')

@section('content')
<div class="space-y-6">
    {{-- Laporan Presensi Harian / Mingguan / Bulanan --}}
    <div class="surface-card rounded-2xl p-5 sm:p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">Laporan Presensi</h2>
        <form method="GET" action="{{ route('reports.attendance') }}" target="_blank" class="grid grid-cols-1 gap-4 sm:grid-cols-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Periode Laporan</label>
                <select name="period_type" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="daily">Harian</option>
                    <option value="weekly">Mingguan</option>
                    <option value="monthly" selected>Bulanan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Acuan</label>
                <input type="date" name="date" value="{{ now()->toDateString() }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Perusahaan (Opsional)</label>
                <select name="company_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Perusahaan</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="submit" name="format" value="pdf" class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 transition cursor-pointer">
                    PDF
                </button>
                <button type="submit" name="format" value="csv" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
                    CSV
                </button>
            </div>
        </form>
    </div>

    {{-- Laporan Jurnal Detail per Siswa --}}
    <div class="surface-card rounded-2xl p-5 sm:p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">Laporan Jurnal Siswa</h2>

        {{-- Mobile Card List (< sm) --}}
        <div class="space-y-3 sm:hidden">
            @forelse($placements as $pl)
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2.5">
                    <div>
                        <div class="text-sm font-bold text-slate-900">{{ $pl->student->name }}</div>
                        <div class="text-xs text-slate-500">NIS {{ $pl->student->studentProfile?->nis }} &middot; {{ $pl->student->studentProfile?->schoolClass?->name }}</div>
                        <div class="mt-0.5 text-xs font-medium text-slate-700">{{ $pl->company->name }}</div>
                    </div>
                    <div class="grid grid-cols-3 gap-2 pt-1">
                        <a href="{{ route('reports.student-journal-pdf', $pl) }}" target="_blank" class="rounded-xl bg-rose-600 hover:bg-rose-700 py-2 text-center text-xs font-semibold text-white transition">Jurnal PDF</a>
                        <a href="{{ route('reports.student-journal-pdf', [$pl, 'format' => 'csv']) }}" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 py-2 text-center text-xs font-semibold text-white transition">Jurnal CSV</a>
                        <a href="{{ route('supervisor.assessments.pdf', $pl) }}" target="_blank" class="rounded-xl btn-brand py-2 text-center text-xs font-semibold text-white">Nilai PDF</a>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-400">Belum ada penempatan siswa.</p>
            @endforelse
        </div>

        {{-- Desktop Table (>= sm) --}}
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-3">Siswa</th>
                        <th class="py-2.5 px-3">Perusahaan</th>
                        <th class="py-2.5 px-3">Periode</th>
                        <th class="py-2.5 pl-3 text-right">Unduh Laporan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($placements as $pl)
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="font-semibold text-slate-900">{{ $pl->student->name }}</div>
                                <div class="text-xs text-slate-500">NIS {{ $pl->student->studentProfile?->nis }} &middot; {{ $pl->student->studentProfile?->schoolClass?->name }}</div>
                            </td>
                            <td class="py-3 px-3 text-xs text-slate-700">{{ $pl->company->name }}</td>
                            <td class="py-3 px-3 text-xs text-slate-700">{{ $pl->period->name }}</td>
                            <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('reports.student-journal-pdf', $pl) }}" target="_blank" class="rounded-lg bg-rose-600 hover:bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white transition">Jurnal PDF</a>
                                <a href="{{ route('reports.student-journal-pdf', [$pl, 'format' => 'csv']) }}" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white transition">CSV</a>
                                <a href="{{ route('supervisor.assessments.pdf', $pl) }}" target="_blank" class="rounded-lg btn-brand px-3 py-1.5 text-xs font-semibold text-white">Nilai PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-slate-400">Belum ada penempatan siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
