<?php

namespace Database\Factories;

use App\Models\Pengguna;
use App\Models\Toko;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pengguna> Data uji, bukan data lapangan. */
class PenggunaFactory extends Factory
{
    protected $model = Pengguna::class;

    public const KATA_SANDI = 'katasandi-uji';

    public function definition(): array
    {
        $n = $this->faker->unique()->numberBetween(1, 999_999);

        return [
            'toko_id' => Toko::factory(),
            'nama' => "Pengguna uji {$n}",
            'nama_pengguna' => "uji{$n}",
            'no_hp' => null,
            'kata_sandi' => self::KATA_SANDI,
            'peran' => Pengguna::PEKERJA,
            'jabatan' => 'Kasir',
            'status' => 'aktif',
        ];
    }

    public function pemilik(): static
    {
        return $this->state(['peran' => Pengguna::PEMILIK, 'jabatan' => null]);
    }

    public function pekerja(): static
    {
        return $this->state(['peran' => Pengguna::PEKERJA, 'jabatan' => 'Kasir']);
    }

    /** Akun pemasok; isi toko_id dan pemasok_id dari pemasoknya. */
    public function pemasok(): static
    {
        return $this->state(['peran' => Pengguna::PEMASOK, 'jabatan' => null]);
    }

    public function nonaktif(): static
    {
        return $this->state(['status' => 'nonaktif']);
    }
}
