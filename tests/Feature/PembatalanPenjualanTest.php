<?php

namespace Tests\Feature;

use App\Exceptions\AturanStokException;
use App\Models\Pengguna;
use App\Models\Penjualan;
use App\Models\RiwayatStok;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Keputusan 5: pembatalan penjualan. */
class PembatalanPenjualanTest extends TestCase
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

    public function test_pembatalan_mengembalikan_stok_dan_tidak_menghapus_penjualan(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);
        $penjualan = $this->stok->simpanPenjualan($this->toko['pekerja'], [['barang_id' => $barang->id, 'jumlah' => 2]]);

        $this->stok->batalkanPenjualan($penjualan, $this->toko['pekerja']);

        $penjualan->refresh();
        $this->assertSame(Penjualan::DIBATALKAN, $penjualan->status);
        $this->assertNotNull($penjualan->dibatalkan_pada);
        $this->assertSame($this->toko['pekerja']->id, $penjualan->dibatalkan_oleh);
        $this->assertSame('36.000', $barang->fresh()->stok_jual);
        $this->assertSame('batal_jual', RiwayatStok::where('barang_id', $barang->id)->latest('id')->value('jenis'));
        $this->assertSame(1, Penjualan::count());
    }

    public function test_pembatalan_hanya_sekali(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);
        $penjualan = $this->stok->simpanPenjualan($this->toko['pekerja'], [['barang_id' => $barang->id, 'jumlah' => 2]]);
        $this->stok->batalkanPenjualan($penjualan, $this->toko['pemilik']);

        try {
            $this->stok->batalkanPenjualan($penjualan, $this->toko['pemilik']);
            $this->fail('Pembatalan kedua seharusnya ditolak.');
        } catch (AturanStokException $e) {
            $this->assertSame('Penjualan ini sudah dibatalkan.', $e->getMessage());
        }

        $this->assertSame('36.000', $barang->fresh()->stok_jual);
    }

    public function test_pekerja_hanya_membatalkan_penjualannya_sendiri_pada_hari_yang_sama(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);
        $pekerja = $this->toko['pekerja'];
        $pekerjaLain = Pengguna::factory()->pekerja()->create(['toko_id' => $this->toko['toko']->id]);

        $milikSendiri = $this->stok->simpanPenjualan($pekerja, [['barang_id' => $barang->id, 'jumlah' => 1]]);
        $milikLain = $this->stok->simpanPenjualan($pekerjaLain, [['barang_id' => $barang->id, 'jumlah' => 1]]);

        $this->assertTrue($pekerja->can('batalkan', $milikSendiri));
        $this->assertFalse($pekerja->can('batalkan', $milikLain));

        // Besok, penjualan sendiri dari kemarin tidak bisa dibatalkan pekerja.
        $this->travel(1)->days();
        $this->assertFalse($pekerja->can('batalkan', $milikSendiri->fresh()));
    }

    public function test_batas_hari_yang_sama_memakai_wib(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);

        $this->travelTo(now()->setTime(23, 50));
        $penjualan = $this->stok->simpanPenjualan($this->toko['pekerja'], [['barang_id' => $barang->id, 'jumlah' => 1]]);
        $this->assertSame('Asia/Jakarta', $penjualan->waktu->getTimezone()->getName());

        $this->travelTo(now()->addMinutes(15)); // 00.05 WIB hari berikutnya
        $this->assertFalse($this->toko['pekerja']->can('batalkan', $penjualan->fresh()));
    }

    public function test_pemilik_boleh_membatalkan_penjualan_mana_pun_kapan_saja(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);
        $penjualan = $this->stok->simpanPenjualan($this->toko['pekerja'], [['barang_id' => $barang->id, 'jumlah' => 1]]);

        $this->travel(30)->days();

        $this->assertTrue($this->toko['pemilik']->can('batalkan', $penjualan->fresh()));
    }
}
