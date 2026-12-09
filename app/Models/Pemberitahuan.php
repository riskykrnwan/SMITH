<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pemberitahuan tersimpan untuk satu penerima (database.md "pemberitahuan", layar/pemberitahuan.md).
 * Ikut TokoScope (MilikToko) dan selalu dibaca lewat scope untuk() supaya hanya milik penerimanya.
 * Bukan notifikasi bawaan Laravel.
 */
class Pemberitahuan extends Model
{
    use MilikToko;

    public const STOK_MENIPIS = 'stok_menipis';

    public const STOK_HABIS = 'stok_habis';

    public const KIRIMAN_BARU = 'kiriman_baru';

    public const KIRIMAN_DITERIMA = 'kiriman_diterima';

    public const KIRIMAN_SEBAGIAN = 'kiriman_sebagian';

    public const KIRIMAN_DITOLAK = 'kiriman_ditolak';

    /** jenis => ikon Phosphor duotone */
    public const IKON = [
        self::STOK_MENIPIS => 'package',
        self::STOK_HABIS => 'warning-circle',
        self::KIRIMAN_BARU => 'truck-trailer',
        self::KIRIMAN_DITERIMA => 'check-circle',
        self::KIRIMAN_SEBAGIAN => 'check-circle',
        self::KIRIMAN_DITOLAK => 'x-circle',
    ];

    protected $table = 'pemberitahuan';

    protected $fillable = ['toko_id', 'pengguna_id', 'jenis', 'judul', 'isi', 'barang_id', 'kiriman_id'];

    protected function casts(): array
    {
        return ['dibaca_pada' => 'datetime'];
    }

    /** Hanya milik pengguna ini, di tokonya. */
    public function scopeUntuk(Builder $query, Pengguna $pengguna): Builder
    {
        return $query->where('pemberitahuan.toko_id', $pengguna->toko_id)->where('pengguna_id', $pengguna->id);
    }

    public function scopeBelumDibaca(Builder $query): Builder
    {
        return $query->whereNull('dibaca_pada');
    }

    public function sudahDibaca(): bool
    {
        return $this->dibaca_pada !== null;
    }

    public function ikon(): string
    {
        return self::IKON[$this->jenis] ?? 'bell';
    }

    /** "10.42" hari ini, selain itu "7 Des, 10.42". */
    public function teksWaktu(): string
    {
        $w = $this->created_at->copy()->locale('id');

        return $w->isToday() ? $w->format('H.i') : $w->translatedFormat('j M').', '.$w->format('H.i');
    }

    /**
     * Tujuan saat dibuka, menurut jenis dan peran penerima. Null bila tujuannya tidak ada lagi (mis. barang dihapus).
     */
    public function tujuan(Pengguna $pengguna): ?string
    {
        return match ($this->jenis) {
            self::STOK_MENIPIS, self::STOK_HABIS => match (true) {
                $this->barang_id === null => null,
                $pengguna->adalahPemasok() => route('pemasok-saya.kirim', ['barang' => $this->barang_id]),
                $pengguna->adalahPemilik() => route('pesan-pemasok'),
                default => route('stok.index'),
            },
            self::KIRIMAN_BARU => $this->kiriman_id ? route('kiriman-masuk.show', $this->kiriman_id) : null,
            self::KIRIMAN_DITERIMA, self::KIRIMAN_SEBAGIAN, self::KIRIMAN_DITOLAK => $this->kiriman_id
                ? route('pemasok-saya.kirim.show', $this->kiriman_id) : null,
            default => null,
        };
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function kiriman(): BelongsTo
    {
        return $this->belongsTo(Kiriman::class, 'kiriman_id');
    }
}
