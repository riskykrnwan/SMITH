<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotaMasuk extends Model
{
    use MilikToko;

    protected $table = 'nota_masuk';

    protected $fillable = ['toko_id', 'pemasok_id', 'dicatat_oleh', 'nomor_nota', 'tanggal', 'total'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total' => 'integer',
        ];
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemNotaMasuk::class, 'nota_masuk_id');
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id')->withTrashed();
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicatat_oleh');
    }
}
