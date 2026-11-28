<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Satu transaksi Catat jual. Tidak pernah dihapus; salah catat dibatalkan (status dibatalkan). */
class Penjualan extends Model
{
    use MilikToko;

    public const TERSIMPAN = 'tersimpan';

    public const DIBATALKAN = 'dibatalkan';

    public const TUNAI = 'tunai';

    /** Metode bayar (tahap 6, jual.md). Null di database = penjualan lama, "Belum tercatat". */
    public const METODE = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'];

    protected $table = 'penjualan';

    protected $fillable = ['toko_id', 'dicatat_oleh', 'waktu', 'total', 'metode_bayar', 'uang_diterima', 'status', 'dibatalkan_pada', 'dibatalkan_oleh'];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'dibatalkan_pada' => 'datetime',
            'total' => 'integer',
            'uang_diterima' => 'integer',
        ];
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemPenjualan::class, 'penjualan_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicatat_oleh');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibatalkan_oleh');
    }

    public function pesanan(): HasOne
    {
        return $this->hasOne(Pesanan::class, 'penjualan_id');
    }

    public function tersimpan(): bool
    {
        return $this->status === self::TERSIMPAN;
    }

    /** "Tunai", "QRIS", "Transfer", atau "–" untuk penjualan lama. */
    public function teksMetode(): string
    {
        return self::METODE[$this->metode_bayar] ?? '–';
    }

    /** Kembalian tunai (tidak disimpan): uang diterima − total. Null bila bukan tunai atau belum tercatat. */
    public function kembalian(): ?int
    {
        return $this->metode_bayar === self::TUNAI && $this->uang_diterima !== null
            ? max(0, $this->uang_diterima - $this->total)
            : null;
    }
}
