<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: nota_masuk
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nota_masuk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->foreignId('pemasok_id')->constrained('pemasok')->restrictOnDelete();
            $table->foreignId('dicatat_oleh')->constrained('pengguna')->restrictOnDelete();
            $table->string('nomor_nota', 60)->nullable();
            $table->date('tanggal');
            $table->unsignedBigInteger('total');
            $table->timestamps();

            $table->index(['toko_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_masuk');
    }
};
