<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: item_kiriman. Jumlah dan harga selalu dalam satuan beli barang. harga_pemasok = harga
// yang ditulis pemasok; harga_dipakai = harga yang dipakai toko di nota (sama, atau dikoreksi pemilik saat menerima).
// jumlah_diterima dan harga_dipakai diisi saat kiriman diterima.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_kiriman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kiriman_id')->constrained('kiriman')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('jumlah', 12, 3);
            $table->unsignedBigInteger('harga_pemasok');
            $table->decimal('jumlah_diterima', 12, 3)->nullable();
            $table->unsignedBigInteger('harga_dipakai')->nullable();
            $table->timestamps();

            $table->unique(['kiriman_id', 'barang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_kiriman');
    }
};
