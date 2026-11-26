<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: pesanan (pesanan online dari halaman toko publik)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->string('kode', 20);
            $table->string('nama_pelanggan', 120);
            $table->string('no_hp', 20);
            $table->enum('cara_terima', ['ambil', 'antar']);
            $table->string('alamat_antar', 255)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->enum('status', ['baru', 'diproses', 'siap', 'selesai', 'dibatalkan'])->default('baru');
            $table->unsignedBigInteger('total');
            $table->foreignId('penjualan_id')->nullable()->constrained('penjualan')->restrictOnDelete();
            $table->foreignId('ditangani_oleh')->nullable()->constrained('pengguna')->restrictOnDelete();
            $table->string('alasan_batal', 255)->nullable();
            $table->timestamps();

            $table->unique(['toko_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
