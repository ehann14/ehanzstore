<?php

return [

    // Akun tersedia yang belum laku lebih dari sekian hari dianggap "stok lama"
    'stale_days' => (int) env('STALE_STOCK_DAYS', 30),

    // Saran penurunan harga berdasarkan lama akun belum laku: [min hari => persen turun]
    // Dicek dari yang terbesar. Di bawah ambang terkecil dipakai persen terkecil.
    'stale_price_tiers' => [
        90 => 15,
        60 => 10,
        30 => 5,
    ],

    // Jam ramai (WIB, format HH:MM): jadi tombol cepat di pemilih jam jadwal tayang akun
    'peak_hours' => ['12:00', '19:00', '20:00', '21:00'],

    // Etalase akun terjual: akun terjual yang sudah terbit tetap tampil di katalog & beranda
    // (sebagai bukti sosial) walau garansinya sudah habis. Yang tampil hanya N terjual terbaru;
    // bila lebih dari itu, yang terlama otomatis disembunyikan. Sembunyikan manual: tombol
    // "Sembunyikan" di tab Akun Terjual (akun draft tidak dihitung).
    'sold_showcase_limit' => (int) env('SOLD_SHOWCASE_LIMIT', 15),

    // Link titip untuk penjual (tanpa login): masa berlaku sebelum kedaluwarsa (hari) bila belum diisi.
    'seller_link_days' => (int) env('SELLER_LINK_DAYS', 7),

    // Jumlah akun serupa di bawah halaman detail
    'similar_limit' => 4,

    // ------------------------------------------------------------------
    // Booking akun (DP)
    // ------------------------------------------------------------------

    // Persen DP dari harga akun saat booking
    'booking_dp_percent' => (int) env('BOOKING_DP_PERCENT', 30),

    // Batas waktu pembeli membayar DP setelah booking dibuat (jam). Lewat dari ini booking batal otomatis.
    'booking_pay_hours' => (int) env('BOOKING_PAY_HOURS', 24),

    // Batas pelunasan bawaan setelah DP diterima admin (hari). Selama masa ini akun sudah bisa dimainkan pembeli, tapi data akun (Gmail, nomor proteksi) belum diganti sampai lunas.
    'booking_hold_days' => (int) env('BOOKING_HOLD_DAYS', 7),

    // Pilihan batas pelunasan (hari) HANYA untuk clan (tidak punya Gmail). Lewat batas = akun ditarik kembali, DP hangus.
    // Akun biasa: DP hanya bila Gmail belum bisa diganti, dan masa pelunasan maksimal sama dengan sisa hari
    // sampai Gmail bisa diganti (mis. bisa ganti dalam 5 hari = DP maksimal 5 hari). Lihat Booking::maxHoldDaysFor().
    'booking_hold_options' => [7, 14],

    // Maksimal booking aktif (menunggu DP / DP diterima) per nomor WhatsApp
    'booking_max_per_phone' => (int) env('BOOKING_MAX_PER_PHONE', 2),

    // ------------------------------------------------------------------
    // Garansi bertingkat
    //   7 hari  = Gmail akun SUDAH diganti ke Gmail pembeli
    //  14 hari  = Gmail akun BELUM diganti ke Gmail pembeli
    //  21 hari  = Garansi Plus, pembeli membayar biaya tambahan di bawah ini
    // ------------------------------------------------------------------
    'warranty_plus_fee' => (int) env('WARRANTY_PLUS_FEE', 5000),

    // Garansi AKUN TITIPAN (biaya dibayar pembeli ke admin EHANZSTORE, 100% milik toko, tidak mengurangi bagian pemilik):
    //   7 hari = gratis, 14 hari = biaya di bawah ini, 21 hari = biaya di bawah ini
    'warranty_consign_14_fee' => (int) env('WARRANTY_CONSIGN_14_FEE', 3000),
    'warranty_consign_21_fee' => (int) env('WARRANTY_CONSIGN_21_FEE', 5000),

    // ------------------------------------------------------------------
    // Titip akun (konsinyasi): angka yang tampil di halaman syarat & dipakai validasi admin
    // ------------------------------------------------------------------

    // Komisi toko bawaan yang ditampilkan di halaman syarat (persen dari harga jual). Besar komisi
    // per akun tetap diisi admin di form akun dan disepakati lewat WhatsApp sebelum listing.
    'consign_commission_percent' => (int) env('CONSIGN_COMMISSION_PERCENT', 15),

    // Syarat WAJIB: Gmail akun harus bisa diganti ke Gmail pembeli. Nilai ini = batas maksimal hari
    // tunggu sebelum Gmail bisa diganti. 0 = Gmail harus SUDAH bisa diganti sekarang.
    'consign_max_email_wait_days' => (int) env('CONSIGN_MAX_EMAIL_WAIT_DAYS', 0),

    // Pemilik wajib mengganti Gmail akun ke Gmail pembeli paling lambat sekian jam setelah akun laku.
    'consign_handover_hours' => (int) env('CONSIGN_HANDOVER_HOURS', 24),

    // Pengingat "ss ulang spek": dikirim sekian jam sebelum akun terjadwal tayang otomatis.
    'publish_reminder_hours' => (int) env('PUBLISH_REMINDER_HOURS', 3),

    // Setoran bagian pemilik dikirim paling lambat sekian jam setelah serah terima selesai.
    'consign_payout_hours' => (int) env('CONSIGN_PAYOUT_HOURS', 24),

    // Lama masa titip. Lewat dari ini pemilik boleh menarik akun atau memperpanjang titipan (hari).
    'consign_listing_days' => (int) env('CONSIGN_LISTING_DAYS', 30),

    // ------------------------------------------------------------------
    // Tugas berkala (Hot Deal berakhir, booking kedaluwarsa, akun terjadwal tayang, pengingat admin)
    // ------------------------------------------------------------------
    'housekeeping' => [
        // Jalur cadangan lewat request pengunjung: dijalankan paling sering sekali per sekian detik.
        'interval_seconds' => (int) env('HOUSEKEEPING_INTERVAL', 30),

        // true = cron `schedule:run` sudah aktif; request pengunjung berhenti menjalankan tugas selama cron masih berdetak.
        'cron' => (bool) env('HOUSEKEEPING_CRON', false),

        // Cron dianggap mati bila detak terakhirnya lebih lama dari ini (detik); jalur cadangan aktif lagi.
        'cron_stale_seconds' => (int) env('HOUSEKEEPING_CRON_STALE', 300),
    ],

    // ------------------------------------------------------------------
    // Sesi pengunjung (tabel sessions)
    // ------------------------------------------------------------------
    'sessions' => [
        // true = bot, crawler, dan pratinjau link tidak menyimpan sesi ke database (lihat SkipSessionForBots).
        'bot_sessionless' => (bool) env('BOT_SESSIONLESS', true),

        // Sesi tamu (belum login) yang tidak aktif lebih dari sekian hari dihapus otomatis sekali sehari.
        // Isi 0 untuk mematikan. Sesi admin tidak pernah disentuh. Catatan: pengunjung yang kembali setelah
        // masa ini dihitung sebagai pengunjung baru di analitik.
        'guest_retention_days' => (int) env('GUEST_SESSION_DAYS', 30),
    ],

    // ------------------------------------------------------------------
    // Cache data beranda (lihat App\Support\HomeCache)
    // ------------------------------------------------------------------
    'home_cache' => [
        // false = beranda selalu membaca database seperti dulu.
        'enabled' => (bool) env('HOME_CACHE_ENABLED', true),

        // Detik. Perubahan oleh admin langsung terlihat (cache dibuang otomatis); TTL ini hanya pengaman
        // untuk perubahan karena waktu (Hot Deal habis, jadwal banner). 0 = matikan.
        'ttl' => (int) env('HOME_CACHE_TTL', 60),
    ],

    // ------------------------------------------------------------------
    // Social proof di halaman detail akun (angka nyata dari tabel visitor_events)
    // ------------------------------------------------------------------
    'social_proof' => [
        // Matikan semua tampilan social proof dengan SOCIAL_PROOF_ENABLED=false
        'enabled' => (bool) env('SOCIAL_PROOF_ENABLED', true),

        // "Dilihat N orang hari ini": baru tampil bila pengunjung unik hari ini >= angka ini
        'min_views_today' => (int) env('SOCIAL_PROOF_MIN_VIEWS', 3),

        // "N orang lain sedang melihat": pengunjung lain dalam sekian menit terakhir
        'live_window_minutes' => (int) env('SOCIAL_PROOF_LIVE_MINUTES', 5),
        'min_live'            => (int) env('SOCIAL_PROOF_MIN_LIVE', 1),

        // "N orang menanyakan": yang menekan tombol Beli via WhatsApp dalam sekian jam terakhir
        'inquiry_window_hours' => (int) env('SOCIAL_PROOF_INQUIRY_HOURS', 6),
        'min_inquiries'        => (int) env('SOCIAL_PROOF_MIN_INQUIRIES', 1),
    ],

    // ------------------------------------------------------------------
    // Pencatatan pengunjung (tabel visitor_events)
    // ------------------------------------------------------------------
    'visitor_tracking' => [
        // Event lebih tua dari sekian hari dihapus otomatis. Isi 0 untuk mematikan penghapusan.
        'retention_days' => (int) env('VISITOR_RETENTION_DAYS', 90),

        // Jumlah baris yang dihapus per query (supaya tabel tidak terkunci lama)
        'prune_chunk' => 1000,

        // Path yang tidak dicatat sebagai kunjungan (pola Request::is(), tanpa garis miring di depan)
        'ignore_paths' => [
            'admin/*', 'super-admin/*', 'uploads/*', 'login', 'login/*', 'csrf-token', 'up',
            'favicon.ico', 'robots.txt', 'sitemap.xml', 'manifest.json', 'sw.js', 'offline.html',
            'apple-touch-icon*', '.well-known/*',
        ],
    ],

    // ------------------------------------------------------------------
    // Jam operasional toko (WIB, format 24 jam "H:i").
    // Dipakai badge Buka/Tutup dan tombol WhatsApp melayang.
    // ------------------------------------------------------------------
    'operating_hours' => [
        'open'  => env('STORE_OPEN_TIME', '06:00'),
        'close' => env('STORE_CLOSE_TIME', '22:00'),
    ],

    // ------------------------------------------------------------------
    // Laporan konversi di dashboard Super Admin
    // ------------------------------------------------------------------
    'conversion' => [
        // Akun masuk daftar "Banyak Dilihat, Belum Laku" bila dilihat minimal sekian pengunjung unik pada rentang laporan
        'min_viewers' => (int) env('CONVERSION_MIN_VIEWERS', 5),
    ],

];