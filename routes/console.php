<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hapus data pengunjung lama setiap hari. Butuh cron `schedule:run`; bila hosting tanpa cron,
// middleware VisitorTracking menjalankan penghapusan yang sama sekali sehari.
Schedule::command('visitors:prune')->dailyAt('03:00')->withoutOverlapping();

// Pengingat ss spek sebelum tayang & Gmail bisa diganti. Opsional bila ada cron `schedule:run`;
// tanpa cron, middleware ExpireHotDeals sudah menjalankannya (maks 1x per menit saat ada request).
Schedule::command('accounts:remind')->everyMinute()->withoutOverlapping();

// Tugas berkala toko (Hot Deal berakhir, booking kedaluwarsa, akun terjadwal tayang, pengingat admin).
// Jalur utama. Set HOUSEKEEPING_CRON=true di .env setelah cron `schedule:run` aktif supaya request pengunjung
// tidak ikut menjalankannya (middleware ExpireHotDeals tetap jadi cadangan bila cron berhenti).
Schedule::command('store:housekeeping')->everyMinute()->withoutOverlapping();