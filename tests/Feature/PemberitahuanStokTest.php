<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Pemberitahuan;
use App\Models\Pengguna;
use App\Models\Penyesuaian;
use App\Models\Scopes\TokoScope;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Pemberitahuan stok menipis dan habis otomatis (layar/pemberitahuan.md, database.md "pemberitahuan"):
 * pemicu di StokService, penerima, isi, lonceng, dan batas akses. Data uji.
 *
 * Barang uji: minyak goreng, karton isi 12 botol, batas pesan 5 karton (Menipis di bawah 60 botol).
 */
class PemberitahuanStokTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private Pemasok $agen;

    private Pengguna $akunAgen;

    private Barang $minyak;

    protected function setUp(): void
    {
        parent::setUp();

        $this->toko = $this->buatToko();
        $this->toko['toko']->update(['nama' => 'Toko Berkah Jaya', 'slug' => 'berkah-jaya']);
        $this->agen = $this->toko['pemasok'];
        $this->agen->update(['nama' => 'Agen Sembako Maju']);
        $this->agen->forceFill(['kabari_otomatis' => true])->save();
        $this->akunAgen = Pengguna::factory()->pemasok()->create([
            'toko_id' => $this->toko['toko']->id, 'pemasok_id' => $this->agen->id,
            'nama' => 'Agen Sembako Maju', 'nama_pengguna' => 'agen.berkah-jaya',
        ]);
        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 72);
    }

    private function jual(string|int $jumlah, ?Barang $barang = null, ?array $toko = null): void
    {
        $toko ??= $this->toko;
        app(StokService::class)->simpanPenjualan($toko['pekerja'], [['barang_id' => ($barang ?? $this->minyak)->id, 'jumlah' => $jumlah]], true);
    }

    private function untuk(Pengguna $p)
    {
        return Pemberitahuan::withoutGlobalScope(TokoScope::class)->where('pengguna_id', $p->id)->orderBy('id');
    }

    // ---------------------------------------------------------------- Pemicu

    public function test_aman_ke_menipis_membuat_tepat_satu_pemberitahuan_dan_penjualan_berikutnya_tidak(): void
    {
        $this->jual(6);   // 66 botol: masih Aman
        $this->assertSame(0, Pemberitahuan::withoutGlobalScope(TokoScope::class)->count());

        $this->jual(10);  // 56 botol: Menipis
        $this->assertSame(1, $this->untuk($this->toko['pemilik'])->count());
        $this->assertSame(1, $this->untuk($this->akunAgen)->count());
        $this->assertSame(Pemberitahuan::STOK_MENIPIS, $this->untuk($this->toko['pemilik'])->first()->jenis);

        $this->jual(5);   // 51 botol: masih Menipis
        $this->jual(1);
        $this->assertSame(1, $this->untuk($this->toko['pemilik'])->count());
        $this->assertSame(1, $this->untuk($this->akunAgen)->count());
        $this->assertSame('menipis', $this->minyak->fresh()->status_diberitahukan);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_menipis_ke_habis_lalu_naik_ke_aman_dan_turun_lagi_memberitahukan_lagi(): void
    {
        $this->jual(16);  // 56: Menipis
        $this->jual(56);  // 0: Habis
        $this->assertSame([Pemberitahuan::STOK_MENIPIS, Pemberitahuan::STOK_HABIS],
            $this->untuk($this->toko['pemilik'])->pluck('jenis')->all());
        $this->assertSame('Minyak goreng habis. Agen Sembako Maju sudah dikabari.', $this->untuk($this->toko['pemilik'])->get()->last()->isi);

        // Masih habis (stok minus, Keputusan 3): tidak ada pemberitahuan baru.
        $this->jual(2);
        $this->assertSame(2, $this->untuk($this->toko['pemilik'])->count());

        // Barang masuk 6 karton: 70 botol, Aman. Siklus mulai lagi.
        app(StokService::class)->simpanBarangMasuk($this->toko['pemilik'], $this->agen->id, '2026-12-02', 'N-1', [
            ['barang_id' => $this->minyak->id, 'satuan_id' => $this->toko['satuan']['karton']->id, 'jumlah' => 6, 'harga_satuan' => 195_000],
        ]);
        $this->assertNull($this->minyak->fresh()->status_diberitahukan);

        $this->jual(20);  // 50: Menipis lagi
        $this->assertSame([Pemberitahuan::STOK_MENIPIS, Pemberitahuan::STOK_HABIS, Pemberitahuan::STOK_MENIPIS],
            $this->untuk($this->toko['pemilik'])->pluck('jenis')->all());
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_habis_naik_ke_menipis_lalu_habis_lagi_memberitahukan_habis_lagi(): void
    {
        $this->jual(72);  // Aman ke Habis langsung: satu pemberitahuan "habis"
        $this->assertSame([Pemberitahuan::STOK_HABIS], $this->untuk($this->toko['pemilik'])->pluck('jenis')->all());

        app(StokService::class)->simpanPenyesuaian($this->toko['pemilik'], $this->minyak->id, Penyesuaian::HITUNG_ULANG, 12);
        $this->assertSame('menipis', $this->minyak->fresh()->status_diberitahukan);

        $this->jual(3);   // masih Menipis: tidak ada
        $this->jual(9);   // Habis lagi
        $this->assertSame([Pemberitahuan::STOK_HABIS, Pemberitahuan::STOK_HABIS], $this->untuk($this->toko['pemilik'])->pluck('jenis')->all());
    }

    public function test_barang_baru_yang_sudah_menipis_sejak_awal_tidak_diberitahukan_saat_penjualan_pertama(): void
    {
        $gula = $this->buatBarang($this->toko, ['nama' => 'Gula pasir'], 24);  // 2 karton, batas 5: Menipis sejak awal
        $this->jual(1, $gula);
        $this->assertSame(0, Pemberitahuan::withoutGlobalScope(TokoScope::class)->count());
    }

    public function test_retur_rusak_dan_hitung_ulang_yang_menurunkan_stok_ikut_diperiksa(): void
    {
        app(StokService::class)->simpanPenyesuaian($this->toko['pemilik'], $this->minyak->id, Penyesuaian::RUSAK, 20, 'Botol bocor');
        $this->assertSame([Pemberitahuan::STOK_MENIPIS], $this->untuk($this->toko['pemilik'])->pluck('jenis')->all());

        app(StokService::class)->simpanPenyesuaian($this->toko['pemilik'], $this->minyak->id, Penyesuaian::HITUNG_ULANG, 0);
        $this->assertSame([Pemberitahuan::STOK_MENIPIS, Pemberitahuan::STOK_HABIS], $this->untuk($this->toko['pemilik'])->pluck('jenis')->all());
    }

    public function test_pembatalan_penjualan_yang_mengembalikan_stok_ke_aman_memulai_siklus_lagi(): void
    {
        $penjualan = app(StokService::class)->simpanPenjualan($this->toko['pemilik'], [['barang_id' => $this->minyak->id, 'jumlah' => 20]]);
        $this->assertSame(1, $this->untuk($this->toko['pemilik'])->count());

        app(StokService::class)->batalkanPenjualan($penjualan, $this->toko['pemilik']);
        $this->assertNull($this->minyak->fresh()->status_diberitahukan);

        $this->jual(20);
        $this->assertSame(2, $this->untuk($this->toko['pemilik'])->count());
    }

    // ---------------------------------------------------------------- Penerima dan isi

    public function test_isi_pemberitahuan_pemasok_dan_pemilik(): void
    {
        $this->jual(66);  // 6 botol = 0,5 karton

        $agen = $this->untuk($this->akunAgen)->sole();
        $this->assertSame(['Toko Berkah Jaya', 'Minyak goreng menipis, sisa 6 botol (0,5 karton). Disarankan kirim 5 karton (batas pesan toko).'],
            [$agen->judul, $agen->isi]);
        $this->assertSame($this->toko['toko']->id, $agen->toko_id);

        $pemilik = $this->untuk($this->toko['pemilik'])->sole();
        $this->assertSame(['Stok menipis', 'Minyak goreng menipis, sisa 6 botol (0,5 karton). Agen Sembako Maju sudah dikabari.'],
            [$pemilik->judul, $pemilik->isi]);

        // Pekerja tidak mendapat pemberitahuan stok.
        $this->assertSame(0, $this->untuk($this->toko['pekerja'])->count());
    }

    public function test_teks_sisa_dalam_satuan_jual_dan_beli(): void
    {
        $this->jual(32);  // 40 botol: tidak pas setengah karton
        $this->assertStringContainsString('sisa 40 botol (3 karton 4 botol).', $this->untuk($this->toko['pemilik'])->sole()->isi);

        $beras = $this->buatBarang($this->toko, ['nama' => 'Beras', 'pemasok_id' => null], 60);
        $this->jual(55, $beras);  // 5 botol: kurang dari 1 karton, tidak pas
        $this->assertStringContainsString('Beras menipis, sisa 5 botol (kurang dari 1 karton).', $this->untuk($this->toko['pemilik'])->get()->last()->isi);
    }

    public function test_kabari_otomatis_mati_pemasok_tidak_dapat_pemilik_tetap_dapat(): void
    {
        $this->agen->forceFill(['kabari_otomatis' => false])->save();
        $this->jual(20);

        $this->assertSame(0, $this->untuk($this->akunAgen)->count());
        $this->assertSame('Minyak goreng menipis, sisa 52 botol (4 karton 4 botol).', $this->untuk($this->toko['pemilik'])->sole()->isi);
    }

    public function test_akun_pemasok_nonaktif_atau_belum_ada_tidak_dikabari(): void
    {
        $this->akunAgen->update(['status' => 'nonaktif']);
        $this->jual(20);
        $this->assertSame(0, $this->untuk($this->akunAgen)->count());
        $this->assertStringNotContainsString('sudah dikabari', $this->untuk($this->toko['pemilik'])->sole()->isi);

        // Pemasok tanpa akun.
        $tanpaAkun = Pemasok::create(['toko_id' => $this->toko['toko']->id, 'nama' => 'Distributor Minuman']);
        $tanpaAkun->forceFill(['kabari_otomatis' => true])->save();
        $air = $this->buatBarang($this->toko, ['nama' => 'Air mineral', 'pemasok_id' => $tanpaAkun->id], 72);
        $this->jual(20, $air);
        $this->assertSame(2, $this->untuk($this->toko['pemilik'])->count());
        $this->assertSame(2, Pemberitahuan::withoutGlobalScope(TokoScope::class)->count());
    }

    public function test_barang_tanpa_pemasok_hanya_pemilik_yang_dikabari(): void
    {
        $gula = $this->buatBarang($this->toko, ['nama' => 'Gula pasir', 'pemasok_id' => null], 72);
        $this->jual(72, $gula);

        $this->assertSame(0, $this->untuk($this->akunAgen)->count());
        $this->assertSame(['Stok habis', 'Gula pasir habis.'], [$this->untuk($this->toko['pemilik'])->sole()->judul, $this->untuk($this->toko['pemilik'])->sole()->isi]);
    }

    // ---------------------------------------------------------------- Lonceng dan daftar

    public function test_lonceng_menampilkan_jumlah_belum_dibaca_dan_membuka_form_kiriman_dengan_saran(): void
    {
        $this->jual(66);
        $kabar = $this->untuk($this->akunAgen)->sole();

        $this->actingAs($this->akunAgen)->get(route('pemasok-saya.stok'))->assertOk()
            ->assertSee('data-s-lonceng-angka>1</span>', false)
            ->assertSee('aria-label="Pemberitahuan: 1 pemberitahuan belum dibaca"', false)
            ->assertSeeText('Disarankan kirim 5 karton (batas pesan toko).');

        $this->post(route('pemberitahuan.buka', $kabar->id))
            ->assertRedirect(route('pemasok-saya.kirim', ['barang' => $this->minyak->id]));
        $this->assertNotNull($kabar->fresh()->dibaca_pada);

        $this->get(route('pemasok-saya.kirim', ['barang' => $this->minyak->id]))->assertOk()
            ->assertSee('id="barang-saran"', false)
            ->assertSee('value="5" id="isian-item-'.$this->minyak->id.'-jumlah"', false)
            ->assertSee('aria-label="Pemberitahuan: tidak ada yang baru"', false)
            ->assertDontSee('data-s-lonceng-angka', false);
    }

    public function test_pemilik_membuka_pemberitahuan_ke_pesan_pemasok_dan_tandai_semua_dibaca(): void
    {
        $this->jual(20);
        $this->jual(60);
        $milik = $this->untuk($this->toko['pemilik'])->get();

        $this->actingAs($this->toko['pemilik'])->get(route('pemberitahuan'))->assertOk()
            ->assertSeeText('2 belum dibaca.')
            ->assertSeeInOrder(['Stok habis', 'Minyak goreng habis.', 'Stok menipis', 'Minyak goreng menipis']);

        $this->post(route('pemberitahuan.buka', $milik->first()->id))->assertRedirect(route('pesan-pemasok'));
        $this->post(route('pemberitahuan.baca-semua'))->assertRedirect();
        $this->assertSame(0, $this->untuk($this->toko['pemilik'])->whereNull('dibaca_pada')->count());
        $this->get(route('pemberitahuan'))->assertSeeText('Semua sudah dibaca.');
    }

    public function test_pemberitahuan_tidak_bocor_ke_pengguna_atau_toko_lain(): void
    {
        $this->jual(66);
        $milikAgen = $this->untuk($this->akunAgen)->sole();
        $milikPemilik = $this->untuk($this->toko['pemilik'])->sole();

        // Pekerja toko yang sama: tidak melihat dan tidak bisa membuka milik orang lain.
        $this->actingAs($this->toko['pekerja'])->get(route('pemberitahuan'))->assertOk()
            ->assertSeeText('Belum ada pemberitahuan')
            ->assertDontSeeText('Minyak goreng menipis');
        $this->post(route('pemberitahuan.buka', $milikPemilik->id))->assertNotFound();
        $this->post(route('pemberitahuan.baca-semua'));
        $this->assertNull($milikPemilik->fresh()->dibaca_pada);

        // Pemasok tidak bisa membuka milik pemilik; pemilik tidak bisa membuka milik pemasok.
        $this->actingAs($this->akunAgen)->post(route('pemberitahuan.buka', $milikPemilik->id))->assertNotFound();
        $this->actingAs($this->toko['pemilik'])->post(route('pemberitahuan.buka', $milikAgen->id))->assertNotFound();

        // Toko lain.
        $lain = $this->buatToko();
        $this->actingAs($lain['pemilik'])->get(route('pemberitahuan'))->assertOk()->assertDontSeeText('Minyak goreng');
        $this->get(route('stok.index'))->assertDontSee('data-s-lonceng-angka', false);
        $this->post(route('pemberitahuan.buka', $milikPemilik->id))->assertNotFound();
        $this->assertNull($milikPemilik->fresh()->dibaca_pada);
    }

    public function test_pemberitahuan_toko_lain_dibuat_terpisah(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, ['nama' => 'Barang toko lain'], 72);
        $this->jual(20, $barangLain, $lain);

        $this->assertSame(0, $this->untuk($this->toko['pemilik'])->count());
        $p = $this->untuk($lain['pemilik'])->sole();
        $this->assertSame($lain['toko']->id, $p->toko_id);
    }

    // ---------------------------------------------------------------- Sakelar di halaman Pemasok

    public function test_sakelar_kabari_otomatis_bawaan_mati_dan_hanya_pemilik(): void
    {
        $baru = Pemasok::create(['toko_id' => $this->toko['toko']->id, 'nama' => 'Toko Grosir Sinar']);
        $this->assertFalse($baru->fresh()->kabari_otomatis);

        $this->actingAs($this->toko['pemilik'])->get(route('pemasok'))->assertOk()
            ->assertSeeInOrder(['Agen Sembako Maju', 'Kabari Agen Sembako Maju otomatis saat stok menipis', 'Nyala',
                'Toko Grosir Sinar', 'Kabari Toko Grosir Sinar otomatis saat stok menipis', 'Mati']);

        $this->put(route('pemasok.kabari', $baru), ['kabari' => '1'])->assertRedirect(route('pemasok'))
            ->assertSessionHas('pemasok_kabar', 'Toko Grosir Sinar akan dikabari otomatis saat stok barangnya menipis atau habis. Pemberitahuan baru sampai setelah pemasok punya akun masuk yang aktif.');
        $this->assertTrue($baru->fresh()->kabari_otomatis);
        $this->put(route('pemasok.kabari', $baru), ['kabari' => '0']);
        $this->assertFalse($baru->fresh()->kabari_otomatis);

        // Kolom ini tidak ikut form Ubah pemasok.
        $this->put(route('pemasok.update', $baru), ['nama' => 'Toko Grosir Sinar', 'kabari_otomatis' => '1']);
        $this->assertFalse($baru->fresh()->kabari_otomatis);

        $this->actingAs($this->toko['pekerja'])->put(route('pemasok.kabari', $baru), ['kabari' => '1'])->assertForbidden();
        $this->actingAs($this->akunAgen)->put(route('pemasok.kabari', $this->agen), ['kabari' => '0'])->assertForbidden();
        $this->assertTrue($this->agen->fresh()->kabari_otomatis);

        $lain = $this->buatToko();
        $this->actingAs($lain['pemilik'])->put(route('pemasok.kabari', $this->agen), ['kabari' => '0'])->assertNotFound();
        $this->assertTrue($this->agen->fresh()->kabari_otomatis);
    }

    public function test_tanpa_whatsapp_otomatis(): void
    {
        \Illuminate\Support\Facades\Http::fake();
        $this->jual(66);
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }
}
