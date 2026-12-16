<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\JokiOrder;
use App\Models\JokiPrice;
use App\Models\Sale;
use App\Support\AdminNotifier;
use App\Support\PaymentSettings;
use App\Support\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Halaman publik joki akun: daftar harga, form pesan, dan halaman pesanan pembeli. */
class JokiController extends Controller
{
    /** Chars yang dipakai Player Tag Clash of Clans. Huruf O dianggap angka 0 oleh game. */
    protected const TAG_PATTERN = '/^[0289PYLQGRJCUV]{3,12}$/';

    public function index()
    {
        $services = JokiPrice::services();
        $wall     = JokiPrice::wallPrices();
        $event    = JokiPrice::single('event');
        $rawat    = JokiPrice::single('rawat');

        $open = [];
        foreach (JokiPrice::SERVICES as $service) {
            $open[$service] = JokiPrice::isOpen($service);
        }

        // Banner yang diatur di menu Admin > Banner dengan pilihan "Tampil di" Joki atau Beranda & Joki (lengkap dengan jadwal tayangnya).
        try {
            $banners = Banner::active()->forJoki()->get();
        } catch (\Throwable $e) {
            report($e);
            $banners = collect();
        }

        $limits = [
            'wall'  => (int) config('joki.max_wall_per_level', 2000),
            'event' => (int) config('joki.max_event_qty', 10),
            'rawat' => (int) config('joki.max_rawat_months', 12),
            'priorities' => (int) config('joki.max_rawat_priorities', 3),
        ];

        return view('public.joki', compact('services', 'wall', 'event', 'rawat', 'open', 'limits', 'banners'));
    }

