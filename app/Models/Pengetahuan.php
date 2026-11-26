<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan toko: SOP dan tanya jawab. Pemilik menulis, pekerja membaca. */
class Pengetahuan extends Model
{
    use HasFactory, MilikToko;

    protected $table = 'pengetahuan';

    protected $fillable = ['toko_id', 'jenis', 'kategori', 'judul', 'isi', 'terkait_layar', 'dibuat_oleh', 'diubah_oleh'];

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diubah_oleh');
    }
}
