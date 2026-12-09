<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: pemberitahuan. Pemberitahuan tersimpan untuk satu penerima (pengguna_id) di satu toko
// (toko_id, ikut TokoScope). Bukan notifikasi bawaan Laravel. Judul dan isi disimpan sebagai teks saat dibuat;
// tautan dihitung dari jenis, barang_id, dan kiriman_id saat ditampilkan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemberitahuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->string('judul', 150);
            $table->string('isi', 500);
            $table->foreignId('barang_id')->nullable()->constrained('barang')->nullOnDelete();
            $table->foreignId('kiriman_id')->nullable()->constrained('kiriman')->nullOnDelete();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['pengguna_id', 'dibaca_pada']);
            $table->index(['toko_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemberitahuan');
    }
};
