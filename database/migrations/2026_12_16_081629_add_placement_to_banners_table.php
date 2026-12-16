<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('banners', 'placement')) {
            return;
        }

        // Tempat banner tampil: home (beranda), joki (halaman /joki), both (keduanya).
        // Banner yang sudah ada tetap tampil di beranda saja, seperti sebelumnya.
        Schema::table('banners', function (Blueprint $table) {
            $table->string('placement', 10)->default('home')->after('sort_order');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('banners', 'placement')) {
            Schema::table('banners', function (Blueprint $table) {
                $table->dropColumn('placement');
            });
        }
    }
};