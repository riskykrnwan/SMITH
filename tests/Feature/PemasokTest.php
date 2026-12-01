<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\NotaMasuk;
use App\Models\Pemasok;
use App\Models\Scopes\TokoScope;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Layar Pemasok (layar/pemasok.md, database.md tabel pemasok dan Keputusan 7). */
class PemasokTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private Pemasok $agen;

    private Pemasok $minuman;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:00'));

        $this->toko = $this->buatToko();
        $this->toko['pemasok']->delete(); // pemasok bawaan helper tidak dipakai di uji ini
        $tokoId = $this->toko['toko']->id;
        $this->agen = Pemasok::create(['toko_id' => $tokoId, 'nama' => 'Agen Sembako Maju', 'no_whatsapp' => '081234567890']);
        $this->minuman = Pemasok::create(['toko_id' => $tokoId, 'nama' => 'Distributor Minuman']);

        foreach (['Beras', 'Minyak goreng', 'Gula pasir'] as $nama) {
            $this->buatBarang($this->toko, ['nama' => $nama, 'pemasok_id' => $this->agen->id]);
        }
        $this->buatBarang($this->toko, ['nama' => 'Air mineral', 'pemasok_id' => $this->minuman->id]);
    }

    public function test_daftar_menampilkan_jumlah_avatar_nomor_dan_barang_yang_dipasok(): void
    {
        $respons = $this->actingAs($this->toko['pemilik'])->get('/pemasok')->assertOk();

        $respons->assertSeeText('2 pemasok')
            ->assertSeeText('Tambah pemasok')
            ->assertSeeText('Agen Sembako Maju')
            ->assertSeeText('0812 3456 7890')
            // Urut barang dibuat, hanya nama pertama berhuruf kapital (seperti desain).
            ->assertSeeText('Beras, minyak goreng, gula pasir')
            ->assertSeeText('Air mineral');

        // Avatar huruf awal, warna bergantian: hijau muda lalu kuning muda.
        $html = $respons->getContent();
        $this->assertMatchesRegularExpression('/s-avatar s-avatar--kecil s-avatar--hijau"[^>]*>A</', $html);
        $this->assertMatchesRegularExpression('/s-avatar s-avatar--kecil"[^>]*>D</', $html);
    }

    public function test_pemasok_tanpa_nomor_diberi_petunjuk_lengkapi_nomor(): void
    {
        $this->actingAs($this->toko['pemilik'])->get('/pemasok')
            ->assertSeeText('Lengkapi nomor')
            ->assertSee(route('pemasok.edit', $this->minuman), false);
    }

    public function test_form_pemasok_tanpa_contoh_data(): void
    {
        $this->actingAs($this->toko['pemilik'])->get('/pemasok/tambah')->assertOk()
            ->assertDontSee('placeholder="Contoh', false)
            ->assertDontSee('placeholder="08xx', false);
    }

    public function test_tambah_pemasok_menormalkan_nomor_whatsapp(): void
    {
        $this->actingAs($this->toko['pemilik'])
            ->post('/pemasok', ['nama' => '  Toko   Sinar ', 'no_whatsapp' => '+62 812-1111-2222'])
            ->assertRedirect('/pemasok')
            ->assertSessionHas('pemasok_kabar', 'Toko Sinar ditambahkan.');

        $baru = Pemasok::where('nama', 'Toko Sinar')->sole();
        $this->assertSame('081211112222', $baru->no_whatsapp);
        $this->assertSame($this->toko['toko']->id, $baru->toko_id);
    }

    public function test_nomor_whatsapp_opsional_dan_hanya_angka(): void
    {
        $this->actingAs($this->toko['pemilik']);

        $this->post('/pemasok', ['nama' => 'Tanpa Nomor', 'no_whatsapp' => ''])->assertSessionHasNoErrors();
        $this->assertNull(Pemasok::where('nama', 'Tanpa Nomor')->sole()->no_whatsapp);

        $this->post('/pemasok', ['nama' => 'Huruf', 'no_whatsapp' => '08xx xxxx xxxx'])
            ->assertSessionHasErrors(['no_whatsapp' => 'Nomor WhatsApp hanya berisi angka, mis. 0812 3456 7890.']);
        $this->post('/pemasok', ['nama' => 'Pendek', 'no_whatsapp' => '0812'])
            ->assertSessionHasErrors(['no_whatsapp' => 'Nomor WhatsApp harus 10 sampai 15 angka, diawali 08 atau 62.']);
        $this->assertSame(0, Pemasok::whereIn('nama', ['Huruf', 'Pendek'])->count());
    }

    public function test_nama_wajib_dan_unik_per_toko_tanpa_beda_huruf_besar_kecil(): void
    {
        $this->actingAs($this->toko['pemilik']);

        $this->post('/pemasok', ['nama' => ''])->assertSessionHasErrors(['nama' => 'Isi nama pemasok.']);
        $this->post('/pemasok', ['nama' => str_repeat('a', 121)])->assertSessionHasErrors('nama');
        $this->post('/pemasok', ['nama' => '  agen SEMBAKO   maju '])
            ->assertSessionHasErrors(['nama' => 'Pemasok dengan nama ini sudah ada.']);
        $this->assertSame(1, Pemasok::whereRaw('LOWER(nama) = ?', ['agen sembako maju'])->count());

        // Mengubah pemasok dengan namanya sendiri (beda huruf) boleh; memakai nama pemasok lain tidak.
        $this->put("/pemasok/{$this->agen->id}", ['nama' => 'AGEN Sembako Maju'])->assertSessionHasNoErrors();
        $this->put("/pemasok/{$this->agen->id}", ['nama' => 'distributor minuman'])
            ->assertSessionHasErrors(['nama' => 'Pemasok dengan nama ini sudah ada.']);
    }

    public function test_nama_sama_di_toko_lain_atau_pemasok_terhapus_boleh(): void
    {
        $lain = $this->buatToko();
        Pemasok::create(['toko_id' => $lain['toko']->id, 'nama' => 'Toko Sinar']);
        $this->minuman->delete();

        $this->actingAs($this->toko['pemilik']);
        $this->post('/pemasok', ['nama' => 'Toko Sinar'])->assertSessionHasNoErrors();
        $this->post('/pemasok', ['nama' => 'Distributor Minuman'])->assertSessionHasNoErrors();
    }

    public function test_ubah_pemasok_menyimpan_nama_dan_nomor(): void
    {
        $this->actingAs($this->toko['pemilik'])
            ->get("/pemasok/{$this->agen->id}/ubah")
            ->assertOk()
            ->assertSee('value="0812 3456 7890"', false)
            ->assertSeeText('Beras, minyak goreng, gula pasir');

        $this->put("/pemasok/{$this->minuman->id}", ['nama' => 'Distributor Minuman Segar', 'no_whatsapp' => '6285677778888'])
            ->assertRedirect('/pemasok');

        $this->minuman->refresh();
        $this->assertSame('Distributor Minuman Segar', $this->minuman->nama);
        $this->assertSame('085677778888', $this->minuman->no_whatsapp);
    }

    public function test_hapus_pemasok_soft_delete_nota_lama_utuh_dan_barang_tanpa_pemasok_tetap(): void
    {
        $beras = Barang::where('nama', 'Beras')->sole();
        $nota = app(StokService::class)->simpanBarangMasuk($this->toko['pemilik'], $this->agen->id, today(), 'N-1', [
            ['barang_id' => $beras->id, 'satuan_id' => $beras->satuan_beli_id, 'jumlah' => 2, 'harga_satuan' => 195_000],
        ]);

        $this->actingAs($this->toko['pemilik'])
            ->delete("/pemasok/{$this->agen->id}")
            ->assertRedirect('/pemasok')
            ->assertSessionHas('pemasok_kabar', 'Agen Sembako Maju dihapus. Nota barang masuk lama tetap tersimpan. 3 barang sekarang belum punya pemasok tetap; pilih pemasoknya di Data barang.');

        // Soft delete: baris tetap ada.
        $this->assertSoftDeleted('pemasok', ['id' => $this->agen->id]);

        // Nota lama tetap menunjuk pemasoknya dan totalnya tidak berubah.
        $nota = NotaMasuk::with('pemasok')->find($nota->id);
        $this->assertSame($this->agen->id, $nota->pemasok_id);
        $this->assertSame('Agen Sembako Maju', $nota->pemasok->nama);
        $this->assertSame(390_000, $nota->total);

        // Barang tetap ada, tanpa pemasok tetap; barang pemasok lain tidak tersentuh.
        $this->assertSame(0, Barang::where('pemasok_id', $this->agen->id)->count());
        $this->assertSame(3, Barang::whereNull('pemasok_id')->count());
        $this->assertSame($this->minuman->id, Barang::where('nama', 'Air mineral')->sole()->pemasok_id);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_pemasok_terhapus_tidak_muncul_di_daftar_dan_combobox(): void
    {
        $this->agen->delete();
        $this->actingAs($this->toko['pemilik']);

        $this->get('/pemasok')->assertSeeText('1 pemasok')->assertDontSeeText('Agen Sembako Maju');
        $this->get('/barang-masuk')->assertOk()->assertDontSeeText('Agen Sembako Maju')->assertSeeText('Distributor Minuman');
        $this->get('/barang/tambah')->assertOk()->assertDontSeeText('Agen Sembako Maju');
        $this->get("/pemasok/{$this->agen->id}/ubah")->assertNotFound();
    }

    public function test_pekerja_ditolak_403_untuk_semua_aksi_pemasok(): void
    {
        $this->actingAs($this->toko['pekerja']);

        $this->get('/pemasok')->assertForbidden();
        $this->get('/pemasok/tambah')->assertForbidden();
        $this->get("/pemasok/{$this->agen->id}/ubah")->assertForbidden();
        $this->post('/pemasok', ['nama' => 'Coba'])->assertForbidden();
        $this->put("/pemasok/{$this->agen->id}", ['nama' => 'Coba'])->assertForbidden();
        $this->delete("/pemasok/{$this->agen->id}")->assertForbidden();

        $this->assertSame(0, Pemasok::where('nama', 'Coba')->count());
        $this->assertNotSoftDeleted('pemasok', ['id' => $this->agen->id]);
    }

    public function test_pemasok_toko_lain_menjawab_404(): void
    {
        $lain = $this->buatToko();
        $pemasokLain = $lain['pemasok'];

        $this->actingAs($this->toko['pemilik']);
        $this->get('/pemasok')->assertDontSeeText('Pemasok uji');
        $this->get("/pemasok/{$pemasokLain->id}/ubah")->assertNotFound();
        $this->put("/pemasok/{$pemasokLain->id}", ['nama' => 'Diambil alih'])->assertNotFound();
        $this->delete("/pemasok/{$pemasokLain->id}")->assertNotFound();

        $pemasokLain = Pemasok::withoutGlobalScope(TokoScope::class)->find($pemasokLain->id);
        $this->assertSame('Pemasok uji', $pemasokLain->nama);
        $this->assertNull($pemasokLain->deleted_at);
    }
}
