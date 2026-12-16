@extends('layouts.app')

@section('title', 'Joki Akun Clash of Clans (Wall, Event, Rawat Akun) - EHANZSTORE.ID')
@section('description', 'Jasa joki akun Clash of Clans: joki wall per level, joki event, dan joki rawat akun. Proses cepat 1-3 hari, bayar via QRIS, pantau pesanan lewat link pribadi.')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

    $firstOpen = collect(['wall', 'event', 'rawat'])->first(fn ($s) => $open[$s] ?? false);
    $anyOpen   = $firstOpen !== null;

    $wallPrices = $wall->mapWithKeys(fn ($w) => [$w->level => (int) $w->price])->all();

    $waAsk = $storeWaUrl . '?text=' . rawurlencode('Halo Admin EHANZSTORE, saya mau tanya soal joki akun COC.');

    $bag = $errors->getBag('joki');

    $steps = [
        ['n' => '1', 'title' => 'Isi form pesanan',     'text' => 'Pilih layanan, isi Player Tag dan jumlahnya. Total harga langsung terhitung.'],
        ['n' => '2', 'title' => 'Bayar via QRIS',       'text' => 'Setelah pesanan dibuat, scan QRIS di halaman pesananmu lalu kirim bukti bayar ke admin.'],
        ['n' => '3', 'title' => 'Kirim data login',     'text' => 'Data login akun dikirim langsung ke admin lewat WhatsApp, bukan lewat form ini.'],
        ['n' => '4', 'title' => 'Pantau & selesai',     'text' => 'Pantau progres lewat link pesananmu. Estimasi pengerjaan ' . config('joki.eta_text', '1-3 hari') . '.'],
    ];

    $perks = [
        ['t' => 'Proses cepat', 'd' => 'Estimasi ' . config('joki.eta_text', '1-3 hari') . ' setelah pembayaran dikonfirmasi.'],
        ['t' => 'Pantau progres', 'd' => 'Link pesanan pribadi menampilkan status dan jumlah wall yang sudah selesai.'],
        ['t' => 'Harga transparan', 'd' => 'Harga per wall dan total terlihat jelas sebelum kamu memesan.'],
        ['t' => 'CS responsif', 'd' => 'Ada kendala? Admin siap membantu lewat WhatsApp.'],
    ];

    $fieldClass = 'w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-electric';
@endphp

