<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: penjualan.metode_bayar dan penjualan.uang_diterima (tahap 6, dialog Bayar di Catat jual).
// Penjualan lama tetap null ("Belum tercatat"). Kembalian tidak disimpan: uang_diterima - total.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualan', function (Blueprint $table) {
            $table->enum('metode_bayar', ['tunai', 'qris', 'transfer'])->nullable()->after('total');
            $table->unsignedBigInteger('uang_diterima')->nullable()->after('metode_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('penjualan', function (Blueprint $table) {
            $table->dropColumn(['metode_bayar', 'uang_diterima']);
        });
    }
};
