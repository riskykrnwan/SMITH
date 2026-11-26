<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: satuan
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->string('nama', 30);
            $table->enum('jenis', ['beli', 'jual', 'keduanya']);
            $table->timestamps();

            $table->unique(['toko_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satuan');
    }
};
