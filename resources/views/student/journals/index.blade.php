@extends('layouts.app')

@section('title', 'Jurnal Harian')

@section('content')
<div class="space-y-5"
     x-data="{
         editOpen: false,
         editAction: '',
         editForm: { journal_date: '', title: '', activity_description: '', competencies_learned: '', status: 'draft', attachments: [] },
         openEdit(j) {
             this.editAction = j.update_url;
             this.editForm = {
                 journal_date: j.journal_date || '',
                 title: j.title || '',
                 activity_description: j.activity_description || '',
                 competencies_learned: j.competencies_learned || '',
                 status: j.status || 'draft',
                 attachments: j.attachments || []
             };
             if (this.$refs.editAttachments) {
                 this.$refs.editAttachments.value = '';
             }
             this.editOpen = true;
         }
     }"
     @keydown.escape.window="editOpen = false">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex items-center gap-2">
            <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </form>
        @if($placement)
            <a href="{{ route('student.journals.create') }}" class="rounded-xl btn-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-95">
                + Tulis Jurnal Harian
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4">
        @forelse($journals as $j)
            @php
                $journalPayload = [
                    'update_url' => route('student.journals.update', $j),
                    'journal_date' => $j->journal_date->toDateString(),
                    'title' => $j->title,
                    'activity_description' => $j->activity_description,
                    'competencies_learned' => $j->competencies_learned,
                    'status' => $j->status->value,
                    'attachments' => $j->attachments->map(fn ($att) => [
                        'name' => $att->original_name,
                        'url' => route('files.journal', $att),
                    ])->values()->all(),
                ];
            @endphp
            <div class="surface-card rounded-2xl p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-slate-500">{{ $j->journal_date->translatedFormat('l, d M Y') }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $j->status->badgeClass() }}">{{ $j->status->label() }}</span>
                        </div>
                        <h3 class="mt-1 text-base font-bold text-slate-900">{{ $j->title }}</h3>
                        <p class="mt-1 text-sm text-slate-700 line-clamp-2">{{ $j->activity_description }}</p>
                        @if($j->review_notes)
                            <div class="mt-2 rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-900">
                                <strong>Catatan Pembimbing ({{ $j->reviewer?->name }}):</strong> {{ $j->review_notes }}
                            </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <a href="{{ route('student.journals.show', $j) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">Detail</a>
                        @can('update', $j)
                            <button type="button" @click='openEdit(@json($journalPayload))' class="rounded-lg bg-slate-900 px-3 py-1.5 font-semibold text-white cursor-pointer">Edit</button>
                        @endcan
                        @can('delete', $j)
                            <form method="POST" action="{{ route('student.journals.destroy', $j) }}" onsubmit="return confirm('Hapus draf jurnal ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada jurnal harian. Mulai catat kegiatan PKL Anda hari ini.
            </div>
        @endforelse
    </div>

    <div>{{ $journals->links() }}</div>

    {{-- Modal Pop-up Edit Jurnal Harian --}}
    <div x-show="editOpen" x-cloak class="modal-backdrop">
        <div @click.outside="editOpen = false" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-base font-bold text-slate-900">Edit Jurnal Harian</h3>
                <button type="button" @click="editOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>
            <form method="POST" :action="editAction" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal *</label>
                        <input type="date" name="journal_date" x-model="editForm.journal_date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Kegiatan *</label>
                        <input type="text" name="title" x-model="editForm.title" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Uraian Kegiatan Harian *</label>
                    <textarea name="activity_description" rows="5" x-model="editForm.activity_description" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kompetensi yang Dipelajari</label>
                    <textarea name="competencies_learned" rows="2" x-model="editForm.competencies_learned" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <template x-if="editForm.attachments.length > 0">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs font-semibold text-slate-700 mb-1.5">Foto Dokumentasi Saat Ini</div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="(att, idx) in editForm.attachments" :key="idx">
                                <a :href="att.url" target="_blank" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-brand hover:underline" x-text="att.name"></a>
                            </template>
                        </div>
                    </div>
                </template>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        <span x-text="editForm.attachments.length > 0 ? 'Ganti Foto Dokumentasi' : 'Foto Dokumentasi *'"></span>
                        <span class="font-normal text-slate-500" x-text="editForm.attachments.length > 0 ? '(Kosongkan jika tetap memakai foto saat ini, maks 10 MB)' : '(Wajib 1 foto JPG/PNG/WebP, maks 10 MB)'"></span>
                    </label>
                    <input type="file" x-ref="editAttachments" name="attachments[]" :required="editForm.attachments.length === 0" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-700 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 py-1.5 file:font-semibold">
                </div>
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" @click="editOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" name="action" value="draft" x-show="editForm.status === 'draft'" class="rounded-xl border border-slate-300 bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-900 cursor-pointer">Simpan Draf</button>
                    <button type="submit" name="action" value="submit" class="rounded-xl btn-brand px-5 py-2 text-sm font-semibold cursor-pointer">Kirim untuk Review</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
