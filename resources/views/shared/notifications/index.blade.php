@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="flex justify-end">
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn-secondary px-4 py-2 text-xs">
                Tandai Semua Dibaca
            </button>
        </form>
    </div>

    <div class="space-y-2.5">
        @forelse($notifications as $notif)
            <div class="rounded-2xl border p-4 flex items-start justify-between gap-4 {{ $notif->read_at ? 'surface-card' : 'border-brand/40 bg-brand/5 shadow-xs' }}">
                <div class="min-w-0">
                    <div class="text-sm font-bold text-slate-900">{{ $notif->data['title'] ?? 'Notifikasi' }}</div>
                    <p class="mt-0.5 text-xs text-slate-700 leading-relaxed">{{ $notif->data['body'] ?? '' }}</p>
                    <div class="mt-1.5 text-xs text-slate-500">{{ $notif->created_at->diffForHumans() }}</div>
                </div>
                <form method="POST" action="{{ route('notifications.read', $notif->id) }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 transition">
                        Buka
                    </button>
                </form>
            </div>
        @empty
            <div class="surface-card rounded-2xl p-8 text-center text-sm text-slate-500">Belum ada notifikasi.</div>
        @endforelse
    </div>

    <div>{{ $notifications->links() }}</div>
</div>
@endsection
