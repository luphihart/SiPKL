<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function __construct(
        private readonly ReportExportService $exportService
    ) {}

    public function index(Request $request): View|StreamedResponse
    {
        $action = trim((string) $request->query('action'));
        $search = trim((string) $request->query('q'));

        $query = AuditLog::query()
            ->with('user')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', "%{$action}%"))
            ->when($search !== '', fn ($q) => $q->where('description', 'like', "%{$search}%"))
            ->latest('created_at')
            ->latest('id');

        if ($request->query('export') === 'csv') {
            $logs = $query->limit(2000)->get();
            $headers = ['Waktu', 'Pengguna', 'Aksi', 'Deskripsi', 'IP Address'];
            $rows = $logs->map(fn (AuditLog $l) => [
                $l->created_at?->format('Y-m-d H:i:s'),
                $l->user?->name ?? 'Sistem',
                $l->action,
                $l->description,
                $l->ip_address ?? '-',
            ]);

            return $this->exportService->streamCsv('audit-log-sipkl-'.now()->format('Ymd').'.csv', $headers, $rows);
        }

        return view('admin.audit-logs.index', [
            'logs' => $query->paginate(25)->withQueryString(),
        ]);
    }
}
