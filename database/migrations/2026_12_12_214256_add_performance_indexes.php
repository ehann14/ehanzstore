<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks untuk query yang paling sering jalan (beranda, katalog, detail akun, halaman pelanggan).
 * Setiap indeks dicek dulu (hasIndex) supaya aman dijalankan ulang dan tidak bentrok bila sebagian
 * sudah dibuat manual di hosting.
 */
return new class extends Migration
{
    /** @var array<string, array<string, list<string>>> tabel => [nama indeks => kolom] */
    private array $indexes = [
        'coc_accounts' => [
            // available()/listed() + filter jenis + urut terbaru (beranda, katalog, daftar akun serupa)
            'coc_accounts_pub_sale_type_created_idx' => ['publication_status', 'sale_status', 'listing_type', 'created_at'],
            // chip filter Town Hall di beranda (SELECT DISTINCT town_hall ...)
            'coc_accounts_pub_sale_type_th_idx'      => ['publication_status', 'sale_status', 'listing_type', 'town_hall'],
        ],
        'sales' => [
            // latestCompletedSale (MAX(id) per akun) dan soldShowcaseIds, dijalankan di hampir setiap halaman publik
            'sales_account_status_id_idx' => ['coc_account_id', 'transaction_status', 'id'],
            // halaman pelanggan (transaksi selesai dikelompokkan per nomor WhatsApp)
            'sales_status_phone_idx'      => ['transaction_status', 'buyer_phone'],
        ],
        'reviews' => [
            // testimoni beranda (status disetujui, terbaru dulu) dan hitungan/rata-rata rating
            'reviews_status_id_idx' => ['status', 'id'],
        ],
        'bookings' => [
            // batas booking aktif per nomor WhatsApp
            'bookings_phone_status_idx' => ['buyer_phone', 'status'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $name => $columns) {
                if (Schema::hasIndex($table, $name)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $t) use ($columns, $name) {
                    $t->index($columns, $name);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach (array_keys($indexes) as $name) {
                if (! Schema::hasIndex($table, $name)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $t) use ($name) {
                    $t->dropIndex($name);
                });
            }
        }
    }
};