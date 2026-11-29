<?php

namespace Tests\Feature;

use App\Exceptions\AturanStokException;
use App\Models\Barang;
use App\Models\Pengetahuan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\RiwayatStok;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Global scope toko_id: data toko lain menjawab 404 dan tidak pernah ikut terbaca. */
class TokoLainTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $a;

    private array $b;

    private Barang $barangB;

    private Pesanan $pesananB;

    private Pengetahuan $catatanB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = $this->buatToko();
        $this->buatBarang($this->a, ['nama' => 'Barang toko A'], 10);

        $this->b = $this->buatToko();
        $this->barangB = $this->buatBarang($this->b, ['nama' => 'Barang toko B'], 20);
        $this->pesananB = $this->buatPesanan($this->b, [[$this->barangB, 1]]);
        $this->catatanB = Pengetahuan::factory()->create(['dibuat_oleh' => $this->b['pemilik']->id, 'toko_id' => $this->b['toko']->id]);
    }

    public function test_data_toko_lain_menjawab_404(): void
    {
        foreach ([$this->a['pemilik'], $this->a['pekerja']] as $pengguna) {
            $this->actingAs($pengguna);

            $this->get("/stok/{$this->barangB->id}")->assertNotFound();
            $this->get("/pesanan/{$this->pesananB->id}")->assertNotFound();
            $this->get("/catatan/{$this->catatanB->id}")->assertNotFound();
        }

        $this->actingAs($this->a['pemilik']);
        $this->get("/barang/{$this->barangB->id}/ubah")->assertNotFound();
        $this->get("/catatan/{$this->catatanB->id}/ubah")->assertNotFound();
        $this->get("/pemasok/{$this->b['pemasok']->id}/ubah")->assertNotFound();
        $this->put("/pemasok/{$this->b['pemasok']->id}", ['nama' => 'Diambil alih'])->assertNotFound();
        $this->delete("/pemasok/{$this->b['pemasok']->id}")->assertNotFound();
    }

    public function test_pemilik_toko_lain_tetap_bisa_membuka_datanya_sendiri(): void
    {
        $this->actingAs($this->b['pekerja'])->get("/stok/{$this->barangB->id}")->assertOk();
    }

    public function test_query_hanya_membaca_data_toko_pengguna_yang_masuk(): void
    {
        $this->actingAs($this->a['pemilik']);

        $this->assertSame(['Barang toko A'], Barang::pluck('nama')->all());
        $this->assertSame(0, Pesanan::count());
        $this->assertSame(0, Pengetahuan::count());
        $this->assertNotEmpty(RiwayatStok::get());
        $this->assertTrue(RiwayatStok::get()->every(fn ($r) => (int) $r->toko_id === (int) $this->a['toko']->id));
        $this->assertSame(2, Pengguna::count());
        $this->assertTrue(Pengguna::get()->every(fn ($p) => (int) $p->toko_id === (int) $this->a['toko']->id));
        $this->assertNull(Barang::find($this->barangB->id));
    }

    public function test_data_baru_otomatis_masuk_ke_toko_pengguna(): void
    {
        $this->actingAs($this->a['pemilik']);

        $catatan = Pengetahuan::create([
            'jenis' => 'faq', 'kategori' => 'Kasir', 'judul' => 'Uji', 'isi' => 'Uji.', 'dibuat_oleh' => $this->a['pemilik']->id,
        ]);

        $this->assertEquals($this->a['toko']->id, $catatan->toko_id);
    }

    public function test_layanan_stok_menolak_barang_toko_lain(): void
    {
        $this->expectException(AturanStokException::class);

        app(StokService::class)->simpanPenjualan($this->a['pekerja'], [['barang_id' => $this->barangB->id, 'jumlah' => 1]]);
    }

    public function test_tidak_bisa_membatalkan_penjualan_toko_lain(): void
    {
        $penjualanB = app(StokService::class)->simpanPenjualan($this->b['pekerja'], [['barang_id' => $this->barangB->id, 'jumlah' => 1]]);

        $keputusan = $this->a['pemilik']->can('batalkan', $penjualanB);
        $this->assertFalse($keputusan);

        $this->expectException(AturanStokException::class);
        app(StokService::class)->batalkanPenjualan($penjualanB, $this->a['pemilik']);
    }

    public function test_tidak_bisa_memproses_pesanan_toko_lain(): void
    {
        $this->assertFalse($this->a['pekerja']->can('ubahStatus', $this->pesananB));

        $this->expectException(AturanStokException::class);
        app(\App\Services\PesananService::class)->proses($this->pesananB, $this->a['pekerja']);
    }
}
