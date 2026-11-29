<?php

namespace Database\Factories;

use App\Models\Toko;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Toko> Data uji, bukan data lapangan. */
class TokoFactory extends Factory
{
    protected $model = Toko::class;

    public function definition(): array
    {
        $n = $this->faker->unique()->numberBetween(1, 999_999);

        return [
            'nama' => "Toko uji {$n}",
            'jenis' => 'Kebutuhan harian',
            'paket' => 'uji_coba',
            'slug' => "toko-uji-{$n}",
            'terima_pesanan_online' => false,
            // Toko uji dianggap sudah lewat Panduan awal; uji panduan memakai belumDipandu().
            'panduan_selesai_pada' => now(),
        ];
    }

    /** Toko yang baru mendaftar: jenis kosong dan Panduan awal belum selesai. */
    public function belumDipandu(): static
    {
        return $this->state(['jenis' => '', 'panduan_selesai_pada' => null]);
    }
}
