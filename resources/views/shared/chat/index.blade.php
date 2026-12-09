@extends('layouts.app')

@section('title', 'Chat Pribadi')

@section('content')
@php
    $chatUserOptions = $activeUsers->map(fn ($u) => [
        'value' => $u->id,
        'label' => $u->name,
        'meta' => $u->role->label(),
        'search' => trim($u->name.' '.$u->role->label()),
    ])->values()->all();
@endphp
<div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:h-[calc(100vh-12rem)] lg:min-h-[520px]">
    {{-- Daftar Percakapan & Mulai Chat Baru --}}
    <div class="lg:col-span-4 flex flex-col surface-card rounded-2xl max-h-96 lg:max-h-none">
        <div class="border-b border-slate-200 p-3.5">
            <form method="POST" action="{{ route('chat.start') }}" class="flex items-start gap-2">
                @csrf
                <div class="min-w-0 flex-1">
                    <x-searchable-select
                        name="recipient_id"
                        :options="$chatUserOptions"
                        placeholder="Ketik nama untuk mulai chat..."
                        :required="true"
                        :compact="true"
                        empty-text="Pengguna tidak ditemukan."
                    />
                </div>
                <button type="submit" class="shrink-0 rounded-xl btn-brand px-3.5 py-2 text-xs font-semibold cursor-pointer">Chat</button>
            </form>
        </div>

        <div class="flex-1 overflow-y-auto divide-y divide-slate-100 rounded-b-2xl">
            @forelse($conversations as $conv)
                @php
                    $other = $conv->otherUser(auth()->user());
                    $isActive = $activeConversation && $activeConversation->id === $conv->id;
                @endphp
                <a href="{{ route('chat.index', ['conversation' => $conv->id]) }}"
                   class="block px-4 py-3 transition {{ $isActive ? 'bg-blue-50/80 border-l-4 border-brand' : 'hover:bg-slate-50' }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="truncate text-sm font-bold text-slate-900">{{ $other->name }}</span>
                        <span class="shrink-0 text-xs text-slate-400">{{ $conv->last_message_at?->diffForHumans(null, true) }}</span>
                    </div>
                    <div class="mt-0.5 flex items-center justify-between gap-2">
                        <span class="text-xs text-slate-500">{{ $other->role->label() }}</span>
                        @if($conv->isClosed())
                            <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">Ditutup</span>
                        @endif
                    </div>
                    @if($conv->latestMessage)
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $conv->latestMessage->body }}</p>
                    @endif
                </a>
            @empty
                <div class="p-6 text-center text-xs text-slate-400">Belum ada percakapan. Pilih pengguna di atas untuk mulai mengobrol.</div>
            @endforelse
        </div>
    </div>

    {{-- Ruang Chat Aktif --}}
    <div class="lg:col-span-8 flex flex-col surface-card rounded-2xl overflow-hidden min-h-[420px]">
        @if($activeConversation)
            @php $peer = $activeConversation->otherUser(auth()->user()); @endphp
            <div class="border-b border-slate-200 px-4 sm:px-5 py-3.5 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="truncate text-sm font-bold text-slate-900">{{ $peer->name }}</span>
                        @if($activeConversation->isClosed())
                            <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Ditutup</span>
                        @endif
                    </div>
                    <div class="truncate text-xs text-slate-500">{{ $peer->role->label() }} &middot; {{ $peer->email }}</div>
                </div>

                {{-- Tombol Tutup / Buka Kembali khusus Admin --}}
                @can('close', $activeConversation)
                    <form method="POST" action="{{ route('chat.close', $activeConversation) }}" onsubmit="return confirm('Tutup percakapan ini? Pesan baru tidak bisa dikirim hingga dibuka kembali oleh Admin.')">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                            Tutup Chat
                        </button>
                    </form>
                @endcan
                @can('reopen', $activeConversation)
                    <form method="POST" action="{{ route('chat.reopen', $activeConversation) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition cursor-pointer">
                            Buka Kembali
                        </button>
                    </form>
                @endcan
            </div>

            <div id="chat-messages" class="flex-1 overflow-y-auto p-4 space-y-3 bg-slate-50/40"
                 data-poll-url="{{ route('chat.poll', $activeConversation) }}"
                 data-last-id="{{ $activeConversation->messages->last()?->id ?? 0 }}"
                 data-closed="{{ $activeConversation->isClosed() ? '1' : '0' }}">
                @forelse($activeConversation->messages as $msg)
                    @php $mine = $msg->sender_id === auth()->id(); @endphp
                    <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[80%] rounded-2xl px-4 py-2.5 text-sm shadow-xs {{ $mine ? 'bg-brand text-white rounded-br-sm' : 'bg-white border border-slate-200 text-slate-900 rounded-bl-sm' }}">
                            <div class="whitespace-pre-line break-words">{{ $msg->body }}</div>
                            <div class="mt-1 text-xs {{ $mine ? 'text-white/75 text-right' : 'text-slate-400' }}">{{ $msg->created_at->format('H:i') }}</div>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-xs text-slate-400">Belum ada pesan. Kirim pesan pertama Anda.</div>
                @endforelse
            </div>

            @if($activeConversation->isClosed())
                <div class="border-t border-slate-200 bg-slate-100/80 px-4 py-3.5 text-center text-xs font-medium text-slate-600">
                    Percakapan ini telah ditutup oleh <strong class="text-slate-900">{{ $activeConversation->closer?->name ?? 'Admin Sekolah' }}</strong>
                    pada {{ $activeConversation->closed_at->translatedFormat('d M Y, H:i') }} WIB.
                </div>
            @else
                <form method="POST" action="{{ route('chat.send', $activeConversation) }}" class="border-t border-slate-200 p-3 flex gap-2 bg-white">
                    @csrf
                    <input type="text" name="body" required maxlength="2000" placeholder="Tulis pesan..." autocomplete="off"
                           class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    <button type="submit" class="rounded-xl btn-brand px-5 py-2.5 text-sm font-semibold cursor-pointer">Kirim</button>
                </form>
            @endif
        @else
            <div class="flex flex-1 items-center justify-center p-8 text-center text-sm text-slate-400">
                Pilih percakapan di sebelah kiri atau mulai chat baru dengan pengguna aktif.
            </div>
        @endif
    </div>
