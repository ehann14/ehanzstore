<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Daftar harga joki. Satu baris = satu harga:
        //   wall  -> satu baris per level (kolom level terisi), harga per 1 wall
        //   event -> satu baris, harga per 1 event
        //   rawat -> satu baris, harga per 1 hari rawat (0 = harga menyesuaikan, tanya admin)
        Schema::create('joki_prices', function (Blueprint $table) {
            $table->id();
            $table->string('service', 20)->index();
            $table->unsignedTinyInteger('level')->nullable();
            $table->string('label', 80);
            $table->unsignedInteger('price')->default(0);
            $table->string('unit', 20)->default('wall');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['service', 'level']);
        });

        Schema::create('joki_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 20)->unique();
            $table->string('token', 64)->unique();
            // wall | event | rawat
            $table->string('service', 20)->index();
            $table->string('buyer_name', 100);
            $table->string('buyer_phone', 20)->index();
            $table->string('player_tag', 20)->nullable();
            $table->unsignedTinyInteger('th_level')->nullable();
            // Rincian pesanan (JSON): [{key,label,qty,unit_price,subtotal}]
            $table->text('items');
            $table->unsignedInteger('qty_total')->default(0);
            $table->decimal('total', 12, 2)->default(0);
            // true = harga belum ditentukan (mis. rawat akun), admin mengisinya setelah chat
            $table->boolean('price_pending')->default(false);
            // pending | paid | processing | done | cancelled
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedInteger('progress_done')->default(0);
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        // Harga awal (sesuai flyer). Super Admin bisa mengubahnya kapan saja lewat menu "Harga Joki".
        $now  = now();
        $rows = [];
        $sort = 0;

        foreach ((array) config('joki.defaults.wall', []) as $level => $price) {
            $rows[] = [
                'service' => 'wall', 'level' => (int) $level, 'label' => 'Wall Level ' . $level,
                'price' => (int) $price, 'unit' => 'wall', 'is_active' => true, 'sort' => ++$sort,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }

        $rows[] = [
            'service' => 'event', 'level' => null, 'label' => 'Joki Event',
            'price' => (int) config('joki.defaults.event', 7000), 'unit' => 'event', 'is_active' => true, 'sort' => ++$sort,
            'created_at' => $now, 'updated_at' => $now,
        ];

        $rows[] = [
            'service' => 'rawat', 'level' => null, 'label' => 'Joki Rawat Akun',
            'price' => (int) config('joki.defaults.rawat', 0), 'unit' => 'hari', 'is_active' => true, 'sort' => ++$sort,
            'created_at' => $now, 'updated_at' => $now,
        ];

        DB::table('joki_prices')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('joki_orders');
        Schema::dropIfExists('joki_prices');
    }
};