<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: penyesuaian
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyesuaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->foreignId('dicatat_oleh')->constrained('pengguna')->restrictOnDelete();
            $table->enum('jenis', ['retur', 'rusak', 'hitung_ulang']);
            $table->decimal('jumlah', 12, 3);
            $table->decimal('perubahan', 12, 3);
            $table->string('keterangan', 255)->nullable();
            $table->dateTime('waktu');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyesuaian');
    }
};
