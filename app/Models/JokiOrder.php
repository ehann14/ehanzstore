<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Pesanan joki akun (wall / event / rawat akun).
 *
 * Alur status:
 *   pending    -> pesanan dibuat, menunggu pembayaran (QRIS) dan konfirmasi admin
 *   paid       -> pembayaran diterima admin, masuk antrean
 *   processing -> sedang dikerjakan
 *   done       -> selesai
 *   cancelled  -> dibatalkan
 *
 * Data login akun TIDAK pernah disimpan di tabel ini. Pembeli mengirimnya langsung ke admin lewat WhatsApp.
 */
class JokiOrder extends Model
{
    public const PENDING    = 'pending';
    public const PAID       = 'paid';
    public const PROCESSING = 'processing';
    public const DONE       = 'done';
    public const CANCELLED  = 'cancelled';

    /** Status yang masih berjalan (belum selesai / batal). */
    public const OPEN_STATUSES = [self::PENDING, self::PAID, self::PROCESSING];

    public const STATUS_LABELS = [
        self::PENDING    => 'Menunggu pembayaran',
        self::PAID       => 'Dibayar, dalam antrean',
        self::PROCESSING => 'Sedang dikerjakan',
        self::DONE       => 'Selesai',
        self::CANCELLED  => 'Dibatalkan',
    ];

    protected $fillable = [
        'order_code', 'token', 'service', 'buyer_name', 'buyer_phone', 'player_tag', 'th_level',
        'items', 'qty_total', 'total', 'price_pending', 'status', 'progress_done', 'notes', 'admin_notes',
        'paid_at', 'started_at', 'completed_at', 'cancelled_at', 'cancel_reason', 'confirmed_by',
        'terms_accepted_at', 'ip_address',
    ];

