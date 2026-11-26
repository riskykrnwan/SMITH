<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pesanan online dari halaman toko publik. Stok baru berkurang saat Selesai (Keputusan 12). */
class Pesanan extends Model
{
    use MilikToko;

    public const BARU = 'baru';

    public const DIPROSES = 'diproses';

    public const SIAP = 'siap';

    public const SELESAI = 'selesai';

    public const DIBATALKAN = 'dibatalkan';

    protected $table = 'pesanan';

    protected $fillable = [
        'toko_id', 'kode', 'nama_pelanggan', 'no_hp', 'cara_terima', 'alamat_antar', 'catatan',
        'status', 'total', 'penjualan_id', 'ditangani_oleh', 'alasan_batal',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'integer',
        ];
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemPesanan::class, 'pesanan_id');
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function penangan(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'ditangani_oleh');
    }
}
