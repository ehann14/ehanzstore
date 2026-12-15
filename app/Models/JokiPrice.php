<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Harga layanan joki akun. Diubah Super Admin lewat menu "Harga Joki".
 *
 *   wall  -> satu baris per level wall (harga per 1 wall)
 *   event -> satu baris (harga per 1 event)
 *   rawat -> satu baris (harga per 1 bulan; 0 = harga menyesuaikan, tanya admin)
 *
 * Buka / tutup tiap layanan ("OPEN JOKI WALL") disimpan di store_settings: joki_open_<layanan>.
 */
class JokiPrice extends Model
{
    public const SERVICES = ['wall', 'event', 'rawat'];

    protected $fillable = ['service', 'level', 'label', 'price', 'unit', 'is_active', 'sort'];

    protected $casts = [
        'level'     => 'integer',
        'price'     => 'integer',
        'is_active' => 'boolean',
        'sort'      => 'integer',
    ];

    // ------------------------------------------------------------------
    // Info layanan (dari config/joki.php)
    // ------------------------------------------------------------------

    /**
     * Nilai bawaan layanan. Dipakai bila config/joki.php belum terbaca (mis. config lama masih
     * ter-cache di bootstrap/cache/config.php), supaya halaman joki tidak error.
     */
    protected const DEFAULT_SERVICES = [
        'wall' => [
            'name' => 'Joki Wall', 'short' => 'Wall', 'unit' => 'wall',
            'desc' => 'Upgrade wall akunmu sampai level yang dipilih. Harga dihitung per wall, jadi bayar sesuai jumlah wall yang kamu mau.',
        ],
        'event' => [
            'name' => 'Joki Event', 'short' => 'Event', 'unit' => 'event',
            'desc' => 'Menyelesaikan misi event di akunmu sampai tuntas. Hanya beresin misi event, jadi tidak ada pilihan prioritas.',
        ],
        'rawat' => [
            'name' => 'Joki Rawat Akun', 'short' => 'Rawat Akun', 'unit' => 'bulan',
            'desc' => 'Akunmu dirawat selama sebulan: koleksi resource, donasi, upgrade berjalan, dan menjaga akun tetap aktif. Kamu bisa request sampai 3 prioritas yang dikerjakan lebih dulu.',
        ],
    ];

    /** @return array<string, array{name:string, short:string, unit:string, desc:string}> */
    public static function services(): array
    {
        return array_replace_recursive(static::DEFAULT_SERVICES, (array) config('joki.services', []));
    }

    public static function serviceName(string $service): string
    {
        return static::services()[$service]['name'] ?? ucfirst($service);
    }

    public static function isService(?string $service): bool
    {
        return in_array($service, static::SERVICES, true);
    }

    // ------------------------------------------------------------------
    // Pengambilan harga
    // ------------------------------------------------------------------

    /** Harga wall per level, urut level naik. $onlyActive = false untuk halaman pengaturan. */
    public static function wallPrices(bool $onlyActive = true): Collection
    {
        return static::query()
            ->where('service', 'wall')
            ->when($onlyActive, fn ($q) => $q->where('is_active', true))
            ->orderBy('level')
            ->get();
    }

    /** Harga layanan tunggal (event / rawat). */
    public static function single(string $service): ?self
    {
        return static::query()->where('service', $service)->orderBy('id')->first();
    }

    // ------------------------------------------------------------------
    // Buka / tutup layanan
    // ------------------------------------------------------------------

    public static function isOpen(string $service): bool
    {
        try {
            return (string) StoreSetting::get('joki_open_' . $service, '1') === '1';
        } catch (Throwable $e) {
            return true;
        }
    }

    public static function setOpen(string $service, bool $open): void
    {
        StoreSetting::set('joki_open_' . $service, $open ? '1' : '0');
    }

    // ------------------------------------------------------------------
    // Tampilan
    // ------------------------------------------------------------------

    public static function rp(int|float|string|null $n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }
}