<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Barang dalam satu penjualan. harga_satuan adalah snapshot saat dijual. Tanpa toko_id: lewat induknya. */
class ItemPenjualan extends Model
{
    protected $table = 'item_penjualan';

    public $timestamps = false;

    protected $fillable = ['penjualan_id', 'barang_id', 'jumlah', 'harga_satuan', 'subtotal'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
            'harga_satuan' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }
}
