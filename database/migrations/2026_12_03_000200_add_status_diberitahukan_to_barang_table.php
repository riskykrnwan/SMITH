<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: barang.status_diberitahukan. Status stok terakhir yang sudah diberitahukan
// ("menipis", "habis", atau null = aman/belum ada), supaya pemberitahuan stok tidak dobel. Hanya diubah StokService.
// Barang yang sudah ada diisi dengan statusnya sekarang, supaya penjualan pertama setelah migrasi tidak
// memberitahukan barang yang memang sudah menipis sebelumnya.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->string('status_diberitahukan', 10)->nullable()->after('stok_jual');
        });

        DB::table('barang')->update([
            'status_diberitahukan' => DB::raw("CASE WHEN stok_jual <= 0 THEN 'habis' "
                ."WHEN stok_jual < batas_pesan * isi_per_satuan_beli THEN 'menipis' ELSE NULL END"),
        ]);
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn('status_diberitahukan');
        });
    }
};
