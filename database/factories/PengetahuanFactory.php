<?php

namespace Database\Factories;

use App\Models\Pengetahuan;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pengetahuan> Data uji, bukan data lapangan. */
class PengetahuanFactory extends Factory
{
    protected $model = Pengetahuan::class;

    public function definition(): array
    {
        return [
            'jenis' => 'sop',
            'kategori' => 'Stok',
            'judul' => 'Catatan uji',
            'isi' => 'Isi catatan uji.',
            'terkait_layar' => null,
            'dibuat_oleh' => Pengguna::factory()->pemilik(),
            'toko_id' => fn (array $atribut) => Pengguna::withoutGlobalScopes()->find($atribut['dibuat_oleh'])->toko_id,
        ];
    }
}
