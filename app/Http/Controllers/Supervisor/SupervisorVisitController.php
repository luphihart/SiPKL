<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\UserRole;
use App\Enums\VisitActivityType;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\InternshipPeriod;
use App\Models\SupervisorVisit;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PrivateFileService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SupervisorVisitController extends Controller
{
    public function __construct(
        private readonly PrivateFileService $fileService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $activityType = (string) $request->query('activity_type', '');
        $supervisorId = $request->query('supervisor_id') && ctype_digit((string) $request->query('supervisor_id'))
            ? (int) $request->query('supervisor_id')
            : null;
        $companyId = $request->query('company_id') && ctype_digit((string) $request->query('company_id'))
            ? (int) $request->query('company_id')
            : null;

        $visits = SupervisorVisit::query()
            ->with(['supervisor.supervisorProfile', 'company'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('supervisor_id', $user->id))
            ->when($user->isAdmin() && $supervisorId, fn ($q) => $q->where('supervisor_id', $supervisorId))
            ->when($activityType !== '', fn ($q) => $q->where('activity_type', $activityType))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('destination_name', 'like', "%{$search}%")
                        ->orWhere('destination_address', 'like', "%{$search}%")
                        ->orWhere('activity_report', 'like', "%{$search}%")
                        ->orWhereHas('supervisor', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('visit_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $visitPayloads = $visits->getCollection()->mapWithKeys(fn (SupervisorVisit $v) => [
            $v->id => [
                'id' => $v->id,
                'update_url' => route('supervisor.visits.update', $v),
                'sppd_url' => route('supervisor.visits.sppd', $v),
                'photo_url' => route('files.visit', $v),
                'can_edit' => $user->can('update', $v),
                'supervisor_name' => $v->supervisor->name,
                'nip' => $v->resolvedNip(),
                'raw_nip' => $v->nip ?? '',
                'rank_grade' => $v->rank_grade ?: '-',
                'raw_rank_grade' => $v->rank_grade ?? '',
                'activity_type' => $v->activity_type->value,
                'activity_label' => $v->activity_type->label(),
                'activity_badge' => $v->activity_type->badgeClass(),
                'visit_date' => $v->visit_date->toDateString(),
                'visit_date_label' => $v->visit_date->translatedFormat('d F Y'),
                'duration_days' => $v->duration_days,
                'duration_label' => $v->durationLabel(),
                'company_id' => $v->company_id ? (string) $v->company_id : '',
                'destination_name' => $v->destination_name,
                'destination_address' => $v->destination_address,
                'destination_full' => $v->destinationFull(),
                'issue_city' => $v->issue_city,
                'activity_report' => $v->activity_report,
            ],
        ]);

        $companies = Company::where('is_active', true)->orderBy('name')->get(['id', 'name', 'address']);
        $activePeriod = InternshipPeriod::where('is_active', true)->first();

        $supervisors = $user->isAdmin()
            ? User::where('role', UserRole::SchoolSupervisor->value)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('supervisor.visits.index', [
            'visits' => $visits,
            'visitPayloads' => $visitPayloads,
            'companies' => $companies,
            'supervisors' => $supervisors,
            'activePeriod' => $activePeriod,
            'activityTypes' => VisitActivityType::cases(),
            'search' => $search,
            'activityType' => $activityType,
            'supervisorId' => $supervisorId,
            'companyId' => $companyId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSchoolSupervisor() && ! $user->isAdmin()) {
            abort(403);
        }

        $data = $request->validate([
            'activity_type' => ['required', Rule::in(array_column(VisitActivityType::cases(), 'value'))],
            'visit_date' => ['required', 'date'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:30'],
            'nip' => ['nullable', 'string', 'max:50'],
            'rank_grade' => ['nullable', 'string', 'max:100'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'destination_name' => ['required_without:company_id', 'nullable', 'string', 'max:180'],
            'destination_address' => ['required_without:company_id', 'nullable', 'string', 'max:500'],
            'issue_city' => ['required', 'string', 'max:100'],
            'activity_report' => ['required', 'string', 'min:10', 'max:3000'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'activity_type.required' => 'Jenis kegiatan kunjungan wajib dipilih.',
            'visit_date.required' => 'Tanggal kunjungan wajib diisi.',
            'destination_name.required_without' => 'Pilih perusahaan mitra atau isi nama tempat tujuan.',
            'destination_address.required_without' => 'Alamat tujuan wajib diisi jika tidak memilih perusahaan mitra.',
            'activity_report.required' => 'Laporan pelaksanaan kegiatan wajib diisi.',
            'activity_report.min' => 'Laporan pelaksanaan kegiatan minimal 10 karakter.',
            'photo.required' => 'Foto dokumentasi kunjungan wajib diunggah untuk lampiran SPPD.',
            'photo.image' => 'Lampiran dokumentasi harus berupa file foto (JPG, PNG, atau WebP).',
            'photo.max' => 'Ukuran foto dokumentasi maksimal 10 MB.',
        ]);

        $company = ! empty($data['company_id']) ? Company::find($data['company_id']) : null;
        $destinationName = trim((string) (($data['destination_name'] ?? '') ?: ($company?->name ?? '')));
        $destinationAddress = trim((string) (($data['destination_address'] ?? '') ?: ($company?->address ?? '-')));
        $nip = trim((string) (($data['nip'] ?? '') ?: ($user->supervisorProfile?->nip_or_id ?? '')));

        $activityLabel = VisitActivityType::from($data['activity_type'])->label();
        $appName = (string) \App\Models\AppSetting::getValue('app_name', 'SiPKL');
        $wmLines = [
            "{$appName} • KUNJUNGAN ({$activityLabel}) • {$user->name}",
            \Carbon\Carbon::parse($data['visit_date'])->locale('id')->translatedFormat('d M Y')." • {$destinationName}",
        ];
        $stored = $this->fileService->storeUploadedFile($request->file('photo'), 'visits/'.$user->id, $wmLines);

        try {
            $visit = DB::transaction(function () use ($user, $company, $data, $destinationName, $destinationAddress, $nip, $stored) {
                $record = SupervisorVisit::create([
                    'supervisor_id' => $user->id,
                    'company_id' => $company?->id,
                    'activity_type' => $data['activity_type'],
                    'visit_date' => $data['visit_date'],
                    'duration_days' => (int) $data['duration_days'],
                    'nip' => $nip !== '' ? $nip : null,
                    'rank_grade' => ! empty($data['rank_grade']) ? trim($data['rank_grade']) : null,
                    'destination_name' => $destinationName,
                    'destination_address' => $destinationAddress,
                    'issue_city' => trim($data['issue_city']),
                    'activity_report' => trim($data['activity_report']),
                    'photo_path' => $stored['path'],
                    'photo_name' => $stored['original_name'],
                ]);

                AuditLogService::log(
                    'supervisor_visit.created',
                    "{$user->name} mencatat kunjungan ({$record->activity_type->label()}) ke {$destinationName}",
                    $record
                );

                return $record;
            });
        } catch (Throwable $e) {
            $this->fileService->delete($stored['path']);
            throw $e;
        }

        return redirect()->route('supervisor.visits.index')
            ->with('success', "Laporan kunjungan ke {$visit->destination_name} berhasil disimpan. SPPD siap dicetak.");
    }

    public function update(Request $request, SupervisorVisit $visit): RedirectResponse
    {
        Gate::authorize('update', $visit);

        $data = $request->validate([
            'activity_type' => ['required', Rule::in(array_column(VisitActivityType::cases(), 'value'))],
            'visit_date' => ['required', 'date'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:30'],
            'nip' => ['nullable', 'string', 'max:50'],
            'rank_grade' => ['nullable', 'string', 'max:100'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'destination_name' => ['required_without:company_id', 'nullable', 'string', 'max:180'],
            'destination_address' => ['required_without:company_id', 'nullable', 'string', 'max:500'],
            'issue_city' => ['required', 'string', 'max:100'],
            'activity_report' => ['required', 'string', 'min:10', 'max:3000'],
            'photo' => [$visit->photo_path ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'photo.required' => 'Foto dokumentasi kunjungan wajib dilampirkan untuk lampiran SPPD.',
            'photo.image' => 'Lampiran dokumentasi harus berupa file foto (JPG, PNG, atau WebP).',
            'photo.mimes' => 'Lampiran dokumentasi harus berupa file foto (JPG, PNG, atau WebP).',
            'photo.max' => 'Ukuran foto dokumentasi maksimal 10 MB.',
        ]);

        $company = ! empty($data['company_id']) ? Company::find($data['company_id']) : null;
        $destinationName = trim((string) (($data['destination_name'] ?? '') ?: ($company?->name ?? $visit->destination_name)));
        $destinationAddress = trim((string) (($data['destination_address'] ?? '') ?: ($company?->address ?? $visit->destination_address)));

        $newStored = null;
        $oldPhotoPath = null;
        if ($request->hasFile('photo')) {
            $visit->loadMissing('supervisor');
            $activityLabel = VisitActivityType::from($data['activity_type'])->label();
            $appName = (string) \App\Models\AppSetting::getValue('app_name', 'SiPKL');
            $wmLines = [
                "{$appName} • KUNJUNGAN ({$activityLabel}) • ".($visit->supervisor?->name ?? $request->user()->name),
                \Carbon\Carbon::parse($data['visit_date'])->locale('id')->translatedFormat('d M Y')." • {$destinationName}",
            ];
            $newStored = $this->fileService->storeUploadedFile($request->file('photo'), 'visits/'.$visit->supervisor_id, $wmLines);
            $oldPhotoPath = $visit->photo_path;
        }

        try {
            DB::transaction(function () use ($visit, $company, $data, $destinationName, $destinationAddress, $newStored, $request) {
                $updates = [
                    'company_id' => $company?->id,
                    'activity_type' => $data['activity_type'],
                    'visit_date' => $data['visit_date'],
                    'duration_days' => (int) $data['duration_days'],
                    'nip' => ! empty($data['nip']) ? trim($data['nip']) : null,
                    'rank_grade' => ! empty($data['rank_grade']) ? trim($data['rank_grade']) : null,
                    'destination_name' => $destinationName,
                    'destination_address' => $destinationAddress,
                    'issue_city' => trim($data['issue_city']),
                    'activity_report' => trim($data['activity_report']),
                ];

                if ($newStored) {
                    $updates['photo_path'] = $newStored['path'];
                    $updates['photo_name'] = $newStored['original_name'];
                }

                $visit->update($updates);

                AuditLogService::log(
                    'supervisor_visit.updated',
                    "{$request->user()->name} memperbarui laporan kunjungan #{$visit->id} ({$destinationName})",
                    $visit
                );
            });
        } catch (Throwable $e) {
            if ($newStored) {
                $this->fileService->delete($newStored['path']);
            }
            throw $e;
        }

        if ($oldPhotoPath && $newStored) {
            $this->fileService->delete($oldPhotoPath);
        }

        return redirect()->route('supervisor.visits.index')
            ->with('success', 'Laporan kunjungan berhasil diperbarui.');
    }

    public function destroy(Request $request, SupervisorVisit $visit): RedirectResponse
    {
        Gate::authorize('delete', $visit);

        $photoPath = $visit->photo_path;
        $destination = $visit->destination_name;

        $visit->delete();
        $this->fileService->delete($photoPath);

        AuditLogService::log(
            'supervisor_visit.deleted',
            "{$request->user()->name} menghapus laporan kunjungan ke {$destination}"
        );

        return redirect()->route('supervisor.visits.index')
            ->with('success', 'Laporan kunjungan berhasil dihapus.');
    }

    public function sppd(SupervisorVisit $visit): Response
    {
        Gate::authorize('view', $visit);
        $visit->load(['supervisor.supervisorProfile', 'company']);

        $photoDataUri = null;
        if ($visit->photo_path && Storage::disk(PrivateFileService::DISK)->exists($visit->photo_path)) {
            $binary = Storage::disk(PrivateFileService::DISK)->get($visit->photo_path);
            $mime = Storage::disk(PrivateFileService::DISK)->mimeType($visit->photo_path) ?: 'image/jpeg';
            $photoDataUri = 'data:'.$mime.';base64,'.base64_encode($binary);
        }

        $safeSlug = preg_replace('/[^A-Za-z0-9_-]/', '_', $visit->destination_name) ?: 'kunjungan';
        $filename = 'SPPD-'.$safeSlug.'-'.$visit->visit_date->format('Ymd').'.pdf';

        $pdf = Pdf::loadView('supervisor.visits.sppd-pdf', [
            'visit' => $visit,
            'photoDataUri' => $photoDataUri,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }
}
