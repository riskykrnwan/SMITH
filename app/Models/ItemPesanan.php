<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Barang dalam satu pesanan online. harga_satuan adalah snapshot saat dipesan. Tanpa toko_id: lewat induknya. */
class ItemPesanan extends Model
{
    protected $table = 'item_pesanan';

    public $timestamps = false;

    protected $fillable = ['pesanan_id', 'barang_id', 'jumlah', 'harga_satuan', 'subtotal'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
            'harga_satuan' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }
}
