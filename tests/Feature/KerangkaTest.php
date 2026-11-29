<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Kerangka aplikasi (layar/00-kerangka.md): menu per peran, item aktif, lencana, keluar, halaman 403. */
class KerangkaTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    protected function setUp(): void
    {
        parent::setUp();
        $this->toko = $this->buatToko();
        $this->toko['toko']->update(['paket' => 'uji_coba']);
    }

    public function test_menu_pemilik_berisi_dua_grup_dan_dua_belas_item(): void
    {
        $respons = $this->actingAs($this->toko['pemilik'])->get('/beranda')->assertOk();

        $respons->assertSeeInOrder(['Harian', 'Beranda', 'Catat jual', 'Pesanan online', 'Sisa stok', 'Barang masuk',
            'Pesan ke pemasok', 'Rekap harian', 'Kelola toko', 'Data barang', 'Catatan toko', 'Retur dan penyesuaian',
            'Pemasok', 'Pengaturan']);
        $respons->assertSee('href="'.route('rekap').'"', false);
    }

    public function test_kartu_paket_tersembunyi_secara_bawaan(): void
    {
        $this->assertFalse(config('smith.tampil_paket'));

        $this->actingAs($this->toko['pemilik'])->get('/beranda')->assertOk()
            ->assertDontSee('Masa uji coba')
            ->assertDontSee('class="s-promo"', false);
    }

    public function test_kartu_paket_tampil_bila_config_dinyalakan(): void
    {
        config(['smith.tampil_paket' => true]);

        $this->actingAs($this->toko['pemilik'])->get('/beranda')->assertOk()
            ->assertSee('class="s-promo"', false)
            ->assertSee('Masa uji coba')
            ->assertSee('href="'.route('pengaturan').'#paket"', false);

        // Pekerja tetap tidak melihatnya.
        $this->actingAs($this->toko['pekerja'])->get('/jual')->assertOk()->assertDontSee('Masa uji coba');
    }

    public function test_menu_pekerja_hanya_empat_item_tanpa_grup_dan_tanpa_kartu_uji_coba(): void
    {
        $respons = $this->actingAs($this->toko['pekerja'])->get('/jual')->assertOk();

        $respons->assertSeeInOrder(['Catat jual', 'Pesanan online', 'Sisa stok', 'Catatan toko']);
        foreach (['beranda', 'rekap', 'barang-masuk', 'pesan-pemasok', 'barang.index', 'penyesuaian', 'pemasok', 'pengaturan'] as $rute) {
            $respons->assertDontSee('href="'.route($rute).'"', false);
        }
        $respons->assertDontSee('Kelola toko');
        $respons->assertDontSee('Masa uji coba');
    }

    public function test_item_aktif_mengikuti_halaman_dan_layar_anak(): void
    {
        $barang = $this->buatBarang($this->toko, stokAwal: 36);

        // Riwayat menandai "Sisa stok" aktif, dengan tombol kembali ke Sisa stok.
        $html = $this->actingAs($this->toko['pekerja'])->get("/stok/{$barang->id}")
            ->assertOk()
            ->assertSee('Riwayat minyak goreng uji')
            ->getContent();
        $this->assertItemAktif(route('stok.index'), $html);
        $this->assertStringContainsString('class="s-kembali"', $html);

        // Tambah barang menandai "Data barang" aktif.
        $this->assertItemAktif(route('barang.index'), $this->actingAs($this->toko['pemilik'])->get('/barang/tambah')->assertOk()->getContent());
    }

    private function assertItemAktif(string $url, string $html): void
    {
        $this->assertMatchesRegularExpression(
            '#href="'.preg_quote($url, '#').'"\s+class="s-nav__item is-aktif"\s+aria-current="page"#',
            $html,
            "Item menu {$url} seharusnya aktif.",
        );
    }

    public function test_lencana_perlu_dipesan_hanya_untuk_pemilik_dan_lencana_pesanan_untuk_semua(): void
    {
        $habis = $this->buatBarang($this->toko, ['nama' => 'Habis'], 0);
        $this->buatBarang($this->toko, ['nama' => 'Menipis'], 10);
        $this->buatBarang($this->toko, ['nama' => 'Aman'], 100);
        $this->buatPesanan($this->toko, [[$habis, 1]], Pesanan::BARU, 'PSN-A');
        $this->buatPesanan($this->toko, [[$habis, 1]], Pesanan::DIPROSES, 'PSN-B');

        $this->actingAs($this->toko['pemilik'])->get('/beranda')
            ->assertSee('aria-label="Sisa stok, 2 perlu dipesan"', false)
            ->assertSee('aria-label="Pesanan online, 1 pesanan baru"', false);

        $this->actingAs($this->toko['pekerja'])->get('/jual')
            ->assertDontSee('perlu dipesan')
            ->assertSee('aria-label="Pesanan online, 1 pesanan baru"', false);
    }

    public function test_tombol_keluar_adalah_form_post_dengan_csrf(): void
    {
        $html = $this->actingAs($this->toko['pekerja'])->get('/jual')->getContent();

        // Satu di menu avatar, satu di laci.
        $this->assertSame(2, substr_count($html, '<form method="POST" action="'.route('keluar').'">'));
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'name="_token"'));
    }

    public function test_halaman_403_di_dalam_kerangka_menyebut_layar_yang_ditolak(): void
    {
        $this->actingAs($this->toko['pekerja'])->get('/rekap')
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Halaman ini khusus pemilik')
            ->assertSee('Akun Anda (Pekerja) tidak punya akses ke', false)
            ->assertSee('<strong>Rekap harian</strong>', false)
            ->assertSee('Kembali ke Catat jual')
            ->assertSee('Kode 403. Percobaan ini tercatat.')
            ->assertSee('Catatan toko'); // menu pekerja tetap tampil
    }

    public function test_beranda_memakai_nama_toko_dan_sapaan_sesuai_jam(): void
    {
        $this->travelTo(today()->setTime(19, 0));

        $this->actingAs($this->toko['pemilik'])->get('/beranda')
            ->assertSee('Selamat malam')
            ->assertSee("Ringkasan {$this->toko['toko']->nama} hari ini.");
    }
}
