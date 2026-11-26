<?php

namespace Tests\Feature;

use App\Models\Penyesuaian;
use App\Models\Pesanan;
use App\Models\RiwayatStok;
use App\Services\PesananService;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * database.md: stok_jual selalu sama dengan sisa_setelah riwayat terbaru, dan setiap perubahan stok
 * tercatat di riwayat_stok dalam transaksi yang sama.
 */
class KonsistensiStokTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    public function test_stok_jual_sama_dengan_riwayat_setelah_semua_jenis_kejadian(): void
    {
        $toko = $this->buatToko();
        $stok = app(StokService::class);
        $pesananService = app(PesananService::class);

        $minyak = $this->buatBarang($toko, stokAwal: 0);
        $beras = $this->buatBarang($toko, [
            'nama' => 'Beras uji', 'satuan_beli_id' => $toko['satuan']['karung']->id,
            'satuan_jual_id' => $toko['satuan']['kg']->id, 'isi_per_satuan_beli' => 25, 'harga_jual' => 14_000, 'batas_pesan' => 2,
        ], 10);

        // masuk, terjual, batal_jual, retur, rusak, hitung_ulang, pesanan selesai, stok negatif
        $stok->simpanBarangMasuk($toko['pemilik'], $toko['pemasok']->id, now(), null, [
            ['barang_id' => $minyak->id, 'satuan_id' => $toko['satuan']['karton']->id, 'jumlah' => 5, 'harga_satuan' => 195_000],
            ['barang_id' => $beras->id, 'satuan_id' => $toko['satuan']['karung']->id, 'jumlah' => 1, 'harga_satuan' => 300_000],
        ]);
        $jual = $stok->simpanPenjualan($toko['pekerja'], [
            ['barang_id' => $beras->id, 'jumlah' => '2.5'],
            ['barang_id' => $minyak->id, 'jumlah' => 1],
        ]);
        $stok->simpanPenjualan($toko['pemilik'], [['barang_id' => $minyak->id, 'jumlah' => 20]]);
        $stok->batalkanPenjualan($jual, $toko['pekerja']);
        $stok->simpanPenyesuaian($toko['pemilik'], $minyak->id, Penyesuaian::RETUR, 1, 'Botol bocor');
        $stok->simpanPenyesuaian($toko['pemilik'], $minyak->id, Penyesuaian::RUSAK, 2);
        $stok->simpanPenyesuaian($toko['pemilik'], $beras->id, Penyesuaian::HITUNG_ULANG, '33.250');

        $pesanan = $this->buatPesanan($toko, [[$minyak, 3], [$beras, 5]], Pesanan::SIAP);
        $pesananService->selesaikan($pesanan, $toko['pekerja']);

        $stok->simpanPenjualan($toko['pekerja'], [['barang_id' => $minyak->id, 'jumlah' => 40]], tetapCatat: true);

        $this->assertSame('-6.000', $minyak->fresh()->stok_jual); // 60 - 1 - 20 + 1 - 1 - 2 - 3 - 40
        $this->assertSame('28.250', $beras->fresh()->stok_jual); // hitung ulang 33,25 - 5
        $this->assertStokKonsisten($toko['toko']->id);

        $jenis = RiwayatStok::where('toko_id', $toko['toko']->id)->distinct()->pluck('jenis')->sort()->values()->all();
        $this->assertSame(['batal_jual', 'hitung_ulang', 'masuk', 'retur', 'rusak', 'terjual'], $jenis);
    }

    public function test_alur_yang_gagal_tidak_meninggalkan_jejak(): void
    {
        $toko = $this->buatToko();
        $stok = app(StokService::class);
        $barang = $this->buatBarang($toko, stokAwal: 5);
        $jumlahRiwayat = RiwayatStok::count();

        // Baris kedua menunjuk barang yang tidak ada: seluruh penjualan dibatalkan (rollback).
        try {
            $stok->simpanPenjualan($toko['pekerja'], [
                ['barang_id' => $barang->id, 'jumlah' => 1],
                ['barang_id' => 999_999, 'jumlah' => 1],
            ]);
        } catch (\App\Exceptions\AturanStokException) {
        }

        $this->assertSame('5.000', $barang->fresh()->stok_jual);
        $this->assertSame($jumlahRiwayat, RiwayatStok::count());
        $this->assertStokKonsisten($toko['toko']->id);
    }

    public function test_sumber_riwayat_menunjuk_baris_transaksi(): void
    {
        $toko = $this->buatToko();
        $barang = $this->buatBarang($toko, stokAwal: 10);
        $penjualan = app(StokService::class)->simpanPenjualan($toko['pekerja'], [['barang_id' => $barang->id, 'jumlah' => 2]]);

        $riwayat = RiwayatStok::where('barang_id', $barang->id)->latest('id')->first();

        $this->assertSame('item_penjualan', $riwayat->sumber_tipe);
        $this->assertTrue($riwayat->sumber->is($penjualan->item()->first()));
        $this->assertSame($toko['pekerja']->id, $riwayat->pengguna_id);
    }
}
