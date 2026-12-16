<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\CocAccount;
use App\Models\Review;
use App\Models\VisitorEvent;
use App\Support\HomeCache;
use App\Support\SearchTerm;
use App\Support\SocialProof;
use App\Support\Uploads;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    /**
     * Halaman utama: banner slider di atas, daftar akun dijual di bawahnya.
     */
    public function home()
    {
        // Data beranda di-cache singkat (HomeCache); hal per-pengunjung tetap dihitung di view.
        return view('public.home', HomeCache::remember(fn () => $this->homeData()));
    }

    /** Semua data beranda (tanpa render view). Dibungkus cache pendek oleh home(). */
    private function homeData(): array
    {
        $banners = Banner::active()->forHome()->get();

        // Akun pemain dan clan dipisah, masing-masing: tersedia dulu, lalu yang
        // baru terjual (masih dalam masa garansi pembeli) di bagian tersendiri.
        $featuredAccounts = $this->homeAvailable('account');
        $soldAccounts     = $this->homeSold('account');

        $featuredClans = $this->homeAvailable('clan');
        $soldClans     = $this->homeSold('clan');

        // Hot Deal: akun/clan yang ditandai admin dan masih tersedia
        $hotDeals = CocAccount::available()
            ->hotDeal()
            ->with(['primaryImage', 'latestCompletedSale.approvedReview'])
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get();

        // Chip filter Town Hall yang stoknya memang ada
        $townHalls = CocAccount::available()
            ->where('listing_type', 'account')
            ->select('town_hall')
            ->distinct()
            ->orderByDesc('town_hall')
            ->pluck('town_hall');

        $totalAvailableAccounts = CocAccount::available()->where('listing_type', 'account')->count();
        $totalAvailableClans    = CocAccount::available()->where('listing_type', 'clan')->count();

        // Testimoni permanen: diambil langsung dari tabel reviews (status disetujui),
        // tidak bergantung pada akun yang sudah hilang dari katalog setelah garansi berakhir.
        $testimonials = Review::approved()
            ->with('account')
            ->latest('id')
            ->take(12)
            ->get();

        // Rating rata-rata + jumlah akun terjual (dari tabel reviews dan sales)
        $stats = Review::publicStats();

        return compact(
            'banners',
            'hotDeals',
            'featuredAccounts',
            'soldAccounts',
            'featuredClans',
            'soldClans',
            'townHalls',
            'totalAvailableAccounts',
            'totalAvailableClans',
            'testimonials',
            'stats'
        );
    }

    /** Listing tersedia (terbit & belum terjual) untuk satu jenis, terbaru dulu. */
    private function homeAvailable(string $type, int $limit = 8)
    {
        return CocAccount::available()
            ->where('listing_type', $type)
            ->with(['primaryImage', 'latestCompletedSale.approvedReview'])
            ->orderBy('created_at', 'desc')
            ->take($limit)
            ->get();
    }

    /** Listing terjual yang masuk etalase (maks. N terbaru, bukan hanya yang garansinya aktif), per jenis. */
    private function homeSold(string $type, int $limit = 4)
    {
        return CocAccount::listed()
            ->where('sale_status', 'sold')
            ->where('listing_type', $type)
            ->with(['primaryImage', 'latestCompletedSale.approvedReview'])
            ->orderBy('updated_at', 'desc')
            ->take($limit)
            ->get();
    }

    /**
     * Katalog akun dengan pencarian, filter, dan pengurutan.
     */
    public function catalog(Request $request)
    {
        // Akun tersedia + akun terjual dalam etalase (tersedia diurutkan lebih dulu)
        $query = CocAccount::listed()
            ->with(['primaryImage', 'latestCompletedSale.approvedReview'])
            ->orderByRaw("sale_status = 'available' desc");

        // Pencarian berdasarkan nama atau kode akun
        $search = SearchTerm::clean($request->input('search'));

        if ($search !== '') {
            $like = SearchTerm::contains($search);

            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                  ->orWhere('account_code', 'like', $like);
            });
        }

        // Jenis: akun pemain / clan (kosong = semua)
        $type = in_array($request->input('type'), ['account', 'clan'], true) ? $request->input('type') : null;
        if ($type) {
            $query->where('listing_type', $type);
        }

        // Hot Deal saja: hanya yang masih tersedia dan promonya belum berakhir
        if ($request->boolean('hot')) {
            $query->where('sale_status', 'available')->hotDeal();
        }

        // Titipan Terverifikasi saja: akun titipan yang lolos syarat Gmail (otomatis tidak memuat clan)
        if ($request->boolean('titipan') && $type !== 'clan') {
            $query->where('sale_status', 'available')->verifiedConsignment();
        }

        // Filter Town Hall (tidak berlaku untuk clan)
        if ($request->filled('th') && $type !== 'clan') {
            $query->where('town_hall', (int) $request->input('th'));
        }

        // Filter lanjutan: harga, level hero minimum, Gmail, proteksi
        $this->applyAdvancedFilters($query, $request);

        // Pengurutan katalog
        switch ($request->input('sort')) {
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;

            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;

            case 'discount_desc':
                $query->orderByDiscount()->orderBy('created_at', 'desc');
                break;

            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        $accounts = $query->paginate(12)->withQueryString();

        return view('public.catalog', compact('accounts', 'type'));
    }

    /** Hero yang bisa difilter => kolom di database. */
    public const HERO_COLUMNS = [
        'bk' => 'barbarian_king_level',
        'aq' => 'archer_queen_level',
        'mp' => 'minion_prince_level',
        'gw' => 'grand_warden_level',
        'rc' => 'royal_champion_level',
        'dd' => 'dragon_duke_level',
    ];

    /**
     * Filter lanjutan katalog. Semua input dibersihkan dulu (angka saja),
     * jadi nilai aneh dari URL tidak akan membuat error.
     */
    private function applyAdvancedFilters($query, Request $request): void
    {
        $min = $this->digits($request->input('price_min'));
        $max = $this->digits($request->input('price_max'));

        if ($min !== null) {
            $query->where('price', '>=', $min);
        }
        if ($max !== null) {
            $query->where('price', '<=', $max);
        }

        // Filter khusus clan: level, capital hall, member, liga minimum
        if ($request->input('type') === 'clan') {
            $lv = $this->digits($request->input('clan_level_min'));
            $ch = $this->digits($request->input('capital_min'));
            $mb = $this->digits($request->input('members_min'));

            if ($lv) {
                $query->where('clan_level', '>=', $lv);
            }
            if ($ch) {
                $query->where('capital_hall_level', '>=', $ch);
            }
            if ($mb) {
                $query->where('clan_members', '>=', $mb);
            }

            $league = $request->input('league_min');
            $idx    = is_string($league) ? array_search($league, CocAccount::CLAN_LEAGUES, true) : false;
            if ($idx !== false && $idx > 0) {
                $query->whereIn('clan_league', array_slice(CocAccount::CLAN_LEAGUES, $idx));
            }

            return; // filter hero / Gmail / proteksi tidak relevan untuk clan
        }

        // Level hero minimum, contoh: Archer Queen minimal 60
        $heroKey = $request->input('hero');
        $heroMin = $this->digits($request->input('hero_min'));

        if ($heroMin !== null && $heroMin > 0) {
            if (isset(self::HERO_COLUMNS[$heroKey])) {
                $query->where(self::HERO_COLUMNS[$heroKey], '>=', $heroMin);
            }
        }

        if ($request->boolean('email')) {
            $query->where('email_change_status', 'Changeable');
        }

        if ($request->boolean('protected')) {
            $query->where('protection_status', 'Protected');
        }
    }

    /** Ambil angka bulat dari input (mis. "1.500.000" atau "Rp 1500000"); kosong -> null. */
    private function digits($value): ?int
    {
        if ($value === null || is_array($value)) {
            return null;
        }

        $clean = preg_replace('/\D+/', '', (string) $value);

        return $clean === '' ? null : (int) min((int) $clean, 999999999);
    }

    /**
     * Detail akun berdasarkan kode akun.
     */
    public function detail($account_code)
    {
        $account = CocAccount::listed()
            ->with(['primaryImage', 'latestCompletedSale.approvedReview'])
            ->where('account_code', $account_code)
            ->firstOrFail();

        // Catat kunjungan ke detail akun (crawler & pratinjau link tidak dihitung)
        if (! SocialProof::isBot(request()->userAgent())) {
            $this->trackEvent(
                'view_account',
                request()->path(),
                $account->id
            );
        }

        // Social proof hanya untuk akun yang masih bisa dibeli
        $social = $account->sale_status === 'available' && ! $account->isBooked()
            ? SocialProof::forAccount($account, session()->getId())
            : null;

        // 4 akun lain dengan Town Hall & rentang harga mirip (mengarahkan pembeli melihat stok lain,
        // terutama bila akun yang dibuka sudah terjual)
        $similar = $account->similarListings((int) config('store.similar_limit', 4));

        return view('public.detail', compact('account', 'similar', 'social'));
    }

    /**
     * Bandingkan 2 sampai 3 akun (atau clan) berdampingan.
     * URL: /bandingkan?akun=KODE1,KODE2,KODE3
     * Hanya akun yang masih tersedia; akun dan clan tidak dicampur.
     */
    public function compare(Request $request)
    {
        $codes = collect(explode(',', (string) $request->input('akun')))
            ->map(fn ($code) => strtoupper(trim($code)))
            ->filter(fn ($code) => preg_match('/^[A-Z0-9_-]{1,30}$/', $code))
            ->unique()
            ->take(3)
            ->values();

        $found = $codes->isEmpty()
            ? collect()
            : CocAccount::available()
                ->whereIn('account_code', $codes->all())
                ->with('primaryImage')
                ->get()
                ->keyBy('account_code');

        // Urutan sesuai urutan pilihan pengunjung
        $accounts = $codes->map(fn ($code) => $found->get($code))->filter()->values();

        // Jangan campur akun pemain dengan clan: pakai jenis dari pilihan pertama
        $firstType = $accounts->first()?->listing_type;
        $mixed     = $accounts->contains(fn ($a) => $a->listing_type !== $firstType);
        $accounts  = $accounts->filter(fn ($a) => $a->listing_type === $firstType)->values();

        return view('public.compare', compact('accounts', 'mixed'));
    }

    /**
     * Mencatat aktivitas pengunjung.
     */
    public function trackEvent(
        string $type,
        ?string $path = null,
        ?int $accountId = null
    ) {
        return VisitorEvent::create([
            'anonymous_session_id' => session()->getId(),
            'event_type' => $type,
            'page_path' => $path ?? request()->path(),
            'coc_account_id' => $accountId,
            'created_at' => now(),
        ]);
    }

    /**
     * Mencatat klik tombol "Beli via WhatsApp" pada halaman detail akun (dipanggil lewat JS).
     * Satu sesi hanya dicatat sekali per akun per jam, dan crawler diabaikan.
     */
    public function trackWhatsappClick(Request $request, string $account_code)
    {
        if (SocialProof::isBot($request->userAgent())) {
            return response()->noContent();
        }

        $account = CocAccount::listed()->where('account_code', $account_code)->first();

        if ($account) {
            $alreadyCounted = VisitorEvent::where('anonymous_session_id', session()->getId())
                ->where('coc_account_id', $account->id)
                ->where('event_type', 'click_whatsapp')
                ->where('created_at', '>=', now()->subHour())
                ->exists();

            if (! $alreadyCounted) {
                $this->trackEvent('click_whatsapp', 'akun/' . $account->account_code, $account->id);
            }
        }

        return response()->noContent();
    }

    public function howToBuy()
    {
        return view('public.how-to-buy');
    }
    
    public function warranty()
    {
        return view('public.warranty');
    }

    /** Syarat & ketentuan titip akun untuk dijual (konsinyasi). */
    public function consignmentTerms()
    {
        return view('public.consignment-terms');
    }

    /**
     * Menampilkan file upload jika file fisiknya tidak ditemukan oleh Apache
     * (mis. foto lama yang masih ada di storage/app/public).
     * Hanya mengizinkan gambar dari folder accounts dan banners.
     */
    /**
     * Thumbnail foto akun: dibuat sekali, lalu disimpan di uploads/thumbs/{lebar}/accounts/...
     * sehingga permintaan berikutnya dilayani Apache langsung (tanpa PHP).
     */
    public function thumb(int $width, string $path)
    {
        abort_unless(
            preg_match('#^accounts/[A-Za-z0-9._-]+\.(jpe?g|png|webp)$#i', $path)
                && in_array($width, \App\Support\Thumbnails::WIDTHS, true),
            404
        );

        $file = \App\Support\Thumbnails::make($path, $width) ?? Uploads::locate($path);

        abort_unless($file, 404);

        return response()->file($file, [
            'Cache-Control'          => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function upload(string $path)
    {
        abort_unless(
            preg_match('#^(accounts|banners|maintenance)/[A-Za-z0-9._-]+\.(jpe?g|png|webp|gif)$#i', $path),
            404
        );

        $file = Uploads::locate($path);

        abort_unless($file, 404);

        return response()->file($file, [
            'Cache-Control'          => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}