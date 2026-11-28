<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Penjualan;
use App\Models\RiwayatStok;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Layar Catat jual (layar/jual.md): tampil, simpan, stok kurang (Keputusan 3), pembatalan (Keputusan 5). */
class CatatJualTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private Barang $minyak;

    private Barang $beras;

    protected function setUp(): void
    {
        parent::setUp();
        $this->toko = $this->buatToko();
        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng', 'tampil_di_kasir' => true], 36);
        $this->beras = $this->buatBarang($this->toko, [
            'nama' => 'Beras',
            'satuan_beli_id' => $this->toko['satuan']['karung']->id,
            'satuan_jual_id' => $this->toko['satuan']['kg']->id,
            'isi_per_satuan_beli' => 25,
            'harga_jual' => 14_000,
            'batas_pesan' => 2,
            'tampil_di_kasir' => true,
        ], 25);
    }

    private function jual(Pengguna $oleh, array $item, array $tambahan = [])
    {
        // Tahap 6: metode bayar wajib; QRIS supaya uang diterima = total (uji pembayaran ada di PembayaranTest).
        return $this->actingAs($oleh)->post(route('jual.simpan'), ['item' => $item] + $tambahan + ['metode_bayar' => 'qris']);
    }

    // ------------------------------------------------------------ Tampil

    public function test_pemilik_dan_pekerja_melihat_kartu_barang_dengan_harga_dan_sisa(): void
    {
        foreach (['pemilik', 'pekerja'] as $peran) {
            $this->actingAs($this->toko[$peran])->get(route('jual'))
                ->assertOk()
                ->assertSee('Catat penjualan')
                ->assertSee('Pilih barang yang dibeli, atur jumlahnya, lalu simpan.')
                ->assertSeeInOrder(['Minyak goreng', 'Rp18.000', '/ botol', 'Sisa 36 botol'], false)
                ->assertSeeInOrder(['Beras', 'Rp14.000', '/ kg', 'Sisa 25 kg'], false)
                ->assertSee('Belum ada barang')
                ->assertSee('Simpan penjualan');
        }
    }

    public function test_barang_habis_tampil_merah_dan_barang_yang_disembunyikan_atau_milik_toko_lain_tidak_tampil(): void
    {
        $this->buatBarang($this->toko, ['nama' => 'Air mineral', 'tampil_di_kasir' => true]);
        $this->buatBarang($this->toko, ['nama' => 'Barang gudang saja', 'tampil_di_kasir' => false], 10);
        $lain = $this->buatToko();
        $this->buatBarang($lain, ['nama' => 'Barang toko sebelah', 'tampil_di_kasir' => true], 10);

        $this->actingAs($this->toko['pekerja'])->get(route('jual'))
            ->assertOk()
            ->assertSee('s-produk--habis', false)
            ->assertSeeInOrder(['Air mineral', 'Habis'])
            ->assertDontSee('Barang gudang saja')
            ->assertDontSee('Barang toko sebelah');
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('jual'))->assertRedirect(route('masuk'));
        $this->post(route('jual.simpan'), ['item' => [['barang_id' => $this->minyak->id, 'jumlah' => 1]]])->assertRedirect(route('masuk'));
        $this->assertSame(0, Penjualan::count());
    }

    // ------------------------------------------------------------ Simpan

    public function test_simpan_mengurangi_stok_atas_nama_pekerja_dan_menampilkan_dialog(): void
    {
        $pekerja = $this->toko['pekerja'];

        $this->jual($pekerja, [
            ['barang_id' => $this->beras->id, 'jumlah' => 2],
            ['barang_id' => $this->minyak->id, 'jumlah' => 1],
        ])->assertRedirect(route('jual'))->assertSessionHas('penjualan_disimpan');

        $penjualan = Penjualan::sole();
        $this->assertSame($pekerja->id, $penjualan->dicatat_oleh);
        $this->assertSame(Penjualan::TERSIMPAN, $penjualan->status);
        $this->assertSame(46_000, $penjualan->total);
        $this->assertSame('23.000', $this->beras->fresh()->stok_jual);
        $this->assertSame('35.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame(2, RiwayatStok::where('jenis', 'terjual')->count());
        $this->assertStokKonsisten($this->toko['toko']->id);

        // Halaman berikutnya: dialog terbuka dan pesanan yang baru disimpan tetap tampil di belakangnya.
        $this->actingAs($pekerja)->withSession(['penjualan_disimpan' => $penjualan->id, 'keranjang' => session('keranjang')])->get(route('jual'))
            ->assertOk()
            ->assertSee('Penjualan disimpan')
            ->assertSee('Rp46.000, 3 barang. Stok sudah dikurangi.')
            ->assertSee('data-s-modal-buka', false)
            ->assertSee('Catat penjualan baru')
            ->assertSee('Batalkan penjualan ini')
            ->assertSee(route('penjualan.batal', $penjualan), false)
            ->assertSee('data-awal="[{&quot;id&quot;:'.$this->beras->id.',&quot;jumlah&quot;:2}', false);
    }

    public function test_harga_diambil_dari_data_barang_bukan_dari_peramban(): void
    {
        $this->jual($this->toko['pemilik'], [['barang_id' => $this->minyak->id, 'jumlah' => 2, 'harga_satuan' => 1]])
            ->assertRedirect(route('jual'));

        $this->assertSame(36_000, Penjualan::sole()->total);
        $this->assertSame(18_000, Penjualan::sole()->item()->sole()->harga_satuan);
    }

    public function test_barang_yang_sama_di_dua_baris_digabung(): void
    {
        $this->jual($this->toko['pekerja'], [
            ['barang_id' => $this->minyak->id, 'jumlah' => 1],
            ['barang_id' => $this->minyak->id, 'jumlah' => 2],
        ])->assertRedirect(route('jual'));

        $this->assertSame('33.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame(1, Penjualan::sole()->item()->count());
    }

    #[DataProvider('isianSalah')]
    public function test_isian_salah_ditolak_tanpa_mengubah_stok(array $item, string $pesan): void
    {
        $item = array_map(fn ($b) => ['barang_id' => $b['barang_id'] === 'minyak' ? $this->minyak->id : $b['barang_id'], 'jumlah' => $b['jumlah']], $item);

        // Mengikuti redirect: pesan galat tampil di panel pesanan halaman Catat jual.
        $this->followingRedirects()->from(route('jual'))->jual($this->toko['pekerja'], $item)
            ->assertOk()
            ->assertSee('Catat penjualan')
            ->assertSee($pesan);

        $this->assertSame(0, Penjualan::count());
        $this->assertSame('36.000', $this->minyak->fresh()->stok_jual);
    }

    public static function isianSalah(): array
    {
        $jumlah = 'Jumlah harus lebih dari 0, paling banyak 3 angka desimal.';

        return [
            'pesanan kosong' => [[], 'Pilih paling sedikit satu barang.'],
            'jumlah nol' => [[['barang_id' => 'minyak', 'jumlah' => 0]], $jumlah],
            'jumlah negatif' => [[['barang_id' => 'minyak', 'jumlah' => -1]], $jumlah],
            'empat desimal' => [[['barang_id' => 'minyak', 'jumlah' => '1.2345']], $jumlah],
            'bukan angka' => [[['barang_id' => 'minyak', 'jumlah' => 'dua']], $jumlah],
            'barang tidak ada' => [[['barang_id' => 999999, 'jumlah' => 1]], 'Ada barang yang sudah tidak dijual di kasir.'],
        ];
    }

    public function test_barang_toko_lain_atau_yang_disembunyikan_dari_kasir_ditolak(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, ['tampil_di_kasir' => true], 10);
        $gudang = $this->buatBarang($this->toko, ['nama' => 'Gudang', 'tampil_di_kasir' => false], 10);

        foreach ([$barangLain, $gudang] as $b) {
            $this->jual($this->toko['pekerja'], [['barang_id' => $b->id, 'jumlah' => 1]])
                ->assertSessionHasErrors('item.0.barang_id');
        }

        $this->assertSame(0, Penjualan::withoutGlobalScopes()->count());
        $this->assertSame('10.000', Barang::withoutGlobalScopes()->find($barangLain->id)->stok_jual);
    }

    // ------------------------------------------------------------ Stok kurang (Keputusan 3)

    public function test_stok_kurang_meminta_konfirmasi_lalu_tetap_catat_menyimpan_dengan_stok_negatif(): void
    {
        $air = $this->buatBarang($this->toko, ['nama' => 'Air mineral', 'tampil_di_kasir' => true]);
        $item = [['barang_id' => $air->id, 'jumlah' => 1], ['barang_id' => $this->minyak->id, 'jumlah' => 1]];

        $this->jual($this->toko['pekerja'], $item)
            ->assertRedirect(route('jual'))
            ->assertSessionHas('stok_kurang', fn ($k) => count($k) === 1 && $k[0]['barang_id'] === $air->id);

        $this->assertSame(0, Penjualan::count());
        $this->assertSame('0.000', $air->fresh()->stok_jual);

        // Peringatan tampil dan pesanan tidak hilang.
        $this->actingAs($this->toko['pekerja'])
            ->withSession(['stok_kurang' => session('stok_kurang'), '_old_input' => ['item' => $item]])
            ->get(route('jual'))
            ->assertSee('Tetap catat?')
            ->assertSee('Air mineral: stok tercatat 0 botol, dijual 1 botol.')
            ->assertSee('name="tetap_catat" value="1"', false)
            ->assertSee('Ubah jumlah')
            ->assertSee('data-awal="[{&quot;id&quot;:'.$air->id.',&quot;jumlah&quot;:1}', false);

        $this->jual($this->toko['pekerja'], $item, ['tetap_catat' => '1'])
            ->assertRedirect(route('jual'))
            ->assertSessionHas('penjualan_disimpan');

        $this->assertSame(1, Penjualan::count());
        $this->assertSame('-1.000', $air->fresh()->stok_jual);
        $this->assertTrue($air->fresh()->perluDicek());
        $this->assertSame('35.000', $this->minyak->fresh()->stok_jual);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    // ------------------------------------------------------------ Pembatalan (Keputusan 5)

    private function penjualanOleh(Pengguna $oleh, int $jumlah = 2): Penjualan
    {
        return app(StokService::class)->simpanPenjualan($oleh, [['barang_id' => $this->minyak->id, 'jumlah' => $jumlah]]);
    }

    public function test_pekerja_membatalkan_penjualannya_sendiri_hari_ini_dan_stok_kembali(): void
    {
        $pekerja = $this->toko['pekerja'];
        $penjualan = $this->penjualanOleh($pekerja);
        $this->assertSame('34.000', $this->minyak->fresh()->stok_jual);

        $this->actingAs($pekerja)->post(route('penjualan.batal', $penjualan))
            ->assertRedirect(route('jual'))
            ->assertSessionHas('penjualan_dibatalkan', 'Rp36.000, 2 barang');

        $penjualan->refresh();
        $this->assertSame(Penjualan::DIBATALKAN, $penjualan->status);
        $this->assertSame($pekerja->id, $penjualan->dibatalkan_oleh);
        $this->assertSame('36.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame(1, Penjualan::count());
        $this->assertStokKonsisten($this->toko['toko']->id);

        // Pesanan yang dibatalkan dikembalikan ke panel supaya bisa langsung dikoreksi.
        $this->assertSame([['barang_id' => $this->minyak->id, 'jumlah' => '2.000']], session('keranjang'));
        $this->actingAs($pekerja)
            ->withSession(['penjualan_dibatalkan' => 'Rp36.000, 2 barang', 'keranjang' => session('keranjang')])
            ->get(route('jual'))
            ->assertSee('Penjualan Rp36.000, 2 barang dibatalkan. Stok sudah dikembalikan. Pesanannya dikembalikan ke panel')
            ->assertSee('data-awal="[{&quot;id&quot;:'.$this->minyak->id.',&quot;jumlah&quot;:2}]"', false)
            ->assertDontSee('data-s-modal-buka', false);
    }

    public function test_pekerja_tidak_bisa_membatalkan_penjualan_pekerja_lain(): void
    {
        $lain = Pengguna::factory()->pekerja()->create(['toko_id' => $this->toko['toko']->id]);
        $penjualan = $this->penjualanOleh($lain);

        $this->actingAs($this->toko['pekerja'])->post(route('penjualan.batal', $penjualan))->assertForbidden();

        $this->assertSame(Penjualan::TERSIMPAN, $penjualan->fresh()->status);
        $this->assertSame('34.000', $this->minyak->fresh()->stok_jual);
    }

    public function test_pekerja_tidak_bisa_membatalkan_penjualannya_dari_hari_kemarin_tetapi_pemilik_bisa(): void
    {
        $this->travelTo(now()->subDay()->setTime(20, 0));
        $penjualan = $this->penjualanOleh($this->toko['pekerja']);
        $this->travelBack();

        $this->actingAs($this->toko['pekerja'])->post(route('penjualan.batal', $penjualan))->assertForbidden();
        $this->assertSame(Penjualan::TERSIMPAN, $penjualan->fresh()->status);

        $this->actingAs($this->toko['pemilik'])->post(route('penjualan.batal', $penjualan))->assertRedirect(route('jual'));
        $this->assertSame(Penjualan::DIBATALKAN, $penjualan->fresh()->status);
        $this->assertSame('36.000', $this->minyak->fresh()->stok_jual);
    }

    public function test_tombol_batalkan_tidak_tampil_bila_pengguna_tidak_berhak(): void
    {
        $lain = Pengguna::factory()->pekerja()->create(['toko_id' => $this->toko['toko']->id]);
        $penjualan = $this->penjualanOleh($lain);

        $this->actingAs($this->toko['pekerja'])->withSession(['penjualan_disimpan' => $penjualan->id])->get(route('jual'))
            ->assertSee('Penjualan disimpan')
            ->assertDontSee('Batalkan penjualan ini');
    }

    public function test_penjualan_toko_lain_menjawab_404(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, [], 10);
        $penjualan = app(StokService::class)->simpanPenjualan($lain['pekerja'], [['barang_id' => $barangLain->id, 'jumlah' => 1]]);

        $this->actingAs($this->toko['pemilik'])->post(route('penjualan.batal', $penjualan))->assertNotFound();
        $this->assertSame('9.000', Barang::withoutGlobalScopes()->find($barangLain->id)->stok_jual);
    }

    public function test_pembatalan_kedua_ditolak_dengan_pesan_dan_stok_tidak_berubah_lagi(): void
    {
        $penjualan = $this->penjualanOleh($this->toko['pemilik']);
        $this->actingAs($this->toko['pemilik'])->post(route('penjualan.batal', $penjualan));

        $this->actingAs($this->toko['pemilik'])->post(route('penjualan.batal', $penjualan))
            ->assertRedirect(route('jual'))
            ->assertSessionHas('galat_batal', 'Penjualan ini sudah dibatalkan.');

        $this->assertSame('36.000', $this->minyak->fresh()->stok_jual);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }
}
