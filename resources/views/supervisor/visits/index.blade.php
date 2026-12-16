@extends('layouts.app')

@section('title', 'Kunjungan Pembimbing')

@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $defaultNip = auth()->user()->supervisorProfile?->nip_or_id ?? '';
    $periodSpanText = $activePeriod
        ? 'periode '.$activePeriod->start_date->translatedFormat('j F Y').' - '.$activePeriod->end_date->translatedFormat('j F Y')
        : '';

    $companyMap = $companies->mapWithKeys(fn ($c) => [
        (string) $c->id => [
            'name' => $c->name,
            'address' => $c->address,
        ],
    ]);

    $activityLabels = collect($activityTypes)->mapWithKeys(fn ($t) => [$t->value => $t->label()]);
@endphp

<div x-data="{
        visits: @js($visitPayloads),
        companies: @js($companyMap),
        activityLabels: @js($activityLabels),
        periodSpan: @js($periodSpanText),

        createOpen: @js($errors->any() && old('_form') === 'create'),
        useCustomDest: @js(old('use_custom_dest') === '1'),
        createForm: {
            activity_type: @js((string) old('activity_type', 'monitoring')),
            visit_date: @js((string) old('visit_date', now()->toDateString())),
            duration_days: @js((int) old('duration_days', 1)),
            nip: @js((string) old('nip', $defaultNip)),
            rank_grade: @js((string) old('rank_grade', '')),
            issue_city: @js((string) old('issue_city', 'Pati')),
            company_id: @js((string) old('company_id', '')),
            destination_name: @js((string) old('destination_name', '')),
            destination_address: @js((string) old('destination_address', '')),
            activity_report: @js((string) old('activity_report', '')),
        },

        detailOpen: false,
        editOpen: false,
        selected: null,
        editForm: {
            activity_type: 'monitoring',
            visit_date: '',
            duration_days: 1,
            nip: '',
            rank_grade: '',
            issue_city: 'Pati',
            company_id: '',
            destination_name: '',
            destination_address: '',
            activity_report: '',
        },

        openDetail(id) {
            const item = this.visits[id];
            if (!item) return;
            this.selected = item;
            this.detailOpen = true;
        },
        openEdit(id) {
            const item = this.visits[id];
            if (!item) return;
            this.selected = item;
            this.editForm = {
                activity_type: item.activity_type,
                visit_date: item.visit_date,
                duration_days: item.duration_days,
                nip: item.raw_nip || item.nip,
                rank_grade: item.raw_rank_grade,
                issue_city: item.issue_city,
                company_id: item.company_id,
                destination_name: item.destination_name,
                destination_address: item.destination_address,
                activity_report: item.activity_report,
            };
            this.detailOpen = false;
            this.editOpen = true;
        },
        applyTemplate() {
            const label = this.activityLabels[this.createForm.activity_type] || 'Kunjungan';
            const company = !this.useCustomDest && this.createForm.company_id ? this.companies[this.createForm.company_id] : null;
            const dest = this.useCustomDest
                ? (this.createForm.destination_name || '[Nama Perusahaan]')
                : (company?.name || '[Nama Perusahaan]');
            const periodPart = this.periodSpan ? ' ' + this.periodSpan : '';
            this.createForm.activity_report = 'Telah dilakukan ' + label + ' PKL' + periodPart + ' di ' + dest + '.';
        },
        syncCompanyToEdit() {
            const c = this.companies[this.editForm.company_id];
            if (c) {
                this.editForm.destination_name = c.name;
                this.editForm.destination_address = c.address;
            }
        }
     }"
     @keydown.escape.window="createOpen = false; detailOpen = false; editOpen = false"
     class="space-y-5">

    {{-- Baris Filter & Tombol Catat Kunjungan --}}
    <div class="surface-card rounded-2xl p-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <form method="GET" class="flex flex-1 flex-wrap items-center gap-2.5">
            <input type="text"
                   name="q"
                   value="{{ $search }}"
                   placeholder="Cari perusahaan, guru, atau laporan..."
                   class="w-full sm:w-56 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400">

            <select name="activity_type" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                <option value="">Semua Kegiatan</option>
                @foreach($activityTypes as $type)
                    <option value="{{ $type->value }}" @selected($activityType === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>

            @if($isAdmin)
                <select name="supervisor_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    <option value="">Semua Guru Pembimbing</option>
                    @foreach($supervisors as $sup)
                        <option value="{{ $sup->id }}" @selected($supervisorId === $sup->id)>{{ $sup->name }}</option>
                    @endforeach
                </select>
            @endif

            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                Filter
            </button>

            @if($search !== '' || $activityType !== '' || $supervisorId || $companyId)
                <a href="{{ route('supervisor.visits.index') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </form>

        <div class="flex items-center justify-between lg:justify-end gap-2.5">
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                {{ $visits->total() }} kunjungan
            </span>
            @if(! $isAdmin)
                <button type="button" @click="createOpen = true" class="rounded-xl btn-brand px-4 py-2 text-sm font-bold cursor-pointer">
                    + Catat Kunjungan
                </button>
            @endif
        </div>
    </div>

    {{-- Daftar Riwayat Kunjungan --}}
    <div class="surface-card rounded-2xl p-4 sm:p-5">
        {{-- Mobile Card List (< md) --}}
        <div class="space-y-3 md:hidden">
            @forelse($visits as $v)
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $v->activity_type->badgeClass() }}">
                            {{ $v->activity_type->label() }}
                        </span>
                        <span class="text-xs font-medium text-slate-500">
                            {{ $v->visit_date->translatedFormat('d M Y') }} &middot; {{ $v->duration_days }} hari
                        </span>
                    </div>
                    <div>
                        <div class="text-sm font-bold text-slate-900">{{ $v->destination_name }}</div>
                        @if($isAdmin)
                            <div class="text-xs font-semibold text-slate-700 mt-0.5">{{ $v->supervisor->name }}</div>
                        @endif
                        <p class="mt-1 text-xs text-slate-600 line-clamp-2">{{ $v->activity_report }}</p>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-2.5 text-xs">
                        <button type="button" @click="openDetail({{ $v->id }})" class="font-semibold text-slate-700 hover:text-brand cursor-pointer">
                            Detail &amp; Foto
                        </button>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('supervisor.visits.sppd', $v) }}" target="_blank" class="rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700">
                                Cetak SPPD
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <p class="py-10 text-center text-sm text-slate-500">Belum ada laporan kunjungan pembimbing.</p>
            @endforelse
        </div>

        {{-- Desktop Table (>= md) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-3">Tanggal</th>
                        @if($isAdmin)
                            <th class="py-2.5 px-3">Guru Pembimbing</th>
                        @endif
                        <th class="py-2.5 px-3">Kegiatan</th>
                        <th class="py-2.5 px-3">Tempat / Tujuan</th>
                        <th class="py-2.5 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($visits as $v)
                        <tr class="hover:bg-slate-50/70 transition align-top">
                            <td class="py-3.5 pr-3 whitespace-nowrap">
                                <div class="font-semibold text-slate-900">{{ $v->visit_date->translatedFormat('d M Y') }}</div>
                                <div class="text-xs text-slate-500">{{ $v->durationLabel() }}</div>
                            </td>
                            @if($isAdmin)
                                <td class="py-3.5 px-3">
                                    <div class="font-semibold text-slate-900">{{ $v->supervisor->name }}</div>
                                    <div class="text-xs font-mono text-slate-500">NIP {{ $v->resolvedNip() }}</div>
                                </td>
                            @endif
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $v->activity_type->badgeClass() }}">
                                    {{ $v->activity_type->label() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 max-w-md">
                                <div class="font-semibold text-slate-900">{{ $v->destination_name }}</div>
                                <div class="text-xs text-slate-500 line-clamp-1">{{ $v->destination_address }}</div>
                            </td>
                            <td class="py-3.5 pl-3 text-right whitespace-nowrap space-x-1.5 text-xs">
                                <button type="button" @click="openDetail({{ $v->id }})" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                    Detail
                                </button>
                                <a href="{{ route('supervisor.visits.sppd', $v) }}" target="_blank" class="inline-flex rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700">
                                    Cetak SPPD
                                </a>
                                @can('update', $v)
                                    <button type="button" @click="openEdit({{ $v->id }})" class="rounded-lg bg-slate-900 px-2.5 py-1.5 font-semibold text-white hover:bg-slate-800 cursor-pointer">
                                        Edit
                                    </button>
                                @endcan
                                @can('delete', $v)
                                    <form method="POST" action="{{ route('supervisor.visits.destroy', $v) }}" class="inline" onsubmit="return confirm('Hapus laporan kunjungan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 font-semibold text-rose-600 hover:bg-rose-100 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 5 : 4 }}" class="py-10 text-center text-sm text-slate-500">
                                Belum ada laporan kunjungan pembimbing.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $visits->links() }}</div>
    </div>

    {{-- Modal Pop-up Catat Kunjungan Baru (Guru Pembimbing) --}}
    @if(! $isAdmin)
        <div x-show="createOpen" x-cloak class="modal-backdrop p-3 sm:p-5" @click.self="createOpen = false">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-slate-200 flex flex-col max-h-[92vh] overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h3 class="text-base font-bold text-slate-900">Catat Kunjungan Pembimbing</h3>
                    <button type="button" @click="createOpen = false" class="rounded-xl p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
                </div>

                <form method="POST" action="{{ route('supervisor.visits.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto px-5 py-4 sm:px-6 space-y-4">
                    @csrf
                    <input type="hidden" name="_form" value="create">

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kegiatan *</label>
                            <select name="activity_type" x-model="createForm.activity_type" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach($activityTypes as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Kunjungan *</label>
                            <input type="date" name="visit_date" x-model="createForm.visit_date" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIP</label>
                            <input type="text" name="nip" x-model="createForm.nip" placeholder="Opsional" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pangkat / Golongan</label>
                            <input type="text" name="rank_grade" x-model="createForm.rank_grade" placeholder="Contoh: Penata Muda / IIIa" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Lama (Hari) *</label>
                                <input type="number" name="duration_days" x-model="createForm.duration_days" min="1" max="30" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kota *</label>
                                <input type="text" name="issue_city" x-model="createForm.issue_city" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            </div>
                        </div>
                    </div>

                    {{-- Tempat / Tujuan --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="text-xs font-bold text-slate-800">Tempat / Tujuan Kunjungan *</label>
                            <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 cursor-pointer">
                                <input type="checkbox" name="use_custom_dest" value="1" x-model="useCustomDest" class="rounded border-slate-300">
                                <span>Perusahaan baru / belum terdaftar</span>
                            </label>
                        </div>

                        <div x-show="!useCustomDest">
                            <select name="company_id"
                                    x-model="createForm.company_id"
                                    :disabled="useCustomDest"
                                    :required="!useCustomDest"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="">-- Pilih Perusahaan Mitra --</option>
                                @foreach($companies as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }} — {{ \Illuminate\Support\Str::limit($c->address, 50) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="useCustomDest" x-cloak class="space-y-2.5">
                            <input type="text" name="destination_name" x-model="createForm.destination_name" :required="useCustomDest" placeholder="Nama Perusahaan / Instansi Tujuan" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            <textarea name="destination_address" x-model="createForm.destination_address" :required="useCustomDest" rows="2" placeholder="Alamat lengkap perusahaan..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="text-xs font-semibold text-slate-700">Laporan Pelaksanaan Kegiatan *</label>
                            <button type="button" @click="applyTemplate()" class="text-xs font-semibold text-brand hover:underline cursor-pointer">
                                Isi Template Otomatis
                            </button>
                        </div>
                        <textarea name="activity_report" x-model="createForm.activity_report" rows="4" required minlength="10" placeholder="Tuliskan hasil pelaksanaan kunjungan..." class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Dokumentasi Kunjungan * <span class="font-normal text-slate-500">(1 foto JPG/PNG/WebP, maks 10 MB)</span></label>
                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-3">
                            <input type="file" name="photo" required accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 py-1.5 file:text-xs file:font-semibold file:text-white">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                        <button type="button" @click="createOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                        <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-sm font-semibold cursor-pointer">Simpan &amp; Buat SPPD</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Pop-up Detail Kunjungan & Foto --}}
    <div x-show="detailOpen && selected" x-cloak class="modal-backdrop p-3 sm:p-5" @click.self="detailOpen = false">
        <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-slate-200 flex flex-col max-h-[92vh] overflow-hidden">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="selected?.activity_badge" x-text="selected?.activity_label"></span>
                        <span class="text-xs font-medium text-slate-500" x-text="selected?.visit_date_label + ' · ' + selected?.duration_label"></span>
                    </div>
                    <h3 class="text-base font-bold text-slate-900" x-text="selected?.destination_name"></h3>
                    <div class="text-xs text-slate-500" x-text="selected?.destination_address"></div>
                </div>
                <button type="button" @click="detailOpen = false" class="shrink-0 rounded-xl p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>

            <div class="flex-1 overflow-y-auto px-5 py-4 sm:px-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
                        <div class="text-slate-500">Guru Pembimbing</div>
                        <div class="mt-0.5 font-bold text-slate-900" x-text="selected?.supervisor_name"></div>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
                        <div class="text-slate-500">NIP</div>
                        <div class="mt-0.5 font-mono font-semibold text-slate-900" x-text="selected?.nip"></div>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
                        <div class="text-slate-500">Pangkat / Golongan</div>
                        <div class="mt-0.5 font-semibold text-slate-900" x-text="selected?.rank_grade"></div>
                    </div>
                </div>

                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Laporan Pelaksanaan Kegiatan</div>
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 text-sm text-slate-700 whitespace-pre-line leading-relaxed" x-text="selected?.activity_report"></div>
                </div>

                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Dokumentasi Foto</div>
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3 text-center">
                        <img :src="selected?.photo_url" alt="Dokumentasi Kunjungan" class="mx-auto max-h-72 rounded-xl object-contain">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-4">
                    <button type="button" @click="detailOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Tutup
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" x-show="selected?.can_edit" @click="openEdit(selected.id)" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                            Edit
                        </button>
                        <a :href="selected?.sppd_url" target="_blank" class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">
                            Cetak SPPD (PDF)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Pop-up Edit Kunjungan --}}
    <div x-show="editOpen && selected" x-cloak class="modal-backdrop p-3 sm:p-5" @click.self="editOpen = false">
        <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-slate-200 flex flex-col max-h-[92vh] overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-base font-bold text-slate-900">Edit Laporan Kunjungan</h3>
                <button type="button" @click="editOpen = false" class="rounded-xl p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 cursor-pointer" aria-label="Tutup"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
            </div>

            <form method="POST" :action="selected?.update_url" enctype="multipart/form-data" class="flex-1 overflow-y-auto px-5 py-4 sm:px-6 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kegiatan *</label>
                        <select name="activity_type" x-model="editForm.activity_type" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach($activityTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Kunjungan *</label>
                        <input type="date" name="visit_date" x-model="editForm.visit_date" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIP</label>
                        <input type="text" name="nip" x-model="editForm.nip" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pangkat / Golongan</label>
                        <input type="text" name="rank_grade" x-model="editForm.rank_grade" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Lama (Hari) *</label>
                            <input type="number" name="duration_days" x-model="editForm.duration_days" min="1" max="30" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kota *</label>
                            <input type="text" name="issue_city" x-model="editForm.issue_city" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                    </div>
                </div>

                <div class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Perusahaan Mitra (Opsional)</label>
                        <select name="company_id" x-model="editForm.company_id" @change="syncCompanyToEdit()" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">-- Kustom / Bukan Perusahaan Terdaftar --</option>
                            @foreach($companies as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tujuan *</label>
                        <input type="text" name="destination_name" x-model="editForm.destination_name" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Tujuan *</label>
                        <textarea name="destination_address" x-model="editForm.destination_address" rows="2" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Laporan Pelaksanaan Kegiatan *</label>
                    <textarea name="activity_report" x-model="editForm.activity_report" rows="4" required minlength="10" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ganti Foto Dokumentasi <span class="font-normal text-slate-500">(Kosongkan jika tetap memakai foto saat ini, 1 foto JPG/PNG/WebP, maks 10 MB)</span></label>
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 py-1.5 file:text-xs file:font-semibold file:text-white">
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" @click="editOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl btn-brand px-5 py-2 text-sm font-semibold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
