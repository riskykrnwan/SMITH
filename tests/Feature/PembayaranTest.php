<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Penjualan;
use App\Models\Pesanan;
use App\Models\Scopes\TokoScope;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Tahap 6 (layar/jual.md "Bayar" dan "Struk", database.md penjualan.metode_bayar dan uang_diterima):
 * dialog Bayar, uang diterima diperiksa terhadap total dari database, rincian per metode di Rekap dan Beranda,
 * pesanan online selesai dengan metode bayar, dan struk 58 mm.
 */
class PembayaranTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private Barang $beras;

    private Barang $minyak;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:42:00'));
        $this->toko = $this->buatToko();
        $this->toko['toko']->update(['nama' => 'Toko Berkah Jaya', 'slug' => 'berkah-jaya', 'lokasi' => 'Pasar Sentral, Blok B no. 12']);
        $this->toko['pekerja']->update(['nama' => 'Kasir satu', 'nama_pengguna' => 'kasir1.berkah-jaya']);
        $this->beras = $this->buatBarang($this->toko, [
            'nama' => 'Beras', 'satuan_beli_id' => $this->toko['satuan']['karung']->id, 'satuan_jual_id' => $this->toko['satuan']['kg']->id,
            'isi_per_satuan_beli' => 25, 'harga_jual' => 14_000, 'batas_pesan' => 2, 'tampil_di_kasir' => true,
        ], 25);
        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng', 'tampil_di_kasir' => true], 36);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Beras 2 kg (Rp28.000) + minyak goreng 1 botol (Rp18.000) = Rp46.000 (data-contoh.md). */
    private function item(): array
    {
        return [['barang_id' => $this->beras->id, 'jumlah' => 2], ['barang_id' => $this->minyak->id, 'jumlah' => 1]];
    }

    private function jual(array $bayar, ?array $item = null, $oleh = null)
    {
        return $this->actingAs($oleh ?? $this->toko['pekerja'])->from(route('jual'))
            ->post(route('jual.simpan'), ['item' => $item ?? $this->item()] + $bayar);
    }

    private function penjualanTerakhir(): ?Penjualan
    {
        return Penjualan::withoutGlobalScope(TokoScope::class)->latest('id')->first();
    }

    // ---------------------------------------------------------------- Dialog Bayar di Catat jual

    public function test_catat_jual_punya_dialog_bayar_dan_tombol_kamera(): void
    {
        $respons = $this->actingAs($this->toko['pekerja'])->get(route('jual'))->assertOk();
        // Isian dialog Bayar ikut form "pesanan" walau dialog berada di luar form.
        $this->assertMatchesRegularExpression('/<input(?=[^>]*name="metode_bayar")(?=[^>]*value="tunai")(?=[^>]*checked)(?=[^>]*form="pesanan")[^>]*>/', $respons->getContent());
        $this->assertMatchesRegularExpression('/<input(?=[^>]*name="uang_diterima")(?=[^>]*form="pesanan")(?=[^>]*data-s-bayar-uang)[^>]*>/', $respons->getContent());
        $this->assertMatchesRegularExpression('/<button(?=[^>]*type="submit")(?=[^>]*form="pesanan")(?=[^>]*data-s-bayar-kirim)[^>]*>/', $respons->getContent());
        $respons
            ->assertSee('id="dialog-bayar"', false)
            ->assertSee('data-s-bayar', false)
            ->assertSeeInOrder(['Tunai', 'QRIS', 'Transfer'])
            ->assertSeeText('Cek uang sudah masuk sebelum menyimpan.')
            ->assertSee('data-s-bayar-kirim', false)
            ->assertSee('data-bs-target="#dialog-kamera"', false)
            ->assertSee('aria-label="Scan barcode dengan kamera"', false)
            ->assertSee('id="dialog-kamera"', false)
            ->assertSeeText('Bunyi bip saat barang terbaca');
    }

    public function test_tunai_menyimpan_uang_diterima_dan_dialog_menampilkan_kembalian(): void
    {
        $this->jual(['metode_bayar' => 'tunai', 'uang_diterima' => 'Rp50.000'])->assertRedirect(route('jual'));

        $p = $this->penjualanTerakhir();
        $this->assertSame([46_000, 'tunai', 50_000, 4_000, $this->toko['pekerja']->id], [$p->total, $p->metode_bayar, $p->uang_diterima, $p->kembalian(), $p->dicatat_oleh]);
        $this->assertEquals(23, (float) $this->beras->fresh()->stok_jual);
        $this->assertStokKonsisten();

        $this->actingAs($this->toko['pekerja'])->get(route('jual'))
            ->assertSeeText('Rp46.000, 3 barang. Stok sudah dikurangi.')
            ->assertSeeText('Tunai. Uang diterima Rp50.000, kembalian Rp4.000.')
            ->assertSeeText('Cetak struk')
            ->assertSee('href="'.route('penjualan.struk', $p).'"', false);
    }

    public function test_uang_pas_kembalian_nol(): void
    {
        $this->jual(['metode_bayar' => 'tunai', 'uang_diterima' => '46000']);
        $this->assertSame([46_000, 0], [$this->penjualanTerakhir()->uang_diterima, $this->penjualanTerakhir()->kembalian()]);
    }

    public function test_tunai_uang_kurang_ditolak_memakai_total_dari_database(): void
    {
        // Peramban mengira total Rp40.000 (harga lama) dan mengirim harga palsu; server menghitung Rp46.000.
        $respons = $this->jual(['metode_bayar' => 'tunai', 'uang_diterima' => '40000', 'total' => '40000'],
            [['barang_id' => $this->beras->id, 'jumlah' => 2, 'harga_satuan' => 1], ['barang_id' => $this->minyak->id, 'jumlah' => 1]]);

        $respons->assertRedirect(route('jual'))
            ->assertSessionHasErrors(['uang_diterima' => 'Uang kurang Rp6.000. Total Rp46.000.']);
        $this->assertNull($this->penjualanTerakhir());
        $this->assertEquals(25, (float) $this->beras->fresh()->stok_jual);
        $this->assertStokKonsisten();
    }

    public function test_dialog_bayar_dibuka_lagi_dengan_pesan_galat_dan_isian_lama(): void
    {
        $this->jual(['metode_bayar' => 'tunai', 'uang_diterima' => '40000']);

        $this->actingAs($this->toko['pekerja'])->get(route('jual'))
            ->assertSee('id="dialog-bayar"', false)
            ->assertSeeInOrder(['id="dialog-bayar"', 'data-s-modal-buka'], false)
            ->assertSeeText('Uang kurang Rp6.000. Total Rp46.000.')
            ->assertSee('value="40000"', false);
    }

    public function test_harga_berubah_setelah_halaman_dibuka_uang_lama_ditolak(): void
    {
        $this->minyak->update(['harga_jual' => 20_000]); // total jadi Rp48.000

        $this->jual(['metode_bayar' => 'tunai', 'uang_diterima' => '46000'])
            ->assertSessionHasErrors(['uang_diterima' => 'Uang kurang Rp2.000. Total Rp48.000.']);
        $this->assertNull($this->penjualanTerakhir());
    }

    public function test_validasi_metode_dan_uang(): void
    {
        $kasus = [
            [[], 'metode_bayar', 'Pilih metode bayar: Tunai, QRIS, atau Transfer.'],
            [['metode_bayar' => 'kartu'], 'metode_bayar', 'Pilih metode bayar: Tunai, QRIS, atau Transfer.'],
            [['metode_bayar' => 'tunai'], 'uang_diterima', 'Isi uang yang diterima dari pembeli.'],
            [['metode_bayar' => 'tunai', 'uang_diterima' => '  '], 'uang_diterima', 'Isi uang yang diterima dari pembeli.'],
            [['metode_bayar' => 'tunai', 'uang_diterima' => '9999999999999'], 'uang_diterima', 'Uang diterima harus angka rupiah, mis. 50.000.'],
        ];
        foreach ($kasus as [$bayar, $kolom, $pesan]) {
            $this->jual($bayar)->assertSessionHasErrors([$kolom => $pesan]);
        }
        $this->assertNull($this->penjualanTerakhir());
    }

    public function test_qris_dan_transfer_uang_diterima_sama_dengan_total(): void
    {
        $this->jual(['metode_bayar' => 'qris', 'uang_diterima' => '1']);
        $this->assertSame(['qris', 46_000, null], [$this->penjualanTerakhir()->metode_bayar, $this->penjualanTerakhir()->uang_diterima, $this->penjualanTerakhir()->kembalian()]);
        $this->actingAs($this->toko['pekerja'])->get(route('jual'))->assertSeeText('Dibayar dengan QRIS.');

        $this->jual(['metode_bayar' => 'transfer']);
        $this->assertSame(['transfer', 46_000], [$this->penjualanTerakhir()->metode_bayar, $this->penjualanTerakhir()->uang_diterima]);
    }

    public function test_stok_kurang_tetap_berjalan_dan_isian_bayar_ikut_tetap_catat(): void
    {
        $item = [['barang_id' => $this->beras->id, 'jumlah' => 30]]; // stok 25 kg, total Rp420.000

        $this->jual(['metode_bayar' => 'tunai', 'uang_diterima' => '500000'], $item)->assertSessionHas('stok_kurang');
        $this->assertNull($this->penjualanTerakhir());

        // Dialog "Tetap catat?" terbuka; dialog Bayar tidak dibuka bersamaan, isiannya tetap ada untuk dikirim ulang.
        $this->actingAs($this->toko['pekerja'])->get(route('jual'))
            ->assertSee('id="dialog-stok-kurang"', false)
            ->assertSee('value="500000"', false)
            ->assertSee('name="tetap_catat" value="1"', false);

        $this->jual(['metode_bayar' => 'tunai', 'uang_diterima' => '500000', 'tetap_catat' => '1'], $item);
        $p = $this->penjualanTerakhir();
        $this->assertSame([420_000, 'tunai', 500_000, 80_000], [$p->total, $p->metode_bayar, $p->uang_diterima, $p->kembalian()]);
        $this->assertEquals(-5, (float) $this->beras->fresh()->stok_jual);
        $this->assertStokKonsisten();
    }

    public function test_penjualan_lama_tanpa_metode_tetap_null(): void
    {
        $p = app(StokService::class)->simpanPenjualan($this->toko['pemilik'], [['barang_id' => $this->beras->id, 'jumlah' => 1]]);

        $this->assertNull($p->metode_bayar);
        $this->assertNull($p->uang_diterima);
        $this->assertSame('–', $p->teksMetode());
        $this->assertNull($p->kembalian());
    }

    // ---------------------------------------------------------------- Rincian per metode

    private function siapkanPenjualanBeragam(): void
    {
        $stok = app(StokService::class);
        $o = $this->toko['pekerja'];
        $satu = fn (Barang $b, $n) => [['barang_id' => $b->id, 'jumlah' => $n]];

        $stok->simpanPenjualan($o, $satu($this->beras, 2), false, 'tunai', 30_000);       // Rp28.000
        $stok->simpanPenjualan($o, $satu($this->minyak, 1), false, 'tunai', 20_000);      // Rp18.000
        $stok->simpanPenjualan($o, $satu($this->minyak, 2), false, 'qris');               // Rp36.000
        $stok->simpanPenjualan($o, $satu($this->beras, 1), false, 'transfer');            // Rp14.000
        $stok->simpanPenjualan($o, $satu($this->beras, 3));                               // Rp42.000, belum tercatat
        $batal = $stok->simpanPenjualan($o, $satu($this->minyak, 5), false, 'tunai', 100_000);
        $stok->batalkanPenjualan($batal, $this->toko['pemilik']);                         // tidak dihitung

        Carbon::setTestNow(Carbon::parse('2026-12-06 12:00'));
        $stok->simpanPenjualan($o, $satu($this->minyak, 1), false, 'qris');               // kemarin
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:42:00'));

        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, [], 100);
        $stok->simpanPenjualan($lain['pemilik'], $satu($barangLain, 10), false, 'tunai', 1_000_000);
    }

    public function test_rekap_dan_cetak_menampilkan_rincian_per_metode(): void
    {
        $this->siapkanPenjualanBeragam();

        $respons = $this->actingAs($this->toko['pemilik'])->get(route('rekap'))->assertOk();
        $this->assertSame([
            ['kunci' => 'tunai', 'label' => 'Tunai', 'total' => 46_000, 'transaksi' => 2],
            ['kunci' => 'qris', 'label' => 'QRIS', 'total' => 36_000, 'transaksi' => 1],
            ['kunci' => 'transfer', 'label' => 'Transfer', 'total' => 14_000, 'transaksi' => 1],
            ['kunci' => 'belum', 'label' => 'Belum tercatat', 'total' => 42_000, 'transaksi' => 1],
        ], $respons->viewData('perMetode'));
        $respons->assertSeeInOrder(['Pembayaran', 'Tunai', 'Rp46.000', '2 transaksi', 'QRIS', 'Rp36.000', 'Transfer', 'Rp14.000', 'Belum tercatat', 'Rp42.000']);

        // Jumlah semua metode = penjualan hari itu (satu rumus dengan kartu Penjualan).
        $this->assertSame(138_000, array_sum(array_column($respons->viewData('perMetode'), 'total')));
        $this->assertSame('Rp138.000', collect($respons->viewData('stat'))->firstWhere('label', 'Penjualan')['nilai']);

        $kemarin = $this->actingAs($this->toko['pemilik'])->get(route('rekap', ['tanggal' => '2026-12-06']))->viewData('perMetode');
        $this->assertSame([0, 18_000, 0], array_column(array_slice($kemarin, 0, 3), 'total'));
        $this->assertCount(3, $kemarin); // tanpa "Belum tercatat" bila tidak ada

        $this->actingAs($this->toko['pemilik'])->get(route('rekap.cetak'))->assertOk()
            ->assertSeeInOrder(['Ringkasan uang', 'Pembayaran', 'Tunai', 'Rp46.000', 'QRIS', 'Rp36.000', 'Transfer', 'Rp14.000', 'Belum tercatat', 'Rp42.000', 'Paling sering dibeli']);
    }

    public function test_beranda_menampilkan_pembayaran_hari_ini(): void
    {
        $this->siapkanPenjualanBeragam();

        $respons = $this->actingAs($this->toko['pemilik'])->get(route('beranda'))->assertOk();
        $this->assertSame([46_000, 36_000, 14_000, 42_000], array_column($respons->viewData('perMetode'), 'total'));
        $this->assertSame(['Tunai', 'QRIS', 'Transfer', 'Belum tercatat'], array_column($respons->viewData('perMetode'), 'label'));
        $respons->assertSeeInOrder(['Penjualan hari ini', 'Pembayaran hari ini', 'Tunai', 'Rp46.000', 'QRIS', 'Rp36.000',
            'Transfer', 'Rp14.000', 'Belum tercatat', 'Rp42.000', 'Penjualan 7 hari terakhir']);

        // Tahap 9: jumlah semua metode = kartu "Penjualan hari ini" (penjualan dibatalkan, kemarin, dan toko lain tidak ikut).
        $jumlah = array_sum(array_column($respons->viewData('perMetode'), 'total'));
        $this->assertSame(138_000, $jumlah);
        $this->assertSame(\App\Support\Rupiah::tampil($jumlah), $respons->viewData('stat')['penjualan']['nilai']);
    }

    // ---------------------------------------------------------------- Pesanan online selesai

    public function test_pesanan_online_selesai_dengan_metode_bayar(): void
    {
        $p = $this->buatPesanan($this->toko, [[$this->beras, 2], [$this->minyak, 1]], Pesanan::SIAP);

        $this->actingAs($this->toko['pekerja'])->get(route('pesanan.show', $p))
            ->assertSee('id="dialog-bayar"', false)
            ->assertSeeText('Pembayaran pesanan')
            ->assertSee('data-total="46000"', false)
            ->assertSee('form="form-status-pesanan"', false)
            ->assertSee('data-bs-target="#dialog-bayar"', false);

        $this->actingAs($this->toko['pekerja'])->post(route('pesanan.selesai', $p), [])
            ->assertSessionHasErrors(['metode_bayar' => 'Pilih metode bayar: Tunai, QRIS, atau Transfer.']);
        $this->actingAs($this->toko['pekerja'])->post(route('pesanan.selesai', $p), ['metode_bayar' => 'tunai', 'uang_diterima' => '45000'])
            ->assertSessionHasErrors(['uang_diterima' => 'Uang kurang Rp1.000. Total Rp46.000.']);
        $this->assertSame(Pesanan::SIAP, $p->fresh()->status);
        $this->assertNull($this->penjualanTerakhir());

        $this->actingAs($this->toko['pekerja'])->post(route('pesanan.selesai', $p), ['metode_bayar' => 'tunai', 'uang_diterima' => '50.000'])
            ->assertSessionHas('pesanan_kabar');
        $jual = Penjualan::findOrFail($p->fresh()->penjualan_id);
        $this->assertSame([46_000, 'tunai', 50_000, 4_000], [$jual->total, $jual->metode_bayar, $jual->uang_diterima, $jual->kembalian()]);
        $this->assertStokKonsisten();

        $this->actingAs($this->toko['pekerja'])->get(route('pesanan.show', $p))
            ->assertSeeText('Tunai. Uang diterima Rp50.000, kembalian Rp4.000.')
            ->assertSee('href="'.route('penjualan.struk', $jual).'"', false)
            ->assertDontSee('id="dialog-bayar"', false);
    }

    // ---------------------------------------------------------------- Struk

    public function test_struk_berisi_toko_penjualan_dan_pembayaran(): void
    {
        $this->toko['toko']->update(['no_whatsapp' => '081234560000']);
        $this->jual(['metode_bayar' => 'tunai', 'uang_diterima' => '50000']);
        $p = $this->penjualanTerakhir();
        $nomor = 'J-'.str_pad((string) $p->id, 6, '0', STR_PAD_LEFT);

        $this->actingAs($this->toko['pekerja'])->get(route('penjualan.struk', $p))->assertOk()
            ->assertSee('<title>Struk '.$nomor.' | SMITH</title>', false)
            ->assertSeeInOrder(['Toko Berkah Jaya', 'Pasar Sentral, Blok B no. 12', 'WA 0812 3456 0000',
                'Tanggal', '7 Des 2026, 10.42 WIB', 'No.', $nomor, 'Kasir', 'kasir1',
                'Beras', '2 kg x Rp14.000', 'Rp28.000', 'Minyak goreng', '1 botol x Rp18.000', 'Rp18.000',
                'Total', 'Rp46.000', 'Metode', 'Tunai', 'Uang diterima', 'Rp50.000', 'Kembalian', 'Rp4.000', 'Terima kasih'])
            ->assertDontSeeText('kasir1.berkah-jaya')
            ->assertDontSeeText('DIBATALKAN')
            ->assertSee('data-s-cetak', false)
            ->assertSeeText('Cetak struk')
            ->assertDontSee('class="s-samping"', false);
    }

    public function test_struk_penjualan_dibatalkan_dan_penjualan_lama(): void
    {
        $this->toko['toko']->update(['no_whatsapp' => '08xx xxxx xxxx']);
        $lama = app(StokService::class)->simpanPenjualan($this->toko['pemilik'], [['barang_id' => $this->beras->id, 'jumlah' => 1]]);
        app(StokService::class)->batalkanPenjualan($lama, $this->toko['pemilik']);

        $this->actingAs($this->toko['pemilik'])->get(route('penjualan.struk', $lama))->assertOk()
            ->assertSeeText('DIBATALKAN')
            ->assertSeeText('Penjualan ini dibatalkan 10.42. Stok sudah dikembalikan.')
            ->assertSeeInOrder(['Metode', '–', 'Uang diterima', '–', 'Kembalian', '–'])
            ->assertDontSeeText('WA 08xx');
    }

    public function test_struk_untuk_pemilik_dan_pekerja_toko_itu_toko_lain_404(): void
    {
        // Penjualan yang dicatat pemilik tetap bisa dicetak pekerja toko yang sama.
        $p = app(StokService::class)->simpanPenjualan($this->toko['pemilik'], [['barang_id' => $this->beras->id, 'jumlah' => 1]], false, 'qris');
        $this->actingAs($this->toko['pekerja'])->get(route('penjualan.struk', $p))->assertOk()->assertSeeText($this->toko['pemilik']->namaPendek());

        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, ['nama' => 'Barang rahasia'], 10);
        $asing = app(StokService::class)->simpanPenjualan($lain['pemilik'], [['barang_id' => $barangLain->id, 'jumlah' => 1]], false, 'qris');

        $this->actingAs($this->toko['pekerja'])->get(route('penjualan.struk', $asing))->assertNotFound()->assertDontSeeText('Barang rahasia');
        $this->actingAs($this->toko['pemilik'])->get(route('penjualan.struk', $asing))->assertNotFound();
        $this->actingAs($this->toko['pemilik'])->get('/penjualan/999999/struk')->assertNotFound();

        auth()->logout();
        $this->get(route('penjualan.struk', $p))->assertRedirect(route('masuk'));
    }
}
