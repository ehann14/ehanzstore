<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\JokiPrice;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pengaturan harga joki (wall per level, event, rawat akun) dan saklar buka / tutup layanan. */
class JokiPriceController extends Controller
{
    public function edit()
    {
        $open = [];
        foreach (JokiPrice::SERVICES as $service) {
            $open[$service] = JokiPrice::isOpen($service);
        }

        return view('super-admin.joki-prices', [
            'services' => JokiPrice::services(),
            'wall'     => JokiPrice::wallPrices(false),
            'event'    => JokiPrice::single('event'),
            'rawat'    => JokiPrice::single('rawat'),
            'open'     => $open,
        ]);
    }

    public function update(Request $request)
    {
        // Terima isian seperti "1.500" atau "Rp 70": ambil angkanya saja
        $clean = collect((array) $request->input('price', []))
            ->map(fn ($v) => preg_replace('/\D+/', '', (string) $v))
            ->all();
        $request->merge(['price' => $clean]);

        $request->validate([
            'price'   => ['required', 'array'],
            'price.*' => ['required', 'integer', 'min:0', 'max:10000000'],
            'active'  => ['nullable', 'array'],
            'open'    => ['nullable', 'array'],
        ], [
            'price.*.required' => 'Semua harga wajib diisi (isi 0 bila harga menyesuaikan).',
            'price.*.integer'  => 'Harga harus berupa angka.',
            'price.*.max'      => 'Harga terlalu besar.',
        ]);

        $changes = [];

        foreach (JokiPrice::query()->get() as $row) {
            $update = [];

            if (array_key_exists($row->id, $clean)) {
                $new = (int) $clean[$row->id];

                if ($new !== (int) $row->price) {
                    $changes[$row->label] = ['dari' => (int) $row->price, 'menjadi' => $new];
                    $update['price'] = $new;
                }
            }

            // Hanya level wall yang bisa dinonaktifkan satu per satu; event & rawat memakai saklar buka/tutup layanan.
            if ($row->service === 'wall') {
                $active = $request->has("active.{$row->id}");

                if ($active !== (bool) $row->is_active) {
                    $changes[$row->label . ' (tampil)'] = ['dari' => $row->is_active, 'menjadi' => $active];
                    $update['is_active'] = $active;
                }
            }

            if ($update) {
                $row->update($update);
            }
        }

        foreach (JokiPrice::SERVICES as $service) {
            $open = $request->has("open.{$service}");

            if ($open !== JokiPrice::isOpen($service)) {
                $changes['Layanan ' . $service] = ['dari' => ! $open, 'menjadi' => $open];
                JokiPrice::setOpen($service, $open);
            }
        }

        if ($changes) {
            ActivityLog::record('update_joki_prices', null, 'Harga & status layanan joki', ['perubahan' => $changes]);
        }

        return back()->with('success', $changes ? 'Harga joki disimpan.' : 'Tidak ada perubahan.');
    }

    /** Tambah level wall baru (mis. level 20 saat game rilis). */
    public function storeWall(Request $request)
    {
        $request->merge(['price' => preg_replace('/\D+/', '', (string) $request->input('price'))]);

        $data = $request->validate([
            'level' => [
                'required', 'integer', 'min:1', 'max:99',
                Rule::unique('joki_prices', 'level')->where(fn ($q) => $q->where('service', 'wall')),
            ],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
        ], [
            'level.required' => 'Level wall wajib diisi.',
            'level.unique'   => 'Level wall itu sudah ada. Ubah harganya langsung di daftar.',
            'price.required' => 'Harga per wall wajib diisi.',
        ]);

        $row = JokiPrice::create([
            'service'   => 'wall',
            'level'     => (int) $data['level'],
            'label'     => 'Wall Level ' . (int) $data['level'],
            'price'     => (int) $data['price'],
            'unit'      => 'wall',
            'is_active' => true,
            'sort'      => (int) $data['level'],
        ]);

        ActivityLog::record('create_joki_level', $row, $row->label, ['harga' => (int) $data['price']]);

        return back()->with('success', $row->label . ' ditambahkan.');
    }
}