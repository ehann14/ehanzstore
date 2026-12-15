<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#020617">
    <title>@yield('title') - {{ auth()->user()?->isSuperAdmin() ? 'EHANZ' : 'Admin Posting' }}</title>
    @include('layouts.partials.favicon')
    @include('layouts.partials.csrf-refresh')
    @include('layouts.partials.pwa')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        midnight: '#020617',
                        royal: '#0645AD',
                        electric: '#3b82f6',
                        brand: { 300: '#93c5fd', 400: '#60a5fa', 500: '#3b82f6', 600: '#0645AD', 950: '#0b1220' },
                    },
                    fontFamily: { sans: ['Inter', 'sans-serif'], display: ['Nunito', 'Inter', 'sans-serif'] }
                }
            }
        }
    </script>
    <style type="text/tailwindcss">
        html, body { max-width: 100%; overflow-x: clip; }
        body { background-color: #020617; color: #e2e8f0; font-family: 'Inter', sans-serif; }
        .font-display { letter-spacing: -0.01em; }
        .glass { background: rgba(15, 23, 42, 0.4); backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.08); }
        .glass-strong { background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(24px); border: 1px solid rgba(255, 255, 255, 0.08); }
        .glass-panel { background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.08); }
        .sidebar-link { @apply flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm text-slate-400 border border-transparent hover:text-white hover:bg-white/5 transition-all; }
        .sidebar-link.active { @apply bg-electric/10 text-electric border-electric/20 font-medium; }
        .custom-scrollbar::-webkit-scrollbar { width: 5px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 10px; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #020617; }
        ::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #3b82f6; }
    </style>
    <style>
        /* ===== Penyempurnaan tampilan HP ===== */
        html { -webkit-text-size-adjust: 100%; -webkit-tap-highlight-color: transparent; }
        a, button, label, select, summary, [role="button"] { touch-action: manipulation; }
        .overflow-x-auto { -webkit-overflow-scrolling: touch; overscroll-behavior-x: contain; }

        @media (max-width: 1023.98px) {
            html { scroll-padding-top: 5.5rem; scroll-padding-bottom: 6.5rem; }
            /* Area sentuh menu lebih lega */
            .sidebar-link { padding-top: .8rem; padding-bottom: .8rem; }
            /* Tombol "Pasang Aplikasi" jangan menutupi bottom bar */
            #pwaInstallBtn { bottom: calc(5.75rem + env(safe-area-inset-bottom, 0px)) !important; }
            /* Saat mengetik, sembunyikan bottom bar supaya tidak menutupi form / loncat saat keyboard muncul */
            body:has(input:focus, textarea:focus, select:focus) #bottomNav { display: none; }
        }

        /* iOS otomatis zoom saat fokus ke kolom dengan font < 16px; cegah dengan ukuran 16px di HP */
        @media (max-width: 639.98px) {
            input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]):not([type="hidden"]):not([type="color"]),
            select, textarea { font-size: 16px; }
        }

        #drawerSheet { transition: transform .22s ease-out; }
        #drawerBackdrop { transition: opacity .22s ease-out; }
    </style>
