<?php

namespace App\Services;

use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class NationalHolidaySyncService
{
    /**
     * Sinkronisasi hari libur nasional Indonesia untuk tahun tertentu.
     * Mencoba API publik terlebih dahulu, lalu otomatis fallback ke dataset resmi SKB 3 Menteri bawaan
     * jika server offline atau API sedang tidak dapat dijangkau.
     *
     * @return array{success: bool, source: string, created: int, updated: int, total: int, message: string}
     */
    public function sync(int $year, bool $includeCollectiveLeave = false): array
    {
        $source = '';
        $items = $this->fetchFromOnlineApis($year, $includeCollectiveLeave, $source);

        if (empty($items)) {
            $items = $this->getBuiltInIndonesianHolidays($year, $includeCollectiveLeave);
            $source = 'Kalender Resmi SKB 3 Menteri (Bawaan)';
        }

        if (empty($items)) {
            return [
                'success' => false,
                'source' => '',
                'created' => 0,
                'updated' => 0,
                'total' => 0,
                'message' => "Gagal mengambil data hari libur nasional tahun {$year}. Periksa koneksi internet Anda lalu coba lagi.",
            ];
        }

        // Deduplikasi berdasarkan tanggal (gabungkan keterangan jika ada 2 peringatan di tanggal yang sama)
        $byDate = [];
        foreach ($items as $item) {
            $date = $item['date'];
            $name = trim($item['name']);
            if ($name === '') {
                continue;
            }
            if (isset($byDate[$date])) {
                if (! str_contains(mb_strtolower($byDate[$date]), mb_strtolower($name))) {
                    $byDate[$date] .= ' / '.$name;
                }
            } else {
                $byDate[$date] = $name;
            }
        }
        ksort($byDate);

        $created = 0;
        $updated = 0;
        $unchanged = 0;

        DB::transaction(function () use ($byDate, &$created, &$updated, &$unchanged) {
            foreach ($byDate as $date => $name) {
                $name = mb_substr($name, 0, 150);

                $existing = Holiday::query()
                    ->whereDate('date', $date)
                    ->where('scope', 'national')
                    ->whereNull('company_id')
                    ->first();

                if ($existing) {
                    if ($existing->name !== $name) {
                        $existing->update(['name' => $name]);
                        $updated++;
                    } else {
                        $unchanged++;
                    }
                } else {
                    Holiday::create([
                        'date' => $date,
                        'name' => $name,
                        'scope' => 'national',
                        'company_id' => null,
                    ]);
                    $created++;
                }
            }
        });

        $total = count($byDate);

        return [
            'success' => true,
            'source' => $source,
            'created' => $created,
            'updated' => $updated,
            'total' => $total,
            'message' => "Sinkronisasi hari libur nasional tahun {$year} selesai ({$total} tanggal: {$created} baru, {$updated} diperbarui, {$unchanged} sudah sesuai).",
        ];
    }

    /**
     * @return array<int, array{date: string, name: string}>
     */
    private function fetchFromOnlineApis(int $year, bool $includeCollectiveLeave, string &$source): array
    {
        // 1. api-harilibur.vercel.app (Indonesia)
        try {
            $response = Http::timeout(3)->acceptJson()->get("https://api-harilibur.vercel.app/api?year={$year}");
            if ($response->successful() && is_array($response->json())) {
                $parsed = [];
                foreach ($response->json() as $row) {
                    if (! is_array($row) || empty($row['holiday_date']) || empty($row['holiday_name'])) {
                        continue;
                    }
                    $isNational = (bool) ($row['is_national_holiday'] ?? true);
                    if (! $includeCollectiveLeave && ! $isNational) {
                        continue;
                    }
                    $date = $this->normalizeDateForYear((string) $row['holiday_date'], $year);
                    if ($date) {
                        $parsed[] = ['date' => $date, 'name' => trim((string) $row['holiday_name'])];
                    }
                }
                if (! empty($parsed)) {
                    $source = 'API Hari Libur Nasional Indonesia';

                    return $parsed;
                }
            }
        } catch (Throwable) {
            // Lanjut ke sumber berikutnya
        }

        // 2. dayoffapi.vercel.app (Indonesia)
        try {
            $response = Http::timeout(3)->acceptJson()->get("https://dayoffapi.vercel.app/api?year={$year}");
            if ($response->successful() && is_array($response->json())) {
                $parsed = [];
                foreach ($response->json() as $row) {
                    if (! is_array($row) || empty($row['tanggal']) || empty($row['keterangan'])) {
                        continue;
                    }
                    $isCuti = (bool) ($row['is_cuti'] ?? false);
                    if (! $includeCollectiveLeave && $isCuti) {
                        continue;
                    }
                    $date = $this->normalizeDateForYear((string) $row['tanggal'], $year);
                    if ($date) {
                        $parsed[] = ['date' => $date, 'name' => trim((string) $row['keterangan'])];
                    }
                }
                if (! empty($parsed)) {
                    $source = 'DayOff API Indonesia';

                    return $parsed;
                }
            }
        } catch (Throwable) {
            // Lanjut ke sumber berikutnya
        }

        // 3. Nager.Date Public Holidays API (ID)
        try {
            $response = Http::timeout(3)->acceptJson()->get("https://date.nager.at/api/v3/PublicHolidays/{$year}/ID");
            if ($response->successful() && is_array($response->json())) {
                $parsed = [];
                foreach ($response->json() as $row) {
                    if (! is_array($row) || empty($row['date'])) {
                        continue;
                    }
                    $date = $this->normalizeDateForYear((string) $row['date'], $year);
                    $name = trim((string) ($row['localName'] ?? $row['name'] ?? ''));
                    if ($date && $name !== '') {
                        $parsed[] = ['date' => $date, 'name' => $name];
                    }
                }
                if (! empty($parsed)) {
                    if ($includeCollectiveLeave) {
                        $parsed = array_merge($parsed, $this->getBuiltInCollectiveLeave($year));
                    }
                    $source = 'Nager.Date Public Holidays (ID)';

                    return $parsed;
                }
            }
        } catch (Throwable) {
            // Fallback ke dataset bawaan
        }

        return [];
    }

    private function normalizeDateForYear(string $rawDate, int $year): ?string
    {
        try {
            $parsed = Carbon::parse($rawDate);
            if ((int) $parsed->year !== $year) {
                return null;
            }

            return $parsed->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Dataset resmi Hari Libur Nasional & Cuti Bersama Indonesia (SKB 3 Menteri) sebagai fallback offline.
     *
     * @return array<int, array{date: string, name: string}>
     */
    private function getBuiltInIndonesianHolidays(int $year, bool $includeCollectiveLeave): array
    {
        $national = [
            2025 => [
                ['date' => '2025-01-01', 'name' => 'Tahun Baru 2025 Masehi'],
                ['date' => '2025-01-27', 'name' => 'Isra Mikraj Nabi Muhammad SAW'],
                ['date' => '2025-01-29', 'name' => 'Tahun Baru Imlek 2576 Kongzili'],
                ['date' => '2025-03-29', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1947)'],
                ['date' => '2025-03-31', 'name' => 'Hari Raya Idulfitri 1446 Hijriah'],
                ['date' => '2025-04-01', 'name' => 'Hari Raya Idulfitri 1446 Hijriah'],
                ['date' => '2025-04-18', 'name' => 'Wafat Yesus Kristus'],
                ['date' => '2025-04-20', 'name' => 'Kebangkitan Yesus Kristus (Paskah)'],
                ['date' => '2025-05-01', 'name' => 'Hari Buruh Internasional'],
                ['date' => '2025-05-12', 'name' => 'Hari Raya Waisak 2569 BE'],
                ['date' => '2025-05-29', 'name' => 'Kenaikan Yesus Kristus'],
                ['date' => '2025-06-01', 'name' => 'Hari Lahir Pancasila'],
                ['date' => '2025-06-06', 'name' => 'Hari Raya Iduladha 1446 Hijriah'],
                ['date' => '2025-06-27', 'name' => '1 Muharam Tahun Baru Islam 1447 Hijriah'],
                ['date' => '2025-08-17', 'name' => 'Proklamasi Kemerdekaan RI'],
                ['date' => '2025-09-05', 'name' => 'Maulid Nabi Muhammad SAW'],
                ['date' => '2025-12-25', 'name' => 'Kelahiran Yesus Kristus (Natal)'],
            ],
            2026 => [
                ['date' => '2026-01-01', 'name' => 'Tahun Baru 2026 Masehi'],
                ['date' => '2026-01-16', 'name' => 'Isra Mikraj Nabi Muhammad SAW'],
                ['date' => '2026-02-17', 'name' => 'Tahun Baru Imlek 2577 Kongzili'],
                ['date' => '2026-03-19', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)'],
                ['date' => '2026-03-21', 'name' => 'Hari Raya Idulfitri 1447 Hijriah'],
                ['date' => '2026-03-22', 'name' => 'Hari Raya Idulfitri 1447 Hijriah'],
                ['date' => '2026-04-03', 'name' => 'Wafat Yesus Kristus'],
                ['date' => '2026-04-05', 'name' => 'Kebangkitan Yesus Kristus (Paskah)'],
                ['date' => '2026-05-01', 'name' => 'Hari Buruh Internasional'],
                ['date' => '2026-05-14', 'name' => 'Kenaikan Yesus Kristus'],
                ['date' => '2026-05-27', 'name' => 'Hari Raya Iduladha 1447 Hijriah'],
                ['date' => '2026-05-31', 'name' => 'Hari Raya Waisak 2570 BE'],
                ['date' => '2026-06-01', 'name' => 'Hari Lahir Pancasila'],
                ['date' => '2026-06-16', 'name' => '1 Muharam Tahun Baru Islam 1448 Hijriah'],
                ['date' => '2026-08-17', 'name' => 'Proklamasi Kemerdekaan RI'],
                ['date' => '2026-08-25', 'name' => 'Maulid Nabi Muhammad SAW'],
                ['date' => '2026-12-25', 'name' => 'Kelahiran Yesus Kristus (Natal)'],
            ],
            2027 => [
                ['date' => '2027-01-01', 'name' => 'Tahun Baru 2027 Masehi'],
                ['date' => '2027-01-05', 'name' => 'Isra Mikraj Nabi Muhammad SAW 1448 H'],
                ['date' => '2027-02-06', 'name' => 'Tahun Baru Imlek 2578 Kongzili'],
                ['date' => '2027-03-08', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)'],
                ['date' => '2027-03-10', 'name' => 'Hari Raya Idulfitri 1448 Hijriah'],
                ['date' => '2027-03-11', 'name' => 'Hari Raya Idulfitri 1448 Hijriah'],
                ['date' => '2027-03-26', 'name' => 'Wafat Yesus Kristus'],
                ['date' => '2027-03-28', 'name' => 'Kebangkitan Yesus Kristus (Paskah)'],
                ['date' => '2027-05-01', 'name' => 'Hari Buruh Internasional'],
                ['date' => '2027-05-06', 'name' => 'Kenaikan Yesus Kristus'],
                ['date' => '2027-05-17', 'name' => 'Hari Raya Iduladha 1448 Hijriah'],
                ['date' => '2027-05-20', 'name' => 'Hari Raya Waisak 2571 BE'],
                ['date' => '2027-06-01', 'name' => 'Hari Lahir Pancasila'],
                ['date' => '2027-06-06', 'name' => '1 Muharam Tahun Baru Islam 1449 Hijriah'],
                ['date' => '2027-08-15', 'name' => 'Maulid Nabi Muhammad SAW'],
                ['date' => '2027-08-17', 'name' => 'Proklamasi Kemerdekaan RI'],
                ['date' => '2027-12-25', 'name' => 'Kelahiran Yesus Kristus (Natal)'],
                ['date' => '2027-12-26', 'name' => 'Isra Mikraj Nabi Muhammad SAW 1449 H'],
            ],
        ];

        $result = $national[$year] ?? [];

        if ($includeCollectiveLeave) {
            $result = array_merge($result, $this->getBuiltInCollectiveLeave($year));
        }

        return $result;
    }

    /**
     * @return array<int, array{date: string, name: string}>
     */
    private function getBuiltInCollectiveLeave(int $year): array
    {
        $collective = [
            2025 => [
                ['date' => '2025-01-28', 'name' => 'Cuti Bersama Tahun Baru Imlek 2576 Kongzili'],
                ['date' => '2025-03-28', 'name' => 'Cuti Bersama Hari Suci Nyepi'],
                ['date' => '2025-04-02', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1446 H'],
                ['date' => '2025-04-03', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1446 H'],
                ['date' => '2025-04-04', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1446 H'],
                ['date' => '2025-04-07', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1446 H'],
                ['date' => '2025-05-13', 'name' => 'Cuti Bersama Hari Raya Waisak 2569 BE'],
                ['date' => '2025-05-30', 'name' => 'Cuti Bersama Kenaikan Yesus Kristus'],
                ['date' => '2025-06-09', 'name' => 'Cuti Bersama Hari Raya Iduladha 1446 H'],
                ['date' => '2025-12-26', 'name' => 'Cuti Bersama Hari Raya Natal'],
            ],
            2026 => [
                ['date' => '2026-02-16', 'name' => 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili'],
                ['date' => '2026-03-18', 'name' => 'Cuti Bersama Hari Suci Nyepi'],
                ['date' => '2026-03-20', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1447 H'],
                ['date' => '2026-03-23', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1447 H'],
                ['date' => '2026-03-24', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1447 H'],
                ['date' => '2026-05-15', 'name' => 'Cuti Bersama Kenaikan Yesus Kristus'],
                ['date' => '2026-05-28', 'name' => 'Cuti Bersama Hari Raya Iduladha 1447 H'],
                ['date' => '2026-12-24', 'name' => 'Cuti Bersama Hari Raya Natal'],
            ],
            2027 => [
                ['date' => '2027-02-05', 'name' => 'Cuti Bersama Tahun Baru Imlek 2578 Kongzili'],
                ['date' => '2027-03-09', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1448 H'],
                ['date' => '2027-03-12', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1448 H'],
                ['date' => '2027-03-15', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1448 H'],
                ['date' => '2027-03-25', 'name' => 'Cuti Bersama Wafat Yesus Kristus'],
                ['date' => '2027-05-18', 'name' => 'Cuti Bersama Hari Raya Iduladha 1448 H'],
                ['date' => '2027-05-19', 'name' => 'Cuti Bersama Hari Raya Waisak 2571 BE'],
                ['date' => '2027-12-24', 'name' => 'Cuti Bersama Hari Raya Natal'],
            ],
        ];

        return $collective[$year] ?? [];
    }
}
