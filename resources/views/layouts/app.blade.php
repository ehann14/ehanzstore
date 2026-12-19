<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EHANZSTORE.ID - Marketplace Akun Clash of Clans')</title>
    <meta name="description" content="@yield('description', 'Marketplace akun Clash of Clans terpercaya. Akun TH tinggi, hero upgrade, transaksi aman via WhatsApp dengan garansi.')">
    @stack('meta')
    @include('layouts.partials.favicon')
    @include('layouts.partials.csrf-refresh')

    <link rel="preload" href="{{ asset('fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/nunito-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>


    <script src="{{ asset('js/alpine.min.js') }}" defer></script>
    <style>
        [x-cloak] { display: none !important; }
        body {
            background-color: #020617;
            color: #e2e8f0;
            /* Cahaya halus di latar supaya tampilan tidak terasa datar/kaku (warna tetap sama) */
            background-image:
                radial-gradient(900px 520px at 8% -8%, rgba(6, 69, 173, 0.22), transparent 60%),
                radial-gradient(700px 440px at 100% 2%, rgba(59, 130, 246, 0.10), transparent 55%);
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
        /* Font judul/harga: Nunito (ujung huruf membulat), sedikit lebih rapat agar tetap rapi */
        .font-display { letter-spacing: -0.01em; }

        .glass {
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.07);
        }
        .glass-strong {
            background: rgba(15, 23, 42, 0.78);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.09);
        }
        .glow-text { text-shadow: 0 0 20px rgba(59, 130, 246, 0.45); }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #020617; }
        ::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #3b82f6; }

        /* Badge jam operasional (Buka / Tutup). Warna mengikuti atribut data-open yang diperbarui oleh skrip di bawah. */
        .sh-badge[data-open="1"] { color: #6ee7b7; background: linear-gradient(rgba(16,185,129,.14), rgba(16,185,129,.14)), #0b1220; border-color: rgba(16,185,129,.35); }
        .sh-badge[data-open="0"] { color: #cbd5e1; background: linear-gradient(rgba(100,116,139,.16), rgba(100,116,139,.16)), #0b1220; border-color: rgba(100,116,139,.4); }
        .sh-badge .sh-dot { width: .5rem; height: .5rem; border-radius: 9999px; background: #94a3b8; flex-shrink: 0; }
        .sh-badge[data-open="1"] .sh-dot { background: #10b981; }

        /* Menu bawah pembeli (HP): sembunyikan saat mengetik, dan geser tombol melayang supaya tidak tertutup */
        body:has(input:focus, textarea:focus, select:focus) #buyerBottomNav { display: none; }
        @media (max-width: 767px) {
            #pwaInstallBtn { bottom: calc(5rem + env(safe-area-inset-bottom, 0px)) !important; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tw-public.css') }}?v={{ @filemtime(public_path('css/tw-public.css')) }}">
    {{-- Font cadangan dengan ukuran disamakan ke Inter/Nunito, supaya teks tidak "melompat" saat font asli selesai dimuat (menekan CLS).
         Harus ditaruh SETELAH tw-public.css agar menimpa font-family bawaannya. --}}
    <style>
        @font-face { font-family: 'Inter Fallback'; src: local('Arial'), local('Liberation Sans'), local('Helvetica'); size-adjust: 107.57%; ascent-override: 90.06%; descent-override: 22.42%; line-gap-override: 0%; }
        @font-face { font-family: 'Nunito Fallback'; src: local('Arial'), local('Liberation Sans'), local('Helvetica'); size-adjust: 98.44%; ascent-override: 102.71%; descent-override: 35.86%; line-gap-override: 0%; }
        html { font-family: Inter, 'Inter Fallback', sans-serif; }
        .font-display { font-family: Nunito, 'Nunito Fallback', Inter, 'Inter Fallback', sans-serif; }

        /* Aksesibilitas: kontras warna minimal 4,5:1 (standar WCAG AA).
           - Teks abu-abu redup (slate-500/600) dicerahkan sedikit; tampilannya tetap lebih redup dari slate-400.
           - Latar tombol/lencana biru memakai biru yang lebih tua agar teks putih di atasnya terbaca jelas. */
        .text-slate-500, .text-slate-600 { color: #8494ab; }
        .bg-electric, .aria-pressed\:bg-electric[aria-pressed="true"] { background-color: #2563eb; }

        /* Titik navigasi banner: area sentuh 24x24 px (tampilan titiknya tetap kecil). */
        .slider-dot { display: flex; align-items: center; justify-content: center; height: 24px; min-width: 24px; padding: 0 8px; }
        .slider-dot:hover span:not(.bg-electric) { background-color: rgba(255, 255, 255, .6); }
    </style>
</head>
<body class="antialiased min-h-screen flex flex-col pb-[calc(3.75rem+env(safe-area-inset-bottom,0px))] md:pb-0 selection:bg-electric selection:text-white">

    @include('layouts.partials.navbar')

    <main class="flex-grow relative z-10">
        @yield('content')
    </main>

    @include('layouts.partials.footer')

    @include('layouts.partials.bottom-nav')

    <!-- Tombol WhatsApp melayang + status jam operasional (WIB) -->
    <div class="fixed bottom-[calc(4.75rem+env(safe-area-inset-bottom,0px))] md:bottom-5 right-5 z-40 flex flex-col items-end gap-2">
        <x-store-hours-badge :compact="true" />
        <a href="{{ $storeWaUrl }}" target="_blank" rel="noopener" aria-label="Chat WhatsApp"
           class="w-14 h-14 rounded-full bg-green-700 hover:bg-green-600 text-white flex items-center justify-center transition hover:scale-105">
            <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
        </a>
    </div>

    {{-- Bar pembanding akun (disembunyikan di halaman perbandingan itu sendiri) --}}
    {{-- Penanda untuk admin yang sedang login saat mode maintenance menyala (pengunjung umum melihat halaman maintenance) --}}
    @if(auth()->check() && \App\Support\Maintenance::isActive())
        <a href="{{ route('maintenance.exit') }}"
           class="fixed bottom-[calc(4.75rem+env(safe-area-inset-bottom,0px))] md:bottom-5 left-5 z-40 inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-amber-500 text-slate-900 text-xs font-bold shadow-xl shadow-black/40 hover:bg-amber-400 transition">
            <span class="w-2 h-2 rounded-full bg-slate-900 animate-pulse"></span>
            Mode admin: maintenance AKTIF. Klik untuk kembali ke halaman maintenance
        </a>
    @endif

    @unless(request()->routeIs('compare'))
        <x-compare-bar />
    @endunless

    {{-- Perbarui badge Buka/Tutup saat jam operasional (WIB) terlewati tanpa perlu memuat ulang halaman --}}
    <script>
        (function () {
            var badges = document.querySelectorAll('[data-store-hours]');
            if (!badges.length) return;

            var fmt;
            try {
                fmt = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hour12: false });
            } catch (e) { return; }

            function wibMinutes() {
                var h = 0, m = 0;
                fmt.formatToParts(new Date()).forEach(function (p) {
                    if (p.type === 'hour') h = parseInt(p.value, 10) % 24;
                    if (p.type === 'minute') m = parseInt(p.value, 10);
                });
                return h * 60 + m;
            }

            function refresh() {
                var now = wibMinutes();
                badges.forEach(function (el) {
                    var open = parseInt(el.getAttribute('data-open-min'), 10);
                    var close = parseInt(el.getAttribute('data-close-min'), 10);
                    var isOpen = open <= close ? (now >= open && now < close) : (now >= open || now < close);

                    if ((el.getAttribute('data-open') === '1') === isOpen) return;

                    el.setAttribute('data-open', isOpen ? '1' : '0');
                    var label = el.querySelector('[data-sh-label]');
                    if (label) label.textContent = isOpen ? 'Buka' : 'Tutup';
                    var note = el.querySelector('[data-sh-note]');
                    if (note) note.textContent = '\u00B7 ' + el.getAttribute(isOpen ? 'data-note-open' : 'data-note-closed');
                });
            }

            refresh();
            setInterval(refresh, 30000);
        })();
    </script>

    <script src="{{ asset('js/live-time.js') }}?v={{ @filemtime(public_path('js/live-time.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>