<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pembersihan otomatis foto selfie presensi lama sesuai pengaturan retensi (nonaktif bila retensi = 0)
Schedule::command('sipkl:prune-attendance-photos')->dailyAt('02:00');
