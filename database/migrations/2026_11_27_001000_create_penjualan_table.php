<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: penjualan
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->foreignId('dicatat_oleh')->constrained('pengguna')->restrictOnDelete();
            $table->dateTime('waktu');
            $table->unsignedBigInteger('total');
            $table->enum('status', ['tersimpan', 'dibatalkan'])->default('tersimpan');
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('pengguna')->restrictOnDelete();
            $table->timestamps();

            $table->index(['toko_id', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualan');
    }
};
