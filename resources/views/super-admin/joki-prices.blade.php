@extends('layouts.admin')

@section('title', 'Harga Joki')

@section('content')
@php
    $fieldClass = 'w-full bg-white/5 border border-white/10 rounded-xl px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-electric';
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
@endphp

<div class="max-w-3xl mx-auto pb-16">
    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-display font-bold text-white">Harga Joki</h1>
        <p class="text-sm text-slate-400 mt-1">
            Ubah harga joki wall (per level), joki event, dan joki rawat akun. Perubahan langsung berlaku di halaman <a href="{{ route('joki') }}" target="_blank" rel="noopener" class="text-electric hover:underline">/joki</a>
            untuk pesanan baru. Pesanan yang sudah dibuat tetap memakai harga saat dipesan.
        </p>
    </div>

    @if($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-300 text-sm">
            <ul class="list-disc pl-5 space-y-0.5">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('super-admin.joki-prices.update') }}" class="space-y-6">
        @csrf

        {{-- ================= WALL ================= --}}
        <div class="glass-panel rounded-3xl p-5 sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-display font-bold text-lg text-white">{{ $services['wall']['name'] }}</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Harga per 1 wall untuk tiap level.</p>
                </div>
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" name="open[wall]" value="1" class="w-4 h-4 rounded accent-emerald-500" {{ $open['wall'] ? 'checked' : '' }}>
                    <span class="text-sm font-semibold {{ $open['wall'] ? 'text-emerald-300' : 'text-slate-400' }}">Layanan dibuka</span>
                </label>
            </div>

            @if($wall->isEmpty())
                <p class="text-sm text-slate-400">Belum ada level wall. Tambahkan lewat form di bawah.</p>
            @else
                <div class="hidden sm:grid grid-cols-[6rem_1fr_6rem] gap-3 px-3 pb-2 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                    <span>Level</span><span>Harga per wall (Rp)</span><span class="text-center">Tampil</span>
                </div>
                <div class="space-y-2">
                    @foreach($wall as $w)
                        <div class="grid grid-cols-[5rem_1fr_auto] sm:grid-cols-[6rem_1fr_6rem] items-center gap-3 rounded-2xl bg-white/[0.03] border border-white/10 px-3 py-2.5">
                            <p class="font-display font-bold text-white text-sm">Level {{ $w->level }}</p>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">Rp</span>
                                <input type="text" inputmode="numeric" name="price[{{ $w->id }}]" value="{{ old('price.' . $w->id, $w->price) }}"
                                       class="{{ $fieldClass }} pl-9" aria-label="Harga wall level {{ $w->level }}">
                            </div>
                            <label class="flex items-center justify-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" name="active[{{ $w->id }}]" value="1" class="w-4 h-4 rounded accent-electric" {{ $w->is_active ? 'checked' : '' }}>
                                <span class="sm:hidden text-[11px] text-slate-400">Tampil</span>
                            </label>
                        </div>
                    @endforeach
                </div>
                <p class="text-[11px] text-slate-500 mt-3">Level yang tidak dicentang "Tampil" disembunyikan dari halaman joki dan tidak bisa dipesan.</p>
            @endif
        </div>

        {{-- ================= EVENT ================= --}}
        @if($event)
            <div class="glass-panel rounded-3xl p-5 sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="font-display font-bold text-lg text-white">{{ $services['event']['name'] }}</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Harga per 1 event.</p>
                    </div>
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" name="open[event]" value="1" class="w-4 h-4 rounded accent-emerald-500" {{ $open['event'] ? 'checked' : '' }}>
                        <span class="text-sm font-semibold {{ $open['event'] ? 'text-emerald-300' : 'text-slate-400' }}">Layanan dibuka</span>
                    </label>
                </div>
                <div class="relative max-w-xs">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">Rp</span>
                    <input type="text" inputmode="numeric" name="price[{{ $event->id }}]" value="{{ old('price.' . $event->id, $event->price) }}" class="{{ $fieldClass }} pl-9" aria-label="Harga joki event">
                </div>
            </div>
        @endif

        {{-- ================= RAWAT AKUN ================= --}}
        @if($rawat)
            <div class="glass-panel rounded-3xl p-5 sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="font-display font-bold text-lg text-white">{{ $services['rawat']['name'] }}</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Harga per 1 bulan rawat. Pembeli bisa request sampai 3 prioritas.</p>
                    </div>
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" name="open[rawat]" value="1" class="w-4 h-4 rounded accent-emerald-500" {{ $open['rawat'] ? 'checked' : '' }}>
                        <span class="text-sm font-semibold {{ $open['rawat'] ? 'text-emerald-300' : 'text-slate-400' }}">Layanan dibuka</span>
                    </label>
                </div>
                <div class="relative max-w-xs">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">Rp</span>
                    <input type="text" inputmode="numeric" name="price[{{ $rawat->id }}]" value="{{ old('price.' . $rawat->id, $rawat->price) }}" class="{{ $fieldClass }} pl-9" aria-label="Harga rawat akun per bulan">
                </div>
                <p class="text-[11px] text-amber-300/90 mt-2.5 leading-relaxed">
                    Isi <b>0</b> bila harga rawat akun menyesuaikan kebutuhan akun. Pembeli tetap bisa memesan, lalu admin mengisi total harganya dari menu Joki Akun setelah chat.
                </p>
            </div>
        @endif

        <div class="flex justify-end">
            <button type="submit" class="px-8 py-3 rounded-full bg-electric hover:bg-blue-500 text-white font-bold text-sm transition shadow-lg shadow-electric/20">Simpan Harga</button>
        </div>
    </form>

    {{-- ================= TAMBAH LEVEL WALL ================= --}}
    <form method="POST" action="{{ route('super-admin.joki-prices.wall.store') }}" class="glass-panel rounded-3xl p-5 sm:p-7 mt-6">
        @csrf
        <h2 class="font-display font-bold text-lg text-white">Tambah level wall baru</h2>
        <p class="text-xs text-slate-400 mt-0.5 mb-4">Untuk level yang baru rilis di game, mis. level 20.</p>

        <div class="grid sm:grid-cols-[8rem_1fr_auto] gap-3 items-end">
            <label class="block text-[11px] text-slate-400">Level
                <input type="number" min="1" max="99" name="level" value="{{ old('level') }}" required placeholder="20" class="{{ $fieldClass }} mt-1">
            </label>
            <label class="block text-[11px] text-slate-400">Harga per wall (Rp)
                <input type="text" inputmode="numeric" name="price" value="{{ old('price') }}" required placeholder="650" class="{{ $fieldClass }} mt-1">
            </label>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/10 text-white text-sm font-bold transition">Tambah</button>
        </div>
    </form>
</div>
@endsection