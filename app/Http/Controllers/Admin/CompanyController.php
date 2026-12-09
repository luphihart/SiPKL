<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\AuditLogService;
use App\Services\CompanyImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyImportService $importService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $companies = Company::query()
            ->withCount('placements')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('industry_type', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.companies.index', [
            'companies' => $companies,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeCoordinates($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'industry_type' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'max_gps_accuracy_meters' => ['required', 'integer', 'min:10', 'max:1000'],
        ]);

        $data['latitude'] = round((float) $data['latitude'], 7);
        $data['longitude'] = round((float) $data['longitude'], 7);

        $company = Company::create(array_merge($data, ['is_active' => true]));
        AuditLogService::log('company.created', "Admin menambahkan perusahaan {$company->name}", $company);

        return back()->with('success', "Perusahaan {$company->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $this->normalizeCoordinates($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'industry_type' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'max_gps_accuracy_meters' => ['required', 'integer', 'min:10', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['latitude'] = round((float) $data['latitude'], 7);
        $data['longitude'] = round((float) $data['longitude'], 7);

        $company->update(array_merge($data, ['is_active' => $request->boolean('is_active')]));
        AuditLogService::log('company.updated', "Admin memperbarui perusahaan {$company->name}", $company);

        return redirect()->route('admin.companies.index')->with('success', "Perusahaan {$company->name} berhasil diperbarui.");
    }

    private function normalizeCoordinates(Request $request): void
    {
        $lat = trim((string) $request->input('latitude', ''));
        $lng = trim((string) $request->input('longitude', ''));

        // Jika pengguna menempelkan pasangan "lat, lng" sekaligus ke kolom latitude
        if (preg_match('/^(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)$/', $lat, $m)) {
            $lat = $m[1];
            $lng = $m[2];
        } else {
            $lat = str_replace(',', '.', $lat);
            $lng = str_replace(',', '.', $lng);
        }

        $request->merge([
            'latitude' => $lat,
            'longitude' => $lng,
        ]);
    }

    public function destroy(Company $company): RedirectResponse
    {
        $name = $company->name;
        $company->delete();
        AuditLogService::log('company.deleted', "Admin menghapus perusahaan {$name}");

        return redirect()->route('admin.companies.index')->with('success', 'Perusahaan berhasil dihapus.');
    }

    public function importStore(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih file XLSX atau CSV terlebih dahulu.',
        ]);

        $result = $this->importService->import($request->file('file'), $request->user());

        if (! $result['success']) {
            return back()
                ->with('error', 'Import perusahaan dibatalkan (all-or-nothing) karena ditemukan kesalahan pada berkas.')
                ->with('company_import_errors', $result['errors']);
        }

        return redirect()->route('admin.companies.index')
            ->with('success', "Berhasil mengimpor {$result['imported_count']} perusahaan mitra baru.");
    }

    public function importTemplate(): BinaryFileResponse
    {
        $path = $this->importService->generateTemplateXlsx();

        return response()->download($path, 'template_import_perusahaan_sipkl.xlsx')->deleteFileAfterSend(true);
    }
}
