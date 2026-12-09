<div class="surface-card rounded-2xl p-5 sm:p-6 h-fit">
    <div class="flex items-center justify-between mb-4">
        <h3 class="font-display text-base font-bold text-slate-900">Pengumuman</h3>
        @if(\Illuminate\Support\Facades\Route::has('announcements.index'))
            <a href="{{ route('announcements.index') }}" class="rounded-xl bg-brand-soft px-3 py-1.5 text-xs font-bold text-brand hover:opacity-85 transition">Semua &rarr;</a>
        @endif
    </div>
    <div class="space-y-2.5">
        @forelse($announcements as $ann)
            @php $unread = ! $ann->isReadBy($user); @endphp
            <a href="{{ route('announcements.show', $ann) }}"
               class="block rounded-2xl border p-3.5 transition {{ $unread ? 'border-blue-200/90 bg-blue-50/40 hover:bg-blue-50/70' : 'border-slate-200/70 bg-slate-50/60 hover:bg-white hover:border-slate-200' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-slate-900 line-clamp-1">{{ $ann->title }}</span>
                    @if($unread)
                        <span class="h-2 w-2 shrink-0 rounded-full bg-brand" title="Belum dibaca"></span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-slate-600 line-clamp-2 leading-relaxed">{{ $ann->body }}</p>
                <div class="mt-2 flex items-center justify-between text-xs font-medium text-slate-400">
                    <span>{{ $ann->author->name }}</span>
                    <span>{{ ($ann->published_at ?? $ann->created_at)->diffForHumans() }}</span>
                </div>
            </a>
        @empty
            <p class="py-8 text-center text-sm text-slate-400">Belum ada pengumuman.</p>
        @endforelse
    </div>
</div>