</head>
<body class="antialiased min-h-screen selection:bg-electric selection:text-white">

    @php
        $user    = auth()->user();
        $isSuper = $user->isSuperAdmin();
        // Nama yang tampil di panel: Super Admin cukup "EHANZ", admin biasa "Admin Posting"
        $brand   = $isSuper ? 'EHANZ' : 'Admin Posting';

        // Jumlah stok lama (belum laku > N hari) untuk lencana di menu
        try {
            $staleBadge = \App\Models\CocAccount::stale()
                ->when(! $isSuper, fn ($q) => $q->where('created_by', $user->id))
                ->count();
        } catch (\Throwable $e) {
            $staleBadge = 0;
        }

        // Jumlah setoran titip jual yang belum dibayar ke pemilik akun (lencana di menu Titip Jual)
        try {
            $consignBadge = \App\Models\Sale::consignment()
                ->completed()
                ->whereNull('consignor_paid_at')
                ->when(! $isSuper, function ($q) use ($user) {
                    $q->where(function ($w) use ($user) {
                        $w->where('processed_by', $user->id)
                          ->orWhereHas('account', fn ($a) => $a->where('created_by', $user->id));
                    });
                })
                ->count();
        } catch (\Throwable $e) {
            $consignBadge = 0;
        }

        // Jumlah akun titipan yang sudah diisi penjual dan menunggu ditinjau (lencana di menu Link Titip)
        try {
            $sellerBadge = \App\Models\CocAccount::where('submission_status', \App\Models\CocAccount::SUBMISSION_SUBMITTED)
                ->where('publication_status', 'draft')
                ->when(! $isSuper, fn ($q) => $q->where('created_by', $user->id))
                ->count();
        } catch (\Throwable $e) {
            $sellerBadge = 0;
        }

        // Jumlah booking yang menunggu DP / keputusan (lencana di menu Booking)
        try {
            $bookingBadge = \App\Models\Booking::where(function ($q) {
                    $q->where('status', \App\Models\Booking::PENDING)
                      ->orWhere(fn ($x) => $x->where('status', \App\Models\Booking::EXPIRED)->where('dp_state', \App\Models\Booking::DP_HELD));
                })
                ->when(! $isSuper, fn ($q) => $q->whereHas('account', fn ($a) => $a->where('created_by', $user->id)))
                ->count();
        } catch (\Throwable $e) {
            $bookingBadge = 0;
        }

        // Jumlah pesanan joki yang perlu ditindaklanjuti: menunggu pembayaran + sudah dibayar belum dikerjakan (lencana di menu Joki Akun)
        try {
            $jokiBadge = \App\Models\JokiOrder::whereIn('status', [\App\Models\JokiOrder::PENDING, \App\Models\JokiOrder::PAID])->count();
        } catch (\Throwable $e) {
            $jokiBadge = 0;
        }

        $sections = [
            'Menu' => [
                ['href' => route($isSuper ? 'super-admin.dashboard' : 'admin.dashboard'), 'label' => 'Dashboard', 'active' => request()->routeIs('super-admin.dashboard'),
                 'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
                ['href' => route('admin.accounts.index'), 'label' => 'Kelola Akun', 'active' => request()->routeIs('admin.accounts.*'),
                 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
                ['href' => route('admin.account-emails.index'), 'label' => 'Email Akun', 'active' => request()->routeIs('admin.account-emails.*'),
                 'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                ['href' => route('admin.bookings.index'), 'label' => 'Booking DP', 'active' => request()->routeIs('admin.bookings.*'), 'badge' => $bookingBadge,
                 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                ['href' => route('admin.joki.index'), 'label' => 'Joki Akun', 'active' => request()->routeIs('admin.joki.*'), 'badge' => $jokiBadge,
                 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                ['href' => route('admin.stale.index'), 'label' => 'Stok Lama', 'active' => request()->routeIs('admin.stale.*'), 'badge' => $staleBadge,
                 'icon' => 'M5 3h14M5 21h14M7 3v3a5 5 0 002 4l3 2-3 2a5 5 0 00-2 4v3m10-18v3a5 5 0 01-2 4l-3 2 3 2a5 5 0 012 4v3'],
                ['href' => route('admin.seller-links.index'), 'label' => 'Link Titip Penjual', 'active' => request()->routeIs('admin.seller-links.*'), 'badge' => $sellerBadge,
                 'icon' => 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1'],
                ['href' => route('admin.consignments.index'), 'label' => 'Titip Jual', 'active' => request()->routeIs('admin.consignments.*'), 'badge' => $consignBadge,
                 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
                ['href' => route('admin.banners.index'), 'label' => 'Banner Beranda', 'active' => request()->routeIs('admin.banners.*'),
                 'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
                ['href' => route('admin.devices'), 'label' => 'Perangkat Login', 'active' => request()->routeIs('admin.devices*'),
                 'icon' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z'],
                ['href' => route('admin.password'), 'label' => 'Ganti Password', 'active' => request()->routeIs('admin.password*'),
                 'icon' => 'M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z'],
            ],
        ];

        if ($isSuper) {
            $sections['Super Admin'] = [
                ['href' => route('super-admin.analytics'), 'label' => 'Analitik', 'active' => request()->routeIs('super-admin.analytics'),
                 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                ['href' => route('super-admin.sales'), 'label' => 'Transaksi', 'active' => request()->routeIs('super-admin.sales'),
                 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['href' => route('super-admin.unsold'), 'label' => 'Belum Terjual', 'active' => request()->routeIs('super-admin.unsold'),
                 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
                ['href' => route('super-admin.customers'), 'label' => 'Pelanggan', 'active' => request()->routeIs('super-admin.customers*'),
                 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                ['href' => route('super-admin.reports.monthly'), 'label' => 'Laporan Bulanan', 'active' => request()->routeIs('super-admin.reports.*'),
                 'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                ['href' => route('super-admin.reviews'), 'label' => 'Ulasan Pembeli', 'active' => request()->routeIs('super-admin.reviews*'),
                 'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z'],
                ['href' => route('super-admin.admins'), 'label' => 'Manajemen Admin', 'active' => request()->routeIs('super-admin.admins'),
                 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
                ['href' => route('super-admin.activity-logs'), 'label' => 'Riwayat Aktivitas', 'active' => request()->routeIs('super-admin.activity-logs'),
                 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['href' => route('super-admin.joki-prices'), 'label' => 'Harga Joki', 'active' => request()->routeIs('super-admin.joki-prices*'),
                 'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
                ['href' => route('super-admin.payment'), 'label' => 'Pembayaran (QRIS)', 'active' => request()->routeIs('super-admin.payment*'),
                 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
                ['href' => route('super-admin.maintenance'), 'label' => 'Maintenance', 'active' => request()->routeIs('super-admin.maintenance*'),
                 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
                ['href' => route('super-admin.bandwidth'), 'label' => 'Hemat Bandwidth', 'active' => request()->routeIs('super-admin.bandwidth*'),
                 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'],
                ['href' => route('super-admin.security'), 'label' => 'Keamanan', 'active' => request()->routeIs('super-admin.security*'),
                 'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
            ];
        }

        // Admin biasa tidak punya halaman Dashboard (beranda mereka = Kelola Akun), jadi menu Dashboard disembunyikan.
        if (! $isSuper) {
            $sections['Menu'] = array_values(array_filter($sections['Menu'], fn ($i) => $i['label'] !== 'Dashboard'));
        }

        $flatNav = collect($sections)->flatten(1);

        // Menu bawah (HP): 4 pintasan utama + tombol Menu untuk sisanya
        $bottomLabels = ['Dashboard', 'Kelola Akun', 'Booking DP', 'Titip Jual'];
        $shortLabels  = ['Kelola Akun' => 'Akun', 'Booking DP' => 'Booking', 'Titip Jual' => 'Titip'];
        $bottomNav    = $flatNav->filter(fn ($i) => in_array($i['label'], $bottomLabels, true))->values();
        $menuHasBadge = $flatNav->filter(fn ($i) => ! in_array($i['label'], $bottomLabels, true))
                                ->contains(fn ($i) => ! empty($i['badge']));
    @endphp

    <!-- Sidebar (desktop) : fixed di kiri -->
    <aside class="hidden lg:flex flex-col fixed inset-y-0 left-0 w-72 glass-strong border-r border-white/5 z-40">
        <div class="p-6 flex items-center gap-3 border-b border-white/5">
            <div class="relative w-11 h-11 shrink-0 flex items-center justify-center bg-white rounded-xl overflow-hidden shadow-lg shadow-electric/20">
                <img src="{{ asset('images/logo.png') }}" class="w-10 h-10 object-contain" alt="EHANZSTORE"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                <div class="hidden absolute inset-0 bg-electric text-white font-display font-bold text-xl items-center justify-center">E</div>
            </div>
            <div>
                <h1 class="font-display font-bold text-white leading-none">{{ $brand }}</h1>
            </div>
            <div class="ml-auto">
                <button type="button" class="ntf-bell relative shrink-0 w-10 h-10 flex items-center justify-center rounded-xl text-slate-300 hover:text-white hover:bg-white/5 active:bg-white/10 transition" aria-label="Notifikasi" aria-haspopup="dialog">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <span class="ntf-badge absolute -top-0.5 -right-0.5 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-500 text-[9px] font-bold text-white items-center justify-center" style="display:none">0</span>
                </button>
            </div>
        </div>

        <nav class="flex-1 min-h-0 p-4 overflow-y-auto custom-scrollbar">
            @foreach($sections as $title => $items)
                <p class="px-4 mt-4 first:mt-0 mb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-600">{{ $title }}</p>
                <div class="space-y-1">
                    @foreach($items as $item)
                        <a href="{{ $item['href'] }}" class="sidebar-link {{ $item['active'] ? 'active' : '' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/></svg>
                            {{ $item['label'] }}
                            @if(!empty($item['badge']))
                                <span class="ml-auto min-w-[1.25rem] h-5 px-1.5 rounded-full bg-amber-500/90 text-[10px] font-bold text-slate-900 flex items-center justify-center">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach

            <p class="px-4 mt-6 mb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-600">Lainnya</p>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="sidebar-link">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                Lihat Website
            </a>
        </nav>

        <div class="p-4 border-t border-white/5 space-y-3 shrink-0">
            <!-- Jam realtime (WIB) -->
            <div class="px-4 py-3 rounded-xl bg-electric/10 border border-electric/20 text-center">
                <p class="font-mono text-xl font-bold text-white tracking-wider leading-none" data-live-clock="time">{{ now()->timezone('Asia/Jakarta')->format('H:i:s') }}</p>
                <p class="text-[11px] text-slate-400 mt-1.5" data-live-clock="date">{{ now()->timezone('Asia/Jakarta')->format('d M Y') }}</p>
                <p class="text-[9px] uppercase tracking-widest text-electric/80 mt-1">WIB</p>
            </div>
            <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-white/5">
                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-royal to-electric flex items-center justify-center text-white text-sm font-bold shrink-0">
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-white truncate">{{ $user->name }}</p>
                </div>
            </div>
            <button onclick="openLogout()" class="w-full flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm text-red-400 hover:bg-red-500/10 transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                Keluar Sistem
            </button>
        </div>
    </aside>

    <!-- Konten: diberi padding kiri selebar sidebar di desktop -->
    <main class="min-w-0 w-full lg:pl-72 relative">
        <div class="p-4 pb-28 sm:p-6 sm:pb-28 lg:px-10 lg:py-8">
            <!-- Header mobile: menempel di atas, aman dari notch / status bar -->
            <header class="lg:hidden sticky top-0 z-30 -mx-4 sm:-mx-6 -mt-4 sm:-mt-6 mb-5 px-4 sm:px-6 pb-3 bg-midnight/85 backdrop-blur-xl border-b border-white/5"
                    style="padding-top: calc(env(safe-area-inset-top, 0px) + .75rem)">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 shrink-0 flex items-center justify-center bg-white rounded-lg overflow-hidden">
                        <img src="{{ asset('images/logo.png') }}" class="w-8 h-8 object-contain" alt="" onerror="this.style.display='none'">
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] uppercase tracking-widest text-slate-500 leading-none">{{ $brand }}</p>
                        <p class="font-display font-bold text-white truncate leading-tight mt-1">@yield('title', $brand)</p>
                    </div>
<button type="button" class="ntf-bell relative shrink-0 w-10 h-10 flex items-center justify-center rounded-xl text-slate-300 hover:text-white hover:bg-white/5 active:bg-white/10 transition" aria-label="Notifikasi" aria-haspopup="dialog">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <span class="ntf-badge absolute -top-0.5 -right-0.5 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-500 text-[9px] font-bold text-white items-center justify-center" style="display:none">0</span>
                </button>
                    <span class="shrink-0 font-mono text-xs text-electric" data-live-clock="time">{{ now()->timezone('Asia/Jakarta')->format('H:i:s') }}</span>
                </div>
            </header>

            @if(session('success'))
                <div class="mb-6 p-4 rounded-xl bg-green-500/10 border border-green-500/20 text-green-300 text-sm flex items-center gap-3">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-300 text-sm flex items-center gap-3">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- Bottom bar (HP) -->
    <nav id="bottomNav" class="lg:hidden fixed inset-x-0 bottom-0 z-40 bg-midnight/90 backdrop-blur-xl border-t border-white/10"
         style="padding-bottom: env(safe-area-inset-bottom, 0px)" aria-label="Navigasi utama">
        <div class="grid" style="grid-template-columns: repeat({{ $bottomNav->count() + 1 }}, minmax(0, 1fr))">
            @foreach($bottomNav as $item)
                <a href="{{ $item['href'] }}"
                   class="relative flex flex-col items-center justify-center gap-1 py-2.5 text-[10.5px] font-medium transition-colors {{ $item['active'] ? 'text-electric' : 'text-slate-400 active:text-white' }}"
                   @if($item['active']) aria-current="page" @endif>
                    @if($item['active'])<span class="absolute top-0 h-0.5 w-8 rounded-full bg-electric"></span>@endif
                    <span class="relative">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="{{ $item['active'] ? 2.2 : 1.8 }}" d="{{ $item['icon'] }}"/></svg>
                        @if(!empty($item['badge']))
                            <span class="absolute -top-1.5 -right-2.5 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-amber-500 text-[9px] font-bold text-slate-900 flex items-center justify-center">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                        @endif
                    </span>
                    {{ $shortLabels[$item['label']] ?? $item['label'] }}
                </a>
            @endforeach
            <button type="button" onclick="openDrawer()" class="relative flex flex-col items-center justify-center gap-1 py-2.5 text-[10.5px] font-medium text-slate-400 active:text-white" aria-haspopup="dialog" aria-controls="drawer">
                <span class="relative">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    @if($menuHasBadge)<span class="absolute -top-0.5 -right-1 w-2.5 h-2.5 rounded-full bg-amber-500 border-2 border-midnight"></span>@endif
                </span>
                Menu
            </button>
        </div>
    </nav>

    <!-- Menu lengkap (HP): panel geser dari bawah -->
    <div id="drawer" class="lg:hidden hidden fixed inset-0 z-[60]" aria-hidden="true">
        <div id="drawerBackdrop" class="absolute inset-0 bg-black/70 backdrop-blur-sm opacity-0" onclick="closeDrawer()"></div>
        <div id="drawerSheet" class="absolute inset-x-0 bottom-0 max-h-[88vh] flex flex-col glass-strong rounded-t-3xl border-t border-white/10 shadow-2xl translate-y-full"
             role="dialog" aria-modal="true" aria-label="Menu">
            <div class="pt-3 flex justify-center shrink-0"><span class="w-10 h-1 rounded-full bg-white/20"></span></div>

            <div class="flex items-center gap-3 px-5 pt-3 pb-4 shrink-0 border-b border-white/5">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-royal to-electric flex items-center justify-center text-white font-bold shrink-0">
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-white truncate">{{ $user->name }}</p>
                    <p class="text-[11px] text-slate-500">{{ $brand }}</p>
                </div>
                <button type="button" onclick="closeDrawer()" class="w-10 h-10 -mr-2 flex items-center justify-center rounded-xl text-slate-400 active:bg-white/10" aria-label="Tutup menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-3 py-3 custom-scrollbar">
                @foreach($sections as $title => $items)
                    <p class="px-3 {{ $loop->first ? 'mt-1' : 'mt-4' }} mb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-600">{{ $title }}</p>
                    <div class="space-y-1">
                        @foreach($items as $item)
                            <a href="{{ $item['href'] }}" class="sidebar-link {{ $item['active'] ? 'active' : '' }}">
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/></svg>
                                {{ $item['label'] }}
                                @if(!empty($item['badge']))
                                    <span class="ml-auto min-w-[1.25rem] h-5 px-1.5 rounded-full bg-amber-500/90 text-[10px] font-bold text-slate-900 flex items-center justify-center">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach

                <p class="px-3 mt-4 mb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-600">Lainnya</p>
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="sidebar-link">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    Lihat Website
                </a>
            </nav>

            <div class="px-3 pt-2 pb-3 shrink-0 border-t border-white/5" style="padding-bottom: calc(env(safe-area-inset-bottom, 0px) + .75rem)">
                <button type="button" onclick="closeDrawer(); openLogout()" class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm text-red-400 active:bg-red-500/10 transition-all">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Keluar Sistem
                </button>
            </div>
        </div>
    </div>

    <!-- Modal keluar -->
    <div id="logoutModal" class="hidden fixed inset-0 z-[100] items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
        <div class="glass-strong w-full max-w-md rounded-3xl p-6 sm:p-8 border border-white/10 shadow-2xl">
            <div class="w-14 h-14 bg-red-500/10 rounded-full flex items-center justify-center mb-4 text-red-400">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            </div>
            <h3 class="text-xl font-display font-bold text-white mb-2">Konfirmasi Keluar</h3>
            <p class="text-sm text-slate-400 mb-6">Apakah Anda yakin ingin mengakhiri sesi admin?</p>
            <div class="flex gap-3">
                <button onclick="closeLogout()" class="flex-1 py-3 rounded-xl border border-white/10 text-slate-300 hover:bg-white/5 transition">Batal</button>
                <form action="{{ route('logout') }}" method="POST" class="flex-1">@csrf<button type="submit" class="w-full py-3 rounded-xl bg-red-600 hover:bg-red-500 text-white font-bold transition">Ya, Keluar</button></form>
            </div>
        </div>
    </div>

    <script>
        function openLogout()  { var m = document.getElementById('logoutModal'); m.classList.remove('hidden'); m.classList.add('flex'); }
        function closeLogout() { var m = document.getElementById('logoutModal'); m.classList.add('hidden'); m.classList.remove('flex'); }
        document.getElementById('logoutModal').addEventListener('click', function (e) { if (e.target === this) closeLogout(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeLogout(); closeDrawer(); } });

        // ----- Menu geser (HP) -----
        var drawerEl = document.getElementById('drawer');
        var drawerSheet = document.getElementById('drawerSheet');
        var drawerBackdrop = document.getElementById('drawerBackdrop');
        var drawerTimer = null;
        function openDrawer() {
            clearTimeout(drawerTimer);
            drawerEl.classList.remove('hidden');
            drawerEl.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(function () { requestAnimationFrame(function () {
                drawerSheet.classList.remove('translate-y-full');
                drawerBackdrop.classList.remove('opacity-0');
            }); });
        }
        function closeDrawer() {
            if (drawerEl.classList.contains('hidden')) { return; }
            drawerSheet.classList.add('translate-y-full');
            drawerBackdrop.classList.add('opacity-0');
            drawerEl.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            drawerTimer = setTimeout(function () { drawerEl.classList.add('hidden'); }, 230);
        }
        // Tautan di dalam menu: tutup panel (berguna untuk tautan yang membuka tab baru)
        drawerEl.addEventListener('click', function (e) { if (e.target.closest('a')) { closeDrawer(); } });
        // Layar diputar / melebar ke desktop: pastikan panel tertutup
        window.addEventListener('resize', function () { if (window.innerWidth >= 1024) { closeDrawer(); } });
    </script>

    @include('layouts.partials.admin-notifications')

    @stack('outside-forms')
    {{-- Jam & hitung mundur realtime: ditanam langsung di halaman (tidak bergantung pada file di public/js) --}}
    <script>
    /*!
     * EHANZSTORE - waktu realtime
     *  1. [data-countdown]   hitung mundur garansi (berjalan tiap detik)
     *  2. [data-live-clock]  jam / tanggal WIB (time | date | datetime)
     * Teks awal tetap dirender server, jadi halaman tetap benar kalau JS mati.
     */
    (function () {
        'use strict';

        var TZ = 'Asia/Jakarta';
        var pad = function (n) { return n < 10 ? '0' + n : '' + n; };

        var TONES = {
            green: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            amber: 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            red:   'bg-red-500/15 text-red-300 border-red-500/30'
        };
        var ALL_TONE_CLASSES = (TONES.green + ' ' + TONES.amber + ' ' + TONES.red).split(' ');

        var fmtTime, fmtDate;
        try {
            fmtTime = new Intl.DateTimeFormat('en-GB', { timeZone: TZ, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
            fmtDate = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });
        } catch (e) { /* browser lama: pakai jam perangkat */ }

        function wibTime(d) {
            if (!fmtTime) { return pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()); }
            var p = {};
            fmtTime.formatToParts(d).forEach(function (x) { p[x.type] = x.value; });
            return (p.hour === '24' ? '00' : p.hour) + ':' + p.minute + ':' + p.second;
        }

        function wibDate(d) { return fmtDate ? fmtDate.format(d) : d.toDateString(); }

        function setTone(el, tone) {
            if (el.dataset.tone === tone) { return; }
            ALL_TONE_CLASSES.forEach(function (c) { el.classList.remove(c); });
            TONES[tone].split(' ').forEach(function (c) { el.classList.add(c); });
            el.dataset.tone = tone;
        }

        function tickCountdown(now) {
            var nodes = document.querySelectorAll('[data-countdown]');
            for (var i = 0; i < nodes.length; i++) {
                var el = nodes[i];
                var end = Date.parse(el.getAttribute('data-countdown'));
                if (isNaN(end)) { continue; }

                var left = Math.floor((end - now) / 1000);
                var text, tone;

                if (left <= 0) {
                    text = el.getAttribute('data-expired') || 'Garansi berakhir';
                    tone = 'red';
                } else {
                    var d = Math.floor(left / 86400);
                    var h = Math.floor((left % 86400) / 3600);
                    var m = Math.floor((left % 3600) / 60);
                    var s = left % 60;
                    var clock = pad(h) + ':' + pad(m) + ':' + pad(s);
                    text = (el.getAttribute('data-prefix') || '') + (d > 0 ? d + ' hari ' + clock : clock);
                    tone = d >= 1 ? 'green' : 'amber';
                }

                if (el.textContent !== text) { el.textContent = text; }
                if (el.hasAttribute('data-badge')) { setTone(el, tone); }
            }
        }

        function tickClock(now) {
            var nodes = document.querySelectorAll('[data-live-clock]');
            if (!nodes.length) { return; }
            var d = new Date(now);
            for (var i = 0; i < nodes.length; i++) {
                var mode = nodes[i].getAttribute('data-live-clock');
                var text = mode === 'date' ? wibDate(d) : (mode === 'datetime' ? wibDate(d) + ', ' + wibTime(d) : wibTime(d));
                if (nodes[i].textContent !== text) { nodes[i].textContent = text; }
            }
        }

        function tick() {
            var now = Date.now();
            tickCountdown(now);
            tickClock(now);
        }

        // Dipakai halaman lain (mis. dashboard) untuk menampilkan jam WIB
        window.EhzTime = { time: function () { return wibTime(new Date()); }, date: function () { return wibDate(new Date()); } };

        function start() {
            tick();
            // Selaraskan dengan pergantian detik supaya angka tidak "loncat"
            setTimeout(function () { tick(); setInterval(tick, 1000); }, 1000 - (Date.now() % 1000));
        }

        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
    })();
    </script>
    @stack('scripts')
</body>
</html>