@extends('layouts.app')

@section('title', $journal->exists ? 'Edit Jurnal Harian' : 'Tulis Jurnal Harian')

@section('content')
<div class="mx-auto max-w-3xl surface-card rounded-2xl p-6">
    <form method="POST"
          action="{{ $journal->exists ? route('student.journals.update', $journal) : route('student.journals.store') }}"
          enctype="multipart/form-data" class="space-y-4">
        @csrf
        @if($journal->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Kegiatan *</label>
                <input type="date" name="journal_date" value="{{ old('journal_date', $journal->journal_date?->toDateString() ?? now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Judul / Ringkasan Kegiatan *</label>
                <input type="text" name="title" value="{{ old('title', $journal->title) }}" required placeholder="Misal: Pembuatan modul laporan transaksi" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Uraian Kegiatan Harian *</label>
            <textarea name="activity_description" rows="6" required placeholder="Jelaskan pekerjaan yang dilakukan, alat/teknologi yang dipakai, dan hasilnya..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('activity_description', $journal->activity_description) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Kompetensi / Keterampilan yang Dipelajari</label>
            <textarea name="competencies_learned" rows="2" placeholder="Opsional: kompetensi kejuruan yang diasah hari ini" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('competencies_learned', $journal->competencies_learned) }}</textarea>
        </div>

        @php $hasExistingPhoto = $journal->exists && $journal->attachments->isNotEmpty(); @endphp
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ $hasExistingPhoto ? 'Ganti Foto Dokumentasi Jurnal' : 'Foto Dokumentasi Jurnal *' }}
                <span class="font-normal text-slate-500">
                    {{ $hasExistingPhoto ? '(Kosongkan jika tetap memakai foto saat ini, 1 foto JPG/PNG/WebP, maks 10 MB)' : '(Wajib 1 foto JPG/PNG/WebP, maks 10 MB)' }}
                </span>
            </label>
            <input type="file" name="attachments[]" @required(! $hasExistingPhoto) accept=".jpg,.jpeg,.png,.webp" class="w-full text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 py-2 file:text-xs file:font-semibold">
            @if($journal->exists && $journal->attachments->isNotEmpty())
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach($journal->attachments as $att)
                        <a href="{{ route('files.journal', $att) }}" target="_blank" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-brand hover:underline">
                            {{ $att->original_name }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" name="action" value="submit" class="rounded-xl btn-brand px-5 py-2.5 text-sm font-semibold text-white cursor-pointer">
                Kirim untuk Review
            </button>
            <button type="submit" name="action" value="draft" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                Simpan Draf
            </button>
            <a href="{{ route('student.journals.index') }}" class="text-sm text-slate-500 hover:underline">Batal</a>
        </div>
    </form>
</div>
@endsection
