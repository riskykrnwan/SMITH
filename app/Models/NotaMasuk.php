<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use App\Support\Jumlah;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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

    /** "Nota A-102", atau "Nota tanpa nomor" (nomor nota boleh kosong). */
    public function judul(): string
    {
        return $this->nomor_nota ? "Nota {$this->nomor_nota}" : 'Nota tanpa nomor';
    }

    /** "7 Des 2026". */
    public function teksTanggal(): string
    {
        return $this->tanggal->copy()->locale('id')->translatedFormat('j M Y');
    }

    /**
     * Baris tabel isi nota (halaman nota pemilik dan Riwayat kiriman pemasok). Muat relasi item.barang dan
     * item.satuan lebih dulu.
     *
     * @return Collection<int, array{nama: string, jumlah: string, harga: string, subtotal: string}>
     */
    public function barisTampilan(): Collection
    {
        return $this->item->map(fn (ItemNotaMasuk $i) => [
            'nama' => $i->barang->nama,
            'jumlah' => Jumlah::tampil($i->jumlah).' '.$i->satuan->nama,
            'harga' => Rupiah::tampil($i->harga_satuan).' per '.$i->satuan->nama,
            'subtotal' => Rupiah::tampil($i->subtotal),
        ]);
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
