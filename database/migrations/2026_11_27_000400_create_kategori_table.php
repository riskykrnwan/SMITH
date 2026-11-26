<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: kategori
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->string('nama', 60);
            $table->timestamps();

            $table->unique(['toko_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori');
    }
};
