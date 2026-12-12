<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\CocAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Tugas berkala toko: Hot Deal berakhir, booking kedaluwarsa, pengingat admin, akun terjadwal tayang, dan pembersihan sesi tamu harian.
 *
 * Dulu keempatnya dijalankan di SETIAP request (middleware ExpireHotDeals). Sekarang:
 *  - Cron `schedule:run` (command `store:housekeeping`, tiap menit) = jalur utama.
 *  - Middleware hanya jalur cadangan: GET dibatasi satu kali per `interval_seconds`, memakai cache FILE
 *    (bukan database) supaya pengecekan throttle tidak menambah query. Request non-GET (booking, aksi admin)
 *    selalu menjalankan tugas agar statusnya segar.
 *  - Bila cron aktif (HOUSEKEEPING_CRON=true) dan detak terakhirnya masih baru, middleware tidak melakukan apa pun.
 */
class PeriodicTasks
{
    private const LOCK_KEY      = 'periodic_tasks:lock';
    private const HEARTBEAT_KEY = 'periodic_tasks:last_run';

    /** Path yang tidak memicu tugas berkala. */
    private const SKIP_PATHS = ['uploads/*', 'track/event', 'up'];

    /** Jalankan semua tugas sekarang (dipakai cron dan jalur cadangan). Urutan penting: pengingat sebelum publishDue. */
    public static function run(): void
    {
        foreach ([
            fn () => HomeCache::flushIf(CocAccount::expireHotDeals()),  // query massal: lewati event model
            fn () => Booking::expireOverdue(),           // booking lewat batas waktu dilepas otomatis
            fn () => AccountReminders::runThrottled(),   // pengingat ss spek & Gmail bisa diganti (sebelum publishDue)
            fn () => HomeCache::flushIf(CocAccount::publishDue()), // akun draft yang jadwal tayangnya tiba diterbitkan
            fn () => SessionPruner::pruneGuestsDaily(),  // sesi tamu lama dihapus, maksimal sekali sehari
        ] as $task) {
            try {
                $task();
            } catch (Throwable $e) {
                // Satu tugas gagal (mis. kolom belum ada karena migrasi belum jalan) tidak boleh menghentikan yang lain.
                report($e);
            }
        }

        static::beat();
    }

    /** Dipanggil middleware: jalankan tugas hanya bila memang sudah waktunya. */
    public static function maybeRun(Request $request): void
    {
        if ($request->is(...self::SKIP_PATHS)) {
            return;
        }

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            static::run();

            return;
        }

        if (! static::due()) {
            return;
        }

        static::run();
    }

    /** Waktunya jalan? Juga merebut kunci supaya hanya satu request per interval yang menjalankannya. */
    private static function due(): bool
    {
        try {
            $store = Cache::store('file');

            // Cron aktif dan masih berdetak -> request pengunjung tidak perlu ikut bekerja.
            if (config('store.housekeeping.cron', false)) {
                $last = (int) $store->get(self::HEARTBEAT_KEY, 0);

                if ($last > 0 && (time() - $last) < (int) config('store.housekeeping.cron_stale_seconds', 300)) {
                    return false;
                }
            }

            $interval = max(5, (int) config('store.housekeeping.interval_seconds', 30));

            return (bool) $store->add(self::LOCK_KEY, 1, $interval);
        } catch (Throwable $e) {
            report($e);

            return true; // cache file tidak bisa dipakai: lebih baik tetap jalan daripada tugas terlewat
        }
    }

    private static function beat(): void
    {
        try {
            Cache::store('file')->put(self::HEARTBEAT_KEY, time(), 86400);
        } catch (Throwable $e) {
            // detak hanya penanda; abaikan
        }
    }
}