@extends('layouts.app')

@section('title', 'Pengumuman')

@section('content')
<div class="grid grid-cols-1 gap-6 xl:grid-cols-3" x-data="{ scope: '{{ auth()->user()->isAdmin() ? 'all' : 'supervisor_students' }}' }">
    @can('create', \App\Models\Announcement::class)
        <div class="surface-card rounded-2xl p-5 h-fit">
            <h2 class="text-base font-bold text-slate-900 mb-4">Buat Pengumuman Baru</h2>
            <form method="POST" action="{{ route('announcements.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Judul *</label>
                    <input type="text" name="title" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Target Penerima *</label>
                    <select name="target_scope" x-model="scope" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @if(auth()->user()->isAdmin())
                            <option value="all">Semua Peserta</option>
                            <option value="company">Industri Tertentu</option>
                            <option value="role">Peran Tertentu</option>
                        @elseif(auth()->user()->isIndustrySupervisor())
                            <option value="company">Peserta di Perusahaan Saya</option>
                            <option value="supervisor_students">Siswa Bimbingan Saya</option>
                        @else
                            <option value="supervisor_students">Siswa Bimbingan Saya</option>
                        @endif
                    </select>
                </div>
                @if(auth()->user()->isAdmin())
                    <div x-show="scope === 'company'" x-cloak>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Perusahaan</label>
                        <select name="target_company_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">-- Pilih Perusahaan --</option>
                            @foreach($companies as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="scope === 'role'" x-cloak>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Peran</label>
                        <select name="target_role" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @foreach($roles as $r)
                                <option value="{{ $r->value }}">{{ $r->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_pinned" value="1" class="rounded border-slate-300">
                        Sematkan di atas (Pinned)
                    </label>
                @endif
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Isi Pengumuman *</label>
                    <textarea name="body" rows="4" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <button type="submit" class="w-full rounded-xl btn-brand px-4 py-2 text-sm font-semibold text-white cursor-pointer">Publikasikan</button>
            </form>
        </div>
    @endcan

    <div class="{{ auth()->user()->can('create', \App\Models\Announcement::class) ? 'xl:col-span-2' : 'xl:col-span-3' }} space-y-3">
        @forelse($announcements as $ann)
            @php $read = $ann->isReadBy(auth()->user()); @endphp
            <div class="rounded-2xl border p-5 {{ $read ? 'surface-card' : 'border-brand/40 bg-brand/5 shadow-xs' }}">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            @if($ann->is_pinned)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">Disematkan</span>@endif
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $ann->scopeLabel() }}</span>
                            @if(! $read)<span class="rounded-full bg-brand px-2 py-0.5 text-xs font-bold text-white">Baru</span>@endif
                        </div>
                        <a href="{{ route('announcements.show', $ann) }}" class="mt-1.5 block text-base font-bold text-slate-900 hover:text-brand">{{ $ann->title }}</a>
                        <p class="mt-1 text-sm text-slate-700 line-clamp-2">{{ $ann->body }}</p>
                        <div class="mt-2 text-xs text-slate-500">
                            Oleh {{ $ann->author->name }} &middot; {{ ($ann->published_at ?? $ann->created_at)->translatedFormat('d M Y, H:i') }} &middot; Dibaca {{ $ann->reads_count }} penerima
                        </div>
                    </div>
                    <a href="{{ route('announcements.show', $ann) }}" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Baca</a>
                </div>
            </div>
        @empty
            <div class="surface-card rounded-2xl p-8 text-center text-sm text-slate-500">Belum ada pengumuman.</div>
        @endforelse
        <div>{{ $announcements->links() }}</div>
    </div>
</div>
@endsection
