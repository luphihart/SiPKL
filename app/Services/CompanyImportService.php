<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

class CompanyImportService
{
    public function __construct(
        private readonly SpreadsheetReader $spreadsheetReader
    ) {}
    public const MAX_ROWS = 1000;

    public const EXPECTED_HEADERS = [
        'name',
        'industry_type',
        'address',
        'phone',
        'email',
        'contact_person',
        'latitude',
        'longitude',
        'radius_meters',
        'max_gps_accuracy_meters',
    ];

    /**
     * Import perusahaan dari file XLSX atau CSV hingga 1.000 baris dengan validasi all-or-nothing.
     *
     * @return array{success: bool, imported_count: int, errors: array<int, array{row: int, messages: array<int, string>}>}
     */
    public function import(UploadedFile $file, User $actor): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv'], true)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'errors' => [['row' => 0, 'messages' => ['Format file harus XLSX atau CSV.']]],
            ];
        }

        try {
            $rows = $this->spreadsheetReader->readRows($file->getRealPath(), $ext);
        } catch (Throwable) {
            return [
                'success' => false,
                'imported_count' => 0,
                'errors' => [['row' => 0, 'messages' => ['Berkas tidak dapat dibaca. Pastikan berkas XLSX/CSV valid dan tidak rusak.']]],
            ];
        }

        if (empty($rows)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'errors' => [['row' => 0, 'messages' => ['File kosong atau tidak memiliki baris data.']]],
            ];
        }

        if (count($rows) > self::MAX_ROWS) {
            return [
                'success' => false,
                'imported_count' => 0,
                'errors' => [['row' => 0, 'messages' => ['Jumlah baris melebihi batas maksimum '.self::MAX_ROWS.' baris (terdeteksi '.count($rows).' baris).']]],
            ];
        }

        $existingNames = Company::query()
            ->pluck('name')
            ->map(fn ($n) => mb_strtolower(trim($n)))
            ->flip()
            ->all();

        $seenNames = [];
        $validatedRows = [];
        $errors = [];

        foreach ($rows as $entry) {
            $rowNumber = $entry['row_number'];
            $data = $entry['data'];
            $rowErrors = [];

            // Default radius & max accuracy bila kosong
            if (! isset($data['radius_meters']) || $data['radius_meters'] === '') {
                $data['radius_meters'] = 150;
            }
            if (! isset($data['max_gps_accuracy_meters']) || $data['max_gps_accuracy_meters'] === '') {
                $data['max_gps_accuracy_meters'] = 150;
            }

            $validator = Validator::make($data, [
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
            ], [
                'name.required' => 'Nama perusahaan (name) wajib diisi.',
                'address.required' => 'Alamat (address) wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'latitude.required' => 'Latitude wajib diisi.',
                'latitude.numeric' => 'Latitude harus berupa angka desimal.',
                'latitude.between' => 'Latitude harus antara -90 sampai 90.',
                'longitude.required' => 'Longitude wajib diisi.',
                'longitude.numeric' => 'Longitude harus berupa angka desimal.',
                'longitude.between' => 'Longitude harus antara -180 sampai 180.',
                'radius_meters.integer' => 'Radius (radius_meters) harus berupa angka bulat (10-5000).',
                'max_gps_accuracy_meters.integer' => 'Maks akurasi GPS (max_gps_accuracy_meters) harus angka bulat (10-1000).',
            ]);

            if ($validator->fails()) {
                $rowErrors = array_merge($rowErrors, $validator->errors()->all());
            }

            $nameKey = mb_strtolower(trim((string) ($data['name'] ?? '')));
            if ($nameKey !== '') {
                if (isset($existingNames[$nameKey])) {
                    $rowErrors[] = "Perusahaan '{$data['name']}' sudah terdaftar di sistem.";
                } elseif (isset($seenNames[$nameKey])) {
                    $rowErrors[] = "Perusahaan '{$data['name']}' duplikat di dalam file (baris {$seenNames[$nameKey]}).";
                } else {
                    $seenNames[$nameKey] = $rowNumber;
                }
            }

            if (! empty($rowErrors)) {
                $errors[] = [
                    'row' => $rowNumber,
                    'messages' => array_values(array_unique($rowErrors)),
                ];
            } else {
                $validatedRows[] = [
                    'name' => trim((string) $data['name']),
                    'industry_type' => ! empty($data['industry_type']) ? trim((string) $data['industry_type']) : null,
                    'address' => trim((string) $data['address']),
                    'phone' => ! empty($data['phone']) ? trim((string) $data['phone']) : null,
                    'email' => ! empty($data['email']) ? strtolower(trim((string) $data['email'])) : null,
                    'contact_person' => ! empty($data['contact_person']) ? trim((string) $data['contact_person']) : null,
                    'latitude' => (float) $data['latitude'],
                    'longitude' => (float) $data['longitude'],
                    'radius_meters' => (int) $data['radius_meters'],
                    'max_gps_accuracy_meters' => (int) $data['max_gps_accuracy_meters'],
                    'is_active' => true,
                ];
            }
        }

        if (! empty($errors)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'errors' => $errors,
            ];
        }

        DB::transaction(function () use ($validatedRows) {
            foreach ($validatedRows as $row) {
                Company::create($row);
            }
        });

        AuditLogService::log(
            'companies.import',
            'Import massal '.count($validatedRows).' perusahaan berhasil (all-or-nothing)',
            null,
            null,
            ['imported_count' => count($validatedRows), 'filename' => $file->getClientOriginalName()],
            $actor->id
        );

        return [
            'success' => true,
            'imported_count' => count($validatedRows),
            'errors' => [],
        ];
    }

    public function generateTemplateXlsx(): string
    {
        $tmpPath = storage_path('app/private/tmp_company_import_'.Str::random(12).'.xlsx');
        if (! is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0755, true);
        }

        $writer = new XlsxWriter;
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues(self::EXPECTED_HEADERS));
        $writer->addRow(Row::fromValues([
            'PT Teknologi Maju Bersama',
            'Teknologi Informasi',
            'Jl. Kuningan Raya No. 10, Jakarta Selatan',
            '(021) 555-8899',
            'hrd@tekmaju.co.id',
            'Siti Rahmawati',
            '-6.2241000',
            '106.8326000',
            '150',
            '120',
        ]));
        $writer->close();

        return $tmpPath;
    }
}
