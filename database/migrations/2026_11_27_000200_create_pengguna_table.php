<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: pengguna (menggantikan users bawaan Laravel)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->string('nama', 120);
            $table->string('nama_pengguna', 50)->unique();
            $table->string('no_hp', 20)->nullable()->unique();
            $table->string('kata_sandi', 255);
            $table->enum('peran', ['pemilik', 'pekerja']);
            $table->string('jabatan', 40)->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengguna');
    }
};
