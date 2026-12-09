<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: kiriman. Barang yang dikirim pemasok lewat akunnya (layar/kirim-barang.md), diterima atau
// ditolak toko di Kiriman masuk (layar/kiriman-masuk.md). Status: dikirim, diterima, sebagian, ditolak, dibatalkan.
// Setelah diterima, nota_masuk_id menunjuk nota barang masuk yang dibuat dari kiriman ini (sekali saja, unik).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kiriman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->foreignId('pemasok_id')->constrained('pemasok')->restrictOnDelete();
            $table->foreignId('dikirim_oleh')->constrained('pengguna')->restrictOnDelete();
            $table->string('nomor_surat_jalan', 60);
            $table->date('tanggal_kirim');
            $table->string('catatan', 500)->nullable();
            $table->string('status', 20)->default('dikirim');
            $table->string('alasan_tolak', 255)->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('pengguna')->restrictOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->foreignId('nota_masuk_id')->nullable()->unique()->constrained('nota_masuk')->restrictOnDelete();
            $table->timestamps();

            $table->index(['toko_id', 'status']);
            $table->index(['pemasok_id', 'tanggal_kirim']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kiriman');
    }
};
