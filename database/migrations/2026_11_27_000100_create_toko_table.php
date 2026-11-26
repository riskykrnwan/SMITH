<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: toko
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('toko', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->string('jenis', 60);
            $table->string('lokasi', 255)->nullable();
            $table->time('jam_buka')->default('07:00:00');
            $table->time('jam_tutup')->default('21:00:00');
            $table->enum('paket', ['uji_coba', 'gratis', 'toko', 'pendampingan'])->default('uji_coba');
            $table->date('uji_coba_sampai')->nullable();
            $table->string('slug', 60)->unique();
            $table->boolean('terima_pesanan_online')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('toko');
    }
};
