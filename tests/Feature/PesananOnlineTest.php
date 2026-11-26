<?php

namespace Tests\Feature;

use App\Exceptions\AturanStokException;
use App\Exceptions\StokKurangException;
use App\Models\Penjualan;
use App\Models\Pesanan;
use App\Models\RiwayatStok;
use App\Services\PesananService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** database.md "Proses pesanan": baru -> diproses -> siap -> selesai; dibatalkan tidak menyentuh stok. */
class PesananOnlineTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private PesananService $layanan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->toko = $this->buatToko();
        $this->layanan = app(PesananService::class);
    }

    public function test_pesanan_baru_tidak_mengurangi_stok(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);
        $pesanan = $this->buatPesanan($this->toko, [[$barang, 2]]);

        $this->layanan->proses($pesanan, $this->toko['pekerja']);
        $this->layanan->tandaiSiap($pesanan, $this->toko['pekerja']);

        $this->assertSame('36.000', $barang->fresh()->stok_jual);
        $this->assertSame(Pesanan::SIAP, $pesanan->fresh()->status);
        $this->assertSame($this->toko['pekerja']->id, $pesanan->fresh()->ditangani_oleh);
    }

    public function test_selesai_menjadi_penjualan_dengan_harga_pesanan(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);
        $pesanan = $this->buatPesanan($this->toko, [[$barang, 2]], Pesanan::SIAP);

        // Harga berubah setelah pelanggan memesan: penjualan tetap memakai harga snapshot pesanan.
        $barang->update(['harga_jual' => 20_000]);

        $penjualan = $this->layanan->selesaikan($pesanan, $this->toko['pekerja']);

        $pesanan->refresh();
        $this->assertSame(Pesanan::SELESAI, $pesanan->status);
        $this->assertSame($penjualan->id, $pesanan->penjualan_id);
        $this->assertSame($this->toko['pekerja']->id, $pesanan->ditangani_oleh);
        $this->assertSame(36_000, $penjualan->total);
        $this->assertSame($this->toko['pekerja']->id, $penjualan->dicatat_oleh);
        $this->assertSame('34.000', $barang->fresh()->stok_jual);
        $this->assertSame('Pesanan online PSN-UJI1', RiwayatStok::where('barang_id', $barang->id)->latest('id')->value('keterangan'));
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_hanya_pesanan_siap_yang_bisa_diselesaikan(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);

        foreach ([Pesanan::BARU, Pesanan::DIPROSES, Pesanan::SELESAI, Pesanan::DIBATALKAN] as $i => $status) {
            $pesanan = $this->buatPesanan($this->toko, [[$barang, 1]], $status, "PSN-ST{$i}");

            try {
                $this->layanan->selesaikan($pesanan, $this->toko['pekerja']);
                $this->fail("Pesanan berstatus {$status} seharusnya tidak bisa diselesaikan.");
            } catch (AturanStokException) {
            }
        }

        $this->assertSame(0, Penjualan::count());
        $this->assertSame('36.000', $barang->fresh()->stok_jual);
    }

    public function test_stok_kurang_saat_selesai_meminta_konfirmasi(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 1);
        $pesanan = $this->buatPesanan($this->toko, [[$barang, 2]], Pesanan::SIAP);

        try {
            $this->layanan->selesaikan($pesanan, $this->toko['pemilik']);
            $this->fail('Seharusnya meminta konfirmasi stok kurang.');
        } catch (StokKurangException) {
        }
        $this->assertSame(Pesanan::SIAP, $pesanan->fresh()->status);

        $this->layanan->selesaikan($pesanan, $this->toko['pemilik'], tetapCatat: true);
        $this->assertSame('-1.000', $barang->fresh()->stok_jual);
    }

    public function test_batal_menyimpan_alasan_dan_tidak_menyentuh_stok(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);
        $pesanan = $this->buatPesanan($this->toko, [[$barang, 2]], Pesanan::DIPROSES);
        $riwayat = RiwayatStok::count();

        $this->layanan->batalkan($pesanan, $this->toko['pekerja'], '  Pelanggan tidak jadi  ');

        $pesanan->refresh();
        $this->assertSame(Pesanan::DIBATALKAN, $pesanan->status);
        $this->assertSame('Pelanggan tidak jadi', $pesanan->alasan_batal);
        $this->assertSame('36.000', $barang->fresh()->stok_jual);
        $this->assertSame($riwayat, RiwayatStok::count());

        // Alasan boleh kosong.
        $lain = $this->buatPesanan($this->toko, [[$barang, 1]], Pesanan::BARU, 'PSN-UJI2');
        $this->layanan->batalkan($lain, $this->toko['pekerja'], '');
        $this->assertNull($lain->fresh()->alasan_batal);
    }

    public function test_pesanan_selesai_tidak_bisa_dibatalkan(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);
        $pesanan = $this->buatPesanan($this->toko, [[$barang, 1]], Pesanan::SIAP);
        $this->layanan->selesaikan($pesanan, $this->toko['pekerja']);

        $this->expectException(AturanStokException::class);
        $this->layanan->batalkan($pesanan, $this->toko['pekerja']);
    }
}
