<?php

namespace App\Services;

use App\Exceptions\AturanStokException;
use App\Models\Barang;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Satuan;
use App\Models\Scopes\TokoScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Throwable;

/**
 * Tambah, ubah, dan hapus barang (layar/data-barang.md). Tidak pernah mengubah stok: stok_jual hanya diubah
 * StokService. Barang baru mulai dengan stok 0 tanpa riwayat; stoknya diisi lewat Barang masuk atau
 * Retur dan penyesuaian (hitung ulang).
 *
 * Foto barang (tahap 10): berkas baru disimpan lebih dulu, lalu foto_path diubah dalam transaksi. Bila transaksi
 * gagal, berkas baru dihapus lagi. Foto lama dihapus dari disk hanya setelah perubahan tersimpan (diganti atau
 * "Hapus foto"). Hapus barang adalah soft delete, jadi fotonya tetap disimpan.
 */
class BarangService
{
    public function __construct(private readonly FotoBarangService $foto) {}

    /**
     * Simpan barang baru ($barang null) atau perubahan. Kategori, pemasok, dan satuan berupa id milik toko
     * ini atau nama baru; nama baru dibuat di toko ini dalam transaksi yang sama (nama yang sudah ada, beda
     * huruf besar-kecil saja, dipakai ulang).
     *
     * @param  array{nama: string, kategori: int|string, pemasok: int|string|null, kode_barcode: string|null,
     *     satuan_beli: int|string, satuan_jual: int|string, isi_per_satuan_beli: string, harga_jual: int,
     *     batas_pesan: string, tampil_di_kasir: bool, tampil_online?: bool, foto?: UploadedFile|null,
     *     hapus_foto?: bool}  $data
     */
    public function simpan(Pengguna $oleh, ?Barang $barang, array $data): Barang
    {
        if ($barang !== null && (int) $barang->toko_id !== (int) $oleh->toko_id) {
            throw new AturanStokException('Barang tidak ditemukan di toko ini.');
        }

        $fotoLama = $barang?->foto_path;
        $fotoBaru = ($data['foto'] ?? null) instanceof UploadedFile
            ? $this->foto->simpan($data['foto'], (int) $oleh->toko_id)
            : null;

        try {
            $hasil = $this->simpanData($oleh, $barang, $data, $fotoBaru);
        } catch (Throwable $e) {
            $this->foto->hapus($fotoBaru);

            throw $e;
        }

        if ($fotoLama !== null && $fotoLama !== $hasil->foto_path) {
            $this->foto->hapus($fotoLama);
        }

        return $hasil;
    }

    private function simpanData(Pengguna $oleh, ?Barang $barang, array $data, ?string $fotoBaru): Barang
    {
        return DB::transaction(function () use ($oleh, $barang, $data, $fotoBaru) {
            $tokoId = (int) $oleh->toko_id;

            $atribut = [
                'nama' => $data['nama'],
                'kategori_id' => $this->kategori($tokoId, $data['kategori'])->id,
                'pemasok_id' => $data['pemasok'] === null ? null : $this->pemasok($tokoId, $data['pemasok'])->id,
                'kode_barcode' => $data['kode_barcode'],
                'satuan_beli_id' => $this->satuan($tokoId, $data['satuan_beli'], 'beli')->id,
                'satuan_jual_id' => $this->satuan($tokoId, $data['satuan_jual'], 'jual')->id,
                'isi_per_satuan_beli' => $data['isi_per_satuan_beli'],
                'harga_jual' => $data['harga_jual'],
                'batas_pesan' => $data['batas_pesan'],
                'tampil_di_kasir' => $data['tampil_di_kasir'],
                // Halaman toko publik (toko-online.md): bawaan tidak tampil.
                'tampil_online' => (bool) ($data['tampil_online'] ?? false),
            ];

            // Foto baru menggantikan yang lama; "Hapus foto" kembali ke ikon kategori; selain itu foto tidak berubah.
            if ($fotoBaru !== null) {
                $atribut['foto_path'] = $fotoBaru;
            } elseif ($data['hapus_foto'] ?? false) {
                $atribut['foto_path'] = null;
            }

            if ($barang === null) {
                return Barang::create($atribut + ['toko_id' => $tokoId]);
            }

            $barang->update($atribut);

            return $barang;
        });
    }

    /**
     * Hapus barang (soft delete). Riwayat stok, penjualan, dan nota lama tetap utuh.
     * Ditolak bila barang masih ada di pesanan online yang belum selesai, karena pesanan itu tidak bisa
     * ditandai selesai tanpa barangnya.
     */
    public function hapus(Pengguna $oleh, Barang $barang): void
    {
        if ((int) $barang->toko_id !== (int) $oleh->toko_id) {
            throw new AturanStokException('Barang tidak ditemukan di toko ini.');
        }

        if (self::kodePesananAktif($barang) !== []) {
            throw new AturanStokException('Barang ini masih ada di pesanan online yang belum selesai.');
        }

        $barang->delete();
    }

    /**
     * Kode pesanan online Baru, Diproses, atau Siap yang memuat barang ini.
     *
     * @return array<int, string>
     */
    public static function kodePesananAktif(Barang $barang): array
    {
        return Pesanan::withoutGlobalScope(TokoScope::class)
            ->where('toko_id', $barang->toko_id)
            ->whereIn('status', [Pesanan::BARU, Pesanan::DIPROSES, Pesanan::SIAP])
            ->whereIn('id', ItemPesanan::where('barang_id', $barang->id)->select('pesanan_id'))
            ->orderBy('id')
            ->pluck('kode')
            ->all();
    }

    private function kategori(int $tokoId, int|string $nilai): Kategori
    {
        if (is_int($nilai)) {
            return Kategori::withoutGlobalScope(TokoScope::class)->where('toko_id', $tokoId)->findOrFail($nilai);
        }

        return Kategori::withoutGlobalScope(TokoScope::class)->where('toko_id', $tokoId)
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nilai)])->first()
            ?? Kategori::create(['toko_id' => $tokoId, 'nama' => $nilai]);
    }

    private function pemasok(int $tokoId, int|string $nilai): Pemasok
    {
        if (is_int($nilai)) {
            return Pemasok::withoutGlobalScope(TokoScope::class)->where('toko_id', $tokoId)->findOrFail($nilai);
        }

        return Pemasok::withoutGlobalScope(TokoScope::class)->where('toko_id', $tokoId)
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nilai)])->orderBy('id')->first()
            ?? Pemasok::create(['toko_id' => $tokoId, 'nama' => $nilai]);
    }

    /**
     * Satuan dari id atau nama (huruf kecil). Satuan yang dipakai di peran lain menjadi "keduanya",
     * supaya muncul di daftar "sering dipakai" untuk kedua kolom.
     */
    private function satuan(int $tokoId, int|string $nilai, string $peran): Satuan
    {
        $query = Satuan::withoutGlobalScope(TokoScope::class)->where('toko_id', $tokoId);
        $satuan = is_int($nilai)
            ? $query->findOrFail($nilai)
            : ($query->whereRaw('LOWER(nama) = ?', [Str::lower($nilai)])->first()
                ?? Satuan::create(['toko_id' => $tokoId, 'nama' => Str::lower($nilai), 'jenis' => $peran]));

        if ($satuan->jenis !== $peran && $satuan->jenis !== 'keduanya') {
            $satuan->update(['jenis' => 'keduanya']);
        }

        return $satuan;
    }
}
