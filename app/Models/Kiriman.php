<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use App\Support\Jumlah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kiriman dari pemasok (layar/kirim-barang.md, layar/kiriman-masuk.md, database.md "kiriman").
 * Selama berstatus dikirim, pemasok boleh mengubah atau membatalkannya. Diterima, diterima sebagian, ditolak, dan
 * dibatalkan sudah final (terkunci). Stok hanya bertambah lewat StokService::terimaKiriman.
 */
class Kiriman extends Model
{
    use MilikToko;

    public const DIKIRIM = 'dikirim';

    public const DITERIMA = 'diterima';

    public const SEBAGIAN = 'sebagian';

    public const DITOLAK = 'ditolak';

    public const DIBATALKAN = 'dibatalkan';

    /** status => [label, varian x-badge] */
    public const STATUS = [
        self::DIKIRIM => ['Dikirim', 'warn'],
        self::DITERIMA => ['Diterima', 'ok'],
        self::SEBAGIAN => ['Diterima sebagian', 'ok'],
        self::DITOLAK => ['Ditolak', 'bad'],
        self::DIBATALKAN => ['Dibatalkan', 'netral'],
    ];

    protected $table = 'kiriman';

    protected $fillable = ['toko_id', 'pemasok_id', 'dikirim_oleh', 'nomor_surat_jalan', 'tanggal_kirim', 'catatan'];

    protected function casts(): array
    {
        return [
            'tanggal_kirim' => 'date',
            'diproses_pada' => 'datetime',
        ];
    }

    /** Masih bisa diubah atau dibatalkan pemasok, dan diterima atau ditolak toko. */
    public function terbuka(): bool
    {
        return $this->status === self::DIKIRIM;
    }

    public function diterima(): bool
    {
        return in_array($this->status, [self::DITERIMA, self::SEBAGIAN], true);
    }

    public function label(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function varian(): string
    {
        return self::STATUS[$this->status][1] ?? 'netral';
    }

    /** "Surat jalan SJ-0412". */
    public function judul(): string
    {
        return "Surat jalan {$this->nomor_surat_jalan}";
    }

    /** "7 Des 2026". */
    public function teksTanggal(): string
    {
        return $this->tanggal_kirim->copy()->locale('id')->translatedFormat('j M Y');
    }

    /** Total menurut jumlah dan harga dari pemasok. Muat relasi item lebih dulu. */
    public function totalPemasok(): int
    {
        return $this->item->sum(fn (ItemKiriman $i) => Jumlah::rupiah($i->jumlah, $i->harga_pemasok));
    }

    /** Total yang dicatat toko (jumlah diterima x harga dipakai). Hanya bermakna setelah diterima. */
    public function totalDiterima(): int
    {
        return $this->item->sum(fn (ItemKiriman $i) => Jumlah::rupiah($i->jumlah_diterima ?? '0', (int) ($i->harga_dipakai ?? 0)));
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemKiriman::class, 'kiriman_id')->orderBy('id');
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id')->withTrashed();
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dikirim_oleh');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diproses_oleh');
    }

    public function nota(): BelongsTo
    {
        return $this->belongsTo(NotaMasuk::class, 'nota_masuk_id');
    }
}
