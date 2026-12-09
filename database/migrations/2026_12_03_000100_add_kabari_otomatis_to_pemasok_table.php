<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: pemasok.kabari_otomatis. "Kabari otomatis saat stok menipis" di halaman Pemasok, bawaan
// mati. Hanya pemilik yang mengubahnya. Pemasok baru dikabari bila ini menyala dan akunnya aktif.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemasok', function (Blueprint $table) {
            $table->boolean('kabari_otomatis')->default(false)->after('jadwal_kirim');
        });
    }

    public function down(): void
    {
        Schema::table('pemasok', function (Blueprint $table) {
            $table->dropColumn('kabari_otomatis');
        });
    }
};
