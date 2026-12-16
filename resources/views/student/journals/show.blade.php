@extends('layouts.app')

@section('title', 'Detail Jurnal Harian')
@section('subtitle', $journal->journal_date->translatedFormat('l, d M Y'))

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="surface-card rounded-2xl p-6 space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $journal->status->badgeClass() }}">{{ $journal->status->label() }}</span>
                <h2 class="mt-2 text-lg sm:text-xl font-bold text-slate-900">{{ $journal->title }}</h2>
                <div class="text-xs text-slate-500">{{ $journal->placement?->company?->name }}</div>
            </div>
            @can('update', $journal)
                <a href="{{ route('student.journals.edit', $journal) }}" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white">Edit Jurnal</a>
            @endcan
        </div>

        <div class="prose max-w-none text-sm text-slate-700 whitespace-pre-line border-t border-slate-100 pt-4">{{ $journal->activity_description }}</div>

        @if($journal->competencies_learned)
            <div class="rounded-xl bg-slate-50 p-4 border border-slate-200 text-xs">
                <div class="font-bold text-slate-900 mb-1">Kompetensi yang Dipelajari</div>
                <div class="text-slate-700 whitespace-pre-line">{{ $journal->competencies_learned }}</div>
            </div>
        @endif

        @if($journal->attachments->isNotEmpty())
            <div>
                <div class="text-xs font-bold text-slate-900 mb-2">Lampiran</div>
                <div class="flex flex-wrap gap-2">
                    @foreach($journal->attachments as $att)
                        <a href="{{ route('files.journal', $att) }}" target="_blank" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-brand hover:underline">
                            {{ $att->original_name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="surface-card rounded-2xl p-6">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Riwayat Review Pembimbing</h3>
        <div class="space-y-3">
            @forelse($journal->reviews as $rev)
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5 text-xs">
                    <div class="flex justify-between font-semibold text-slate-900">
                        <span>{{ $rev->reviewer->name }} ({{ $rev->action === 'approved' ? 'Disetujui' : 'Perlu Revisi' }})</span>
                        <span class="text-slate-500">{{ $rev->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    @if($rev->notes)<p class="mt-1 text-slate-700">{{ $rev->notes }}</p>@endif
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada riwayat review.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
