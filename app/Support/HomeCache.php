<?php

namespace App\Support;

use App\Models\Banner;
use App\Models\CocAccount;
use App\Models\CocAccountImage;
use App\Models\Review;
use App\Models\Sale;
use Closure;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Cache pendek untuk DATA beranda (banner, daftar akun/clan, Hot Deal, testimoni, statistik).
 *
 * Yang disimpan hanya data (bukan HTML), jadi hal yang berbeda per pengunjung tetap segar di setiap
 * request: token CSRF, status booking/DP, hitungan mundur, dan social proof.
 *
 * Kesegaran data dijaga dua lapis:
 *  1. Versi: setiap simpan/hapus akun, foto, transaksi, ulasan, atau banner menaikkan versi cache
 *     (lihat registerListeners), jadi perubahan admin langsung terlihat.
 *  2. TTL pendek (config store.home_cache.ttl, bawaan 60 detik) sebagai pengaman untuk hal yang berubah
 *     karena waktu saja: Hot Deal habis, jadwal banner, dan sebagainya.
 *
 * Memakai cache FILE (bukan database) supaya membaca cache tidak menambah query.
 */
class HomeCache
{
    /** Naikkan angka ini bila bentuk data beranda berubah, supaya cache lama dari versi kode sebelumnya tidak terpakai. */
    private const SCHEMA = 1;

    private const VERSION_KEY = 'home:version';

    /** Ambil data beranda dari cache; bila belum ada (atau cache dimatikan/bermasalah), bangun lewat $build. */
    public static function remember(Closure $build): array
    {
        $ttl = (int) config('store.home_cache.ttl', 60);

        if (! config('store.home_cache.enabled', true) || $ttl <= 0) {
            return $build();
        }

        try {
            $store = Cache::store('file');
            $key   = 'home:data:s' . self::SCHEMA . ':v' . $store->get(self::VERSION_KEY, '0');

            return $store->remember($key, $ttl, $build);
        } catch (Throwable $e) {
            report($e);

            return $build(); // cache bermasalah: tampilkan data langsung dari database
        }
    }

    /** Buang cache beranda (versi dinaikkan; entri lama habis sendiri oleh TTL). */
    public static function flush(): void
    {
        try {
            Cache::store('file')->forever(self::VERSION_KEY, (string) hrtime(true));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Naikkan versi hanya bila ada baris yang berubah (untuk query massal yang melewati event model). */
    public static function flushIf(int $changedRows): int
    {
        if ($changedRows > 0) {
            static::flush();
        }

        return $changedRows;
    }

    /** Pasang pendengar event model. Dipanggil sekali dari AppServiceProvider::boot(). */
    public static function registerListeners(): void
    {
        $flush = static fn () => static::flush();

        foreach ([CocAccount::class, CocAccountImage::class, Sale::class, Review::class, Banner::class] as $model) {
            $model::saved($flush);
            $model::deleted($flush);
        }

        CocAccount::restored($flush);
    }
}