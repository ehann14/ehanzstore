<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Membersihkan sesi TAMU (user_id kosong) yang sudah lama tidak aktif.
 *
 * Masa hidup sesi di config/session.php sangat panjang (admin tidak perlu login ulang), jadi pembersihan
 * bawaan Laravel nyaris tidak pernah menghapus sesi tamu. Sesi admin (user_id terisi) TIDAK disentuh.
 */
class SessionPruner
{
    private const DAILY_LOCK_KEY = 'session_pruner:daily';

    /** Batas putaran hapus per pemanggilan (x $chunk baris) supaya tidak mengunci tabel lama. */
    private const MAX_CHUNKS = 20;

    /** Hapus sesi tamu yang tidak aktif lebih dari $days hari. @return int jumlah baris dihapus */
    public static function pruneGuests(?int $days = null, int $chunk = 1000, int $maxChunks = self::MAX_CHUNKS): int
    {
        $days = $days ?? static::retentionDays();

        if ($days <= 0 || ! Schema::hasTable('sessions')) {
            return 0;
        }

        $cutoff = now()->subDays($days)->getTimestamp();
        $chunk  = max(1, $chunk);
        $total  = 0;
        $rounds = 0;

        do {
            $deleted = DB::table('sessions')
                ->whereNull('user_id')
                ->where('last_activity', '<', $cutoff)
                ->limit($chunk)
                ->delete();

            $total += $deleted;
            $rounds++;
        } while ($deleted === $chunk && $rounds < $maxChunks);

        return $total;
    }

    /** Jalankan paling banyak sekali sehari (dipanggil dari PeriodicTasks, jadi jalan lewat cron maupun cadangan request). */
    public static function pruneGuestsDaily(): void
    {
        try {
            $store = Cache::store('file');

            if (! $store->add(self::DAILY_LOCK_KEY, 1, now()->addDay())) {
                return;
            }

            $chunk   = 1000;
            $deleted = static::pruneGuests(null, $chunk);

            // Masih ada tumpukan: buka kunci supaya putaran berikutnya melanjutkan.
            if ($deleted >= $chunk * self::MAX_CHUNKS) {
                $store->forget(self::DAILY_LOCK_KEY);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function retentionDays(): int
    {
        return (int) config('store.sessions.guest_retention_days', 30);
    }

    /** Jumlah sesi tamu yang akan dihapus sekarang (untuk tampilan/pengecekan). */
    public static function countPrunable(?int $days = null): int
    {
        $days = $days ?? static::retentionDays();

        try {
            return $days > 0 && Schema::hasTable('sessions')
                ? (int) DB::table('sessions')->whereNull('user_id')->where('last_activity', '<', now()->subDays($days)->getTimestamp())->count()
                : 0;
        } catch (Throwable $e) {
            return 0;
        }
    }
}