<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\JokiOrder;
use App\Models\JokiPrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Kelola pesanan joki akun (wall / event / rawat akun).
 * Dibuka untuk Admin Posting dan Super Admin. Harga hanya bisa diubah Super Admin (menu Harga Joki).
 */
class JokiOrderController extends Controller
{
    public function index(Request $request)
    {
        $filter  = $request->query('status', 'open');
        $service = (string) $request->query('service', '');
        $search  = trim((string) $request->query('q', ''));

        $query = JokiOrder::query()->latest('id');

        $query->when($filter === 'open', fn ($q) => $q->whereIn('status', JokiOrder::OPEN_STATUSES))
              ->when(in_array($filter, array_keys(JokiOrder::STATUS_LABELS), true), fn ($q) => $q->where('status', $filter))
              ->when(JokiPrice::isService($service), fn ($q) => $q->where('service', $service));

        if ($search !== '') {
            $digits = preg_replace('/\D+/', '', $search);

            $query->where(function ($q) use ($search, $digits) {
                $q->where('order_code', 'like', "%{$search}%")
                  ->orWhere('buyer_name', 'like', "%{$search}%")
                  ->orWhere('player_tag', 'like', '%' . ltrim($search, '#') . '%');

                if ($digits !== '') {
                    $q->orWhere('buyer_phone', 'like', "%{$digits}%");
                }
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        $counts = JokiOrder::query()
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $monthStart = now()->startOfMonth();

        $summary = [
            'pending_count' => (int) ($counts[JokiOrder::PENDING] ?? 0),
            'pending_total' => (float) JokiOrder::where('status', JokiOrder::PENDING)->sum('total'),
            'queue_count'   => (int) (($counts[JokiOrder::PAID] ?? 0) + ($counts[JokiOrder::PROCESSING] ?? 0)),
            'queue_total'   => (float) JokiOrder::whereIn('status', [JokiOrder::PAID, JokiOrder::PROCESSING])->sum('total'),
            'month_done'    => (int) JokiOrder::where('status', JokiOrder::DONE)->where('completed_at', '>=', $monthStart)->count(),
            'month_total'   => (float) JokiOrder::where('status', JokiOrder::DONE)->where('completed_at', '>=', $monthStart)->sum('total'),
        ];

        return view('admin.joki.index', [
            'orders'   => $orders,
            'filter'   => $filter,
            'service'  => $service,
            'search'   => $search,
            'counts'   => $counts,
            'summary'  => $summary,
            'services' => JokiPrice::services(),
        ]);
    }

    /** Pembayaran QRIS sudah masuk: pesanan masuk antrean. */
    public function confirm(JokiOrder $order)
    {
        if ($order->status !== JokiOrder::PENDING) {
            return back()->with('error', 'Hanya pesanan yang menunggu pembayaran yang bisa dikonfirmasi.');
        }

        if ($order->price_pending || (float) $order->total <= 0) {
            return back()->with('error', 'Isi total harga pesanan dulu sebelum mengonfirmasi pembayaran.');
        }

        $order->update([
            'status'       => JokiOrder::PAID,
            'paid_at'      => now(),
            'confirmed_by' => Auth::id(),
        ]);

        ActivityLog::record('confirm_joki_payment', $order, $order->order_code, ['total' => (float) $order->total]);

        return back()->with('success', "Pembayaran {$order->order_code} dikonfirmasi. Pesanan masuk antrean.");
    }

    public function start(JokiOrder $order)
    {
        if ($order->status !== JokiOrder::PAID) {
            return back()->with('error', 'Pesanan harus sudah dibayar (dalam antrean) sebelum dikerjakan.');
        }

        $order->update(['status' => JokiOrder::PROCESSING, 'started_at' => now()]);

        ActivityLog::record('start_joki', $order, $order->order_code);

        return back()->with('success', "{$order->order_code} mulai dikerjakan.");
    }

    /** Update jumlah wall selesai (khusus wall) dan catatan untuk pembeli. */
    public function progress(Request $request, JokiOrder $order)
    {
        if (! $order->isOpenOrder()) {
            return back()->with('error', 'Pesanan ini sudah ditutup.');
        }

        $max  = max(0, (int) $order->qty_total);
        $data = $request->validate([
            'progress_done' => ['nullable', 'integer', 'min:0', "max:{$max}"],
            'admin_notes'   => ['nullable', 'string', 'max:1000'],
        ], [
            'progress_done.max' => "Jumlah selesai tidak boleh melebihi total pesanan ({$max}).",
        ]);

        $update = ['admin_notes' => filled($data['admin_notes'] ?? null) ? trim($data['admin_notes']) : null];

        if ($order->service === 'wall' && array_key_exists('progress_done', $data) && $data['progress_done'] !== null) {
            $update['progress_done'] = (int) $data['progress_done'];
        }

        $order->update($update);

        ActivityLog::record('update_joki_progress', $order, $order->order_code, [
            'progress' => $update['progress_done'] ?? null,
        ]);

        return back()->with('success', "Progres {$order->order_code} disimpan.");
    }

    /** Ubah total harga (mis. rawat akun yang harganya disepakati lewat chat, atau potongan harga). */
    public function total(Request $request, JokiOrder $order)
    {
        if (! in_array($order->status, [JokiOrder::PENDING, JokiOrder::PAID], true)) {
            return back()->with('error', 'Total harga hanya bisa diubah sebelum pesanan dikerjakan.');
        }

        $request->merge(['total' => preg_replace('/\D+/', '', (string) $request->input('total'))]);

        $data = $request->validate([
            'total' => ['required', 'integer', 'min:0', 'max:50000000'],
        ], [
            'total.required' => 'Total harga wajib diisi.',
            'total.integer'  => 'Total harga harus berupa angka.',
            'total.max'      => 'Total harga terlalu besar.',
        ]);

        $old = (float) $order->total;
        $new = (int) $data['total'];

        $order->update(['total' => $new, 'price_pending' => $new <= 0]);

        ActivityLog::record('set_joki_total', $order, $order->order_code, ['dari' => $old, 'menjadi' => $new]);

        return back()->with('success', "Total {$order->order_code} diubah menjadi " . JokiPrice::rp($new) . '.');
    }

    public function complete(JokiOrder $order)
    {
        if (! in_array($order->status, [JokiOrder::PAID, JokiOrder::PROCESSING], true)) {
            return back()->with('error', 'Hanya pesanan yang sudah dibayar yang bisa diselesaikan.');
        }

        $order->update([
            'status'        => JokiOrder::DONE,
            'progress_done' => $order->service === 'wall' ? $order->qty_total : $order->progress_done,
            'completed_at'  => now(),
            'started_at'    => $order->started_at ?? now(),
        ]);

        ActivityLog::record('complete_joki', $order, $order->order_code, ['total' => (float) $order->total]);

        return back()->with('success', "{$order->order_code} ditandai selesai.");
    }

    public function cancel(Request $request, JokiOrder $order)
    {
        if (! $order->isOpenOrder()) {
            return back()->with('error', 'Pesanan ini sudah ditutup.');
        }

        $data = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:200'],
        ]);

        $order->update([
            'status'        => JokiOrder::CANCELLED,
            'cancelled_at'  => now(),
            'cancel_reason' => filled($data['cancel_reason'] ?? null) ? trim($data['cancel_reason']) : null,
        ]);

        ActivityLog::record('cancel_joki', $order, $order->order_code, ['alasan' => $order->cancel_reason]);

        return back()->with('success', "{$order->order_code} dibatalkan.");
    }
}