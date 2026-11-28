<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: toko.no_whatsapp (tahap 5e). Nomor WhatsApp toko untuk tombol "Hubungi toko" di halaman
// pelanggan, diisi pemilik di Pengaturan. Boleh kosong; bila kosong tombol tidak tampil.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('toko', function (Blueprint $table) {
            $table->string('no_whatsapp', 20)->nullable()->after('lokasi');
        });
    }

    public function down(): void
    {
        Schema::table('toko', function (Blueprint $table) {
            $table->dropColumn('no_whatsapp');
        });
    }
};
