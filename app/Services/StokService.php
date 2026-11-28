<?php

namespace App\Services;

use App\Exceptions\AturanStokException;
use App\Exceptions\StokKurangException;
use App\Exceptions\UangKurangException;
use App\Models\Barang;
use App\Models\ItemNotaMasuk;
use App\Models\ItemPenjualan;
use App\Models\NotaMasuk;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Models\Penjualan;
use App\Models\Penyesuaian;
use App\Models\Pesanan;
use App\Models\RiwayatStok;
use App\Models\Scopes\TokoScope;
use App\Support\Jumlah;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya kelas yang mengubah barang.stok_jual (docs/desain/database.md, "Alur transaksi").
 *
 * Setiap alur berjalan dalam satu transaksi database. Baris barang dikunci (lockForUpdate, urut id
 * supaya tidak saling mengunci) sebelum stok diubah, dan setiap perubahan stok selalu menulis satu
 * baris riwayat_stok dalam transaksi yang sama. Akibatnya stok_jual selalu sama dengan sisa_setelah
 * pada riwayat terbaru barang itu.
 */
class StokService
{
    /**
     * Simpan penjualan (Catat jual).
     *
     * @param  array<int, array{barang_id:int, jumlah:string|int|float}>  $baris
     *
     * @throws StokKurangException bila stok kurang dan $tetapCatat false (Keputusan 3)
     */
    public function simpanPenjualan(Pengguna $oleh, array $baris, bool $tetapCatat = false, ?string $metode = null, ?int $uangDiterima = null): Penjualan
    {
        $baris = $this->gabungBaris($baris);

        return DB::transaction(function () use ($oleh, $baris, $tetapCatat, $metode, $uangDiterima) {
            $barang = $this->kunciBarang($oleh->toko_id, array_keys($baris));

            $denganHarga = [];
            foreach ($baris as $barangId => $jumlah) {
                $denganHarga[] = [
                    'barang_id' => $barangId,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $barang[$barangId]->harga_jual,
                ];
            }

            // Pembayaran diperiksa terhadap total dari harga database, sebelum stok disentuh.
            $bayar = $this->pembayaran($metode, $uangDiterima, $this->hitungTotal($denganHarga));

            if (! $tetapCatat) {
                $this->pastikanStokCukup($barang, $baris);
            }

            return $this->catatPenjualan($oleh, $barang, $denganHarga, null, $bayar);
        });
    }

