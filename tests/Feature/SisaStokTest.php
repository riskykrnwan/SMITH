<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Satuan;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Layar Sisa stok (layar/stok.md): urutan, status, Keputusan 2 dan 3, saring, peran. */
class SisaStokTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    protected function setUp(): void
    {
        parent::setUp();
        $this->toko = $this->buatToko();
        $t = $this->toko;
        $bal = Satuan::create(['toko_id' => $t['toko']->id, 'nama' => 'bal', 'jenis' => 'beli']);
        $bungkus = Satuan::create(['toko_id' => $t['toko']->id, 'nama' => 'bungkus', 'jenis' => 'jual']);

        // Data contoh (data-contoh.md), dibuat urut id beras, minyak, gula, air supaya urutan tampil benar-benar diurutkan.
        $this->buatBarang($t, ['nama' => 'Beras', 'satuan_beli_id' => $t['satuan']['karung']->id, 'satuan_jual_id' => $t['satuan']['kg']->id,
            'isi_per_satuan_beli' => 25, 'harga_jual' => 14_000, 'batas_pesan' => 2], 25);
        $this->buatBarang($t, ['nama' => 'Minyak goreng'], 36);
        $this->buatBarang($t, ['nama' => 'Gula pasir', 'satuan_beli_id' => $bal->id, 'satuan_jual_id' => $bungkus->id,
            'isi_per_satuan_beli' => 20, 'harga_jual' => 17_000, 'batas_pesan' => 2], 80);
        $this->buatBarang($t, ['nama' => 'Air mineral', 'satuan_beli_id' => $t['satuan']['dus']->id,
            'isi_per_satuan_beli' => 24, 'harga_jual' => 4_000, 'batas_pesan' => 3]);
    }

    public function test_pemilik_melihat_kondisi_dan_tabel_urut_paling_mendesak(): void
    {
        $this->actingAs($this->toko['pemilik'])->get(route('stok.index'))
            ->assertOk()
            ->assertSee('Sisa stok')
            ->assertSee('Dihitung otomatis dari penjualan, barang masuk, dan penyesuaian.')
            ->assertSee('Buat pesan ke pemasok')
            ->assertSee(route('pesan-pemasok'), false)
            // Kartu kondisi
            ->assertSee('Kondisi stok hari ini')
            ->assertSee('4 barang')
            ->assertSee('3 perlu dipesan')
            ->assertSee('Air mineral, minyak goreng, beras')
            ->assertSee('aria-label="Dari 4 barang: 1 aman, 2 menipis, 1 habis"', false)
            ->assertSeeInOrder(['Aman', '1 barang', 'Menipis', '2 barang', 'Habis', '1 barang'])
            // Segmen
            ->assertSee('Semua 4')
            ->assertSee('Perlu dipesan 3')
            // Habis, lalu Menipis dengan kekurangan terbesar dulu (minyak kurang 2 karton, beras 1 karung), lalu Aman.
            ->assertSeeInOrder(['<tbody>', 'Air mineral', 'Minyak goreng', 'Beras', 'Gula pasir', '</tbody>'], false)
            ->assertSeeInOrder(['Air mineral', '0 dus', '0 botol', '3 dus', 'Habis'])
            ->assertSeeInOrder(['Minyak goreng', '3 karton', '36 botol', '5 karton', 'Menipis'])
            ->assertSeeInOrder(['Beras', '1 karung', '25 kg', '2 karung', 'Menipis'])
            ->assertSeeInOrder(['Gula pasir', '4 bal', '80 bungkus', '2 bal', 'Aman']);
    }

    public function test_daftar_hp_berisi_setara_dan_batas_dan_menuju_riwayat(): void
    {
        $minyak = Barang::where('nama', 'Minyak goreng')->sole();

        $this->actingAs($this->toko['pemilik'])->get(route('stok.index'))
            ->assertSee('36 botol, batas 5 karton')
            ->assertSee('<a href="'.route('stok.riwayat', $minyak).'" class="s-baris-hp__isi">', false)
            ->assertSee('aria-label="Riwayat minyak goreng"', false);
    }

    public function test_sisa_tidak_habis_dibagi_tampil_satuan_beli_ditambah_satuan_jual(): void
    {
        // Keputusan 2: 40 botol, isi 12 per karton = "3 karton 4 botol", Setara "40 botol".
        $minyak = Barang::where('nama', 'Minyak goreng')->sole();
        app(StokService::class)->simpanBarangMasuk($this->toko['pemilik'], $this->toko['pemasok']->id, now(), null, [
            ['barang_id' => $minyak->id, 'satuan_id' => $this->toko['satuan']['botol']->id, 'jumlah' => 4, 'harga_satuan' => 0],
        ]);

        $this->actingAs($this->toko['pemilik'])->get(route('stok.index'))
            ->assertSeeInOrder(['Minyak goreng', '3 karton 4 botol', '40 botol', '5 karton', 'Menipis']);
    }

    public function test_stok_minus_tampil_habis_dan_ditandai_perlu_dicek(): void
    {
        $air = Barang::where('nama', 'Air mineral')->sole();
        app(StokService::class)->simpanPenjualan($this->toko['pekerja'], [['barang_id' => $air->id, 'jumlah' => 2]], tetapCatat: true);

        $this->actingAs($this->toko['pekerja'])->get(route('stok.index'))
            ->assertSeeInOrder(['Air mineral', '0 dus', '-2 botol', '3 dus', 'Habis', 'Perlu dicek'])
            ->assertSee('-2 botol, batas 3 dus')
            ->assertSee('aria-label="Dari 4 barang: 1 aman, 2 menipis, 1 habis"', false);
    }

    public function test_saring_perlu_dipesan_hanya_menampilkan_menipis_dan_habis(): void
    {
        $html = $this->actingAs($this->toko['pemilik'])->get(route('stok.index', ['saring' => 'pesan']))
            ->assertOk()
            ->assertSee('href="'.route('stok.index', ['saring' => 'pesan']).'" class="s-segmen__item"  aria-current="page"', false)
            ->getContent();

        // Semua baris tetap dikirim (penyaringan tanpa muat ulang); baris Aman disembunyikan.
        $this->assertMatchesRegularExpression('/<tr data-perlu-pesan="0"\s+hidden/', $html);
        $this->assertDoesNotMatchRegularExpression('/<tr data-perlu-pesan="1"\s+hidden/', $html);
        $this->assertSame(3, preg_match_all('/<tr data-perlu-pesan="1"/', $html));
    }

    public function test_saring_semua_adalah_bawaan_dan_nilai_lain_diabaikan(): void
    {
        $html = $this->actingAs($this->toko['pemilik'])->get(route('stok.index', ['saring' => '<script>']))->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/<tr data-perlu-pesan="\d"\s+hidden/', $html);
        $this->assertStringNotContainsString('<script>"', $html);
    }

    public function test_pekerja_melihat_layar_yang_sama_tanpa_tombol_pesan_dan_tanpa_harga(): void
    {
        $respons = $this->actingAs($this->toko['pekerja'])->get(route('stok.index'))
            ->assertOk()
            ->assertSee('3 perlu dipesan')
            ->assertSeeInOrder(['Air mineral', 'Minyak goreng', 'Beras', 'Gula pasir'])
            ->assertDontSee('Buat pesan ke pemasok')
            ->assertDontSee(route('pesan-pemasok'), false);
        $this->assertTanpaRupiah($respons);
    }

    public function test_barang_toko_lain_dan_barang_terhapus_tidak_tampil(): void
    {
        $lain = $this->buatToko();
        $this->buatBarang($lain, ['nama' => 'Barang toko sebelah'], 10);
        Barang::where('nama', 'Gula pasir')->sole()->delete();

        $this->actingAs($this->toko['pemilik'])->get(route('stok.index'))
            ->assertDontSee('Barang toko sebelah')
            ->assertDontSee('Gula pasir')
            ->assertSee('3 barang')
            ->assertSee('Semua 3');
    }

    public function test_toko_tanpa_barang_menampilkan_keadaan_kosong(): void
    {
        $baru = $this->buatToko();

        $this->actingAs($baru['pemilik'])->get(route('stok.index'))
            ->assertOk()
            ->assertSee('0 barang')
            ->assertSee('Belum ada barang')
            ->assertDontSee('perlu dipesan</strong>', false)
            ->assertDontSee('role="img"', false);
    }

    public function test_lencana_menu_sama_dengan_jumlah_perlu_dipesan(): void
    {
        $this->actingAs($this->toko['pemilik'])->get(route('stok.index'))
            ->assertSee('Perlu dipesan 3')
            ->assertSee('<span class="s-lencana s-nav__lencana" aria-hidden="true">3</span>', false);
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('stok.index'))->assertRedirect(route('masuk'));
    }
}
