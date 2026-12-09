@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="max-w-3xl space-y-4">
    <div class="flex justify-end">
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                Tandai Semua Dibaca
            </button>
        </form>
    </div>

    <div class="space-y-2">
        @forelse($notifications as $notif)
            <div class="rounded-2xl border {{ $notif->read_at ? 'border-slate-200 bg-white' : 'border-blue-300 bg-blue-50/50' }} p-4 shadow-xs flex items-start justify-between gap-4">
                <div>
                    <div class="text-sm font-bold text-slate-900">{{ $notif->data['title'] ?? 'Notifikasi' }}</div>
                    <p class="mt-0.5 text-xs text-slate-700">{{ $notif->data['body'] ?? '' }}</p>
                    <div class="mt-1 text-xs text-slate-400">{{ $notif->created_at->diffForHumans() }}</div>
                </div>
                <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                        Buka
                    </button>
                </form>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-400">Belum ada notifikasi.</div>
        @endforelse
    </div>

    <div>{{ $notifications->links() }}</div>
</div>
@endsection
