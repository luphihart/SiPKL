@extends('layouts.app')

@section('title', 'Pengajuan Izin')

@section('content')
<div x-data="{
        leaves: @js($leavePayloads),
        modalOpen: false,
        selected: null,
        decisionNotes: '',
        openModal(id) {
            const item = this.leaves[id];
            if (!item) return;
            this.selected = item;
            this.decisionNotes = '';
            this.modalOpen = true;
        },
        closeModal() {
            this.modalOpen = false;
        }
     }"
     @keydown.escape.window="closeModal()"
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
                   placeholder="Cari nama siswa, perusahaan, atau alasan..."
                   class="w-full sm:w-64 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400">
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                Filter
            </button>
            @if(request('status') || $search !== '')
                <a href="{{ route('supervisor.leaves.index') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
        <span class="self-start sm:self-auto rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
            {{ $leaves->total() }} pengajuan
        </span>
    </form>

    {{-- Daftar Pengajuan Izin --}}
    <div class="surface-card rounded-2xl p-4 sm:p-5">
        {{-- Mobile Card List (< md) --}}
        <div class="space-y-3 md:hidden">
            @forelse($leaves as $lv)
                @php
                    $daysCount = $lv->start_date->diffInDays($lv->end_date) + 1;
                    $canDecide = auth()->user()->can('decide', $lv);
                @endphp
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-md bg-white border border-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $lv->type->label() }}</span>
                            <span class="rounded-md bg-slate-200/70 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $daysCount }} hari</span>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $lv->status->badgeClass() }}">{{ $lv->status->label() }}</span>
                    </div>

                    <div>
                        <div class="text-sm font-bold text-slate-900">{{ $lv->student->name }}</div>
                        <div class="text-xs text-slate-500">{{ $lv->placement?->company?->name ?? '-' }}</div>
                        <div class="mt-0.5 text-xs text-slate-500">
                            {{ $lv->start_date->translatedFormat('D, d M Y') }}@if(!$lv->start_date->isSameDay($lv->end_date)) &ndash; {{ $lv->end_date->translatedFormat('D, d M Y') }}@endif
                        </div>
                    </div>

                    <p class="text-xs text-slate-700 leading-relaxed line-clamp-2">{{ $lv->reason }}</p>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-2.5 text-xs">
                        @if($lv->attachment_path)
                            <a href="{{ route('files.leave', $lv) }}" target="_blank" class="inline-flex items-center gap-1 font-semibold text-brand hover:underline">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/>
                                </svg>
                                <span>Bukti</span>
                            </a>
                        @else
                            <span class="text-slate-400">Tanpa lampiran</span>
                        @endif

                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    @click="openModal({{ $lv->id }})"
                                    class="rounded-xl px-3.5 py-1.5 text-xs font-semibold cursor-pointer {{ $canDecide ? 'btn-brand' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                                {{ $canDecide ? 'Proses Izin' : 'Lihat Detail' }}
                            </button>
                            @if(auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('admin.leaves.destroy', $lv) }}" class="inline"
                                      onsubmit="return confirm('Hapus pengajuan {{ addslashes($lv->type->label()) }} milik {{ addslashes($lv->student->name) }}? Foto bukti dan catatan presensi otomatis terkait juga akan dihapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="py-10 text-center text-sm text-slate-400">Tidak ada data pengajuan izin.</p>
            @endforelse
        </div>

        {{-- Desktop Table (>= md) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-3">Siswa &amp; Perusahaan</th>
                        <th class="py-2.5 px-3">Jenis &amp; Tanggal</th>
                        <th class="py-2.5 px-3">Alasan &amp; Bukti</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($leaves as $lv)
                        @php
                            $daysCount = $lv->start_date->diffInDays($lv->end_date) + 1;
                            $canDecide = auth()->user()->can('decide', $lv);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition align-top">
                            <td class="py-3.5 pr-3">
                                <div class="font-semibold text-slate-900">{{ $lv->student->name }}</div>
                                <div class="text-xs text-slate-500">{{ $lv->placement?->company?->name ?? '-' }}</div>
                                @if($lv->student->studentProfile?->schoolClass?->name)
                                    <div class="text-xs text-slate-400">{{ $lv->student->studentProfile->schoolClass->name }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $lv->type->label() }}</span>
                                    <span class="text-xs text-slate-500">{{ $daysCount }} hari</span>
                                </div>
                                <div class="mt-1 text-xs text-slate-700">
                                    {{ $lv->start_date->translatedFormat('D, d M Y') }}@if(!$lv->start_date->isSameDay($lv->end_date)) &ndash; {{ $lv->end_date->translatedFormat('d M Y') }}@endif
                                </div>
                            </td>
                            <td class="py-3.5 px-3 max-w-xs">
                                <p class="text-xs text-slate-700 leading-relaxed line-clamp-2">{{ $lv->reason }}</p>
                                @if($lv->attachment_path)
                                    <a href="{{ route('files.leave', $lv) }}" target="_blank"
                                       class="mt-1.5 inline-flex items-center gap-1 rounded-lg bg-brand-soft px-2.5 py-1 text-xs font-semibold text-brand hover:opacity-85 transition">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/>
                                        </svg>
                                        <span>Lihat Bukti</span>
                                    </a>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $lv->status->badgeClass() }}">
                                    {{ $lv->status->label() }}
                                </span>
                                @if($lv->decider)
                                    <div class="mt-1 text-xs text-slate-500">{{ $lv->decider->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $lv->decided_at?->translatedFormat('d M Y, H:i') }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 pl-3 text-right whitespace-nowrap space-x-1.5">
                                <button type="button"
                                        @click="openModal({{ $lv->id }})"
                                        class="rounded-xl px-3.5 py-1.5 text-xs font-semibold cursor-pointer {{ $canDecide ? 'btn-brand' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                                    {{ $canDecide ? 'Proses' : 'Detail' }}
                                </button>
                                @if(auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('admin.leaves.destroy', $lv) }}" class="inline"
                                          onsubmit="return confirm('Hapus pengajuan {{ addslashes($lv->type->label()) }} milik {{ addslashes($lv->student->name) }}? Foto bukti dan catatan presensi otomatis terkait juga akan dihapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-sm text-slate-400">Tidak ada data pengajuan izin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $leaves->links() }}</div>
    </div>

    {{-- Pop-up Modal Detail & Proses Pengajuan Izin --}}
    <div x-show="modalOpen && selected"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-3 sm:p-5 backdrop-blur-xs"
         @click.self="closeModal()">
        <div class="w-full max-w-xl rounded-2xl bg-white shadow-2xl border border-slate-200 flex flex-col max-h-[90vh] overflow-hidden">
            {{-- Modal Header --}}
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                              :class="selected?.status_badge"
                              x-text="selected?.status_label"></span>
                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700"
                              x-text="selected?.type_label"></span>
                        <span class="text-xs font-medium text-slate-500" x-text="selected?.days_label"></span>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug" x-text="selected?.student_name"></h3>
                    <div class="text-xs text-slate-500">
                        <span x-show="selected?.student_class && selected?.student_class !== '-'" x-text="selected?.student_class + ' · '"></span>
                        <span x-text="selected?.company_name"></span>
                    </div>
                </div>
                <button type="button"
                        @click="closeModal()"
                        class="shrink-0 rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer"
                        aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="flex-1 overflow-y-auto px-5 py-4 sm:px-6 space-y-4">
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 px-4 py-3 text-xs">
                    <div class="font-semibold text-slate-500">Tanggal Pengajuan</div>
                    <div class="mt-0.5 text-sm font-semibold text-slate-900" x-text="selected?.date_range"></div>
                </div>

                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Alasan Pengajuan</div>
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 text-sm text-slate-700 whitespace-pre-line leading-relaxed"
                         x-text="selected?.reason"></div>
                </div>

                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Lampiran Bukti</div>
                    <template x-if="selected?.attachment_url">
                        <a :href="selected.attachment_url"
                           target="_blank"
                           rel="noopener"
                           class="inline-flex items-center gap-1.5 rounded-xl bg-brand-soft px-3.5 py-2 text-xs font-semibold text-brand hover:opacity-85 transition">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/>
                            </svg>
                            <span>Lihat Bukti Lampiran</span>
                        </a>
                    </template>
                    <template x-if="!selected?.attachment_url">
                        <p class="text-xs text-slate-400">Tanpa lampiran bukti.</p>
                    </template>
                </div>

                {{-- Info Pemroses (jika sudah diproses) --}}
                <template x-if="selected?.decider_name">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-slate-500">Diproses oleh <strong class="text-slate-900" x-text="selected.decider_name"></strong></span>
                            <span class="text-slate-400" x-text="selected.decided_at"></span>
                        </div>
                        <p x-show="selected?.decision_notes" class="text-slate-700 pt-1" x-text="'Catatan: ' + selected.decision_notes"></p>
                    </div>
                </template>

                {{-- Form Keputusan (jika berwenang memproses) --}}
                <template x-if="selected?.can_decide">
                    <form method="POST" :action="selected.decide_url" class="border-t border-slate-200 pt-4 space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Keputusan (Opsional)</label>
                            <textarea name="decision_notes"
                                      x-model="decisionNotes"
                                      rows="2"
                                      placeholder="Tambahkan catatan persetujuan atau alasan penolakan..."
                                      class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none"></textarea>
                        </div>
                        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5">
                            <button type="button"
                                    @click="closeModal()"
                                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Tutup
                            </button>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <button type="submit"
                                        name="decision"
                                        value="reject"
                                        class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 cursor-pointer">
                                    Tolak
                                </button>
                                <button type="submit"
                                        name="decision"
                                        value="approve"
                                        class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                    Setujui
                                </button>
                            </div>
                        </div>
                    </form>
                </template>

                {{-- Footer Tutup untuk status read-only --}}
                <template x-if="!selected?.can_decide">
                    <div class="flex justify-end border-t border-slate-200 pt-3">
                        <button type="button"
                                @click="closeModal()"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
