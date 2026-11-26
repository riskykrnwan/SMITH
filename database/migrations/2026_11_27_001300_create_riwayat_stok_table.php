<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: riwayat_stok (buku besar stok, hanya created_at)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->foreignId('pengguna_id')->constrained('pengguna')->restrictOnDelete();
            $table->dateTime('waktu');
            $table->enum('jenis', ['masuk', 'terjual', 'batal_jual', 'retur', 'rusak', 'hitung_ulang']);
            $table->decimal('perubahan', 12, 3);
            $table->decimal('sisa_setelah', 12, 3);
            $table->string('sumber_tipe', 40)->nullable();
            $table->unsignedBigInteger('sumber_id')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['barang_id', 'waktu']);
            $table->index(['toko_id', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_stok');
    }
};
