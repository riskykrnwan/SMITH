<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Buku besar stok, satu baris per kejadian. Hanya ditulis oleh App\Services\StokService.
 * sumber_tipe: item_penjualan, item_nota_masuk, atau penyesuaian (morph map di AppServiceProvider).
 */
class RiwayatStok extends Model
{
    use MilikToko;

    public const UPDATED_AT = null;

    protected $table = 'riwayat_stok';

    protected $fillable = [
        'toko_id', 'barang_id', 'pengguna_id', 'waktu', 'jenis', 'perubahan', 'sisa_setelah',
        'sumber_tipe', 'sumber_id', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'perubahan' => 'decimal:3',
            'sisa_setelah' => 'decimal:3',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function sumber(): MorphTo
    {
        return $this->morphTo('sumber', 'sumber_tipe', 'sumber_id');
    }
}
