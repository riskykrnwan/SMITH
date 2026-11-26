<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Toko extends Model
{
    use HasFactory;

    protected $table = 'toko';

    protected $fillable = [
        'nama', 'jenis', 'lokasi', 'jam_buka', 'jam_tutup', 'paket',
        'uji_coba_sampai', 'slug', 'terima_pesanan_online',
    ];

    protected function casts(): array
    {
        return [
            'uji_coba_sampai' => 'date',
            'terima_pesanan_online' => 'boolean',
        ];
    }

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'toko_id');
    }

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'toko_id');
    }
}
