<?php

namespace App\Models;

use App\Enums\StatusStok;
use App\Models\Concerns\MilikToko;
use App\Support\GambarBarang;
use App\Support\Jumlah;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Barang. Stok disimpan dalam satuan jual di stok_jual (cache).
 * stok_jual sengaja tidak ada di $fillable: hanya App\Services\StokService yang mengubahnya.
 */
class Barang extends Model
{
    use MilikToko, SoftDeletes;

    protected $table = 'barang';

    protected $fillable = [
        'toko_id', 'kategori_id', 'pemasok_id', 'satuan_beli_id', 'satuan_jual_id', 'nama',
        'kode_barcode', 'isi_per_satuan_beli', 'harga_jual', 'batas_pesan', 'tampil_di_kasir',
        'tampil_online', 'foto_path',
    ];

    protected function casts(): array
    {
        return [
            'isi_per_satuan_beli' => 'decimal:3',
            'batas_pesan' => 'decimal:3',
            'stok_jual' => 'decimal:3',
            'harga_jual' => 'integer',
            'tampil_di_kasir' => 'boolean',
            'tampil_online' => 'boolean',
        ];
    }

    /**
     * URL gambar barang untuk semua tampilan: foto unggahan bila ada, kalau tidak ikon kategori
     * (GambarBarang), atau null = ikon paket Phosphor. Muat relasi kategori lebih dulu di daftar.
     */
    protected function gambarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => GambarBarang::url($this));
    }

    /**
     * True bila gambar_url berasal dari foto unggahan, bukan ikon kategori (tahap 10b). Katalog pelanggan dan
     * Catat jual menampilkan foto lebih besar (dipotong memenuhi area), ikon tetap di tengah area yang sama.
     */
    protected function adaFoto(): Attribute
    {
        return Attribute::get(fn (): bool => (bool) $this->foto_path);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id')->withTrashed();
    }

    public function satuanBeli(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_beli_id');
    }

    public function satuanJual(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_jual_id');
    }

    public function riwayatStok(): HasMany
    {
        return $this->hasMany(RiwayatStok::class, 'barang_id');
    }

    /** Sisa dalam satuan beli (desimal), mis. 36 botol / 12 = "3.000". */
    public function sisaSatuanBeli(): string
    {
        return Jumlah::bagi($this->stok_jual ?? '0', $this->isi_per_satuan_beli);
    }

    /** Batas pesan dalam satuan jual: batas_pesan x isi_per_satuan_beli (Keputusan 2). */
    public function batasPesanJual(): string
    {
        return Jumlah::kali($this->batas_pesan, $this->isi_per_satuan_beli);
    }

    /**
     * Habis bila stok 0 atau kurang (stok negatif dari Keputusan 3 juga Habis),
     * Menipis bila kurang dari batas pesan, selain itu Aman.
     */
    public function statusStok(): StatusStok
    {
        $stok = $this->stok_jual ?? '0';

        if (Jumlah::banding($stok, '0') <= 0) {
            return StatusStok::Habis;
        }

        if (Jumlah::banding($stok, $this->batasPesanJual()) < 0) {
            return StatusStok::Menipis;
        }

        return StatusStok::Aman;
    }

    /** Perlu dipesan = Menipis atau Habis. */
    public function perluDipesan(): bool
    {
        return $this->statusStok() !== StatusStok::Aman;
    }

    /** Stok tercatat negatif (Keputusan 3): tampil Habis dengan tanda "perlu dicek". */
    public function perluDicek(): bool
    {
        return Jumlah::banding($this->stok_jual ?? '0', '0') < 0;
    }

    /**
     * Kolom Sisa (Keputusan 2): bilangan bulat satuan beli plus sisa satuan jual,
     * mis. "3 karton 4 botol". Stok 0 atau negatif tampil "0 <satuan beli>".
     */
    public function teksSisa(): string
    {
        $stok = $this->stok_jual ?? '0';
        $beli = $this->satuanBeli->nama;

        if (Jumlah::banding($stok, '0') <= 0) {
            return "0 {$beli}";
        }

        $utuh = Jumlah::bulatBawah($this->sisaSatuanBeli());
        $lebih = Jumlah::kurang($stok, Jumlah::kali($utuh, $this->isi_per_satuan_beli));

        $teks = Jumlah::tampil($utuh).' '.$beli;
        if (Jumlah::banding($lebih, '0') > 0) {
            $teks .= ' '.Jumlah::tampil($lebih).' '.$this->satuanJual->nama;
        }

        return $teks;
    }

    /** Kolom Setara: stok dalam satuan jual, mis. "36 botol". */
    public function teksSetara(): string
    {
        return Jumlah::tampil($this->stok_jual ?? '0').' '.$this->satuanJual->nama;
    }
}