<div class="{{ $banners->isNotEmpty() ? 'pt-20 sm:pt-28' : 'pt-24 sm:pt-32' }} pb-20">

    {{-- ===================== HERO ===================== --}}
    <section class="{{ $banners->isNotEmpty() ? 'max-w-7xl' : 'max-w-6xl' }} mx-auto px-4">
        @if($banners->isNotEmpty())
            {{-- Banner sama dengan beranda (diatur admin di menu Banner). Lebih dari satu = slider otomatis. --}}
            <h1 class="sr-only">Joki Akun Clash of Clans: Wall, Event, dan Rawat Akun</h1>

            <div x-data="bannerSlider({{ $banners->count() }})"
                 @mouseenter="pause()" @mouseleave="play()"
                 @touchstart.passive="touchStart($event)" @touchend.passive="touchEnd($event)"
                 class="relative overflow-hidden rounded-2xl sm:rounded-3xl border border-white/10 bg-slate-900 shadow-2xl shadow-black/40 w-full aspect-[2/1] md:aspect-[8/3] group cursor-grab active:cursor-grabbing">

                {{-- Ukuran & perilaku sama persis dengan slider banner di beranda --}}
                <div class="flex h-full w-full transition-transform duration-500 ease-out will-change-transform"
                     :style="'transform: translateX(-' + (current * 100) + '%)'">

                    @foreach($banners as $i => $banner)
                        @php
                            $tag   = $banner->link_url ? 'a' : 'div';
                            $attrs = $banner->link_url ? 'href="' . e($banner->link_url) . '" target="_blank" rel="noopener"' : '';
                        @endphp

                        <{{ $tag }} {!! $attrs !!} class="shrink-0 w-full h-full relative block overflow-hidden {{ $banner->link_url ? 'cursor-pointer' : '' }}">
                            {{-- Latar blur: mengisi ruang kosong di HP supaya banner tampil utuh, tidak terpotong --}}
                            <img src="{{ $banner->image_url }}" alt="" aria-hidden="true"
                                 loading="{{ $i === 0 ? 'eager' : 'lazy' }}" draggable="false"
                                 class="md:hidden absolute inset-0 w-full h-full object-cover scale-125 blur-2xl opacity-60 select-none pointer-events-none">
                            <img src="{{ $banner->image_url }}"
                                 alt="{{ $banner->title }}"
                                 loading="{{ $i === 0 ? 'eager' : 'lazy' }}"
                                 draggable="false"
                                 class="relative z-[1] w-full h-full object-contain md:object-cover object-center select-none pointer-events-none">
                        </{{ $tag }}>
                    @endforeach
                </div>

                @if($banners->count() > 1)
                    <button @click.stop="prev()" aria-label="Sebelumnya"
                            class="hidden md:flex absolute left-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/40 hover:bg-electric backdrop-blur text-white items-center justify-center transition z-20 border border-white/10 opacity-0 group-hover:opacity-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button @click.stop="next()" aria-label="Berikutnya"
                            class="hidden md:flex absolute right-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/40 hover:bg-electric backdrop-blur text-white items-center justify-center transition z-20 border border-white/10 opacity-0 group-hover:opacity-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>

                    <div class="absolute bottom-2 sm:bottom-4 left-1/2 -translate-x-1/2 flex gap-2 z-20">
                        @foreach($banners as $i => $banner)
                            <button @click.stop="go({{ $i }})" aria-label="Banner {{ $i + 1 }}"
                                    :class="current === {{ $i }} ? 'w-8 bg-electric' : 'w-2 bg-white/30 hover:bg-white/60'"
                                    class="h-2 rounded-full transition-all duration-300 shadow-sm"></button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3 mt-5">
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/15 text-xs font-bold text-blue-200">
                    <span class="w-2 h-2 rounded-full {{ $anyOpen ? 'bg-emerald-400 animate-pulse' : 'bg-slate-400' }}"></span>
                    {{ $anyOpen ? 'OPEN JOKI' : 'JOKI SEDANG TUTUP' }}
                </span>
                <a href="#pesan" class="px-6 py-3 rounded-full bg-electric hover:bg-blue-500 text-white font-bold text-sm transition shadow-lg shadow-electric/30">Pesan Sekarang</a>
                <a href="{{ $waAsk }}" target="_blank" rel="noopener" class="px-6 py-3 rounded-full border border-white/20 text-white font-semibold text-sm hover:bg-white/10 transition">Tanya Admin</a>
            </div>
        @else
        <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-royal/70 via-[#0b1d4d] to-midnight px-6 sm:px-12 py-10 sm:py-14">
            <div class="absolute -right-20 -top-20 w-72 h-72 rounded-full bg-electric/20 blur-3xl"></div>
            <div class="absolute -left-24 -bottom-24 w-72 h-72 rounded-full bg-royal/40 blur-3xl"></div>

            <div class="relative z-10 max-w-2xl">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-bold text-blue-200">
                    <span class="w-2 h-2 rounded-full {{ $anyOpen ? 'bg-emerald-400 animate-pulse' : 'bg-slate-400' }}"></span>
                    {{ $anyOpen ? 'OPEN JOKI' : 'JOKI SEDANG TUTUP' }}
                </span>
                <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-white mt-4 leading-tight">
                    Joki Akun <span class="text-electric glow-text">Clash of Clans</span>
                </h1>
                <p class="text-slate-300 mt-3 text-sm sm:text-base leading-relaxed">
                    Joki wall, joki event, dan joki rawat akun. Pesan lewat website, bayar via QRIS, dan pantau pesananmu lewat link pribadi.
                </p>

                <div class="flex flex-wrap gap-3 mt-6">
                    <a href="#pesan" class="px-6 py-3 rounded-full bg-electric hover:bg-blue-500 text-white font-bold text-sm transition shadow-lg shadow-electric/30">Pesan Sekarang</a>
                    <a href="{{ $waAsk }}" target="_blank" rel="noopener" class="px-6 py-3 rounded-full border border-white/20 text-white font-semibold text-sm hover:bg-white/10 transition">Tanya Admin</a>
                </div>
            </div>
        </div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mt-4">
            @foreach($perks as $p)
                <div class="glass rounded-2xl px-4 py-3.5">
                    <p class="font-display font-bold text-white text-sm">{{ $p['t'] }}</p>
                    <p class="text-xs text-slate-400 mt-1 leading-relaxed">{{ $p['d'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ===================== DAFTAR HARGA ===================== --}}
    <section class="max-w-6xl mx-auto px-4 mt-14">
        <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-white">Daftar Harga</h2>
        <p class="text-sm text-slate-400 mt-1">Harga bisa berubah sewaktu-waktu. Harga yang berlaku adalah yang tampil saat kamu membuat pesanan.</p>

        {{-- Wall --}}
        <div class="glass rounded-3xl p-5 sm:p-7 mt-6">
            <div class="flex flex-wrap items-center gap-3 mb-5">
                <h3 class="font-display font-bold text-xl text-white">{{ $services['wall']['name'] }}</h3>
                <span class="px-3 py-1 rounded-full border text-xs font-bold {{ $open['wall'] ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-slate-500/15 text-slate-300 border-slate-500/30' }}">
                    {{ $open['wall'] ? 'Open' : 'Ditutup' }}
                </span>
            </div>

            @if($wall->isEmpty())
                <p class="text-sm text-slate-400">Harga wall belum tersedia. Hubungi admin lewat WhatsApp.</p>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach($wall as $w)
                        <div class="rounded-2xl bg-white/[0.04] border border-white/10 px-4 py-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Level {{ $w->level }}</p>
                            <p class="font-display font-extrabold text-lg text-white mt-1">{{ $rp($w->price) }}<span class="text-xs font-semibold text-slate-400">/wall</span></p>
                        </div>
                    @endforeach
                </div>
            @endif
            <p class="text-xs text-slate-400 mt-4 leading-relaxed">{{ $services['wall']['desc'] }}</p>
        </div>

        <div class="grid md:grid-cols-2 gap-4 mt-4">
            {{-- Event --}}
            <div class="glass rounded-3xl p-5 sm:p-7">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="font-display font-bold text-xl text-white">{{ $services['event']['name'] }}</h3>
                    <span class="px-3 py-1 rounded-full border text-xs font-bold {{ $open['event'] ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-slate-500/15 text-slate-300 border-slate-500/30' }}">
                        {{ $open['event'] ? 'Open' : 'Ditutup' }}
                    </span>
                </div>
                <p class="font-display font-extrabold text-3xl text-white mt-3">
                    {{ $event ? $rp($event->price) : '-' }}<span class="text-sm font-semibold text-slate-400">/event</span>
                </p>
                <p class="text-xs text-slate-400 mt-3 leading-relaxed">{{ $services['event']['desc'] }}</p>
                <p class="text-xs text-slate-500 mt-1">Tanpa prioritas.</p>
            </div>

            {{-- Rawat akun --}}
            <div class="glass rounded-3xl p-5 sm:p-7">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="font-display font-bold text-xl text-white">{{ $services['rawat']['name'] }}</h3>
                    <span class="px-3 py-1 rounded-full border text-xs font-bold {{ $open['rawat'] ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-slate-500/15 text-slate-300 border-slate-500/30' }}">
                        {{ $open['rawat'] ? 'Open' : 'Ditutup' }}
                    </span>
                </div>
                @if($rawat && $rawat->price > 0)
                    <p class="font-display font-extrabold text-3xl text-white mt-3">{{ $rp($rawat->price) }}<span class="text-sm font-semibold text-slate-400">/bulan</span></p>
                    <p class="text-xs text-emerald-300 mt-1">Bisa request sampai {{ $limits['priorities'] }} prioritas.</p>
                @else
                    <p class="font-display font-extrabold text-2xl text-white mt-3">Harga menyesuaikan</p>
                    <p class="text-xs text-amber-300/90 mt-1">Admin menentukan harga setelah melihat kebutuhan akunmu.</p>
                @endif
                <p class="text-xs text-slate-400 mt-3 leading-relaxed">{{ $services['rawat']['desc'] }}</p>
            </div>
        </div>
    </section>

    {{-- ===================== FORM PESAN ===================== --}}
    <section id="pesan" class="max-w-6xl mx-auto px-4 mt-14 scroll-mt-28">
        <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-white">Buat Pesanan</h2>
        <p class="text-sm text-slate-400 mt-1">Isi data di bawah. Pesanan baru dikerjakan setelah pembayaran dikonfirmasi admin.</p>

        @if($bag->any())
            <div class="mt-5 p-4 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-300 text-sm">
                <ul class="list-disc pl-5 space-y-0.5">@foreach($bag->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
            </div>
        @endif

        @if(! $anyOpen)
            <div class="glass rounded-3xl p-10 text-center mt-6">
                <p class="text-slate-200 font-semibold">Joki sedang ditutup sementara.</p>
                <p class="text-sm text-slate-400 mt-1">Tanya admin kapan joki dibuka lagi.</p>
                <a href="{{ $waAsk }}" target="_blank" rel="noopener" class="inline-block mt-5 px-6 py-3 rounded-full bg-electric hover:bg-blue-500 text-white font-bold text-sm transition">Chat Admin</a>
            </div>
        @else
            <form method="POST" action="{{ route('joki.store') }}" class="relative mt-6 grid lg:grid-cols-3 gap-6"
                  x-data="jokiForm({
                      service: @js(old('service', $firstOpen)),
                      wall: @js((object) old('wall', [])),
                      qty: @js((int) old('qty', 1)),
                      prices: @js(['wall' => (object) $wallPrices, 'event' => (int) ($event->price ?? 0), 'rawat' => (int) ($rawat->price ?? 0)]),
                      limits: @js($limits),
                      open: @js($open)
                  })">
                @csrf
                <x-honeypot />

                <div class="lg:col-span-2 space-y-6">

                    {{-- 1. Layanan --}}
                    <div class="glass rounded-3xl p-5 sm:p-7">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">1. Pilih layanan</p>
                        <div class="grid sm:grid-cols-3 gap-3">
                            @foreach($services as $key => $svc)
                                <label class="relative block {{ $open[$key] ? 'cursor-pointer' : 'cursor-not-allowed opacity-50' }}">
                                    <input type="radio" name="service" value="{{ $key }}" x-model="service" class="sr-only" {{ $open[$key] ? '' : 'disabled' }}>
                                    <div class="rounded-2xl border px-4 py-3.5 transition"
                                         :class="service === '{{ $key }}' ? 'border-electric bg-electric/10 ring-2 ring-electric/40' : 'border-white/10 bg-white/[0.03] hover:bg-white/[0.06]'">
                                        <p class="font-display font-bold text-white text-sm">{{ $svc['name'] }}</p>
                                        <p class="text-[11px] mt-1 {{ $open[$key] ? 'text-emerald-300' : 'text-slate-400' }}">{{ $open[$key] ? 'Open' : 'Ditutup' }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- 2. Rincian --}}
                    <div class="glass rounded-3xl p-5 sm:p-7">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">2. Rincian pesanan</p>

                        {{-- Wall: jumlah per level --}}
                        <div x-show="service === 'wall'" x-cloak>
                            @if($wall->isEmpty())
                                <p class="text-sm text-slate-400">Harga wall belum tersedia.</p>
                            @else
                                <p class="text-xs text-slate-400 mb-3">Isi jumlah wall untuk level yang kamu mau. Boleh lebih dari satu level.</p>
                                <div class="grid sm:grid-cols-2 gap-3">
                                    @foreach($wall as $w)
                                        <div class="flex items-center gap-3 rounded-2xl bg-white/[0.04] border border-white/10 px-4 py-3">
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm font-bold text-white">Level {{ $w->level }}</p>
                                                <p class="text-[11px] text-slate-400">{{ $rp($w->price) }}/wall</p>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button type="button" @click="bump({{ $w->level }}, -10)" class="w-8 h-8 rounded-lg bg-white/5 hover:bg-white/10 text-slate-300 text-xs font-bold" aria-label="Kurangi 10">-10</button>
                                                <input type="number" inputmode="numeric" min="0" max="{{ $limits['wall'] }}"
                                                       name="wall[{{ $w->level }}]" x-model="wall[{{ $w->level }}]" @input="clamp({{ $w->level }})"
                                                       placeholder="0"
                                                       class="w-20 text-center bg-white/5 border border-white/10 rounded-xl py-2 text-sm text-white focus:outline-none focus:border-electric">
                                                <button type="button" @click="bump({{ $w->level }}, 10)" class="w-8 h-8 rounded-lg bg-white/5 hover:bg-white/10 text-slate-300 text-xs font-bold" aria-label="Tambah 10">+10</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="text-[11px] text-slate-500 mt-3">Maksimal {{ number_format($limits['wall'], 0, ',', '.') }} wall per level dalam satu pesanan.</p>
                            @endif
                        </div>

                        {{-- Event / Rawat: satu jumlah --}}
                        <div x-show="service === 'event' || service === 'rawat'" x-cloak>
                            <label for="j_qty" class="block text-xs font-semibold text-slate-400 mb-2">
                                <span x-show="service === 'event'">Jumlah event</span>
                                <span x-show="service === 'rawat'">Lama rawat akun (bulan)</span>
                            </label>
                            <input id="j_qty" type="number" inputmode="numeric" min="1" :max="service === 'event' ? limits.event : limits.rawat"
                                   name="qty" x-model="qty" @input="clampQty()" class="{{ $fieldClass }} max-w-[10rem]">
                            <p class="text-[11px] text-slate-500 mt-1.5">
                                <span x-show="service === 'event'">Maksimal {{ $limits['event'] }} event per pesanan.</span>
                                <span x-show="service === 'rawat'">Maksimal {{ $limits['rawat'] }} bulan per pesanan.</span>
                            </p>
                            <p x-show="service === 'rawat' && prices.rawat <= 0" x-cloak class="text-xs text-amber-300/90 mt-3">
                                Harga rawat akun menyesuaikan kebutuhan akunmu. Admin akan mengisi totalnya setelah menghubungimu.
                            </p>
                        </div>

                        {{-- Prioritas: hanya joki rawat akun. Joki event cuma menyelesaikan misi event. --}}
                        <div x-show="service === 'rawat'" x-cloak class="mt-5 pt-5 border-t border-white/10">
                            <p class="text-xs font-semibold text-slate-400">Request prioritas <span class="text-slate-600 font-normal">(opsional, maksimal {{ $limits['priorities'] }})</span></p>
                            <p class="text-[11px] text-slate-500 mt-1 mb-3">Tulis apa yang mau dikerjakan lebih dulu, mis. "upgrade Hero Pet" atau "prioritas Grand Warden".</p>
                            <div class="space-y-2.5">
                                @for($i = 0; $i < $limits['priorities']; $i++)
                                    <div class="flex items-center gap-3">
                                        <span class="w-7 h-7 shrink-0 rounded-full bg-electric/15 text-electric text-xs font-extrabold flex items-center justify-center">{{ $i + 1 }}</span>
                                        <input type="text" name="priorities[]" value="{{ old('priorities.' . $i) }}" maxlength="80" placeholder="Prioritas {{ $i + 1 }}" class="{{ $fieldClass }}">
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>

                    {{-- 3. Data pemesan --}}
                    <div class="glass rounded-3xl p-5 sm:p-7">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">3. Data pemesan</p>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label for="j_name" class="block text-xs font-semibold text-slate-400 mb-2">Nama</label>
                                <input id="j_name" type="text" name="buyer_name" value="{{ old('buyer_name') }}" maxlength="100" required placeholder="Nama kamu" class="{{ $fieldClass }}">
                            </div>
                            <div>
                                <label for="j_phone" class="block text-xs font-semibold text-slate-400 mb-2">Nomor WhatsApp</label>
                                <input id="j_phone" type="tel" inputmode="tel" name="buyer_phone" value="{{ old('buyer_phone') }}" maxlength="25" required placeholder="0812-3456-7890" class="{{ $fieldClass }}">
                            </div>
                            <div>
                                <label for="j_tag" class="block text-xs font-semibold text-slate-400 mb-2">Player Tag akun</label>
                                <input id="j_tag" type="text" name="player_tag" value="{{ old('player_tag') }}" maxlength="20" required placeholder="#2PP0LQ" autocapitalize="characters" class="{{ $fieldClass }}">
                            </div>
                            <div>
                                <label for="j_th" class="block text-xs font-semibold text-slate-400 mb-2">Level Town Hall <span class="text-slate-600 font-normal">(opsional)</span></label>
                                <input id="j_th" type="number" inputmode="numeric" min="1" max="{{ config('joki.max_th_level', 25) }}" name="th_level" value="{{ old('th_level') }}" placeholder="Contoh: 16" class="{{ $fieldClass }}">
                            </div>
                        </div>
                        <div class="mt-4">
                            <label for="j_notes" class="block text-xs font-semibold text-slate-400 mb-2">Catatan <span class="text-slate-600 font-normal">(opsional)</span></label>
                            <textarea id="j_notes" name="notes" rows="3" maxlength="500" placeholder="Contoh: prioritas wall level tertinggi dulu." class="{{ $fieldClass }}">{{ old('notes') }}</textarea>
                        </div>

                        <div class="mt-4 p-4 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-xs text-amber-100/90 leading-relaxed">
                            <b class="text-amber-100">Jangan isi password, Gmail, atau kode verifikasi di form ini.</b>
                            Data login dikirim langsung ke admin lewat WhatsApp setelah pesanan dibuat.
                        </div>
                    </div>

                    {{-- Ketentuan --}}
                    <div class="glass rounded-3xl p-5 sm:p-7">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Ketentuan joki</p>
                        <ul class="space-y-2 text-sm text-slate-300 list-disc pl-5 leading-relaxed">
                            <li>Harga adalah jasa pengerjaan. Resource untuk upgrade diambil dari akunmu, jadi pastikan resource cukup.</li>
                            <li>Pesanan dikerjakan setelah pembayaran dikonfirmasi admin. Estimasi {{ config('joki.eta_text', '1-3 hari') }}, dan bisa lebih lama bila waktu upgrade di game belum selesai.</li>
                            <li>Selama joki berjalan, jangan login atau bermain di akun supaya pengerjaan tidak bentrok.</li>
                            <li>Data login hanya dikirim ke admin lewat WhatsApp. Admin tidak pernah meminta data login lewat form ini.</li>
                            <li>Pesanan yang belum dikerjakan bisa dibatalkan lewat admin. Pembatalan setelah pengerjaan berjalan dihitung sesuai bagian yang sudah selesai.</li>
                        </ul>
                        <label class="flex items-start gap-3 mt-5 text-sm text-slate-200 cursor-pointer">
                            <input type="checkbox" name="terms" value="1" class="mt-0.5 w-4 h-4 rounded accent-electric" {{ old('terms') ? 'checked' : '' }}>
                            Saya sudah membaca dan menyetujui ketentuan joki di atas.
                        </label>
                    </div>
                </div>

                {{-- Ringkasan (menempel di desktop) --}}
                <aside class="lg:col-span-1">
                    <div class="glass-strong rounded-3xl p-5 sm:p-6 lg:sticky lg:top-28">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Ringkasan</p>

                        <div class="mt-3 space-y-1.5 text-sm text-slate-300">
                            <div class="flex justify-between gap-3">
                                <span>Layanan</span>
                                <span class="font-semibold text-white text-right" x-text="serviceName"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span>Jumlah</span>
                                <span class="font-semibold text-white" x-text="countText"></span>
                            </div>
                        </div>

                        <div class="mt-4 pt-4 border-t border-white/10">
                            <p class="text-xs text-slate-400">Total</p>
                            <p class="font-display font-extrabold text-3xl text-white mt-1" x-text="totalText"></p>
                            <p x-show="isPending" x-cloak class="text-[11px] text-amber-300/90 mt-1">Total diisi admin setelah kamu menghubunginya.</p>
                        </div>

                        <button type="submit" :disabled="!canSubmit"
                                class="w-full mt-5 py-3.5 rounded-full bg-electric hover:bg-blue-500 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-sm transition shadow-lg shadow-electric/20">
                            Buat Pesanan
                        </button>
                        <p class="text-[11px] text-slate-500 mt-3 text-center">Pembayaran lewat QRIS di halaman pesananmu.</p>
                    </div>
                </aside>
            </form>
        @endif
    </section>

    {{-- ===================== CARA KERJA ===================== --}}
    <section class="max-w-6xl mx-auto px-4 mt-16">
        <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-white">Cara Pesan</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
            @foreach($steps as $s)
                <div class="glass rounded-3xl p-5">
                    <span class="w-9 h-9 rounded-full bg-electric/15 text-electric font-display font-extrabold flex items-center justify-center">{{ $s['n'] }}</span>
                    <p class="font-display font-bold text-white mt-3">{{ $s['title'] }}</p>
                    <p class="text-xs text-slate-400 mt-1.5 leading-relaxed">{{ $s['text'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
</div>

<script>
    // Slider banner: sama dengan yang dipakai di beranda
    function bannerSlider(total) {
        return {
            current: 0,
            total: total,
            timer: null,
            startX: 0,
            isDragging: false,

            init() { this.play(); },
            go(i) { this.current = (i + this.total) % this.total; },
            next() { this.go(this.current + 1); },
            prev() { this.go(this.current - 1); },

            play() {
                this.pause();
                if (this.total > 1) this.timer = setInterval(() => this.next(), 5000);
            },
            pause() { if (this.timer) { clearInterval(this.timer); this.timer = null; } },

            touchStart(e) {
                this.startX = e.changedTouches[0].clientX;
                this.isDragging = true;
                this.pause();
            },

            touchEnd(e) {
                if (!this.isDragging) return;
                const dx = e.changedTouches[0].clientX - this.startX;
                if (Math.abs(dx) > 50) { dx < 0 ? this.next() : this.prev(); }
                this.isDragging = false;
                this.play();
            },
        };
    }

    function jokiForm(init) {
        var names = {
            wall: @js($services['wall']['name']),
            event: @js($services['event']['name']),
            rawat: @js($services['rawat']['name'])
        };

        return {
            service: init.service,
            wall: init.wall || {},
            qty: init.qty || 1,
            prices: init.prices,
            limits: init.limits,
            open: init.open,

            n: function (v) { var x = parseInt(v, 10); return isNaN(x) || x < 0 ? 0 : x; },
            fmt: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); },

            bump: function (level, step) {
                var next = this.n(this.wall[level]) + step;
                this.wall[level] = String(Math.max(0, Math.min(this.limits.wall, next)));
                if (this.wall[level] === '0') { this.wall[level] = ''; }
            },
            clamp: function (level) {
                var v = this.n(this.wall[level]);
                if (v > this.limits.wall) { this.wall[level] = String(this.limits.wall); }
            },
            clampQty: function () {
                var max = this.service === 'event' ? this.limits.event : this.limits.rawat;
                var v = parseInt(this.qty, 10);
                if (!isNaN(v) && v > max) { this.qty = max; }
            },

            get wallCount() {
                var self = this, sum = 0;
                Object.keys(this.prices.wall).forEach(function (l) { sum += self.n(self.wall[l]); });
                return sum;
            },
            get qtyNum() { var v = parseInt(this.qty, 10); return isNaN(v) || v < 1 ? 0 : v; },
            get serviceName() { return names[this.service] || '-'; },
            get countText() {
                if (this.service === 'wall') { return this.wallCount + ' wall'; }
                return this.qtyNum + (this.service === 'event' ? ' event' : ' bulan');
            },
            get total() {
                var self = this;
                if (this.service === 'wall') {
                    var sum = 0;
                    Object.keys(this.prices.wall).forEach(function (l) { sum += self.n(self.wall[l]) * self.prices.wall[l]; });
                    return sum;
                }
                return this.qtyNum * (this.prices[this.service] || 0);
            },
            get isPending() { return this.service === 'rawat' && !(this.prices.rawat > 0); },
            get totalText() { return this.isPending ? 'Menyesuaikan' : this.fmt(this.total); },
            get canSubmit() {
                if (!this.open[this.service]) { return false; }
                return this.service === 'wall' ? this.wallCount > 0 : this.qtyNum > 0;
            }
        };
    }
</script>
@endsection