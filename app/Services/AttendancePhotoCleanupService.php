<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class AttendancePhotoCleanupService
{
    public function __construct(
        private readonly PrivateFileService $fileService
    ) {}

    /**
     * Ringkasan jumlah foto selfie presensi tersimpan, perkiraan ruang disk,
     * dan jumlah foto yang sudah melewati batas retensi hari tertentu.
     *
     * @return array{total_photos: int, total_bytes: int, expired_photos: int, cutoff_date: string|null}
     */
    public function getStats(int $retentionDays): array
    {
        $cutoff = $retentionDays > 0 ? now()->subDays($retentionDays)->toDateString() : null;
        $disk = Storage::disk(PrivateFileService::DISK);

        $totalPhotos = 0;
        $totalBytes = 0;
        $expiredPhotos = 0;

        Attendance::query()
            ->where(function ($q) {
                $q->whereNotNull('check_in_photo_path')
                    ->orWhereNotNull('check_out_photo_path');
            })
            ->select(['id', 'attendance_date', 'check_in_photo_path', 'check_out_photo_path'])
            ->chunkById(200, function ($rows) use ($cutoff, $disk, &$totalPhotos, &$totalBytes, &$expiredPhotos) {
                foreach ($rows as $att) {
                    $isExpired = $cutoff !== null && $att->attendance_date->toDateString() < $cutoff;
                    foreach ([$att->check_in_photo_path, $att->check_out_photo_path] as $path) {
                        if (! $path) {
                            continue;
                        }
                        $totalPhotos++;
                        if ($isExpired) {
                            $expiredPhotos++;
                        }
                        if ($disk->exists($path)) {
                            $totalBytes += (int) $disk->size($path);
                        }
                    }
                }
            });

        return [
            'total_photos' => $totalPhotos,
            'total_bytes' => $totalBytes,
            'expired_photos' => $expiredPhotos,
            'cutoff_date' => $cutoff,
        ];
    }

    /**
     * Hapus file foto selfie presensi yang lebih lama dari $days hari.
     * Data riwayat presensi (tanggal, jam masuk/pulang, status, koordinat) tetap utuh.
     *
     * @return array{deleted_photos: int, affected_records: int, freed_bytes: int, cutoff_date: string}
     */
    public function pruneOlderThan(int $days, ?User $actor = null): array
    {
        $cutoffDate = now()->subDays(max(1, $days))->toDateString();
        $disk = Storage::disk(PrivateFileService::DISK);

        $deletedPhotos = 0;
        $affectedRecords = 0;
        $freedBytes = 0;

        Attendance::query()
            ->whereDate('attendance_date', '<', $cutoffDate)
            ->where(function ($q) {
                $q->whereNotNull('check_in_photo_path')
                    ->orWhereNotNull('check_out_photo_path');
            })
            ->chunkById(100, function ($rows) use ($disk, &$deletedPhotos, &$affectedRecords, &$freedBytes) {
                foreach ($rows as $att) {
                    $updates = [];

                    if ($att->check_in_photo_path) {
                        if ($disk->exists($att->check_in_photo_path)) {
                            $freedBytes += (int) $disk->size($att->check_in_photo_path);
                        }
                        $this->fileService->delete($att->check_in_photo_path);
                        $updates['check_in_photo_path'] = null;
                        $deletedPhotos++;
                    }

                    if ($att->check_out_photo_path) {
                        if ($disk->exists($att->check_out_photo_path)) {
                            $freedBytes += (int) $disk->size($att->check_out_photo_path);
                        }
                        $this->fileService->delete($att->check_out_photo_path);
                        $updates['check_out_photo_path'] = null;
                        $deletedPhotos++;
                    }

                    if (! empty($updates)) {
                        $att->update($updates);
                        $affectedRecords++;
                    }
                }
            });

        if ($deletedPhotos > 0) {
            $freedMb = round($freedBytes / (1024 * 1024), 2);
            $actorLabel = $actor ? "Admin {$actor->name}" : 'Sistem (terjadwal)';
            AuditLogService::log(
                'attendance.photos_pruned',
                "{$actorLabel} membersihkan {$deletedPhotos} foto selfie presensi lebih lama dari {$days} hari (sebelum {$cutoffDate}, hemat {$freedMb} MB).",
                null,
                null,
                [
                    'retention_days' => $days,
                    'cutoff_date' => $cutoffDate,
                    'deleted_photos' => $deletedPhotos,
                    'affected_records' => $affectedRecords,
                    'freed_bytes' => $freedBytes,
                ],
                $actor?->id
            );
        }

        return [
            'deleted_photos' => $deletedPhotos,
            'affected_records' => $affectedRecords,
            'freed_bytes' => $freedBytes,
            'cutoff_date' => $cutoffDate,
        ];
    }

    /**
     * Kemas seluruh foto selfie presensi dalam rentang waktu tertentu ke file ZIP sementara.
     * Penamaan berkas di dalam ZIP: NIS-Nama-tanggal bulan tahun-Masuk/Pulang.jpg
     *
     * @return array{zip_path: string, download_name: string, photo_count: int}|null
     */
    public function createPhotosZip(?Carbon $startDate, ?Carbon $endDate, ?User $actor = null): ?array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia di server.');
        }

        $disk = Storage::disk(PrivateFileService::DISK);

        $query = Attendance::query()
            ->with(['student.studentProfile'])
            ->where(function ($q) {
                $q->whereNotNull('check_in_photo_path')
                    ->orWhereNotNull('check_out_photo_path');
            })
            ->when($startDate, fn ($q) => $q->whereDate('attendance_date', '>=', $startDate->toDateString()))
            ->when($endDate, fn ($q) => $q->whereDate('attendance_date', '<=', $endDate->toDateString()))
            ->orderBy('attendance_date')
            ->orderBy('id');

        $tmpDir = storage_path('app/private/tmp');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }

        $zipPath = $tmpDir.DIRECTORY_SEPARATOR.'foto-presensi-'.now()->format('Ymd_His').'_'.Str::random(8).'.zip';
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip ZIP sementara.');
        }

        $photoCount = 0;
        $usedNames = [];

        try {
            $query->chunk(100, function ($rows) use ($disk, $zip, &$photoCount, &$usedNames) {
                foreach ($rows as $att) {
                    $items = [
                        'check_in' => $att->check_in_photo_path,
                        'check_out' => $att->check_out_photo_path,
                    ];

                    foreach ($items as $type => $path) {
                        if (! $path || ! $disk->exists($path)) {
                            continue;
                        }

                        $binary = $disk->get($path);
                        if (! is_string($binary) || $binary === '') {
                            continue;
                        }

                        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg');
                        $baseName = $this->buildArchiveBaseName($att, $type);
                        $entryName = "{$baseName}.{$ext}";

                        $suffix = 2;
                        while (isset($usedNames[mb_strtolower($entryName)])) {
                            $entryName = "{$baseName} ({$suffix}).{$ext}";
                            $suffix++;
                        }
                        $usedNames[mb_strtolower($entryName)] = true;

                        $zip->addFromString($entryName, $binary);
                        $photoCount++;
                    }
                }
            });
        } finally {
            $zip->close();
        }

        if ($photoCount === 0) {
            @unlink($zipPath);

            return null;
        }

        $rangeLabel = ($startDate && $endDate)
            ? $startDate->format('Y-m-d').'_sd_'.$endDate->format('Y-m-d')
            : 'semua-'.now()->format('Y-m-d');
        $downloadName = "foto-presensi-{$rangeLabel}.zip";

        if ($actor) {
            AuditLogService::log(
                'attendance.photos_exported',
                "Admin {$actor->name} mengunduh arsip {$photoCount} foto selfie presensi ({$rangeLabel}).",
                null,
                null,
                [
                    'start_date' => $startDate?->toDateString(),
                    'end_date' => $endDate?->toDateString(),
                    'photo_count' => $photoCount,
                ],
                $actor->id
            );
        }

        return [
            'zip_path' => $zipPath,
            'download_name' => $downloadName,
            'photo_count' => $photoCount,
        ];
    }

    private function buildArchiveBaseName(Attendance $attendance, string $type): string
    {
        $rawNis = trim((string) ($attendance->student?->studentProfile?->nis ?? 'TANPA-NIS'));
        $rawName = trim((string) ($attendance->student?->name ?? 'Siswa'));
        $dateLabel = $attendance->attendance_date->locale('id')->translatedFormat('d F Y');
        $typeLabel = $type === 'check_in' ? 'Masuk' : 'Pulang';

        $cleanPart = static function (string $value, string $fallback): string {
            $sanitized = preg_replace('/[\\\\\/:*?"<>|\r\n\t]+/', ' ', $value) ?? '';
            $sanitized = trim(preg_replace('/\s+/', ' ', $sanitized) ?? '');
            $sanitized = trim($sanitized, ". \t\n\r\0\x0B");

            return $sanitized !== '' ? $sanitized : $fallback;
        };

        $nis = $cleanPart($rawNis, 'TANPA-NIS');
        $name = $cleanPart($rawName, 'Siswa');

        return "{$nis}-{$name}-{$dateLabel}-{$typeLabel}";
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
