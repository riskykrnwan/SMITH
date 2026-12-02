<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: pemasok.jadwal_kirim, teks bebas (mis. "Senin dan Kamis pagi"). Diisi pemasok di Profil
// pemasok atau pemilik di Ubah pemasok.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemasok', function (Blueprint $table) {
            $table->string('jadwal_kirim', 120)->nullable()->after('no_whatsapp');
        });
    }

    public function down(): void
    {
        Schema::table('pemasok', function (Blueprint $table) {
            $table->dropColumn('jadwal_kirim');
        });
    }
};