    /**
     * Batalkan penjualan. Hanya sekali; stok setiap barang dikembalikan.
     * Hak membatalkan (Keputusan 5) diperiksa PenjualanPolicy sebelum metode ini dipanggil.
     */
    public function batalkanPenjualan(Penjualan $penjualan, Pengguna $oleh): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $oleh) {
            $terkunci = Penjualan::withoutGlobalScope(TokoScope::class)
                ->whereKey($penjualan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $terkunci->toko_id !== (int) $oleh->toko_id) {
                throw new AturanStokException('Penjualan tidak ditemukan.');
            }

            if (! $terkunci->tersimpan()) {
                throw new AturanStokException('Penjualan ini sudah dibatalkan.');
            }

            $item = $terkunci->item()->orderBy('id')->get();
            $barang = $this->kunciBarang($terkunci->toko_id, $item->pluck('barang_id')->unique()->all(), denganTerhapus: true);

            foreach ($item as $baris) {
                $this->ubahStok(
                    $barang[$baris->barang_id],
                    $oleh,
                    'batal_jual',
                    $baris->jumlah,
                    $baris,
                    'Penjualan dibatalkan',
                );
            }

            $terkunci->forceFill([
                'status' => Penjualan::DIBATALKAN,
                'dibatalkan_pada' => Carbon::now(),
                'dibatalkan_oleh' => $oleh->id,
            ])->save();

            return $terkunci;
        });
    }

    /**
     * Simpan barang masuk (nota pemasok). Jumlah dalam satuan beli dikali isi per satuan beli;
     * dalam satuan jual dipakai apa adanya; satuan lain ditolak.
     *
     * $pemasok berupa id pemasok toko ini, atau nama pemasok baru dari combobox. Nama baru dibuat
     * di toko ini dalam transaksi yang sama (nama yang sudah ada, beda huruf besar-kecil saja, dipakai ulang).
     *
     * @param  array<int, array{barang_id:int, satuan_id:int, jumlah:string|int|float, harga_satuan:int}>  $baris
     */
    public function simpanBarangMasuk(
        Pengguna $oleh,
        int|string $pemasok,
        Carbon|string $tanggal,
        ?string $nomorNota,
        array $baris,
    ): NotaMasuk {
        if ($baris === []) {
            throw new AturanStokException('Isi paling sedikit satu barang.');
        }

        foreach ($baris as $b) {
            $this->pastikanJumlahSah($b['jumlah']);
        }

        return DB::transaction(function () use ($oleh, $pemasok, $tanggal, $nomorNota, $baris) {
            $pemasok = is_int($pemasok)
                ? Pemasok::withoutGlobalScope(TokoScope::class)->where('toko_id', $oleh->toko_id)->find($pemasok)
                : $this->pemasokBaru($oleh, $pemasok);

            if (! $pemasok) {
                throw new AturanStokException('Pemasok tidak ditemukan di toko ini.');
            }

            $barang = $this->kunciBarang($oleh->toko_id, array_unique(array_column($baris, 'barang_id')));

            $nota = NotaMasuk::create([
                'toko_id' => $oleh->toko_id,
                'pemasok_id' => $pemasok->id,
                'dicatat_oleh' => $oleh->id,
                'nomor_nota' => $nomorNota,
                'tanggal' => $tanggal,
                'total' => 0,
            ]);

            $total = 0;
            foreach ($baris as $b) {
                $brg = $barang[$b['barang_id']];
                $jumlah = Jumlah::normal($b['jumlah']);

                $jumlahJual = match ((int) $b['satuan_id']) {
                    (int) $brg->satuan_beli_id => Jumlah::kali($jumlah, $brg->isi_per_satuan_beli),
                    (int) $brg->satuan_jual_id => $jumlah,
                    default => throw new AturanStokException(
                        "Satuan untuk {$brg->nama} harus satuan beli atau satuan jual barang itu."
                    ),
                };

                $harga = (int) $b['harga_satuan'];
                $subtotal = Jumlah::rupiah($jumlah, $harga);
                $total += $subtotal;

                $item = ItemNotaMasuk::create([
                    'nota_masuk_id' => $nota->id,
                    'barang_id' => $brg->id,
                    'satuan_id' => (int) $b['satuan_id'],
                    'jumlah' => $jumlah,
                    'harga_satuan' => $harga,
                    'jumlah_jual' => $jumlahJual,
                    'subtotal' => $subtotal,
                ]);

                $this->ubahStok($brg, $oleh, 'masuk', $jumlahJual, $item, "Masuk dari {$pemasok->nama}");
            }

            $nota->forceFill(['total' => $total])->save();

            return $nota;
        });
    }

    /**
     * Simpan penyesuaian. retur dan rusak mengurangi stok dan ditolak bila melebihi stok;
     * hitung_ulang mengganti stok dengan hasil hitung (perubahan = hasil hitung - stok saat ini).
     */
    public function simpanPenyesuaian(
        Pengguna $oleh,
        int $barangId,
        string $jenis,
        string|int|float $jumlah,
        ?string $keterangan = null,
    ): Penyesuaian {
        if (! in_array($jenis, [Penyesuaian::RETUR, Penyesuaian::RUSAK, Penyesuaian::HITUNG_ULANG], true)) {
            throw new AturanStokException('Jenis penyesuaian tidak dikenal.');
        }

        if ($jenis === Penyesuaian::HITUNG_ULANG) {
            if (! preg_match('/^\d+(\.\d{1,3})?$/', trim((string) $jumlah))) {
                throw new AturanStokException('Hasil hitung harus 0 atau lebih, paling banyak 3 angka desimal.');
            }
        } else {
            $this->pastikanJumlahSah($jumlah);
        }

        return DB::transaction(function () use ($oleh, $barangId, $jenis, $jumlah, $keterangan) {
            $barang = $this->kunciBarang($oleh->toko_id, [$barangId])[$barangId];
            $jumlah = Jumlah::normal($jumlah);
            $stok = $barang->stok_jual;

            if ($jenis === Penyesuaian::HITUNG_ULANG) {
                $perubahan = Jumlah::kurang($jumlah, $stok);
            } else {
                if (Jumlah::banding($jumlah, $stok) > 0) {
                    $tersedia = Jumlah::tampil($stok).' '.$barang->satuanJual->nama;
                    throw new AturanStokException("Jumlah melebihi stok tercatat ({$tersedia}).");
                }
                $perubahan = Jumlah::negatif($jumlah);
            }

            $penyesuaian = Penyesuaian::create([
                'toko_id' => $barang->toko_id,
                'barang_id' => $barang->id,
                'dicatat_oleh' => $oleh->id,
                'jenis' => $jenis,
                'jumlah' => $jumlah,
                'perubahan' => $perubahan,
                'keterangan' => $keterangan,
                'waktu' => Carbon::now(),
            ]);

            $this->ubahStok($barang, $oleh, $jenis, $perubahan, $penyesuaian, $keterangan);

            return $penyesuaian;
        });
    }

    /**
     * Pesanan online ditandai Selesai: dicatat sebagai penjualan dengan harga snapshot pesanan,
     * stok berkurang. Hanya dari status siap.
     *
     * @throws StokKurangException bila stok kurang dan $tetapCatat false (Keputusan 3 dan 12)
     */
    public function selesaikanPesanan(Pesanan $pesanan, Pengguna $oleh, bool $tetapCatat = false, ?string $metode = null, ?int $uangDiterima = null): Penjualan
    {
        return DB::transaction(function () use ($pesanan, $oleh, $tetapCatat, $metode, $uangDiterima) {
            $terkunci = Pesanan::withoutGlobalScope(TokoScope::class)
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $terkunci->toko_id !== (int) $oleh->toko_id) {
                throw new AturanStokException('Pesanan tidak ditemukan.');
            }

            if ($terkunci->status !== Pesanan::SIAP) {
                throw new AturanStokException('Hanya pesanan berstatus Siap yang bisa ditandai selesai.');
            }

            $item = $terkunci->item()->orderBy('id')->get();
            if ($item->isEmpty()) {
                throw new AturanStokException('Pesanan ini tidak berisi barang.');
            }

            $barang = $this->kunciBarang($terkunci->toko_id, $item->pluck('barang_id')->unique()->all());

            $kebutuhan = [];
            foreach ($item as $baris) {
                $kebutuhan[$baris->barang_id] = Jumlah::tambah($kebutuhan[$baris->barang_id] ?? '0', $baris->jumlah);
            }

            $denganHarga = $item->map(fn ($baris) => [
                'barang_id' => $baris->barang_id,
                'jumlah' => $baris->jumlah,
                'harga_satuan' => $baris->harga_satuan,
            ])->all();

            // Dibayar saat diterima: metode ditanyakan di Tandai selesai (tahap 6).
            $bayar = $this->pembayaran($metode, $uangDiterima, $this->hitungTotal($denganHarga));

            if (! $tetapCatat) {
                $this->pastikanStokCukup($barang, $kebutuhan);
            }

            $penjualan = $this->catatPenjualan($oleh, $barang, $denganHarga, "Pesanan online {$terkunci->kode}", $bayar);

            $terkunci->forceFill([
                'status' => Pesanan::SELESAI,
                'penjualan_id' => $penjualan->id,
                'ditangani_oleh' => $oleh->id,
            ])->save();

            return $penjualan;
        });
    }

    /**
     * @param  array<int, array{barang_id:int, jumlah:string, harga_satuan:int}>  $baris
     */
    /**
     * Metode bayar dan uang diterima yang disimpan (tahap 6). Tunai: uang diterima wajib dan tidak boleh kurang dari
     * total; QRIS dan transfer: uang diterima = total. Tanpa metode (pemanggil lama, mis. seeder): keduanya null.
     *
     * @return array{metode_bayar: ?string, uang_diterima: ?int}
     *
     * @throws UangKurangException
     */
    private function pembayaran(?string $metode, ?int $uangDiterima, int $total): array
    {
        if ($metode === null) {
            return ['metode_bayar' => null, 'uang_diterima' => null];
        }

        if (! array_key_exists($metode, Penjualan::METODE)) {
            throw new AturanStokException('Pilih metode bayar: Tunai, QRIS, atau Transfer.');
        }

        if ($metode !== Penjualan::TUNAI) {
            return ['metode_bayar' => $metode, 'uang_diterima' => $total];
        }

        if ($uangDiterima === null || $uangDiterima < $total) {
            throw new UangKurangException($total, (int) $uangDiterima);
        }

        return ['metode_bayar' => $metode, 'uang_diterima' => $uangDiterima];
    }

    /** @param  array<int, array{jumlah: string|int, harga_satuan: int}>  $baris */
    private function hitungTotal(array $baris): int
    {
        return array_sum(array_map(fn ($b) => Jumlah::rupiah(Jumlah::normal($b['jumlah']), (int) $b['harga_satuan']), $baris));
    }

    /** @param  array{metode_bayar: ?string, uang_diterima: ?int}  $bayar */
    private function catatPenjualan(Pengguna $oleh, Collection $barang, array $baris, ?string $keterangan = null, array $bayar = ['metode_bayar' => null, 'uang_diterima' => null]): Penjualan
    {
        $penjualan = Penjualan::create([
            'toko_id' => $oleh->toko_id,
            'dicatat_oleh' => $oleh->id,
            'waktu' => Carbon::now(),
            'total' => 0,
            'status' => Penjualan::TERSIMPAN,
        ] + $bayar);

        $total = 0;
        foreach ($baris as $b) {
            $jumlah = Jumlah::normal($b['jumlah']);
            $subtotal = Jumlah::rupiah($jumlah, (int) $b['harga_satuan']);
            $total += $subtotal;

            $item = ItemPenjualan::create([
                'penjualan_id' => $penjualan->id,
                'barang_id' => $b['barang_id'],
                'jumlah' => $jumlah,
                'harga_satuan' => (int) $b['harga_satuan'],
                'subtotal' => $subtotal,
            ]);

            $this->ubahStok($barang[$b['barang_id']], $oleh, 'terjual', Jumlah::negatif($jumlah), $item, $keterangan);
        }

        $penjualan->forceFill(['total' => $total])->save();

        return $penjualan;
    }

    /** Pemasok dari combobox "Tambah pemasok": dipakai ulang bila namanya sudah ada di toko ini. */
    private function pemasokBaru(Pengguna $oleh, string $nama): Pemasok
    {
        $nama = trim(preg_replace('/\s+/u', ' ', $nama));
        if ($nama === '' || mb_strlen($nama) > 120) {
            throw new AturanStokException('Nama pemasok harus diisi, paling banyak 120 huruf.');
        }

        $ada = Pemasok::withoutGlobalScope(TokoScope::class)
            ->where('toko_id', $oleh->toko_id)
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->orderBy('id')
            ->first();

        return $ada ?? Pemasok::create(['toko_id' => $oleh->toko_id, 'nama' => $nama]);
    }

    /**
     * Mengubah stok_jual dan menulis riwayat_stok. Barang harus sudah dikunci dalam transaksi ini.
     */
    private function ubahStok(
        Barang $barang,
        Pengguna $oleh,
        string $jenis,
        string $perubahan,
        ?Model $sumber,
        ?string $keterangan,
    ): void {
        $sisa = Jumlah::tambah($barang->stok_jual, $perubahan);

        $barang->forceFill(['stok_jual' => $sisa])->save();

        RiwayatStok::create([
            'toko_id' => $barang->toko_id,
            'barang_id' => $barang->id,
            'pengguna_id' => $oleh->id,
            'waktu' => Carbon::now(),
            'jenis' => $jenis,
            'perubahan' => $perubahan,
            'sisa_setelah' => $sisa,
            'sumber_tipe' => $sumber?->getMorphClass(),
            'sumber_id' => $sumber?->getKey(),
            'keterangan' => $keterangan,
        ]);
    }

    /**
     * Kunci baris barang milik toko itu, urut id. Barang dari toko lain dianggap tidak ada.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, Barang> diindeks dengan id barang
     */
    private function kunciBarang(int $tokoId, array $ids, bool $denganTerhapus = false): Collection
    {
        $query = Barang::withoutGlobalScope(TokoScope::class)
            ->with('satuanJual')
            ->where('toko_id', $tokoId)
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate();

        if ($denganTerhapus) {
            $query->withTrashed();
        }

        $barang = $query->get()->keyBy('id');

        if ($barang->count() !== count(array_unique($ids))) {
            throw new AturanStokException('Ada barang yang tidak ditemukan di toko ini.');
        }

        return $barang;
    }

    /**
     * @param  array<int, string>  $kebutuhan  barang_id => jumlah dalam satuan jual
     */
    private function pastikanStokCukup(Collection $barang, array $kebutuhan): void
    {
        $kurang = [];

        foreach ($kebutuhan as $barangId => $jumlah) {
            $brg = $barang[$barangId];
            if (Jumlah::banding($brg->stok_jual, $jumlah) < 0) {
                $kurang[] = [
                    'barang_id' => $brg->id,
                    'nama' => $brg->nama,
                    'stok' => $brg->stok_jual,
                    'diminta' => Jumlah::normal($jumlah),
                    'teks' => Jumlah::tampil($brg->stok_jual).' '.$brg->satuanJual->nama,
                ];
            }
        }

        if ($kurang !== []) {
            throw new StokKurangException($kurang);
        }
    }

    /**
     * Gabungkan baris dengan barang yang sama dan periksa jumlahnya.
     *
     * @param  array<int, array{barang_id:int, jumlah:string|int|float}>  $baris
     * @return array<int, string> barang_id => jumlah
     */
    private function gabungBaris(array $baris): array
    {
        if ($baris === []) {
            throw new AturanStokException('Pilih paling sedikit satu barang.');
        }

        $hasil = [];
        foreach ($baris as $b) {
            $this->pastikanJumlahSah($b['jumlah']);
            $id = (int) $b['barang_id'];
            $hasil[$id] = Jumlah::tambah($hasil[$id] ?? '0', $b['jumlah']);
        }

        ksort($hasil);

        return $hasil;
    }

    private function pastikanJumlahSah(string|int|float $jumlah): void
    {
        if (! Jumlah::positifSah($jumlah)) {
            throw new AturanStokException('Jumlah harus lebih dari 0, paling banyak 3 angka desimal.');
        }
    }
}
