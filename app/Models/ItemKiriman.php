<?php

namespace App\Models;

use App\Support\Jumlah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris kiriman. Tanpa toko_id: diakses lewat induknya (kiriman). Jumlah dan harga dalam satuan beli barang.
 */
class ItemKiriman extends Model
{
    protected $table = 'item_kiriman';

    protected $fillable = ['kiriman_id', 'barang_id', 'jumlah', 'harga_pemasok'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
            'jumlah_diterima' => 'decimal:3',
            'harga_pemasok' => 'integer',
            'harga_dipakai' => 'integer',
        ];
    }

    /** Harga dikoreksi pemilik saat menerima. */
    public function hargaDikoreksi(): bool
    {
        return $this->harga_dipakai !== null && (int) $this->harga_dipakai !== (int) $this->harga_pemasok;
    }

    /** Diterima kurang dari yang dikirim. */
    public function kurang(): bool
    {
        return $this->jumlah_diterima !== null && Jumlah::banding($this->jumlah_diterima, $this->jumlah) < 0;
    }

    public function kiriman(): BelongsTo
    {
        return $this->belongsTo(Kiriman::class, 'kiriman_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }
}
