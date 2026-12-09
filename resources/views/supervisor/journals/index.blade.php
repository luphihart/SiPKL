@extends('layouts.app')

@section('title', 'Review Jurnal')

@section('content')
<div x-data="{
        journals: @js($journalPayloads),
        reviewOpen: @js((bool) $initialJournal),
        selected: @js($initialJournal),
        reviewNotes: @js((string) old('notes', '')),
        openReview(id) {
            const item = this.journals[id];
            if (!item) return;
            this.selected = item;
            this.reviewNotes = '';
            this.reviewOpen = true;
        },
        closeReview() {
            this.reviewOpen = false;
        }
     }"
     @keydown.escape.window="closeReview()"
     class="space-y-5">

    {{-- Filter Bar --}}
    <form method="GET" class="surface-card rounded-2xl p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-1 flex-wrap items-center gap-2.5">
            <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                <option value="">Semua Status</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <input type="text"
                   name="q"
                   value="{{ $search }}"
                   placeholder="Cari nama siswa, judul, atau perusahaan..."
                   class="w-full sm:w-64 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400">
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                Filter
            </button>
            @if(request('status') || $search !== '')
                <a href="{{ route('supervisor.journals.index') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
        <span class="self-start sm:self-auto rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
            {{ $journals->total() }} jurnal
        </span>
    </form>

    {{-- Journal List --}}
    <div class="surface-card rounded-2xl p-4 sm:p-5">
        {{-- Mobile Card List (< sm) --}}
        <div class="space-y-3 sm:hidden">
            @forelse($journals as $j)
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2.5 hover:border-brand/40 hover:bg-white transition">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-500">{{ $j->journal_date->translatedFormat('D, d M Y') }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $j->status->badgeClass() }}">{{ $j->status->label() }}</span>
                    </div>
                    <button type="button"
                            @click="openReview({{ $j->id }})"
                            class="block w-full text-left text-sm font-bold text-slate-900 leading-snug hover:text-brand cursor-pointer">
                        {{ $j->title }}
                    </button>
                    <div class="text-xs text-slate-500 leading-relaxed">
                        <div class="font-semibold text-slate-700">{{ $j->student->name }}</div>
                        <div>{{ $j->placement?->company?->name ?? '-' }}</div>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-slate-200/70">
                        <span class="text-xs text-slate-500">
                            {{ $j->attachments->count() }} lampiran
                        </span>
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    @click="openReview({{ $j->id }})"
                                    class="rounded-xl btn-brand px-3.5 py-1.5 text-xs font-semibold cursor-pointer">
                                Review Jurnal
                            </button>
                            @if(auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('admin.journals.destroy', $j) }}" class="inline"
                                      onsubmit="return confirm('Hapus permanen jurnal {{ addslashes($j->title) }} milik {{ addslashes($j->student->name) }}? Foto lampiran juga akan dihapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-400">Tidak ada jurnal untuk direview.</p>
            @endforelse
        </div>

        {{-- Desktop Table (>= sm) --}}
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-3">Siswa &amp; Perusahaan</th>
                        <th class="py-2.5 px-3">Tanggal &amp; Judul</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($journals as $j)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3 pr-3">
                                <div class="font-semibold text-slate-900">{{ $j->student->name }}</div>
                                <div class="text-xs text-slate-500">{{ $j->placement?->company?->name ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <button type="button"
                                        @click="openReview({{ $j->id }})"
                                        class="text-left font-medium text-slate-900 hover:text-brand cursor-pointer">
                                    {{ $j->title }}
                                </button>
                                <div class="text-xs text-slate-500">{{ $j->journal_date->translatedFormat('d M Y') }} &middot; {{ $j->attachments->count() }} lampiran</div>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $j->status->badgeClass() }}">{{ $j->status->label() }}</span>
                            </td>
                            <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                                <button type="button"
                                        @click="openReview({{ $j->id }})"
                                        class="rounded-xl btn-brand px-3.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Review
                                </button>
                                @if(auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('admin.journals.destroy', $j) }}" class="inline"
                                          onsubmit="return confirm('Hapus permanen jurnal {{ addslashes($j->title) }} milik {{ addslashes($j->student->name) }}? Foto lampiran juga akan dihapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-slate-400">Tidak ada jurnal untuk direview.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $journals->links() }}</div>
    </div>

    {{-- Pop-up Modal Review Jurnal --}}
    <div x-show="reviewOpen && selected"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-3 sm:p-5 backdrop-blur-xs"
         @click.self="closeReview()">
        <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-slate-200 flex flex-col max-h-[90vh] overflow-hidden">
            {{-- Modal Header --}}
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                              :class="selected?.status_badge"
                              x-text="selected?.status_label"></span>
                        <span class="text-xs font-medium text-slate-500" x-text="selected?.date_label"></span>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug" x-text="selected?.title"></h3>
                    <div class="text-xs text-slate-500">
                        <span class="font-semibold text-slate-700" x-text="selected?.student_name"></span>
                        <span x-show="selected?.student_class && selected?.student_class !== '-'" x-text="'(' + selected?.student_class + ')'"></span>
                        &middot;
                        <span x-text="selected?.company_name"></span>
                    </div>
                </div>
                <button type="button"
                        @click="closeReview()"
                        class="shrink-0 rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer"
                        aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Scrollable Body --}}
            <div class="flex-1 overflow-y-auto px-5 py-4 sm:px-6 space-y-5">
                {{-- Uraian Kegiatan --}}
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Uraian Kegiatan</div>
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 text-sm text-slate-700 whitespace-pre-line leading-relaxed"
                         x-text="selected?.activity_description"></div>
                </div>

                {{-- Kompetensi yang Dipelajari --}}
                <template x-if="selected?.competencies_learned">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Kompetensi yang Dipelajari</div>
                        <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-3.5 text-sm text-slate-700 whitespace-pre-line leading-relaxed"
                             x-text="selected?.competencies_learned"></div>
                    </div>
                </template>

                {{-- Lampiran Privat --}}
                <template x-if="selected?.attachments && selected.attachments.length > 0">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Lampiran Bukti</div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="(att, idx) in selected.attachments" :key="idx">
                                <a :href="att.url"
                                   target="_blank"
                                   rel="noopener"
                                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-brand hover:border-brand/40 hover:bg-brand-soft transition">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/>
                                    </svg>
                                    <span x-text="att.name"></span>
                                </a>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Histori Review --}}
                <template x-if="selected?.reviews && selected.reviews.length > 0">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Histori Review</div>
                        <div class="space-y-2">
                            <template x-for="(rev, idx) in selected.reviews" :key="idx">
                                <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3 text-xs space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 font-semibold text-slate-900">
                                            <span x-text="rev.reviewer_name"></span>
                                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                                  :class="rev.action === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                                  x-text="rev.action_label"></span>
                                        </div>
                                        <span class="text-slate-400" x-text="rev.created_at"></span>
                                    </div>
                                    <p x-show="rev.notes" class="text-slate-700 whitespace-pre-line" x-text="rev.notes"></p>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Form Keputusan Review --}}
                <form method="POST" :action="selected?.review_url" class="border-t border-slate-200 pt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="journal_id" :value="selected?.id">
                    <input type="hidden" name="return_status" value="{{ request('status') }}">
                    <input type="hidden" name="return_q" value="{{ $search }}">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Pembimbing</label>
                        <textarea name="notes"
                                  x-model="reviewNotes"
                                  rows="3"
                                  placeholder="Berikan masukan atau alasan revisi (wajib diisi jika meminta revisi)..."
                                  class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none"></textarea>
                        @error('notes')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 pt-1">
                        <button type="button"
                                @click="closeReview()"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Tutup
                        </button>
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <button type="submit"
                                    name="action"
                                    value="needs_revision"
                                    class="rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-600 cursor-pointer">
                                Minta Revisi
                            </button>
                            <button type="submit"
                                    name="action"
                                    value="approved"
                                    class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                Setujui Jurnal
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
