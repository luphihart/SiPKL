@extends('layouts.app')

@section('title', 'Detail Monitoring Siswa')
@section('subtitle', $monitoring->student->name.' — '.$monitoring->monitoring_date->translatedFormat('d M Y'))

@section('content')
<div class="max-w-4xl space-y-6">
    <div class="surface-card rounded-2xl p-6 space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $monitoring->overall_rating->badgeClass() }}">
                    Rating Keseluruhan: {{ $monitoring->overall_rating->label() }}
                </span>
                <h2 class="mt-2 text-lg font-bold text-slate-900">{{ $monitoring->student->name }}</h2>
                <p class="text-xs text-slate-500">{{ $monitoring->placement?->company?->name }} &middot; Dimonitor oleh {{ $monitoring->monitor->name }}</p>
            </div>
            @can('delete', $monitoring)
                <form method="POST" action="{{ route('supervisor.monitorings.destroy', $monitoring) }}" onsubmit="return confirm('Hapus catatan monitoring ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 cursor-pointer">Hapus</button>
                </form>
            @endcan
        </div>

        <div class="space-y-2 border-t border-slate-100 pt-4">
            <h3 class="text-sm font-bold text-slate-900">Jawaban per Aspek (Snapshot)</h3>
            @foreach($monitoring->answers as $ans)
                <div class="flex items-start justify-between gap-3 rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs">
                    <div>
                        <div class="font-semibold text-slate-900">{{ $loop->iteration }}. {{ $ans->question_text_snapshot }}</div>
                        @if($ans->notes)<div class="mt-0.5 text-slate-700">{{ $ans->notes }}</div>@endif
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 font-semibold {{ $ans->rating->badgeClass() }}">{{ $ans->rating->label() }}</span>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 border-t border-slate-100 pt-4 text-xs">
            <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                <div class="font-bold text-slate-900 mb-1">Catatan Perkembangan</div>
                <div class="text-slate-700 whitespace-pre-line">{{ $monitoring->progress_notes }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                <div class="font-bold text-slate-900 mb-1">Kendala</div>
                <div class="text-slate-700 whitespace-pre-line">{{ $monitoring->obstacles ?: '-' }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                <div class="font-bold text-slate-900 mb-1">Tindak Lanjut</div>
                <div class="text-slate-700 whitespace-pre-line">{{ $monitoring->follow_up ?: '-' }}</div>
            </div>
        </div>

        @if($monitoring->attachments->isNotEmpty())
            <div class="border-t border-slate-100 pt-4">
                <div class="text-sm font-bold text-slate-900 mb-3">Dokumentasi Foto Privat</div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach($monitoring->attachments as $att)
                        <a href="{{ route('files.monitoring', $att) }}" target="_blank" class="block overflow-hidden rounded-xl border border-slate-200">
                            <img src="{{ route('files.monitoring', $att) }}" alt="{{ $att->original_name }}" class="h-36 w-full object-cover">
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
