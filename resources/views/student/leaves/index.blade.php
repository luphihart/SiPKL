@extends('layouts.app')

@section('title', 'Pengajuan Izin')

@section('content')
@if(! $placement)
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800">Anda belum memiliki penempatan PKL aktif.</div>
@else
<div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    {{-- Form Pengajuan Izin --}}
    <div class="xl:col-span-5 surface-card rounded-2xl p-5 sm:p-6 h-fit">
        <h2 class="text-base font-bold text-slate-900 mb-4">Ajukan Izin</h2>

        <form method="POST" action="{{ route('student.leaves.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Pengajuan *</label>
                <select name="type" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                    @foreach($types as $t)
                        <option value="{{ $t->value }}" @selected(old('type') === $t->value)>{{ $t->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Mulai *</label>
                    <input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Selesai</label>
                    <input type="date" name="end_date" value="{{ old('end_date', now()->toDateString()) }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan *</label>
                <textarea name="reason" rows="3" required minlength="5" placeholder="Tulis alasan pengajuan..." class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">{{ old('reason') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Foto Bukti Lampiran * <span class="font-normal text-slate-500">(1 foto JPG/PNG/WebP, maks 10 MB)</span></label>
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-3">
                    <input type="file" name="attachment" required accept=".jpg,.jpeg,.png,.webp"
                           class="w-full text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800">
                </div>
            </div>
            <button type="submit" class="w-full rounded-xl btn-brand px-4 py-2.5 text-sm font-bold cursor-pointer">
                Kirim Pengajuan
            </button>
        </form>
    </div>

    {{-- Riwayat Pengajuan Izin --}}
    <div class="xl:col-span-7 surface-card rounded-2xl p-5 sm:p-6">
        <div class="flex items-center justify-between gap-3 mb-4">
            <h2 class="text-base font-bold text-slate-900">Riwayat</h2>
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                {{ $leaves->total() }}
            </span>
        </div>

        <div class="space-y-3">
            @forelse($leaves as $lv)
                @php
                    $daysCount = $lv->start_date->diffInDays($lv->end_date) + 1;
                @endphp
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-3 hover:border-slate-300/90 hover:bg-white transition">
                    {{-- Baris Atas: Jenis & Status --}}
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-slate-900">{{ $lv->type->label() }}</span>
                            <span class="rounded-md bg-slate-200/70 px-2 py-0.5 text-xs font-medium text-slate-700">
                                {{ $daysCount }} hari
                            </span>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $lv->status->badgeClass() }}">
                            {{ $lv->status->label() }}
                        </span>
                    </div>

                    {{-- Tanggal --}}
                    <div class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500">
                        <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                        </svg>
                        <span>
                            {{ $lv->start_date->translatedFormat('D, d M Y') }}@if(!$lv->start_date->isSameDay($lv->end_date)) &ndash; {{ $lv->end_date->translatedFormat('D, d M Y') }}@endif
                        </span>
                    </div>

                    {{-- Alasan --}}
                    <p class="text-sm text-slate-700 leading-relaxed">{{ $lv->reason }}</p>

                    {{-- Catatan Pembimbing (jika ada) --}}
                    @if($lv->decision_notes)
                        <div class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700">
                            <span class="font-semibold text-slate-900">Catatan {{ $lv->decider?->name }}:</span>
                            {{ $lv->decision_notes }}
                        </div>
                    @endif

                    {{-- Baris Bawah: Bukti Lampiran & Aksi --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-3 text-xs">
                        <div>
                            @if($lv->attachment_path)
                                <a href="{{ route('files.leave', $lv) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 rounded-lg bg-brand-soft px-3 py-1.5 font-semibold text-brand hover:opacity-85 transition">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/>
                                    </svg>
                                    <span>Lihat Bukti Lampiran</span>
                                </a>
                            @else
                                <span class="text-slate-500">Tanpa lampiran</span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            @if($lv->decider && $lv->decided_at)
                                <span class="text-slate-500">Oleh {{ $lv->decider->name }}</span>
                            @endif
                            @can('cancel', $lv)
                                <form method="POST" action="{{ route('student.leaves.cancel', $lv) }}" onsubmit="return confirm('Batalkan pengajuan izin ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                        Batalkan
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 py-10 px-4 text-center text-sm text-slate-500">
                    Belum ada riwayat pengajuan izin.
                </div>
            @endforelse
        </div>

        <div class="mt-4">{{ $leaves->links() }}</div>
    </div>
</div>
@endif
@endsection
