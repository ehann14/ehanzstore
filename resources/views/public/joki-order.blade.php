@extends('layouts.app')

@section('title', 'Pesanan Joki ' . $order->order_code . ' - EHANZSTORE.ID')

@push('meta')
    <meta name="robots" content="noindex, nofollow">
    {{-- Pembeli sering keluar ke aplikasi bank/e-wallet lalu kembali: jangan muat ulang halaman otomatis. --}}
    <meta name="no-auto-reload" content="1">
@endpush

@section('content')
@php
    $rp      = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $status  = $order->status;
    $pending = $status === 'pending';
    $hasQris = ($qris['image_url'] ?? '') !== '';
    $priceOk = ! $order->price_pending && (float) $order->total > 0;
    $percent = $order->progressPercent();

    $waText = function (string $line) use ($order) {
        return 'Halo Admin EHANZSTORE, ' . $line . "\n\nKode pesanan: " . $order->order_code
            . "\nLayanan: " . $order->serviceName()
            . "\nPesanan: " . $order->itemsSummary()
            . "\nPlayer Tag: " . ($order->player_tag ?: '-')
            . "\nNama: " . $order->buyer_name
            . "\nLink: " . $order->publicUrl();
    };

    $waProof = $storeWaUrl . '?text=' . rawurlencode($waText('saya sudah bayar ' . $rp($order->total) . ' untuk pesanan joki ini. Berikut bukti pembayarannya.'));
    $waLogin = $storeWaUrl . '?text=' . rawurlencode($waText('saya mau mengirim data login akun untuk pesanan joki ini. Mohon arahannya.'));
    $waPrice = $storeWaUrl . '?text=' . rawurlencode($waText('saya sudah membuat pesanan joki dan menunggu total harganya.'));
    $waHelp  = $storeWaUrl . '?text=' . rawurlencode($waText('saya mau tanya soal pesanan joki ini.'));

    // Tahap: 1 pesanan dibuat, 2 dibayar, 3 dikerjakan, 4 selesai
    $stage = match ($status) {
        'pending'    => 1,
        'paid'       => 2,
        'processing' => 3,
        'done'       => 4,
        default      => 0,
    };
    $steps = [
        ['n' => '1', 'title' => 'Pesanan dibuat'],
        ['n' => '2', 'title' => 'Pembayaran diterima'],
        ['n' => '3', 'title' => 'Sedang dikerjakan'],
        ['n' => '4', 'title' => 'Selesai'],
    ];
@endphp

