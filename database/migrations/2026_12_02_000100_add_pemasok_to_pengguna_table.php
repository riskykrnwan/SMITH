<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: pengguna.peran ditambah "pemasok", dan pengguna.pemasok_id (akun pemasok, layar/pemasok-masuk.md).
// pemasok_id unik: satu pemasok paling banyak satu akun. Kosong untuk pemilik dan pekerja.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->enum('peran', ['pemilik', 'pekerja', 'pemasok'])->change();
            $table->foreignId('pemasok_id')->nullable()->after('toko_id')->unique()->constrained('pemasok')->restrictOnDelete();
        });
    }

    /** Gagal bila masih ada akun berperan pemasok; hapus akun itu dulu. */
    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pemasok_id');
            $table->enum('peran', ['pemilik', 'pekerja'])->change();
        });
    }
};
