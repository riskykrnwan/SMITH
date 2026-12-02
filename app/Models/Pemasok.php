<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pemasok extends Model
{
    use MilikToko, SoftDeletes;

    protected $table = 'pemasok';

    protected $fillable = ['toko_id', 'nama', 'no_whatsapp', 'jadwal_kirim'];

    /** Akun masuk pemasok ini (paling banyak satu), atau null. */
    public function akun(): HasOne
    {
        return $this->hasOne(Pengguna::class, 'pemasok_id');
    }

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'pemasok_id');
    }

    public function notaMasuk(): HasMany
    {
        return $this->hasMany(NotaMasuk::class, 'pemasok_id');
    }
}
