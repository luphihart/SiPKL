@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
<div class="space-y-5">
    <div class="surface-card rounded-2xl p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 w-full sm:w-auto">
            <input type="text" name="action" value="{{ request('action') }}" placeholder="Filter aksi (mis: attendance)" class="w-full sm:w-52 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari deskripsi..." class="w-full sm:w-56 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">Filter</button>
        </form>
        <a href="{{ route('admin.audit-logs.index', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn-secondary !px-4 !py-2 text-center shrink-0">
            Ekspor CSV Audit Log
        </a>
    </div>

    <div class="surface-card rounded-2xl p-5">
        {{-- Mobile Card List (< sm) --}}
        <div class="space-y-3 sm:hidden">
            @forelse($logs as $log)
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-bold text-sm text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</div>
                        <span class="shrink-0 rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-medium text-slate-700">{{ $log->action }}</span>
                    </div>
                    <p class="text-xs text-slate-700 leading-relaxed">{{ $log->description }}</p>
                    <div class="flex items-center justify-between gap-2 border-t border-slate-200/70 pt-2 text-xs text-slate-500">
                        <span class="tabular-nums">{{ $log->created_at?->format('d/m/Y H:i:s') }}</span>
                        <span class="font-mono">{{ $log->ip_address ?? '-' }}</span>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">Belum ada catatan audit log.</p>
            @endforelse
        </div>

        {{-- Desktop Table (>= sm) --}}
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-3">Waktu</th>
                        <th class="py-2.5 px-3">Pengguna</th>
                        <th class="py-2.5 px-3">Aksi</th>
                        <th class="py-2.5 px-3">Deskripsi</th>
                        <th class="py-2.5 pl-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="py-3 pr-3 whitespace-nowrap text-xs text-slate-500 tabular-nums">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="py-3 px-3 font-semibold text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td class="py-3 px-3"><span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700">{{ $log->action }}</span></td>
                            <td class="py-3 px-3 text-xs text-slate-700">{{ $log->description }}</td>
                            <td class="py-3 pl-3 font-mono text-xs text-slate-500 whitespace-nowrap">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-sm text-slate-500">Belum ada catatan audit log.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
