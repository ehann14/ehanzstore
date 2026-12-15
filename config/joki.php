<?php

/**
 * Pengaturan fitur Joki Akun (Clash of Clans).
 *
 * HARGA TIDAK DISIMPAN DI SINI. Harga per level wall, harga joki event, dan harga joki rawat akun
 * disimpan di tabel `joki_prices` dan diubah Super Admin lewat menu "Harga Joki".
 * Angka di bagian 'defaults' hanya dipakai saat tabel pertama kali dibuat (migrasi / file SQL).
 */
return [

    // Layanan yang dijual. Kunci (rawat / event / wall) dipakai di database, jangan diganti.
    'services' => [
        'wall' => [
            'name'  => 'Joki Wall',
            'short' => 'Wall',
            'unit'  => 'wall',
            'desc'  => 'Upgrade wall akunmu sampai level yang dipilih. Harga dihitung per wall, jadi bayar sesuai jumlah wall yang kamu mau.',
        ],
        'event' => [
            'name'  => 'Joki Event',
            'short' => 'Event',
            'unit'  => 'event',
            'desc'  => 'Menyelesaikan misi event di akunmu sampai tuntas. Hanya beresin misi event, jadi tidak ada pilihan prioritas.',
        ],
        'rawat' => [
            'name'  => 'Joki Rawat Akun',
            'short' => 'Rawat Akun',
            'unit'  => 'bulan',
            'desc'  => 'Akunmu dirawat selama sebulan: koleksi resource, donasi, upgrade berjalan, dan menjaga akun tetap aktif. Kamu bisa request sampai 3 prioritas yang dikerjakan lebih dulu.',
        ],
    ],

    // Perkiraan lama pengerjaan yang tampil di halaman joki.
    'eta_text' => '1-3 hari',

    // Batas input supaya form tidak disalahgunakan.
    'max_wall_per_level' => 2000,   // jumlah wall maksimal per level dalam satu pesanan
    'max_event_qty'      => 10,     // jumlah event maksimal per pesanan
    'max_rawat_months'   => 12,     // lama rawat akun maksimal per pesanan (bulan)
    'max_rawat_priorities' => 3,    // jumlah prioritas yang boleh diminta pembeli pada joki rawat akun
    'max_th_level'       => 25,     // batas atas isian level Town Hall

    // Pesanan aktif (belum selesai / batal) maksimal per nomor WhatsApp.
    'max_open_per_phone' => (int) env('JOKI_MAX_OPEN_PER_PHONE', 3),

    // Harga awal. Joki Rawat Akun = harga per 1 bulan (0 = "harga menyesuaikan, tanya admin").
    'defaults' => [
        'wall' => [
            12 => 70,
            13 => 100,
            14 => 145,
            15 => 230,
            16 => 280,
            17 => 345,
            18 => 450,
            19 => 550,
        ],
        'event' => 7000,
        'rawat' => 30000,
    ],
];