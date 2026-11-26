<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: item_nota_masuk (tanpa timestamps, mengikuti induknya)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_nota_masuk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nota_masuk_id')->constrained('nota_masuk')->restrictOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->foreignId('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->decimal('jumlah', 12, 3);
            $table->unsignedBigInteger('harga_satuan');
            $table->decimal('jumlah_jual', 12, 3);
            $table->unsignedBigInteger('subtotal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_nota_masuk');
    }
};
