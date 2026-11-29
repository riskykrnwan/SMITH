<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: toko.panduan_selesai_pada (tahap 8). Penanda Panduan awal sudah selesai, supaya panduan
// muncul sekali saja: kosong = pemilik diarahkan ke Panduan awal setelah masuk; terisi = ke Beranda. Satu kolom
// cukup karena langkah yang sedang dibuka dibaca dari alamat, dan langkah 1 (jenis toko) dibaca dari toko.jenis.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('toko', function (Blueprint $table) {
            $table->timestamp('panduan_selesai_pada')->nullable()->after('terima_pesanan_online');
        });

        // Toko lama yang sudah memilih jenis toko dianggap sudah lewat panduan. Toko yang mendaftar sebelum
        // panduan ada (jenis masih kosong) tetap kosong, jadi pemiliknya masih dipandu sekali.
        DB::table('toko')->where('jenis', '!=', '')->update(['panduan_selesai_pada' => now()]);
    }

    public function down(): void
    {
        Schema::table('toko', function (Blueprint $table) {
            $table->dropColumn('panduan_selesai_pada');
        });
    }
};
