<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Retur, rusak atau kedaluwarsa, hitung ulang. */
class Penyesuaian extends Model
{
    use MilikToko;

    public const RETUR = 'retur';

    public const RUSAK = 'rusak';

    public const HITUNG_ULANG = 'hitung_ulang';

    protected $table = 'penyesuaian';

    protected $fillable = ['toko_id', 'barang_id', 'dicatat_oleh', 'jenis', 'jumlah', 'perubahan', 'keterangan', 'waktu'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
            'perubahan' => 'decimal:3',
            'waktu' => 'datetime',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicatat_oleh');
    }
}