    /** Pembeli membuat pesanan joki. Harga dihitung ulang dari tabel joki_prices. */
    public function store(Request $request)
    {
        // Jebakan bot: kolom tersembunyi harus kosong. Bot dibuat "mengira berhasil" tanpa membuat pesanan.
        if (SpamGuard::honeypotTripped($request)) {
            SpamGuard::logBot($request, 'joki');

            return redirect()->route('joki');
        }

        $maxTh = (int) config('joki.max_th_level', 25);

        $data = $request->validateWithBag('joki', [
            'service'     => ['required', Rule::in(JokiPrice::SERVICES)],
            'buyer_name'  => ['required', 'string', 'min:2', 'max:100'],
            'buyer_phone' => [
                'required', 'string', 'max:25',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $phone = Sale::normalizePhone($value);

                    if (! $phone || ! preg_match('/^628[0-9]{8,12}$/', $phone)) {
                        $fail('Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.');
                    }
                },
            ],
            'player_tag'  => [
                'required', 'string', 'max:20',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! preg_match(self::TAG_PATTERN, static::normalizeTag($value))) {
                        $fail('Player Tag tidak valid. Tag hanya berisi angka 0, 2, 8, 9 dan huruf P, Y, L, Q, G, R, J, C, U, V. Contoh: #2PP0LQ.');
                    }
                },
            ],
            'th_level'    => ['nullable', 'integer', 'min:1', "max:{$maxTh}"],
            'wall'        => ['nullable', 'array'],
            'wall.*'      => ['nullable', 'integer', 'min:0'],
            'qty'         => ['nullable', 'integer', 'min:1'],
            'priorities'  => ['nullable', 'array', 'max:' . (int) config('joki.max_rawat_priorities', 3)],
            'priorities.*' => ['nullable', 'string', 'max:80'],
            'notes'       => ['nullable', 'string', 'max:500'],
            'terms'       => ['accepted'],
        ], [
            'service.required'     => 'Pilih layanan joki dulu.',
            'service.in'           => 'Layanan joki tidak dikenal.',
            'buyer_name.required'  => 'Nama wajib diisi.',
            'buyer_name.min'       => 'Nama minimal 2 karakter.',
            'buyer_phone.required' => 'Nomor WhatsApp wajib diisi.',
            'player_tag.required'  => 'Player Tag akun wajib diisi.',
            'th_level.integer'     => 'Level Town Hall harus berupa angka.',
            'th_level.max'         => "Level Town Hall maksimal {$maxTh}.",
            'wall.*.integer'       => 'Jumlah wall harus berupa angka.',
            'qty.integer'          => 'Jumlah harus berupa angka.',
            'priorities.max'       => 'Prioritas maksimal ' . (int) config('joki.max_rawat_priorities', 3) . '.',
            'priorities.*.max'     => 'Tiap prioritas maksimal 80 karakter.',
            'notes.max'            => 'Catatan maksimal 500 karakter.',
            'terms.accepted'       => 'Kamu harus menyetujui ketentuan joki.',
        ]);

        $phone = Sale::normalizePhone($data['buyer_phone']);

        // Batas pesanan per IP (per jam & per hari)
        if ($wait = SpamGuard::blockedFor($request, 'joki')) {
            return $this->fail($request, 'Terlalu banyak pesanan dari jaringan ini. Coba lagi dalam ' . SpamGuard::waitText($wait) . ', atau hubungi admin lewat WhatsApp.');
        }

        // Batas pesanan berjalan per nomor WhatsApp
        $maxOpen = (int) config('joki.max_open_per_phone', 3);
        if (JokiOrder::openCountFor($phone) >= $maxOpen) {
            return $this->fail($request, "Nomor ini masih punya {$maxOpen} pesanan joki yang belum selesai. Selesaikan dulu atau hubungi admin lewat WhatsApp.");
        }

        [$built, $error] = JokiOrder::buildItems(
            $data['service'],
            (array) ($data['wall'] ?? []),
            (int) ($data['qty'] ?? 1),
            $data['service'] === 'rawat' ? (array) ($data['priorities'] ?? []) : []
        );

        if (! $built) {
            return $this->fail($request, $error);
        }

        $order = JokiOrder::create([
            'service'           => $data['service'],
            'buyer_name'        => trim($data['buyer_name']),
            'buyer_phone'       => $phone,
            'player_tag'        => '#' . static::normalizeTag($data['player_tag']),
            'th_level'          => $data['th_level'] ?? null,
            'items'             => $built['items'],
            'qty_total'         => $built['qty_total'],
            'total'             => $built['total'],
            'price_pending'     => $built['price_pending'],
            'status'            => JokiOrder::PENDING,
            'notes'             => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            'terms_accepted_at' => now(),
            'ip_address'        => $request->ip(),
        ]);

        SpamGuard::hit($request, 'joki');

        // Beri tahu admin lewat lonceng notifikasi
        AdminNotifier::newJokiOrder($order);

        return redirect()->route('joki.show', $order->token)->with('joki_created', true);
    }

    /** Halaman pesanan pribadi pembeli (diakses lewat link berisi token). */
    public function show(string $token)
    {
        $order = JokiOrder::where('token', $token)->firstOrFail();
        $qris  = PaymentSettings::qris();

        return view('public.joki-order', compact('order', 'qris'));
    }

    /** Status ringan untuk pengecekan diam-diam di halaman pesanan. */
    public function status(string $token)
    {
        $order = JokiOrder::where('token', $token)->firstOrFail();

        return response()
            ->json([
                'status'   => $order->status,
                'progress' => $order->progress_done,
                'total'    => (string) $order->total,
            ])
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    /** "#2pp 0lq" / "2PPOLQ" -> "2PP0LQ" */
    protected static function normalizeTag(?string $raw): string
    {
        $tag = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $raw));

        return str_replace('O', '0', $tag);
    }

    protected function fail(Request $request, string $message)
    {
        return redirect()
            ->route('joki')
            ->withInput($request->except(self::honeypotField()))
            ->withErrors(['joki' => $message], 'joki');
    }

    protected static function honeypotField(): string
    {
        return SpamGuard::HONEYPOT;
    }
}