<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'entity_type', 'entity_id', 'metadata'];

    protected $casts = [
        'metadata' => 'array',
    ];

    /**
     * Daftar aksi yang dicatat: label tampilan dan warna lencana.
     * Warna: slate, green, blue, amber, red.
     */
    public const ACTIONS = [
        'login'          => ['label' => 'Login',              'tone' => 'slate'],
        'logout'         => ['label' => 'Logout',             'tone' => 'slate'],
        'create_account' => ['label' => 'Tambah akun',        'tone' => 'green'],
        'update_account' => ['label' => 'Ubah akun',          'tone' => 'blue'],
        'update_status'  => ['label' => 'Ubah status akun',   'tone' => 'blue'],
        'delete_image'   => ['label' => 'Hapus foto akun',    'tone' => 'red'],
        'delete_account' => ['label' => 'Hapus akun',         'tone' => 'red'],
        'create_banner'  => ['label' => 'Tambah banner',      'tone' => 'green'],
        'update_banner'  => ['label' => 'Ubah banner',        'tone' => 'blue'],
        'toggle_banner'  => ['label' => 'Tampil/sembunyi banner', 'tone' => 'amber'],
        'delete_banner'  => ['label' => 'Hapus banner',       'tone' => 'red'],
        'confirm_sale'   => ['label' => 'Konfirmasi penjualan', 'tone' => 'green'],
        'sell_account'   => ['label' => 'Jual akun + data pembeli', 'tone' => 'green'],
        'update_buyer'   => ['label' => 'Ubah data pembeli',  'tone' => 'blue'],
        'update_customer_note' => ['label' => 'Catatan pelanggan', 'tone' => 'blue'],
        'approve_review' => ['label' => 'Setujui ulasan',     'tone' => 'green'],
        'reject_review'  => ['label' => 'Tolak ulasan',       'tone' => 'amber'],
        'delete_review'  => ['label' => 'Hapus ulasan',       'tone' => 'red'],
        'apply_price_suggestion' => ['label' => 'Terapkan saran harga', 'tone' => 'blue'],
        'create_seller_link' => ['label' => 'Buat link titip penjual', 'tone' => 'blue'],
        'seller_submit'  => ['label' => 'Penjual mengisi data titipan', 'tone' => 'green'],
        'bulk_price'     => ['label' => 'Diskon massal (Flash Sale)', 'tone' => 'amber'],
        'toggle_booking' => ['label' => 'Booking akun ON/OFF',       'tone' => 'amber'],
        'bulk_booking'   => ['label' => 'Booking massal ON/OFF',     'tone' => 'amber'],
        'export_account_spec' => ['label' => 'Export spek akun (Excel)', 'tone' => 'slate'],
        // Titip jual
        'pay_consignor'   => ['label' => 'Setor ke pemilik titipan', 'tone' => 'green'],
        'unpay_consignor' => ['label' => 'Batalkan setoran titipan', 'tone' => 'amber'],
        // Booking DP
        'create_booking'     => ['label' => 'Catat booking DP',      'tone' => 'green'],
        'confirm_booking_dp' => ['label' => 'Konfirmasi DP booking', 'tone' => 'green'],
        'extend_booking'     => ['label' => 'Perpanjang booking',    'tone' => 'blue'],
        'cancel_booking'     => ['label' => 'Batalkan booking',      'tone' => 'red'],
        'resolve_booking_dp' => ['label' => 'Putuskan DP booking',   'tone' => 'amber'],
        // Joki akun
        'confirm_joki_payment' => ['label' => 'Konfirmasi bayar joki',   'tone' => 'green'],
        'start_joki'           => ['label' => 'Mulai kerjakan joki',     'tone' => 'blue'],
        'update_joki_progress' => ['label' => 'Update progres joki',     'tone' => 'blue'],
        'set_joki_total'       => ['label' => 'Ubah total harga joki',   'tone' => 'amber'],
        'complete_joki'        => ['label' => 'Joki selesai',            'tone' => 'green'],
        'cancel_joki'          => ['label' => 'Batalkan pesanan joki',   'tone' => 'red'],
        'update_joki_prices'   => ['label' => 'Ubah harga joki',         'tone' => 'amber'],
        'create_joki_level'    => ['label' => 'Tambah level wall joki',  'tone' => 'green'],
        // Maintenance & pembersihan log
        'toggle_maintenance'   => ['label' => 'Mode maintenance',        'tone' => 'amber'],
        'delete_activity_logs' => ['label' => 'Hapus catatan aktivitas', 'tone' => 'red'],
        'clear_activity_logs'  => ['label' => 'Bersihkan riwayat',       'tone' => 'red'],
        // Keamanan login
        'login_failed'   => ['label' => 'Login gagal',        'tone' => 'amber'],
        'login_locked'   => ['label' => 'Login diblokir sementara', 'tone' => 'red'],
        'logout_all_devices' => ['label' => 'Keluar dari semua perangkat', 'tone' => 'amber'],
        'change_password'    => ['label' => 'Ganti password',            'tone' => 'blue'],
        'two_factor_failed'    => ['label' => '2FA: kode salah',         'tone' => 'amber'],
        'two_factor_enabled'   => ['label' => '2FA diaktifkan',          'tone' => 'green'],
        'two_factor_disabled'  => ['label' => '2FA dinonaktifkan',       'tone' => 'red'],
        'two_factor_recovery_used'  => ['label' => '2FA: kode pemulihan dipakai', 'tone' => 'amber'],
        'two_factor_recovery_reset' => ['label' => '2FA: kode pemulihan dibuat ulang', 'tone' => 'blue'],
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Catat aktivitas pengguna yang sedang login.
     * Kegagalan mencatat tidak boleh mengganggu proses utama, jadi error hanya dilaporkan.
     */
    public static function record(string $action, ?Model $entity = null, ?string $label = null, array $extra = []): void
    {
        static::recordFor(Auth::id(), $action, $entity, $label, $extra);
    }

    /**
     * Catat aktivitas untuk pengguna tertentu, termasuk yang belum/tidak sedang login
     * (mis. percobaan login gagal pada akun yang ada).
     */
    public static function recordFor(?int $userId, string $action, ?Model $entity = null, ?string $label = null, array $extra = []): void
    {
        try {
            if (! $userId) {
                return;
            }

            static::create([
                'user_id'     => $userId,
                'action'      => $action,
                'entity_type' => $entity ? $entity::class : null,
                'entity_id'   => $entity?->getKey(),
                'metadata'    => array_merge([
                    'label' => $label,
                    'ip'    => request()->ip(),
                ], $extra),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}