@extends('layouts.app')

@section('title', 'Pertanyaan Monitoring')

@section('content')
<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <div class="surface-card rounded-2xl p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Tambah Pertanyaan Baru</h2>
        <form method="POST" action="{{ route('admin.monitoring-questions.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Teks Pertanyaan / Aspek *</label>
                <input type="text" name="question_text" required placeholder="Misal: Kepatuhan terhadap prosedur K3" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi / Indikator</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan Tampil</label>
                <input type="number" name="sort_order" value="{{ $questions->count() + 1 }}" min="0" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full rounded-xl btn-brand px-4 py-2 text-sm font-semibold text-white cursor-pointer">Tambah Pertanyaan</button>
        </form>
    </div>

    <div class="xl:col-span-2 surface-card rounded-2xl p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Daftar Pertanyaan Monitoring</h2>
        <div class="space-y-3">
            @foreach($questions as $q)
                <form method="POST" action="{{ route('admin.monitoring-questions.update', $q) }}" class="rounded-xl border border-slate-200 p-4 space-y-2">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-12 items-center">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan</label>
                            <input type="number" name="sort_order" value="{{ $q->sort_order }}" class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div class="sm:col-span-7">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pertanyaan / Aspek</label>
                            <input type="text" name="question_text" value="{{ $q->question_text }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium">
                        </div>
                        <div class="sm:col-span-3 flex items-center justify-end gap-2 pt-3">
                            <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" @checked($q->is_active) class="rounded border-slate-300">
                                Aktif
                            </label>
                            <button type="submit" class="rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 transition">Simpan</button>
                        </div>
                    </div>
                    <input type="text" name="description" value="{{ $q->description }}" placeholder="Deskripsi indikator..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-700">
                </form>
            @endforeach
        </div>
    </div>
</div>
@endsection
