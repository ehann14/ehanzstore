@extends('layouts.admin')

@section('title', 'Joki Akun')

@section('content')
@php
    $fieldClass = 'w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-electric';
    $smallField = 'bg-white/5 border border-white/10 rounded-xl px-3 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-electric';
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

    $tabs = [
        'open'       => ['Aktif', null],
        'pending'    => ['Menunggu bayar', $summary['pending_count']],
        'paid'       => ['Antrean', null],
        'processing' => ['Dikerjakan', null],
        'done'       => ['Selesai', null],
        'cancelled'  => ['Batal', null],
        'all'        => ['Semua', null],
    ];

    $serviceTabs = ['' => 'Semua layanan'] + collect($services)->map(fn ($s) => $s['name'])->all();
    $isSuper = auth()->user()->isSuperAdmin();
@endphp

<div class="max-w-6xl mx-auto pb-16">
    <div class="mb-8 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-display font-bold text-white">Joki Akun</h1>
            <p class="text-sm text-slate-400 mt-1 max-w-3xl">
                Pesanan joki wall, event, dan rawat akun dari halaman <b class="text-slate-200">/joki</b>. Alurnya:
                pembeli membayar via QRIS, admin <b class="text-slate-200">konfirmasi bayar</b>, lalu <b class="text-slate-200">kerjakan</b>, update progres, dan tandai <b class="text-slate-200">selesai</b>.
                Data login akun dikirim pembeli lewat WhatsApp, tidak disimpan di sistem ini.
            </p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="{{ route('joki') }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-slate-200 text-xs font-semibold transition">Lihat halaman joki</a>
            <a href="{{ route('admin.banners.index') }}" class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-slate-200 text-xs font-semibold transition">Atur banner</a>
            @if($isSuper)
                <a href="{{ route('super-admin.joki-prices') }}" class="px-4 py-2 rounded-full bg-electric hover:bg-blue-500 text-white text-xs font-bold transition">Atur harga joki</a>
            @endif
        </div>
    </div>

    <!-- Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
        <a href="{{ route('admin.joki.index', ['status' => 'pending']) }}"
           class="rounded-3xl border border-amber-500/30 bg-amber-500/10 hover:bg-amber-500/15 p-4 transition {{ $filter === 'pending' ? 'ring-2 ring-amber-400/60' : '' }}">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-300">Menunggu bayar</p>
            <p class="mt-2 text-2xl font-display font-extrabold text-white">{{ $summary['pending_count'] }} <span class="text-sm font-semibold text-slate-400">pesanan</span></p>
            <p class="text-xs text-slate-300 mt-0.5">Nilai: <b class="text-amber-200">{{ $rp($summary['pending_total']) }}</b></p>
        </a>
        <a href="{{ route('admin.joki.index', ['status' => 'paid']) }}"
           class="rounded-3xl border border-sky-500/30 bg-sky-500/10 hover:bg-sky-500/15 p-4 transition {{ in_array($filter, ['paid', 'processing'], true) ? 'ring-2 ring-sky-400/60' : '' }}">
            <p class="text-xs font-bold uppercase tracking-wider text-sky-300">Antrean &amp; dikerjakan</p>
            <p class="mt-2 text-2xl font-display font-extrabold text-white">{{ $summary['queue_count'] }} <span class="text-sm font-semibold text-slate-400">pesanan</span></p>
            <p class="text-xs text-slate-300 mt-0.5">Sudah dibayar: <b class="text-sky-200">{{ $rp($summary['queue_total']) }}</b></p>
        </a>
        <a href="{{ route('admin.joki.index', ['status' => 'done']) }}"
           class="rounded-3xl border border-emerald-500/30 bg-emerald-500/10 hover:bg-emerald-500/15 p-4 transition {{ $filter === 'done' ? 'ring-2 ring-emerald-400/60' : '' }}">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-300">Selesai bulan ini</p>
            <p class="mt-2 text-2xl font-display font-extrabold text-white">{{ $summary['month_done'] }} <span class="text-sm font-semibold text-slate-400">pesanan</span></p>
            <p class="text-xs text-slate-300 mt-0.5">Pendapatan: <b class="text-emerald-200">{{ $rp($summary['month_total']) }}</b></p>
        </a>
    </div>

    <!-- Tab status -->
    <div class="flex gap-2 overflow-x-auto pb-2 mb-3 -mx-1 px-1">
        @foreach($tabs as $key => [$label, $count])
            <a href="{{ route('admin.joki.index', ['status' => $key, 'service' => $service ?: null, 'q' => $search ?: null]) }}"
               class="shrink-0 inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold transition {{ $filter === $key ? 'bg-electric text-white shadow-lg shadow-electric/20' : 'bg-white/5 text-slate-400 border border-white/5 hover:bg-white/10 hover:text-white' }}">
                {{ $label }}
                @if($count)
                    <span class="min-w-[1.25rem] h-5 px-1.5 rounded-full bg-amber-500 text-slate-900 text-[10px] font-bold flex items-center justify-center">{{ $count }}</span>
                @endif
            </a>
        @endforeach
    </div>

    <!-- Filter layanan -->
    <div class="flex gap-2 overflow-x-auto pb-2 mb-4 -mx-1 px-1">
        @foreach($serviceTabs as $key => $label)
            <a href="{{ route('admin.joki.index', ['status' => $filter, 'service' => $key ?: null, 'q' => $search ?: null]) }}"
               class="shrink-0 px-3.5 py-1.5 rounded-full text-[11px] font-semibold transition {{ $service === $key ? 'bg-white/15 text-white border border-white/20' : 'bg-white/[0.03] text-slate-400 border border-white/5 hover:bg-white/10 hover:text-white' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.joki.index') }}" class="flex gap-2 mb-6">
        <input type="hidden" name="status" value="{{ $filter }}">
        @if($service !== '')<input type="hidden" name="service" value="{{ $service }}">@endif
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode pesanan, nama, no. WA, atau Player Tag" class="{{ $fieldClass }}">
        <button class="px-5 rounded-2xl bg-white/5 hover:bg-white/10 border border-white/10 text-sm text-white font-semibold transition">Cari</button>
    </form>

    @if($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-300 text-sm">
            <ul class="list-disc pl-5 space-y-0.5">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
        </div>
    @endif

    @if($orders->isEmpty())
        <div class="glass-panel rounded-3xl p-14 text-center">
            <p class="text-slate-300 font-semibold">Tidak ada pesanan di tampilan ini.</p>
            <p class="text-sm text-slate-500 mt-1">Pesanan joki baru dari pembeli akan muncul di sini.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($orders as $o)
                @php
                    $percent = $o->progressPercent();
                    $edge = match ($o->status) {
                        'pending'    => 'border-amber-400/70',
                        'paid'       => 'border-sky-400/70',
                        'processing' => 'border-violet-400/70',
                        'done'       => 'border-emerald-400/70',
                        default      => 'border-slate-500/50',
                    };

                    $waLine = match ($o->status) {
                        'pending'    => $o->price_pending
                            ? ' sudah kami terima. Untuk menentukan harganya, boleh kami tanya beberapa hal soal akunmu? Detail: '
                            : ' (total ' . $rp($o->total) . ') menunggu pembayaran. Silakan bayar lewat QRIS di halaman ini lalu kirim buktinya ya. Detail: ',
                        'paid'       => ' sudah kami terima pembayarannya dan masuk antrean. Mohon kirim data login akun lewat chat ini ya. Detail: ',
                        'processing' => ' sedang kami kerjakan. Pantau progresnya di sini: ',
                        'done'       => ' sudah selesai. Silakan dicek akunnya ya. Detail: ',
                        default      => ' (dibatalkan). Detail: ',
                    };
                    $wa = 'https://wa.me/' . $o->buyer_phone . '?text=' . rawurlencode(
                        'Halo ' . $o->buyer_name . ', ini EHANZSTORE. Pesanan joki ' . $o->order_code . ' (' . $o->itemsSummary() . ')' . $waLine . $o->publicUrl()
                    );
                @endphp

                <div class="glass-panel rounded-3xl p-4 sm:p-5 border-l-4 {{ $edge }}">
                    <div class="flex flex-col lg:flex-row gap-4 lg:items-start">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                <span class="font-mono text-xs text-slate-400">{{ $o->order_code }}</span>
                                <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $o->statusTone() }}">{{ $o->statusLabel() }}</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-white/5 border border-white/10 text-[11px] text-slate-300">{{ $o->serviceName() }}</span>
                                @if($o->price_pending)
                                    <span class="px-2.5 py-0.5 rounded-full border border-amber-500/40 bg-amber-500/15 text-[11px] font-bold text-amber-300">Harga belum ditentukan</span>
                                @endif
                            </div>
                            <h3 class="font-semibold text-white">{{ $o->itemsSummary() }}</h3>
                            <p class="text-sm text-slate-300 mt-0.5">
                                {{ $o->buyer_name }} &middot; <span class="font-mono text-slate-400">{{ $o->localPhone() }}</span>
                                &middot; <span class="font-mono text-slate-400">{{ $o->player_tag ?: '-' }}</span>
                                @if($o->th_level)&middot; TH{{ $o->th_level }}@endif
                            </p>
                            @if(count($o->priorities()))
                                <p class="text-xs text-emerald-300 mt-2"><b>Prioritas:</b>
                                    @foreach($o->priorities() as $i => $p){{ $i + 1 }}. {{ $p }}@if(! $loop->last) &middot; @endif @endforeach
                                </p>
                            @endif
                            @if($o->notes)
                                <p class="text-xs text-slate-400 mt-2 whitespace-pre-line"><b class="text-slate-300">Catatan pembeli:</b> {{ $o->notes }}</p>
                            @endif
                            @if($o->admin_notes)
                                <p class="text-xs text-blue-200/90 mt-1 whitespace-pre-line"><b>Catatan admin:</b> {{ $o->admin_notes }}</p>
                            @endif
                            @if($o->status === 'cancelled' && $o->cancel_reason)
                                <p class="text-xs text-slate-400 mt-1">Alasan batal: {{ $o->cancel_reason }}</p>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-center lg:w-[260px] shrink-0">
                            <div class="rounded-2xl bg-white/[0.04] p-2.5 min-w-0">
                                <p class="text-[10px] uppercase tracking-wider text-slate-500">Total</p>
                                <p class="text-sm font-bold text-white mt-0.5 break-words">{{ $o->price_pending ? 'Belum ada' : $rp($o->total) }}</p>
                            </div>
                            <div class="rounded-2xl bg-white/[0.04] p-2.5 min-w-0">
                                <p class="text-[10px] uppercase tracking-wider text-slate-500">Jumlah</p>
                                <p class="text-sm font-bold text-white mt-0.5">{{ number_format($o->qty_total, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </div>

                    @if($percent !== null && in_array($o->status, ['processing', 'done'], true))
                        <div class="mt-4">
                            <div class="flex justify-between text-xs text-slate-400 mb-1.5">
                                <span>Progres wall</span>
                                <span><b class="text-slate-200">{{ number_format($o->progress_done, 0, ',', '.') }}</b> / {{ number_format($o->qty_total, 0, ',', '.') }} ({{ $percent }}%)</span>
                            </div>
                            <div class="h-2 rounded-full bg-white/10 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-royal to-electric" style="width: {{ $percent }}%"></div>
                            </div>
                        </div>
                    @endif

                    <div class="mt-4 pt-4 border-t border-white/5 flex flex-col lg:flex-row lg:items-center gap-3">
                        <div class="text-xs text-slate-400 space-y-0.5 flex-1">
                            <p>Dibuat {{ $o->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                            @if($o->paid_at)<p class="text-emerald-300">Dibayar {{ $o->paid_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>@endif
                            @if($o->completed_at)<p>Selesai {{ $o->completed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>@endif
                        </div>

                        <div class="flex flex-wrap gap-2 lg:justify-end">
                            <a href="{{ $wa }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-full bg-green-600/90 hover:bg-green-500 text-white text-xs font-bold transition">Chat Pembeli</a>
                            <a href="{{ $o->publicUrl() }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-slate-200 text-xs font-semibold transition">Halaman Pesanan</a>

                            @if($o->status === 'pending' && ! $o->price_pending)
                                <form method="POST" action="{{ route('admin.joki.confirm', $o) }}" onsubmit="return confirm('Konfirmasi pembayaran {{ $rp($o->total) }} untuk {{ $o->order_code }} sudah masuk?')">
                                    @csrf
                                    <button class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">Konfirmasi Bayar</button>
                                </form>
                            @endif

                            @if($o->status === 'paid')
                                <form method="POST" action="{{ route('admin.joki.start', $o) }}">
                                    @csrf
                                    <button class="px-4 py-2 rounded-full bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold transition">Mulai Kerjakan</button>
                                </form>
                            @endif

                            @if(in_array($o->status, ['paid', 'processing'], true))
                                <form method="POST" action="{{ route('admin.joki.complete', $o) }}" onsubmit="return confirm('Tandai {{ $o->order_code }} selesai?')">
                                    @csrf
                                    <button class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">Tandai Selesai</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if($o->isOpenOrder())
                        <div class="mt-4 grid gap-3 lg:grid-cols-3">

                            {{-- Total harga --}}
                            @if(in_array($o->status, ['pending', 'paid'], true))
                                <details class="rounded-2xl bg-white/[0.03] border border-white/10 px-4 py-3" {{ $o->price_pending ? 'open' : '' }}>
                                    <summary class="cursor-pointer text-xs font-bold text-slate-200 select-none">{{ $o->price_pending ? 'Isi total harga' : 'Ubah total harga' }}</summary>
                                    <form method="POST" action="{{ route('admin.joki.total', $o) }}" class="mt-3 flex gap-2">
                                        @csrf
                                        <input type="text" inputmode="numeric" name="total" value="{{ $o->price_pending ? '' : (int) $o->total }}" placeholder="Total (Rp)" required class="{{ $smallField }} w-full">
                                        <button class="shrink-0 px-4 rounded-xl bg-electric hover:bg-blue-500 text-white text-xs font-bold transition">Simpan</button>
                                    </form>
                                    <p class="text-[11px] text-slate-500 mt-2">Dipakai untuk rawat akun (harga disepakati lewat chat) atau potongan harga.</p>
                                </details>
                            @endif

                            {{-- Progres & catatan --}}
                            <details class="rounded-2xl bg-white/[0.03] border border-white/10 px-4 py-3">
                                <summary class="cursor-pointer text-xs font-bold text-slate-200 select-none">{{ $o->service === 'wall' ? 'Progres & catatan' : 'Catatan untuk pembeli' }}</summary>
                                <form method="POST" action="{{ route('admin.joki.progress', $o) }}" class="mt-3 space-y-2">
                                    @csrf
                                    @if($o->service === 'wall')
                                        <label class="block text-[11px] text-slate-400">Wall selesai (dari {{ number_format($o->qty_total, 0, ',', '.') }})
                                            <input type="number" min="0" max="{{ $o->qty_total }}" name="progress_done" value="{{ $o->progress_done }}" class="{{ $smallField }} w-full mt-1">
                                        </label>
                                    @endif
                                    <label class="block text-[11px] text-slate-400">Catatan (tampil di halaman pesanan pembeli)
                                        <textarea name="admin_notes" rows="2" maxlength="1000" class="{{ $smallField }} w-full mt-1">{{ $o->admin_notes }}</textarea>
                                    </label>
                                    <button class="px-4 py-2 rounded-xl bg-electric hover:bg-blue-500 text-white text-xs font-bold transition">Simpan</button>
                                </form>
                            </details>

                            {{-- Batalkan --}}
                            <details class="rounded-2xl bg-white/[0.03] border border-white/10 px-4 py-3">
                                <summary class="cursor-pointer text-xs font-bold text-red-300 select-none">Batalkan pesanan</summary>
                                <form method="POST" action="{{ route('admin.joki.cancel', $o) }}" class="mt-3 flex gap-2" onsubmit="return confirm('Batalkan pesanan {{ $o->order_code }}?')">
                                    @csrf
                                    <input type="text" name="cancel_reason" maxlength="200" placeholder="Alasan (opsional)" class="{{ $smallField }} w-full">
                                    <button class="shrink-0 px-4 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold transition">Batalkan</button>
                                </form>
                            </details>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if($orders->hasPages())
            <div class="flex items-center justify-between mt-6">
                <span class="text-xs text-slate-500">Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</span>
                <div class="flex gap-2">
                    @if($orders->onFirstPage())
                        <span class="px-4 py-2 rounded-full bg-white/5 text-slate-600 text-sm cursor-not-allowed">&larr; Sebelumnya</span>
                    @else
                        <a href="{{ $orders->previousPageUrl() }}" class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 text-slate-200 text-sm transition">&larr; Sebelumnya</a>
                    @endif
                    @if($orders->hasMorePages())
                        <a href="{{ $orders->nextPageUrl() }}" class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 text-slate-200 text-sm transition">Berikutnya &rarr;</a>
                    @else
                        <span class="px-4 py-2 rounded-full bg-white/5 text-slate-600 text-sm cursor-not-allowed">Berikutnya &rarr;</span>
                    @endif
                </div>
            </div>
        @endif
    @endif
</div>
@endsection