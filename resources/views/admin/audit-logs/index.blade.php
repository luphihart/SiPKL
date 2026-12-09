@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="action" value="{{ request('action') }}" placeholder="Filter aksi (mis: attendance)" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari deskripsi..." class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white cursor-pointer">Filter</button>
        </form>
        <a href="{{ route('admin.audit-logs.index', array_merge(request()->query(), ['export' => 'csv'])) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            Ekspor CSV Audit Log
        </a>
    </div>

    <div class="surface-card rounded-2xl p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 uppercase text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">Waktu</th>
                        <th class="py-2 px-3">Pengguna</th>
                        <th class="py-2 px-3">Aksi</th>
                        <th class="py-2 px-3">Deskripsi</th>
                        <th class="py-2 pl-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="py-2.5 pr-3 whitespace-nowrap text-slate-500">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td class="py-2.5 px-3"><span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700">{{ $log->action }}</span></td>
                            <td class="py-2.5 px-3 text-slate-700">{{ $log->description }}</td>
                            <td class="py-2.5 pl-3 font-mono text-slate-400">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada catatan audit log.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
