<?php

namespace App\Services;

use App\Enums\StatusStok;
use App\Exceptions\AturanStokException;
use App\Exceptions\StokKurangException;
use App\Exceptions\UangKurangException;
use App\Models\Barang;
use App\Models\ItemKiriman;
use App\Models\ItemNotaMasuk;
use App\Models\Kiriman;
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
 *
 * Setiap perubahan stok juga memeriksa status stok barang (Aman, Menipis, Habis) terhadap status terakhir yang
 * sudah diberitahukan (barang.status_diberitahukan), selagi baris barang terkunci. Stok yang turun menjadi lebih
 * buruk dari status itu membuat pemberitahuan sekali (PemberitahuanService::stokTurun); stok yang naik menurunkan
 * status itu, jadi siklusnya mulai lagi (layar/pemberitahuan.md).
 */
class StokService
{
    /** Tingkat status untuk dibandingkan: aman (null) 0, menipis 1, habis 2. */
    private const TINGKAT = ['menipis' => 1, 'habis' => 2];

    public function __construct(private readonly PemberitahuanService $pemberitahuan = new PemberitahuanService) {}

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

            return $this->catatNota($oleh, $pemasok, $tanggal, $nomorNota, $barang, $baris, "Masuk dari {$pemasok->nama}");
        });
    }

    /**
     * Terima kiriman pemasok (layar/kiriman-masuk.md). Dalam satu transaksi: kunci baris kiriman dan pastikan masih
     * berstatus dikirim (kiriman hanya bisa diterima sekali, termasuk dua permintaan bersamaan), buat nota barang masuk
     * dari jumlah diterima dan harga akhir (nomor nota = nomor surat jalan, pemasok = pengirim, tanggal = hari
     * diterima), tambah stok (satuan beli x isi), catat penerimanya di riwayat, lalu kabari pemasok.
     * Semua jumlah diterima 0 sama dengan ditolak: stok tidak berubah dan tidak ada nota.
     *
     * @param  array<int, string|int|float>  $diterima  item_kiriman.id => jumlah diterima (satuan beli), 0 sampai jumlah
     *                                                  dikirim. Item yang tidak disebut dianggap diterima penuh.
     * @param  array<int, int>  $harga  item_kiriman.id => harga per satuan beli. Hanya pemilik; pekerja memakai harga
     *                                  dari pemasok dan ditolak bila mengirim harga.
     */
    public function terimaKiriman(Kiriman $kiriman, Pengguna $oleh, array $diterima, array $harga = []): Kiriman
    {
        if (! $oleh->adalahPemilik() && $harga !== []) {
            throw new AturanStokException('Hanya pemilik yang boleh mengoreksi harga.');
        }

        return DB::transaction(function () use ($kiriman, $oleh, $diterima, $harga) {
            $terkunci = $this->kunciKiriman($kiriman, $oleh);

            $baris = [];
            foreach ($terkunci->item()->get() as $i) {
                $jumlah = $diterima[$i->id] ?? $i->jumlah;
                if (! preg_match('/^\d+(\.\d{1,3})?$/', trim((string) $jumlah)) || Jumlah::banding($jumlah, $i->jumlah) > 0) {
                    throw new AturanStokException('Jumlah diterima harus 0 sampai jumlah yang dikirim, paling banyak 3 angka desimal.');
                }
                $hargaAkhir = array_key_exists($i->id, $harga) ? (int) $harga[$i->id] : (int) $i->harga_pemasok;
                if ($hargaAkhir < 0) {
                    throw new AturanStokException('Harga tidak boleh kurang dari 0.');
                }
                $i->forceFill(['jumlah_diterima' => Jumlah::normal($jumlah), 'harga_dipakai' => $hargaAkhir])->save();
                $baris[] = $i;
            }

            $ada = array_values(array_filter($baris, fn (ItemKiriman $i) => Jumlah::banding($i->jumlah_diterima, '0') > 0));

            if ($ada === []) {
                return $this->selesaikanKiriman($terkunci, $oleh, $baris, Kiriman::DITOLAK, alasan: 'Semua jumlah diterima 0.');
            }

            $pemasok = $terkunci->pemasok;
            $barang = $this->kunciBarang($oleh->toko_id, array_values(array_unique(array_map(fn (ItemKiriman $i) => (int) $i->barang_id, $ada))));

            $nota = $this->catatNota($oleh, $pemasok, Carbon::today(), $terkunci->nomor_surat_jalan, $barang,
                array_map(fn (ItemKiriman $i) => [
                    'barang_id' => (int) $i->barang_id,
                    'satuan_id' => (int) $barang[$i->barang_id]->satuan_beli_id,
                    'jumlah' => $i->jumlah_diterima,
                    'harga_satuan' => (int) $i->harga_dipakai,
                ], $ada),
                "Kiriman {$terkunci->nomor_surat_jalan} dari {$pemasok->nama}, diterima oleh {$oleh->namaPendek()}");

            $sebagian = collect($baris)->contains(fn (ItemKiriman $i) => $i->kurang());

            return $this->selesaikanKiriman($terkunci, $oleh, $baris, $sebagian ? Kiriman::SEBAGIAN : Kiriman::DITERIMA, nota: $nota);
        });
    }

    /**
     * Tolak kiriman (layar/kiriman-masuk.md): alasan wajib, stok tidak berubah. Ditaruh di sini supaya pemeriksaan
     * "hanya sekali" memakai kunci baris yang sama dengan Terima.
     */
    public function tolakKiriman(Kiriman $kiriman, Pengguna $oleh, string $alasan): Kiriman
    {
        $alasan = trim(preg_replace('/\s+/u', ' ', $alasan));
        if ($alasan === '' || mb_strlen($alasan) > 255) {
            throw new AturanStokException('Tulis alasan menolak, paling banyak 255 huruf.');
        }

        return DB::transaction(function () use ($kiriman, $oleh, $alasan) {
            $terkunci = $this->kunciKiriman($kiriman, $oleh);

            return $this->selesaikanKiriman($terkunci, $oleh, $terkunci->item()->get()->all(), Kiriman::DITOLAK, alasan: $alasan);
        });
    }

    /** Kunci baris kiriman milik toko pengguna dan pastikan masih berstatus dikirim. */
    private function kunciKiriman(Kiriman $kiriman, Pengguna $oleh): Kiriman
    {
        $terkunci = Kiriman::withoutGlobalScope(TokoScope::class)
            ->whereKey($kiriman->getKey())
            ->lockForUpdate()
            ->first();

        if (! $terkunci || (int) $terkunci->toko_id !== (int) $oleh->toko_id || $oleh->adalahPemasok()) {
            throw new AturanStokException('Kiriman tidak ditemukan.');
        }

        if (! $terkunci->terbuka()) {
            throw new AturanStokException('Kiriman ini sudah '.mb_strtolower($terkunci->label()).'. Tidak bisa diproses lagi.');
        }

        return $terkunci;
    }

    /** @param  array<int, ItemKiriman>  $item */
    private function selesaikanKiriman(Kiriman $kiriman, Pengguna $oleh, array $item, string $status, ?NotaMasuk $nota = null, ?string $alasan = null): Kiriman
    {
        $kiriman->forceFill([
            'status' => $status,
            'alasan_tolak' => $alasan,
            'nota_masuk_id' => $nota?->id,
            'diproses_oleh' => $oleh->id,
            'diproses_pada' => Carbon::now(),
        ])->save();

        $kiriman->setRelation('item', collect($item)->values());
        $this->pemberitahuan->kirimanDiproses($kiriman);

        return $kiriman;
    }

    /**
     * Buat nota_masuk dan item_nota_masuk, lalu tambah stok tiap baris. Barang harus sudah dikunci dalam transaksi ini.
     *
     * @param  array<int, array{barang_id:int, satuan_id:int, jumlah:string|int|float, harga_satuan:int}>  $baris
     */
    private function catatNota(Pengguna $oleh, Pemasok $pemasok, Carbon|string $tanggal, ?string $nomorNota, Collection $barang, array $baris, string $keterangan): NotaMasuk
    {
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

            $this->ubahStok($brg, $oleh, 'masuk', $jumlahJual, $item, $keterangan);
        }

        $nota->forceFill(['total' => $total])->save();

        return $nota;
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

        $barang->forceFill(['stok_jual' => $sisa]);

        // Pemberitahuan stok (layar/pemberitahuan.md). Barang sudah terkunci, jadi penjualan bersamaan diperiksa
        // berurutan dan status yang sama tidak diberitahukan dua kali. Hanya stok yang turun ke status yang lebih
        // buruk dari yang tercatat yang diberitahukan. Status tercatat selalu disamakan dengan status sekarang,
        // jadi stok yang naik (barang masuk, batal jual, stok awal) memulai siklus dari keadaan barunya.
        $status = $barang->statusStok();
        $nilai = $status === StatusStok::Aman ? null : $status->value;
        $tingkatKini = self::TINGKAT[$nilai] ?? 0;
        $tingkatTercatat = self::TINGKAT[$barang->status_diberitahukan] ?? 0;
        $beritahu = Jumlah::banding($perubahan, '0') < 0 && $tingkatKini > $tingkatTercatat;

        if ($tingkatKini !== $tingkatTercatat) {
            $barang->forceFill(['status_diberitahukan' => $nilai]);
        }

        $barang->save();

        if ($beritahu) {
            $this->pemberitahuan->stokTurun($barang, $status);
        }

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
            ->with(['satuanJual', 'satuanBeli'])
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
