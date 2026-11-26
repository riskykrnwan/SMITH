<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Baris nota masuk. Tanpa toko_id: diakses lewat induknya (nota_masuk). */
class ItemNotaMasuk extends Model
{
    protected $table = 'item_nota_masuk';

    public $timestamps = false;

    protected $fillable = ['nota_masuk_id', 'barang_id', 'satuan_id', 'jumlah', 'harga_satuan', 'jumlah_jual', 'subtotal'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
            'jumlah_jual' => 'decimal:3',
            'harga_satuan' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function notaMasuk(): BelongsTo
    {
        return $this->belongsTo(NotaMasuk::class, 'nota_masuk_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }
}