<div class="pt-28 sm:pt-32 pb-20 max-w-3xl mx-auto px-4">

    {{-- Pita pemberitahuan status berubah --}}
    <div id="statusBanner" hidden class="fixed inset-x-3 z-50 sm:max-w-md sm:mx-auto rounded-2xl border border-electric/40 bg-slate-900 shadow-2xl px-4 py-3 flex items-center gap-3"
         style="top: calc(env(safe-area-inset-top, 0px) + 5rem)" role="status">
        <p class="text-sm text-slate-100 flex-1">Status pesanan diperbarui.</p>
        <button type="button" id="statusReload" class="shrink-0 px-4 py-2 rounded-full bg-electric hover:bg-blue-500 text-white text-xs font-bold">Muat ulang</button>
    </div>

    @if(session('joki_created'))
        <div class="mb-6 rounded-3xl border border-emerald-500/30 bg-emerald-500/10 p-5 text-sm text-emerald-200">
            <p class="font-display font-extrabold text-emerald-100 text-lg">Pesanan berhasil dibuat</p>
            <p class="mt-1">Simpan halaman ini (bookmark atau screenshot kode pesananmu). Selanjutnya bayar lewat QRIS dan kirim data login akun ke admin lewat WhatsApp.</p>
        </div>
    @endif

    <!-- Kepala -->
    <div class="flex flex-wrap items-center gap-3 mb-2">
        <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-white">Pesanan <span class="text-electric">{{ $order->order_code }}</span></h1>
        <span id="statusBadge" class="px-3 py-1 rounded-full border text-xs font-bold {{ $order->statusTone() }}">{{ $order->statusLabel() }}</span>
    </div>
    <p class="text-sm text-slate-400 mb-6">{{ $order->serviceName() }} &middot; dibuat {{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>

    {{-- Tahapan --}}
    @if($status === 'cancelled')
        <div class="glass rounded-3xl p-5 mb-6 border border-slate-500/30">
            <p class="font-display font-bold text-white">Pesanan dibatalkan</p>
            @if($order->cancel_reason)
                <p class="text-sm text-slate-300 mt-1">Alasan: {{ $order->cancel_reason }}</p>
            @endif
            <a href="{{ $waHelp }}" target="_blank" rel="noopener" class="inline-block mt-4 px-5 py-2.5 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white text-sm font-semibold transition">Tanya admin</a>
        </div>
    @else
        <div class="glass rounded-3xl p-5 mb-6">
            <ol class="grid grid-cols-4 gap-2">
                @foreach($steps as $i => $s)
                    @php $done = $stage > $i; $current = $stage === $i + 1; @endphp
                    <li class="text-center">
                        <span class="mx-auto w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold border
                            {{ $done || $current ? 'bg-electric text-white border-electric' : 'bg-white/5 text-slate-500 border-white/10' }}">
                            @if($done && ! $current)
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            @else
                                {{ $s['n'] }}
                            @endif
                        </span>
                        <p class="text-[11px] mt-2 leading-tight {{ $done || $current ? 'text-slate-200' : 'text-slate-500' }}">{{ $s['title'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    {{-- Progres wall --}}
    @if($percent !== null && in_array($status, ['processing', 'done'], true))
        <div class="glass rounded-3xl p-5 mb-6">
            <div class="flex items-end justify-between gap-3">
                <p class="font-display font-bold text-white">Progres wall</p>
                <p class="text-sm text-slate-300"><b class="text-white">{{ number_format($order->progress_done, 0, ',', '.') }}</b> dari {{ number_format($order->qty_total, 0, ',', '.') }} wall</p>
            </div>
            <div class="h-3 rounded-full bg-white/10 overflow-hidden mt-3">
                <div class="h-full rounded-full bg-gradient-to-r from-royal to-electric transition-all" style="width: {{ $percent }}%"></div>
            </div>
            <p class="text-xs text-slate-400 mt-2">{{ $percent }}% selesai</p>
        </div>
    @endif

    @if($order->admin_notes && $status !== 'cancelled')
        <div class="rounded-3xl border border-electric/30 bg-electric/10 p-5 mb-6">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-300">Catatan dari admin</p>
            <p class="text-sm text-slate-100 mt-1.5 whitespace-pre-line">{{ $order->admin_notes }}</p>
        </div>
    @endif

    {{-- Pembayaran --}}
    @if($pending)
        <div class="glass-strong rounded-3xl p-5 sm:p-6 mb-6">
            <p class="font-display font-bold text-white text-lg">Pembayaran</p>

            @if(! $priceOk)
                <p class="text-sm text-slate-300 mt-2 leading-relaxed">
                    Total harga pesananmu sedang ditentukan admin. Hubungi admin lewat WhatsApp, nanti total dan QRIS akan tampil di halaman ini.
                </p>
                <a href="{{ $waPrice }}" target="_blank" rel="noopener"
                   class="inline-flex items-center justify-center mt-4 px-6 py-3 rounded-full bg-green-700 hover:bg-green-600 text-white font-bold text-sm transition">Chat Admin</a>
            @else
                <p class="text-xs text-slate-400 mt-3">Total yang harus dibayar</p>
                <div class="flex flex-wrap items-center gap-3 mt-1">
                    <p class="font-display font-extrabold text-4xl text-white" id="payAmount">{{ $rp($order->total) }}</p>
                    <button type="button" id="copyAmount" data-amount="{{ (int) $order->total }}"
                            class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-bold text-slate-200 transition">Salin nominal</button>
                </div>

                @if($hasQris)
                    <div class="mt-5 flex items-center justify-center rounded-2xl bg-white p-3">
                        <img src="{{ $qris['image_url'] }}" alt="QRIS EHANZSTORE" class="max-h-80 w-auto max-w-full object-contain">
                    </div>
                    @if($qris['note'] !== '')
                        <p class="text-xs text-slate-300 mt-3 whitespace-pre-line">{{ $qris['note'] }}</p>
                    @endif
                    <p class="text-[11px] text-slate-500 mt-2 leading-relaxed">
                        QRIS toko tidak menampilkan nominal, jadi ketik nominal sesuai total di atas. Setelah bayar, kirim bukti ke admin supaya pesananmu cepat dikonfirmasi.
                    </p>
                @else
                    <p class="text-sm text-slate-300 mt-4">QRIS belum dipasang. Minta info pembayaran ke admin lewat tombol di bawah.</p>
                @endif

                <a href="{{ $waProof }}" target="_blank" rel="noopener"
                   class="inline-flex items-center justify-center mt-5 px-6 py-3 rounded-full bg-green-700 hover:bg-green-600 text-white font-bold text-sm transition">Kirim bukti bayar via WhatsApp</a>
            @endif
        </div>
    @endif

    {{-- Kirim data login (langkah yang wajib diketahui pembeli) --}}
    @if($order->isOpenOrder())
        <div class="rounded-3xl border border-amber-500/30 bg-amber-500/10 p-5 mb-6">
            <p class="font-display font-bold text-amber-100">Kirim data login lewat WhatsApp</p>
            <p class="text-sm text-amber-100/80 mt-1.5 leading-relaxed">
                Data login akun dikirim langsung ke admin lewat WhatsApp, bukan di website ini. Jangan bagikan data login ke orang lain yang mengaku admin.
                Selama joki berjalan, jangan login atau bermain di akunmu.
            </p>
            <a href="{{ $waLogin }}" target="_blank" rel="noopener"
               class="inline-flex items-center justify-center mt-4 px-5 py-2.5 rounded-full bg-amber-500 hover:bg-amber-400 text-slate-900 font-bold text-sm transition">Hubungi admin</a>
        </div>
    @endif

    {{-- Rincian pesanan --}}
    <div class="glass rounded-3xl p-5 sm:p-6 mb-6">
        <p class="font-display font-bold text-white text-lg mb-4">Rincian pesanan</p>

        <div class="overflow-x-auto -mx-1 px-1">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500 border-b border-white/10">
                        <th class="py-2 pr-3 font-semibold">Item</th>
                        <th class="py-2 pr-3 font-semibold text-right">Jumlah</th>
                        <th class="py-2 pr-3 font-semibold text-right">Harga</th>
                        <th class="py-2 font-semibold text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @foreach($order->items as $item)
                        <tr class="text-slate-200">
                            <td class="py-2.5 pr-3">{{ $item['label'] }}</td>
                            <td class="py-2.5 pr-3 text-right whitespace-nowrap">{{ number_format((int) $item['qty'], 0, ',', '.') }} {{ $item['unit'] ?? '' }}</td>
                            <td class="py-2.5 pr-3 text-right whitespace-nowrap">{{ ((int) $item['unit_price']) > 0 ? $rp($item['unit_price']) : '-' }}</td>
                            <td class="py-2.5 text-right whitespace-nowrap">{{ ((int) $item['subtotal']) > 0 ? $rp($item['subtotal']) : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between gap-3 mt-4 pt-4 border-t border-white/10">
            <p class="text-sm text-slate-300">Total</p>
            <p class="font-display font-extrabold text-xl text-white">{{ $order->totalText() }}</p>
        </div>

        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 mt-5 pt-5 border-t border-white/10 text-sm">
            <div><dt class="text-[11px] uppercase tracking-wider text-slate-500">Nama</dt><dd class="text-slate-100 mt-0.5">{{ $order->buyer_name }}</dd></div>
            <div><dt class="text-[11px] uppercase tracking-wider text-slate-500">WhatsApp</dt><dd class="text-slate-100 mt-0.5">{{ $order->localPhone() }}</dd></div>
            <div><dt class="text-[11px] uppercase tracking-wider text-slate-500">Player Tag</dt><dd class="text-slate-100 mt-0.5">{{ $order->player_tag ?: '-' }}</dd></div>
            <div><dt class="text-[11px] uppercase tracking-wider text-slate-500">Town Hall</dt><dd class="text-slate-100 mt-0.5">{{ $order->th_level ? 'TH' . $order->th_level : '-' }}</dd></div>
        </dl>

        @if(count($order->priorities()))
            <div class="mt-4 text-sm">
                <p class="text-[11px] uppercase tracking-wider text-slate-500">Prioritas rawat akun</p>
                <ol class="mt-1 space-y-0.5 text-slate-200 list-decimal pl-5">
                    @foreach($order->priorities() as $p)<li>{{ $p }}</li>@endforeach
                </ol>
            </div>
        @endif

        @if($order->notes)
            <div class="mt-4 text-sm">
                <p class="text-[11px] uppercase tracking-wider text-slate-500">Catatanmu</p>
                <p class="text-slate-200 mt-0.5 whitespace-pre-line">{{ $order->notes }}</p>
            </div>
        @endif
    </div>

    @if($status === 'done')
        <div class="rounded-3xl border border-emerald-500/30 bg-emerald-500/10 p-5 mb-6 text-sm text-emerald-100">
            <p class="font-display font-bold text-lg">Joki selesai</p>
            <p class="mt-1">Terima kasih sudah memakai jasa EHANZSTORE. Cek akunmu, dan hubungi admin bila ada yang belum sesuai.</p>
            <a href="{{ $waHelp }}" target="_blank" rel="noopener" class="inline-block mt-4 px-5 py-2.5 rounded-full bg-white/10 hover:bg-white/15 text-white text-sm font-semibold transition">Hubungi admin</a>
        </div>
    @elseif($order->isOpenOrder())
        <div class="text-center">
            <a href="{{ $waHelp }}" target="_blank" rel="noopener" class="text-sm text-slate-400 hover:text-white transition underline underline-offset-4">Ada pertanyaan soal pesanan ini? Chat admin</a>
        </div>
    @endif
</div>

<script>
(function () {
    'use strict';

    // Salin nominal pembayaran
    var copyBtn = document.getElementById('copyAmount');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var amount = copyBtn.getAttribute('data-amount');
            var done = function () {
                var old = copyBtn.textContent;
                copyBtn.textContent = 'Tersalin';
                setTimeout(function () { copyBtn.textContent = old; }, 1600);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(amount).then(done, function () {});
            } else {
                var t = document.createElement('textarea');
                t.value = amount; document.body.appendChild(t); t.select();
                try { document.execCommand('copy'); done(); } catch (e) {}
                document.body.removeChild(t);
            }
        });
    }

    // Cek status diam-diam. Pembeli yang memilih kapan memuat ulang halaman.
    var open = {{ $order->isOpenOrder() ? 'true' : 'false' }};
    if (!open) { return; }

    var current = @js($order->status . '|' . $order->progress_done . '|' . (int) $order->total);
    var url = @js(route('joki.status', $order->token));
    var banner = document.getElementById('statusBanner');

    document.getElementById('statusReload').addEventListener('click', function () { window.location.reload(); });

    function check() {
        if (document.hidden) { return; }
        fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) { return; }
                var now = d.status + '|' + d.progress + '|' + parseInt(d.total, 10);
                if (now !== current) { banner.hidden = false; }
            })
            .catch(function () {});
    }

    setInterval(check, 20000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { check(); } });
})();
</script>
@endsection