<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Services\AttendancePhotoCleanupService;
use Illuminate\Console\Command;

class PruneAttendancePhotosCommand extends Command
{
    protected $signature = 'sipkl:prune-attendance-photos {--days= : Override durasi simpan foto (dalam hari)}';

    protected $description = 'Hapus file foto selfie presensi yang lebih lama dari durasi retensi di pengaturan (data presensi tetap utuh)';

    public function handle(AttendancePhotoCleanupService $cleanupService): int
    {
        $daysOption = $this->option('days');
        $days = $daysOption !== null && $daysOption !== ''
            ? (int) $daysOption
            : (int) AppSetting::getValue('attendance_photo_retention_days', '0');

        if ($days <= 0) {
            $this->info('Pembersihan foto otomatis nonaktif (retensi = simpan permanen).');

            return self::SUCCESS;
        }

        $result = $cleanupService->pruneOlderThan($days);
        $freed = AttendancePhotoCleanupService::formatBytes($result['freed_bytes']);

        $this->info("Selesai: {$result['deleted_photos']} foto dari {$result['affected_records']} catatan presensi sebelum {$result['cutoff_date']} dihapus (hemat {$freed}).");

        return self::SUCCESS;
    }
}
