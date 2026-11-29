<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\RiwayatStok;
use App\Support\PesanPemasok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Layar Pesan ke pemasok (layar/pesan-pemasok.md, database.md "Perhitungan untuk layar" dan Keputusan 7). */
class PesanPemasokTest extends TestCase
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
        $this->toko['toko']->update(['nama' => 'Toko Berkah Jaya']);
        $tokoId = $this->toko['toko']->id;
        $this->agen = Pemasok::create(['toko_id' => $tokoId, 'nama' => 'Agen Sembako Maju', 'no_whatsapp' => '081234567890']);
        $this->minuman = Pemasok::create(['toko_id' => $tokoId, 'nama' => 'Distributor Minuman', 'no_whatsapp' => '085600001111']);
        $s = $this->toko['satuan'];

        // Seperti data-contoh.md: beras sisa 1 karung (batas 2), minyak goreng sisa 3 karton (batas 5),
        // air mineral habis (batas 3 dus), gula pasir aman.
        $this->buatBarang($this->toko, [
            'nama' => 'Beras', 'pemasok_id' => $this->agen->id, 'satuan_beli_id' => $s['karung']->id,
            'satuan_jual_id' => $s['kg']->id, 'isi_per_satuan_beli' => 25, 'batas_pesan' => 2,
        ], 25);
        $this->buatBarang($this->toko, ['nama' => 'Minyak goreng', 'pemasok_id' => $this->agen->id], 36);
        $this->buatBarang($this->toko, [
            'nama' => 'Air mineral', 'pemasok_id' => $this->minuman->id, 'satuan_beli_id' => $s['dus']->id,
            'isi_per_satuan_beli' => 24, 'batas_pesan' => 3,
        ]);
        $this->buatBarang($this->toko, ['nama' => 'Gula pasir', 'pemasok_id' => $this->agen->id, 'batas_pesan' => 2], 100);
    }

    public function test_barang_di_bawah_batas_dikelompokkan_per_pemasok(): void
    {
        $respons = $this->actingAs($this->toko['pemilik'])->get('/pesan-pemasok')->assertOk();

        $respons->assertSeeTextInOrder([
            'Agen Sembako Maju', 'WhatsApp', '0812 3456 7890', '2 barang',
            'Beras', 'Sisa 1, batas 2 karung',
            'Minyak goreng', 'Sisa 3, batas 5 karton',
            'Distributor Minuman', '1 barang',
            'Air mineral', 'Habis, batas 3 dus',
            'Tombol membuka WhatsApp dengan pesan yang sudah terisi.',
        ]);
        $respons->assertDontSeeText('Gula pasir');

        // Penghitung mulai dari batas pesan dalam satuan beli.
        foreach (['Beras' => 2, 'Minyak goreng' => 5, 'Air mineral' => 3] as $nama => $nilai) {
            $this->assertMatchesRegularExpression("/aria-label=\"Jumlah {$nama}\"\s+data-s-stepper data-nilai=\"{$nilai}\"/", $respons->getContent());
        }
    }

    public function test_isi_pesan_dan_url_whatsapp_ter_encode(): void
    {
        $pesan = "Halo Agen Sembako Maju, pesanan Toko Berkah Jaya:\n- Beras 2 karung\n- Minyak goreng 5 karton\nTerima kasih.";
        $url = 'https://wa.me/6281234567890?text=Halo%20Agen%20Sembako%20Maju%2C%20pesanan%20Toko%20Berkah%20Jaya%3A'
            .'%0A-%20Beras%202%20karung%0A-%20Minyak%20goreng%205%20karton%0ATerima%20kasih.';

        $respons = $this->actingAs($this->toko['pemilik'])->get('/pesan-pemasok');

        $respons->assertSee(e($pesan), false);
        $respons->assertSee('href="'.e($url).'"', false);
        $respons->assertSee('target="_blank"', false);
        $respons->assertSee('rel="noopener noreferrer"', false);
        $respons->assertSeeText('Kirim lewat WhatsApp');

        $this->assertSame($url, PesanPemasok::urlWhatsApp('081234567890', $pesan));
    }

    public function test_format_isi_pesan_dan_nomor(): void
    {
        $this->assertSame(
            "Halo Agen, pesanan Toko A:\n- Beras 1,5 karung\nTerima kasih.",
            PesanPemasok::isi('Agen', 'Toko A', [
                ['nama' => 'Beras', 'jumlah' => '1.500', 'satuan' => 'karung'],
                ['nama' => 'Gula', 'jumlah' => 0, 'satuan' => 'bal'], // jumlah 0 tidak ditulis
            ]),
        );

        $this->assertSame('6281234567890', PesanPemasok::nomorInternasional('081234567890'));
        $this->assertSame('6281234567890', PesanPemasok::nomorInternasional('+62 812-3456-7890'));
        $this->assertNull(PesanPemasok::nomorInternasional(null));
        $this->assertNull(PesanPemasok::nomorInternasional('08xx xxxx xxxx'));
        $this->assertNull(PesanPemasok::urlWhatsApp('', 'Halo'));
        // Karakter khusus di pesan ikut di-encode.
        $this->assertSame('https://wa.me/6281234567890?text=A%20%26%20B%3F%23', PesanPemasok::urlWhatsApp('081234567890', 'A & B?#'));
    }

    public function test_pemasok_tanpa_nomor_diganti_tautan_lengkapi_nomor(): void
    {
        $this->minuman->update(['no_whatsapp' => null]);

        $respons = $this->actingAs($this->toko['pemilik'])->get('/pesan-pemasok');

        $respons->assertSeeText('Nomor WhatsApp belum diisi')
            ->assertSeeText('Lengkapi nomor di Pemasok')
            ->assertSee(route('pemasok.edit', $this->minuman), false)
            ->assertDontSee('https://wa.me/'.'6285600001111', false);
        // Pemasok lain tetap punya tombol kirim.
        $respons->assertSee('https://wa.me/6281234567890?text=', false);
        $this->assertSame(1, preg_match_all('/<a [^>]*data-s-pesan-kirim/', $respons->getContent()));
    }

    public function test_barang_tanpa_pemasok_dikumpulkan_dengan_tautan_ke_data_barang(): void
    {
        $tepung = $this->buatBarang($this->toko, ['nama' => 'Tepung terigu', 'pemasok_id' => null]);

        $this->actingAs($this->toko['pemilik'])->get('/pesan-pemasok')
            ->assertSeeTextInOrder(['Distributor Minuman', 'Belum ada pemasok', 'Tepung terigu', 'Habis, batas 5 karton', 'Buka Data barang'])
            ->assertSee(route('barang.index'), false)
            ->assertSee(route('barang.edit', $tepung), false);
    }

    public function test_barang_dengan_pemasok_terhapus_masuk_kelompok_belum_ada_pemasok(): void
    {
        $this->actingAs($this->toko['pemilik'])->delete("/pemasok/{$this->minuman->id}")->assertRedirect();

        $this->get('/pesan-pemasok')
            ->assertDontSeeText('Distributor Minuman')
            ->assertSeeTextInOrder(['Belum ada pemasok', 'Air mineral']);
    }

    public function test_keadaan_kosong_bila_semua_barang_di_atas_batas(): void
    {
        Barang::query()->update(['batas_pesan' => 0]);
        // Air mineral habis tetap perlu dipesan; beri stok lewat StokService supaya riwayat tetap konsisten.
        $air = Barang::where('nama', 'Air mineral')->sole();
        app(\App\Services\StokService::class)->simpanPenyesuaian($this->toko['pemilik'], $air->id, 'hitung_ulang', 24);

        $this->actingAs($this->toko['pemilik'])->get('/pesan-pemasok')
            ->assertOk()
            ->assertSeeText('Semua barang masih di atas batas pesan.')
            ->assertDontSeeText('Kirim lewat WhatsApp')
            ->assertDontSeeText('Tombol membuka WhatsApp');
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_halaman_tidak_mengubah_data(): void
    {
        $riwayat = RiwayatStok::count();
        $this->actingAs($this->toko['pemilik'])->get('/pesan-pemasok')->assertOk();
        $this->assertSame($riwayat, RiwayatStok::count());
    }

    public function test_tombol_buat_pesan_di_beranda_dan_rekap_menuju_layar_ini(): void
    {
        $this->actingAs($this->toko['pemilik']);
        $tautan = 'href="'.route('pesan-pemasok').'"';

        $this->get('/beranda')->assertOk()->assertSee($tautan, false);
        $this->get('/rekap')->assertOk()->assertSee($tautan, false)->assertSeeText('Buat pesan');
    }

    public function test_pekerja_403_dan_toko_lain_tidak_terbaca(): void
    {
        $this->actingAs($this->toko['pekerja'])->get('/pesan-pemasok')->assertForbidden();

        $lain = $this->buatToko();
        $this->buatBarang($lain, ['nama' => 'Barang toko lain']);
        $this->actingAs($this->toko['pemilik'])->get('/pesan-pemasok')
            ->assertDontSeeText('Barang toko lain')
            ->assertDontSeeText('Pemasok uji');
    }
}
