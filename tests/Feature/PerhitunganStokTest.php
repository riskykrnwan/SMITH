<?php

namespace Tests\Feature;

use App\Enums\StatusStok;
use App\Exceptions\AturanStokException;
use App\Exceptions\StokKurangException;
use App\Models\ItemNotaMasuk;
use App\Models\NotaMasuk;
use App\Models\Penjualan;
use App\Models\Penyesuaian;
use App\Models\RiwayatStok;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Satuan beli ke satuan jual, status stok, dan aturan setiap alur di StokService.
 * Barang uji: dibeli per karton isi 12, dijual per botol, batas pesan 5 karton (60 botol).
 */
class PerhitunganStokTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private StokService $stok;

    protected function setUp(): void
    {
        parent::setUp();
        $this->toko = $this->buatToko();
        $this->stok = app(StokService::class);
    }

    public function test_sisa_satuan_beli_dan_setara_satuan_jual(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);

        $this->assertSame('3.000', $barang->sisaSatuanBeli());
        $this->assertSame('3 karton', $barang->teksSisa());
        $this->assertSame('36 botol', $barang->teksSetara());
    }

    public function test_sisa_yang_tidak_habis_dibagi_keputusan_2(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 40);

        $this->assertSame('3 karton 4 botol', $barang->teksSisa());
        $this->assertSame('40 botol', $barang->teksSetara());
    }

    public function test_jumlah_pecahan_dalam_kg(): void
    {
        $beras = $this->buatBarang($this->toko, [
            'nama' => 'Beras uji', 'satuan_beli_id' => $this->toko['satuan']['karung']->id,
            'satuan_jual_id' => $this->toko['satuan']['kg']->id, 'isi_per_satuan_beli' => 25, 'harga_jual' => 14_000, 'batas_pesan' => 2,
        ], 25);

        $penjualan = $this->stok->simpanPenjualan($this->toko['pekerja'], [['barang_id' => $beras->id, 'jumlah' => '1.5']]);

        $this->assertSame(21_000, $penjualan->total);
        $this->assertSame('23,5 kg', $beras->fresh()->teksSetara());
        $this->assertSame('0 karung 23,5 kg', $beras->fresh()->teksSisa());
    }

    public function test_status_habis_menipis_aman(): void
    {
        // Batas pesan 5 karton = 60 botol.
        $this->assertSame(StatusStok::Habis, $this->buatBarang($this->toko, ['nama' => 'a'], 0)->statusStok());
        $this->assertSame(StatusStok::Menipis, $this->buatBarang($this->toko, ['nama' => 'b'], 1)->statusStok());
        $this->assertSame(StatusStok::Menipis, $this->buatBarang($this->toko, ['nama' => 'c'], 59)->statusStok());
        $this->assertSame(StatusStok::Aman, $this->buatBarang($this->toko, ['nama' => 'd'], 60)->statusStok());
        $this->assertSame(StatusStok::Aman, $this->buatBarang($this->toko, ['nama' => 'e'], 61)->statusStok());

        $this->assertTrue($this->buatBarang($this->toko, ['nama' => 'f'], 0)->perluDipesan());
        $this->assertTrue($this->buatBarang($this->toko, ['nama' => 'g'], 36)->perluDipesan());
        $this->assertFalse($this->buatBarang($this->toko, ['nama' => 'h'], 60)->perluDipesan());
    }

    public function test_barang_masuk_dalam_satuan_beli_dikali_isi(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 0);

        $nota = $this->stok->simpanBarangMasuk($this->toko['pemilik'], $this->toko['pemasok']->id, now(), null, [
            ['barang_id' => $barang->id, 'satuan_id' => $this->toko['satuan']['karton']->id, 'jumlah' => 5, 'harga_satuan' => 195_000],
        ]);

        // Contoh desain: 5 karton minyak goreng (isi 12) menjadi +60 botol.
        $this->assertSame('60.000', $barang->fresh()->stok_jual);
        $this->assertSame(975_000, $nota->total);
        $this->assertSame('60.000', $nota->item()->first()->jumlah_jual);

        $riwayat = RiwayatStok::where('barang_id', $barang->id)->latest('id')->first();
        $this->assertSame('masuk', $riwayat->jenis);
        $this->assertSame('60.000', $riwayat->perubahan);
        $this->assertSame('item_nota_masuk', $riwayat->sumber_tipe);
    }

    public function test_barang_masuk_dalam_satuan_jual_tidak_dikali(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 10);

        $this->stok->simpanBarangMasuk($this->toko['pemilik'], $this->toko['pemasok']->id, now(), 'N-01', [
            ['barang_id' => $barang->id, 'satuan_id' => $this->toko['satuan']['botol']->id, 'jumlah' => 6, 'harga_satuan' => 16_000],
        ]);

        $this->assertSame('16.000', $barang->fresh()->stok_jual);
    }

    public function test_barang_masuk_satuan_lain_ditolak_dan_tidak_menyimpan_apa_pun(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 10);

        try {
            $this->stok->simpanBarangMasuk($this->toko['pemilik'], $this->toko['pemasok']->id, now(), null, [
                ['barang_id' => $barang->id, 'satuan_id' => $this->toko['satuan']['dus']->id, 'jumlah' => 1, 'harga_satuan' => 1],
            ]);
            $this->fail('Satuan dus seharusnya ditolak.');
        } catch (AturanStokException) {
        }

        $this->assertSame(0, NotaMasuk::count());
        $this->assertSame(0, ItemNotaMasuk::count());
        $this->assertSame('10.000', $barang->fresh()->stok_jual);
    }

    public function test_penjualan_mengurangi_stok_dan_mencatat_harga_snapshot(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);

        $penjualan = $this->stok->simpanPenjualan($this->toko['pekerja'], [
            ['barang_id' => $barang->id, 'jumlah' => 1],
            ['barang_id' => $barang->id, 'jumlah' => 2], // baris barang yang sama digabung
        ]);

        $this->assertSame('33.000', $barang->fresh()->stok_jual);
        $this->assertSame(54_000, $penjualan->total);
        $this->assertSame($this->toko['pekerja']->id, $penjualan->dicatat_oleh);
        $this->assertCount(1, $penjualan->item);

        // Mengubah harga jual tidak mengubah penjualan lama.
        $barang->update(['harga_jual' => 20_000]);
        $this->assertSame(18_000, $penjualan->item()->first()->harga_satuan);
    }

    public function test_stok_kurang_meminta_konfirmasi_keputusan_3(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 2);

        try {
            $this->stok->simpanPenjualan($this->toko['pekerja'], [['barang_id' => $barang->id, 'jumlah' => 3]]);
            $this->fail('Seharusnya meminta konfirmasi stok kurang.');
        } catch (StokKurangException $e) {
            $this->assertStringContainsString('stok tercatat 2 botol', $e->getMessage());
            $this->assertStringContainsString('Tetap catat?', $e->getMessage());
        }

        $this->assertSame(0, Penjualan::count());
        $this->assertSame('2.000', $barang->fresh()->stok_jual);

        // Setelah "Tetap catat", penjualan tersimpan dan stok boleh negatif.
        $this->stok->simpanPenjualan($this->toko['pekerja'], [['barang_id' => $barang->id, 'jumlah' => 3]], tetapCatat: true);

        $barang = $barang->fresh();
        $this->assertSame('-1.000', $barang->stok_jual);
        $this->assertSame(StatusStok::Habis, $barang->statusStok());
        $this->assertTrue($barang->perluDicek());
        $this->assertSame('0 karton', $barang->teksSisa());
    }

    public function test_jumlah_tidak_sah_ditolak(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);

        foreach ([0, -1, '1.2345', 'dua'] as $jumlah) {
            try {
                $this->stok->simpanPenjualan($this->toko['pekerja'], [['barang_id' => $barang->id, 'jumlah' => $jumlah]]);
                $this->fail("Jumlah {$jumlah} seharusnya ditolak.");
            } catch (AturanStokException) {
            }
        }

        $this->assertSame(0, Penjualan::count());
    }

    public function test_retur_dan_rusak_mengurangi_stok_dan_ditolak_bila_melebihi(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);

        $retur = $this->stok->simpanPenyesuaian($this->toko['pemilik'], $barang->id, Penyesuaian::RETUR, 1, 'Botol bocor');
        $this->assertSame('-1.000', $retur->perubahan);
        $this->assertSame('35.000', $barang->fresh()->stok_jual);

        $this->stok->simpanPenyesuaian($this->toko['pemilik'], $barang->id, Penyesuaian::RUSAK, 5);
        $this->assertSame('30.000', $barang->fresh()->stok_jual);

        try {
            $this->stok->simpanPenyesuaian($this->toko['pemilik'], $barang->id, Penyesuaian::RETUR, 31);
            $this->fail('Retur melebihi stok seharusnya ditolak.');
        } catch (AturanStokException $e) {
            $this->assertSame('Jumlah melebihi stok tercatat (30 botol).', $e->getMessage());
        }

        $this->assertSame('30.000', $barang->fresh()->stok_jual);
    }

    public function test_hitung_ulang_mengganti_stok_dengan_hasil_hitung(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);

        $kurang = $this->stok->simpanPenyesuaian($this->toko['pemilik'], $barang->id, Penyesuaian::HITUNG_ULANG, 30);
        $this->assertSame('-6.000', $kurang->perubahan);

        $lebih = $this->stok->simpanPenyesuaian($this->toko['pemilik'], $barang->id, Penyesuaian::HITUNG_ULANG, 35);
        $this->assertSame('5.000', $lebih->perubahan);

        $this->stok->simpanPenyesuaian($this->toko['pemilik'], $barang->id, Penyesuaian::HITUNG_ULANG, 0);
        $this->assertSame('0.000', $barang->fresh()->stok_jual);
    }

    public function test_stok_jual_tidak_bisa_diisi_lewat_form(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);

        $barang->fill(['stok_jual' => 999, 'nama' => 'Nama baru'])->save();

        $this->assertSame('36.000', $barang->fresh()->stok_jual);
        $this->assertSame('Nama baru', $barang->fresh()->nama);
    }
}