    protected $casts = [
        'items'             => 'array',
        'total'             => 'decimal:2',
        'price_pending'     => 'boolean',
        'qty_total'         => 'integer',
        'progress_done'     => 'integer',
        'th_level'          => 'integer',
        'paid_at'           => 'datetime',
        'started_at'        => 'datetime',
        'completed_at'      => 'datetime',
        'cancelled_at'      => 'datetime',
        'terms_accepted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (JokiOrder $o) {
            if (empty($o->token)) {
                $o->token = Str::random(40);
            }
            if (empty($o->order_code)) {
                $o->order_code = static::generateCode();
            }
        });
    }

    public static function generateCode(): string
    {
        do {
            $code = 'JK-' . strtoupper(Str::random(6));
        } while (static::where('order_code', $code)->exists());

        return $code;
    }

    public function confirmer()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    // ------------------------------------------------------------------
    // Membuat pesanan (harga SELALU dihitung ulang dari tabel joki_prices, bukan dari kiriman browser)
    // ------------------------------------------------------------------

    /**
     * Susun rincian pesanan dari isian pembeli.
     *
     * @param  array<int|string,mixed>  $wallQty  [level => jumlah] (khusus wall)
     * @param  array<int,mixed>  $priorities  prioritas yang diminta pembeli (khusus rawat akun, maksimal config joki.max_rawat_priorities)
     * @return array{0: ?array, 1: ?string}  [hasil, pesan error]
     *         hasil = ['items' => [...], 'qty_total' => int, 'total' => int, 'price_pending' => bool]
     */
    public static function buildItems(string $service, array $wallQty, int $qty, array $priorities = []): array
    {
        if (! JokiPrice::isService($service)) {
            return [null, 'Layanan joki tidak dikenal.'];
        }

        if (! JokiPrice::isOpen($service)) {
            return [null, JokiPrice::serviceName($service) . ' sedang ditutup. Silakan cek lagi nanti atau tanya admin lewat WhatsApp.'];
        }

        $items = [];

        if ($service === 'wall') {
            $max    = (int) config('joki.max_wall_per_level', 2000);
            $prices = JokiPrice::wallPrices()->keyBy('level');

            foreach ($wallQty as $level => $q) {
                $level = (int) $level;
                $q     = (int) $q;

                if ($q <= 0) {
                    continue;
                }

                if (! $prices->has($level)) {
                    return [null, "Wall level {$level} tidak tersedia."];
                }

                if ($q > $max) {
                    return [null, "Jumlah wall level {$level} maksimal " . number_format($max, 0, ',', '.') . ' per pesanan.'];
                }

                $unit    = (int) $prices[$level]->price;
                $items[] = [
                    'key'        => 'wall_' . $level,
                    'label'      => 'Wall Level ' . $level,
                    'qty'        => $q,
                    'unit'       => 'wall',
                    'unit_price' => $unit,
                    'subtotal'   => $unit * $q,
                ];
            }

            if (! $items) {
                return [null, 'Isi jumlah wall minimal untuk satu level.'];
            }
        } else {
            $price = JokiPrice::single($service);

            if (! $price || ! $price->is_active) {
                return [null, JokiPrice::serviceName($service) . ' sedang tidak tersedia.'];
            }

            $max = $service === 'event'
                ? (int) config('joki.max_event_qty', 10)
                : (int) config('joki.max_rawat_months', 12);

            if ($qty < 1 || $qty > $max) {
                return [null, ($service === 'event' ? 'Jumlah event' : 'Lama rawat akun (bulan)') . " harus antara 1 dan {$max}."];
            }

            $unit = (int) $price->price;
            $item = [
                'key'        => $service,
                'label'      => $service === 'event' ? 'Joki Event' : 'Joki Rawat Akun',
                'qty'        => $qty,
                'unit'       => $service === 'event' ? 'event' : 'bulan',
                'unit_price' => $unit,
                'subtotal'   => $unit * $qty,
            ];

            // Prioritas hanya untuk rawat akun. Joki event cuma menyelesaikan misi event, tanpa prioritas.
            if ($service === 'rawat') {
                $maxPriority = (int) config('joki.max_rawat_priorities', 3);
                $clean = collect($priorities)
                    ->map(fn ($p) => trim(preg_replace('/\s+/', ' ', (string) $p)))
                    ->filter(fn ($p) => $p !== '')
                    ->map(fn ($p) => mb_substr($p, 0, 80))
                    ->values()
                    ->all();

                if (count($clean) > $maxPriority) {
                    return [null, "Prioritas maksimal {$maxPriority}."];
                }

                if ($clean) {
                    $item['priorities'] = $clean;
                }
            }

            $items[] = $item;
        }

        $total   = (int) array_sum(array_column($items, 'subtotal'));
        $pending = $total <= 0;

        return [[
            'items'         => $items,
            'qty_total'     => (int) array_sum(array_column($items, 'qty')),
            'total'         => $total,
            'price_pending' => $pending,
        ], null];
    }

    /** Jumlah pesanan berjalan milik satu nomor WhatsApp. */
    public static function openCountFor(string $phone): int
    {
        return static::where('buyer_phone', $phone)->whereIn('status', static::OPEN_STATUSES)->count();
    }

    // ------------------------------------------------------------------
    // Tampilan & status
    // ------------------------------------------------------------------

    public function serviceName(): string
    {
        return JokiPrice::serviceName($this->service);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::PENDING    => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            self::PAID       => 'bg-sky-500/15 text-sky-300 border-sky-500/30',
            self::PROCESSING => 'bg-violet-500/15 text-violet-300 border-violet-500/30',
            self::DONE       => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            default          => 'bg-slate-500/15 text-slate-300 border-slate-500/30',
        };
    }

    public function isOpenOrder(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function localPhone(): string
    {
        return preg_replace('/^62/', '0', (string) $this->buyer_phone);
    }

    public function publicUrl(): string
    {
        return route('joki.show', $this->token);
    }

    /** Ringkasan pesanan satu baris, mis. "Wall Level 17 x100, Wall Level 18 x50". */
    public function itemsSummary(): string
    {
        return collect($this->items ?? [])
            ->map(fn ($i) => ($i['label'] ?? '-') . ' x' . number_format((int) ($i['qty'] ?? 0), 0, ',', '.'))
            ->implode(', ');
    }

    /** Persen kemajuan (khusus wall: jumlah wall selesai / total). Layanan lain: null. */
    public function progressPercent(): ?int
    {
        if ($this->service !== 'wall' || $this->qty_total <= 0) {
            return null;
        }

        if ($this->status === self::DONE) {
            return 100;
        }

        return (int) min(100, floor($this->progress_done / $this->qty_total * 100));
    }

    /** Prioritas yang diminta pembeli (joki rawat akun). */
    public function priorities(): array
    {
        return array_values((array) ($this->items[0]['priorities'] ?? []));
    }

    public function totalText(): string
    {
        return $this->price_pending ? 'Menunggu harga dari admin' : JokiPrice::rp($this->total);
    }
}