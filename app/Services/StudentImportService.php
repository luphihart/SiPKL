<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Major;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

class StudentImportService
{
    public function __construct(
        private readonly SpreadsheetReader $spreadsheetReader
    ) {}
    public const MAX_ROWS = 1000;

    public const EXPECTED_HEADERS = [
        'name',
        'email',
        'nis',
        'nisn',
        'major_code',
        'class_name',
        'gender',
        'phone',
        'password',
    ];

    /**
     * Import siswa dari file XLSX atau CSV hingga 1.000 baris dengan validasi all-or-nothing.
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

        // Preload referensi untuk validasi cepat & akurat (utamakan kelas aktif)
        $majorsByCode = Major::query()->get()->keyBy(fn (Major $m) => strtoupper(trim($m->code)));
        $classes = SchoolClass::query()->orderByDesc('is_active')->orderByDesc('id')->get();
        $existingEmails = User::query()->pluck('email')->map(fn ($e) => strtolower(trim($e)))->flip()->all();
        $existingNis = StudentProfile::query()->pluck('nis')->map(fn ($n) => trim($n))->flip()->all();
        $existingNisn = StudentProfile::query()->whereNotNull('nisn')->pluck('nisn')->map(fn ($n) => trim($n))->flip()->all();

        $seenEmails = [];
        $seenNis = [];
        $seenNisn = [];
        $validatedRows = [];
        $errors = [];

        foreach ($rows as $entry) {
            $rowNumber = $entry['row_number'];
            $data = $entry['data'];
            $rowErrors = [];

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150'],
                'nis' => ['required', 'string', 'max:30'],
                'nisn' => ['nullable', 'string', 'max:30'],
                'major_code' => ['required', 'string', 'max:20'],
                'class_name' => ['required', 'string', 'max:60'],
                'gender' => ['nullable', 'in:L,P,l,p'],
                'phone' => ['nullable', 'string', 'max:30'],
                'password' => ['nullable', 'string', 'min:6', 'max:100'],
            ], [
                'name.required' => 'Nama wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'nis.required' => 'NIS wajib diisi.',
                'major_code.required' => 'Kode jurusan (major_code) wajib diisi.',
                'class_name.required' => 'Nama kelas (class_name) wajib diisi.',
                'gender.in' => 'Jenis kelamin harus L atau P.',
                'password.min' => 'Kata sandi minimal 6 karakter.',
            ]);

            if ($validator->fails()) {
                $rowErrors = array_merge($rowErrors, $validator->errors()->all());
            }

            $email = strtolower(trim((string) ($data['email'] ?? '')));
            $nis = trim((string) ($data['nis'] ?? ''));
            $nisn = trim((string) ($data['nisn'] ?? ''));
            $majorCode = strtoupper(trim((string) ($data['major_code'] ?? '')));
            $className = trim((string) ($data['class_name'] ?? ''));

            if ($email !== '') {
                if (isset($existingEmails[$email])) {
                    $rowErrors[] = "Email '{$email}' sudah terdaftar di sistem.";
                } elseif (isset($seenEmails[$email])) {
                    $rowErrors[] = "Email '{$email}' duplikat di dalam file (baris {$seenEmails[$email]}).";
                } else {
                    $seenEmails[$email] = $rowNumber;
                }
            }

            if ($nis !== '') {
                if (isset($existingNis[$nis])) {
                    $rowErrors[] = "NIS '{$nis}' sudah terdaftar di sistem.";
                } elseif (isset($seenNis[$nis])) {
                    $rowErrors[] = "NIS '{$nis}' duplikat di dalam file (baris {$seenNis[$nis]}).";
                } else {
                    $seenNis[$nis] = $rowNumber;
                }
            }

            if ($nisn !== '') {
                if (isset($existingNisn[$nisn])) {
                    $rowErrors[] = "NISN '{$nisn}' sudah terdaftar di sistem.";
                } elseif (isset($seenNisn[$nisn])) {
                    $rowErrors[] = "NISN '{$nisn}' duplikat di dalam file (baris {$seenNisn[$nisn]}).";
                } else {
                    $seenNisn[$nisn] = $rowNumber;
                }
            }

            $major = $majorsByCode->get($majorCode);
            $schoolClass = null;

            if ($majorCode !== '' && ! $major) {
                $rowErrors[] = "Kode jurusan '{$majorCode}' tidak ditemukan.";
            } elseif ($major && $className !== '') {
                $schoolClass = $classes->first(function (SchoolClass $c) use ($major, $className) {
                    return (int) $c->major_id === (int) $major->id
                        && strcasecmp(trim($c->name), $className) === 0;
                });

                if (! $schoolClass) {
                    $rowErrors[] = "Kelas '{$className}' tidak ditemukan pada jurusan '{$majorCode}'.";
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
                    'email' => $email,
                    'nis' => $nis,
                    'nisn' => $nisn !== '' ? $nisn : null,
                    'major_id' => $major->id,
                    'school_class_id' => $schoolClass->id,
                    'gender' => ! empty($data['gender']) ? strtoupper(trim((string) $data['gender'])) : null,
                    'phone' => ! empty($data['phone']) ? trim((string) $data['phone']) : null,
                    'password' => ! empty($data['password']) ? (string) $data['password'] : $nis,
                ];
            }
        }

        // All-or-nothing: jika ada 1 saja error, batalkan seluruh import
        if (! empty($errors)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'errors' => $errors,
            ];
        }

        DB::transaction(function () use ($validatedRows) {
            foreach ($validatedRows as $row) {
                $user = User::create([
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'password' => $row['password'],
                    'role' => UserRole::Student,
                    'phone' => $row['phone'],
                    'is_active' => true,
                ]);

                StudentProfile::create([
                    'user_id' => $user->id,
                    'nis' => $row['nis'],
                    'nisn' => $row['nisn'],
                    'major_id' => $row['major_id'],
                    'school_class_id' => $row['school_class_id'],
                    'gender' => $row['gender'],
                ]);
            }
        });

        AuditLogService::log(
            'students.import',
            'Import massal '.count($validatedRows).' siswa berhasil (all-or-nothing)',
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

    /**
     * Buat file template XLSX sementara untuk diunduh admin.
     */
    public function generateTemplateXlsx(): string
    {
        $tmpPath = storage_path('app/private/tmp_student_import_'.Str::random(12).'.xlsx');
        if (! is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0755, true);
        }

        $writer = new XlsxWriter;
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues(self::EXPECTED_HEADERS));
        $writer->addRow(Row::fromValues([
            'Ahmad Pratama',
            'ahmad.pratama@siswa.sch.id',
            '24251001',
            '0081234567',
            'RPL',
            'XI RPL 1',
            'L',
            '081234567890',
            'password123',
        ]));
        $writer->close();

        return $tmpPath;
    }
}