</div>

@if($activeConversation && ! $activeConversation->isClosed())
@push('scripts')
<script>
    (function () {
        const box = document.getElementById('chat-messages');
        if (!box || box.dataset.closed === '1') return;
        box.scrollTop = box.scrollHeight;
        let lastId = parseInt(box.dataset.lastId || '0', 10);
        const pollUrl = box.dataset.pollUrl;

        const timer = setInterval(async () => {
            try {
                const res = await fetch(pollUrl + '?after_id=' + lastId, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (data.is_closed) {
                    clearInterval(timer);
                    window.location.reload();
                    return;
                }
                if (data.messages && data.messages.length > 0) {
                    data.messages.forEach((m) => {
                        lastId = Math.max(lastId, m.id);
                        const wrap = document.createElement('div');
                        wrap.className = 'flex ' + (m.is_mine ? 'justify-end' : 'justify-start');
                        const bubble = document.createElement('div');
                        bubble.className = 'max-w-[80%] rounded-2xl px-4 py-2.5 text-sm shadow-xs ' + (m.is_mine ? 'bg-brand text-white rounded-br-sm' : 'bg-white border border-slate-200 text-slate-900 rounded-bl-sm');
                        const bodyEl = document.createElement('div');
                        bodyEl.className = 'whitespace-pre-line break-words';
                        bodyEl.textContent = m.body;
                        const timeEl = document.createElement('div');
                        timeEl.className = 'mt-1 text-xs ' + (m.is_mine ? 'text-white/75 text-right' : 'text-slate-400');
                        timeEl.textContent = m.time;
                        bubble.appendChild(bodyEl);
                        bubble.appendChild(timeEl);
                        wrap.appendChild(bubble);
                        box.appendChild(wrap);
                    });
                    box.scrollTop = box.scrollHeight;
                }
            } catch (e) {}
        }, 5000);
    })();
</script>
@endpush
@endif
@endsection
