@extends('layouts.app')

@section('title', 'Detail Pengumuman')
@section('subtitle', $announcement->scopeLabel())

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="surface-card rounded-2xl p-6 space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $announcement->scopeLabel() }}</span>
                <h2 class="mt-2 text-xl font-bold text-slate-900">{{ $announcement->title }}</h2>
                <div class="text-xs text-slate-500">Diterbitkan oleh {{ $announcement->author->name }} pada {{ ($announcement->published_at ?? $announcement->created_at)->translatedFormat('d M Y, H:i') }} WIB</div>
            </div>
            @can('delete', $announcement)
                <form method="POST" action="{{ route('announcements.destroy', $announcement) }}" onsubmit="return confirm('Hapus pengumuman ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 cursor-pointer">Hapus</button>
                </form>
            @endcan
        </div>

        <div class="border-t border-slate-100 pt-4 text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $announcement->body }}</div>
    </div>

    <div class="surface-card rounded-2xl p-5">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Status Baca Penerima ({{ $announcement->reads->count() }})</h3>
        <div class="flex flex-wrap gap-2">
            @foreach($announcement->reads as $r)
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs text-slate-700">
                    {{ $r->user->name }} <span class="text-slate-400">({{ $r->read_at->format('d/m H:i') }})</span>
                </span>
            @endforeach
        </div>
    </div>
</div>
@endsection
