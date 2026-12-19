<footer class="bg-ink text-slate-300 pt-16 pb-8 border-t border-white/5">
    <div class="max-w-7xl mx-auto px-4 grid md:grid-cols-4 gap-12">

        <!-- Brand -->
        <div class="md:col-span-1">
            <div class="flex items-center gap-3 mb-5">
                <div class="w-11 h-11 bg-white rounded-2xl flex items-center justify-center overflow-hidden">
                    <img src="{{ asset('images/logo-96.webp') }}" alt="EHANZSTORE.ID" class="w-9 h-9 object-contain">
                </div>
                <span class="font-display font-extrabold text-white text-xl">EHANZSTORE</span>
            </div>
            <p class="text-sm leading-relaxed text-slate-400 mb-6">
                Marketplace jual beli akun Clash of Clans. Transaksi aman, akun dicek sebelum listing, dan ada garansi setelah pembelian.
            </p>
            <div class="flex gap-3">
                <a href="{{ $storeIgUrl }}" target="_blank" rel="noopener" aria-label="Instagram"
                   class="w-10 h-10 rounded-full bg-white flex items-center justify-center hover:scale-110 transition">
                    <img src="{{ asset('images/social/instagram.svg') }}" alt="Instagram" class="w-5 h-5 object-contain">
                </a>
                <a href="{{ $storeWaUrl }}" target="_blank" rel="noopener" aria-label="WhatsApp"
                   class="w-10 h-10 rounded-full bg-white flex items-center justify-center hover:scale-110 transition">
                    <img src="{{ asset('images/social/whatsapp.svg') }}" alt="WhatsApp" class="w-5 h-5 object-contain">
                </a>
            </div>
        </div>

        <!-- Menu -->
        <div>
            <h3 class="text-white font-semibold mb-5">Menu</h3>
            <ul class="space-y-3 text-sm">
                <li><a href="{{ route('home') }}" class="text-slate-400 hover:text-white transition">Beranda</a></li>
                <li><a href="{{ route('catalog') }}" class="text-slate-400 hover:text-white transition">Katalog Akun</a></li>
                <li><a href="{{ route('joki') }}" class="text-slate-400 hover:text-white transition">Joki Akun (Wall, Event, Rawat)</a></li>
                <li><a href="{{ route('how.to.buy') }}" class="text-slate-400 hover:text-white transition">Cara Membeli</a></li>
                <li><a href="{{ route('warranty') }}" class="text-slate-400 hover:text-white transition">Ketentuan Garansi</a></li>
                <li><a href="{{ route('booking.terms') }}" class="text-slate-400 hover:text-white transition">Syarat &amp; Ketentuan Booking DP</a></li>
                <li><a href="{{ route('consignment.terms') }}" class="text-slate-400 hover:text-white transition">Titip Akun untuk Dijual</a></li>
            </ul>
        </div>

        <!-- Kontak -->
        <div class="md:col-span-2">
            <h3 class="text-white font-semibold mb-5">Kontak</h3>
            <div class="space-y-4 text-sm">
                <a href="{{ $storeWaUrl }}" target="_blank" rel="noopener" class="flex items-center gap-3 group">
                    <span class="w-9 h-9 rounded-lg bg-white flex items-center justify-center shrink-0">
                        <img src="{{ asset('images/social/whatsapp.svg') }}" alt="WhatsApp" class="w-5 h-5 object-contain">
                    </span>
                    <span>
                        <span class="block text-slate-500 text-xs">WhatsApp Admin</span>
                        <span class="text-white font-medium group-hover:text-electric transition">{{ $storeWaDisplay }}</span>
                    </span>
                </a>
                <a href="{{ $storeIgUrl }}" target="_blank" rel="noopener" class="flex items-center gap-3 group">
                    <span class="w-9 h-9 rounded-lg bg-white flex items-center justify-center shrink-0">
                        <img src="{{ asset('images/social/instagram.svg') }}" alt="Instagram" class="w-5 h-5 object-contain">
                    </span>
                    <span>
                        <span class="block text-slate-500 text-xs">Instagram</span>
                        <span class="text-white font-medium group-hover:text-electric transition">&#64;{{ $storeIg }}</span>
                    </span>
                </a>
                <a href="mailto:ferhan142009@gmail.com" class="flex items-center gap-3 group">
                    <span class="w-9 h-9 rounded-lg bg-white flex items-center justify-center shrink-0">
                        <img src="{{ asset('images/social/gmail.svg') }}" alt="Gmail" class="w-5 h-5 object-contain">
                    </span>
                    <span>
                        <span class="block text-slate-500 text-xs">Email Bisnis</span>
                        <span class="text-white font-medium group-hover:text-electric transition">ferhan142009@gmail.com</span>
                    </span>
                </a>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 mt-12 pt-6 border-t border-white/5 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} EHANZSTORE.ID. Seluruh hak cipta dilindungi.
    </div>
</footer>