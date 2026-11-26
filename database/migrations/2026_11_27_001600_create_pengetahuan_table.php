<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// docs/desain/database.md: pengetahuan (Catatan toko: SOP dan FAQ)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengetahuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('toko')->restrictOnDelete();
            $table->enum('jenis', ['sop', 'faq']);
            $table->string('kategori', 40);
            $table->string('judul', 160);
            $table->text('isi');
            $table->string('terkait_layar', 40)->nullable();
            $table->foreignId('dibuat_oleh')->constrained('pengguna')->restrictOnDelete();
            $table->foreignId('diubah_oleh')->nullable()->constrained('pengguna')->restrictOnDelete();
            $table->timestamps();

            $table->fullText(['judul', 'isi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengetahuan');
    }
};
