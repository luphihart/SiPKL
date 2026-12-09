@extends('layouts.app')

@section('title', 'Monitoring Siswa')

@section('content')
@php
    $monitoringPlacementOptions = $placements->map(function ($pl) {
        $nis = $pl->student->studentProfile?->nis;
        $className = $pl->student->studentProfile?->schoolClass?->name;
        $metaParts = array_filter([
            $nis ? "NIS {$nis}" : null,
            $className,
            $pl->company->name,
        ]);

        return [
            'value' => $pl->id,
            'label' => $pl->student->name,
            'meta' => implode(' · ', $metaParts),
            'search' => trim($pl->student->name.' '.($nis ?? '').' '.($className ?? '').' '.$pl->company->name),
        ];
    })->values()->all();
@endphp
<div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    <div class="xl:col-span-5 surface-card rounded-2xl p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Catat Monitoring Baru</h2>
        <form method="POST" action="{{ route('supervisor.monitorings.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Siswa *</label>
                    <x-searchable-select
                        name="placement_id"
                        :options="$monitoringPlacementOptions"
                        placeholder="Ketik nama siswa atau perusahaan..."
                        :required="true"
                        empty-text="Siswa tidak ditemukan."
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Monitoring *</label>
                    <input type="date" name="monitoring_date" value="{{ now()->toDateString() }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Rating Keseluruhan *</label>
                <div class="grid grid-cols-3 gap-2">
                    @foreach($ratings as $r)
                        <label class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold cursor-pointer hover:bg-slate-50">
                            <input type="radio" name="overall_rating" value="{{ $r->value }}" @checked($r->value === 'good') required>
                            <span>{{ $r->label() }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2.5 rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                <div class="text-xs font-bold text-slate-900">Penilaian per Aspek (Snapshot Otomatis)</div>
                @foreach($questions as $q)
                    <div class="rounded-lg bg-white p-3 border border-slate-200 space-y-1.5">
                        <div class="text-xs font-semibold text-slate-900">{{ $loop->iteration }}. {{ $q->question_text }}</div>
                        @if($q->description)<div class="text-xs text-slate-500">{{ $q->description }}</div>@endif
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            @foreach($ratings as $r)
                                <label class="inline-flex items-center gap-1 text-xs">
                                    <input type="radio" name="answers[{{ $q->id }}][rating]" value="{{ $r->value }}" @checked($r->value === 'good') required>
                                    {{ $r->label() }}
                                </label>
                            @endforeach
                        </div>
                        <input type="text" name="answers[{{ $q->id }}][notes]" placeholder="Catatan aspek (opsional)" class="w-full rounded-lg border border-slate-200 px-2.5 py-1 text-xs">
                    </div>
                @endforeach
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Perkembangan *</label>
                <textarea name="progress_notes" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kendala</label>
                    <textarea name="obstacles" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tindak Lanjut</label>
                    <textarea name="follow_up" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Lampiran Foto Dokumentasi * <span class="font-normal text-slate-400">(Wajib 1 foto JPG/PNG/WebP, maks 10 MB)</span></label>
                <input type="file" name="photos[]" required accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-700 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 py-1.5 file:font-semibold">
            </div>

            <button type="submit" class="w-full rounded-xl btn-brand px-4 py-2.5 text-sm font-semibold text-white cursor-pointer">Simpan Monitoring</button>
        </form>
    </div>

    <div class="xl:col-span-7 surface-card rounded-2xl p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Riwayat Monitoring</h2>
        <div class="space-y-3">
            @forelse($monitorings as $m)
                <div class="rounded-xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $m->student->name }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $m->overall_rating->badgeClass() }}">{{ $m->overall_rating->label() }}</span>
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $m->monitoring_date->translatedFormat('d M Y') }} &middot; {{ $m->placement?->company?->name }} &middot; Oleh: {{ $m->monitor->name }}
                            </div>
                            <p class="mt-2 text-xs text-slate-700 line-clamp-2">{{ $m->progress_notes }}</p>
                            <div class="mt-1.5 text-xs text-slate-400">{{ $m->answers->count() }} aspek dinilai &middot; {{ $m->attachments->count() }} foto</div>
                        </div>
                        <a href="{{ route('supervisor.monitorings.show', $m) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-brand hover:bg-slate-50">Detail</a>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-400">Belum ada catatan monitoring.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $monitorings->links() }}</div>
    </div>
</div>
@endsection
