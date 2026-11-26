<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: barang. stok_jual adalah cache, hanya diubah StokService.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->foreignId('kategori_id')->constrained('kategori')->restrictOnDelete();
            $table->foreignId('pemasok_id')->nullable()->constrained('pemasok')->restrictOnDelete();
            $table->foreignId('satuan_beli_id')->constrained('satuan')->restrictOnDelete();
            $table->foreignId('satuan_jual_id')->constrained('satuan')->restrictOnDelete();
            $table->string('nama', 120);
            $table->string('kode_barcode', 50)->nullable();
            $table->decimal('isi_per_satuan_beli', 12, 3);
            $table->unsignedBigInteger('harga_jual');
            $table->decimal('batas_pesan', 12, 3);
            $table->decimal('stok_jual', 12, 3)->default(0);
            $table->boolean('tampil_di_kasir')->default(true);
            $table->boolean('tampil_online')->default(false);
            $table->string('foto_path', 255)->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['toko_id', 'kode_barcode']);
            $table->index(['toko_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
