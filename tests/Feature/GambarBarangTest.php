<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Support\GambarBarang;
use App\Support\PilihanAwal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Ikon barang otomatis (tahap 9): nama barang, lalu kategori, lalu sinonim, lalu ikon paket. */
class GambarBarangTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    public function test_setiap_kategori_awal_punya_ikon_yang_ada_di_aset(): void
    {
        $this->assertCount(18, PilihanAwal::KATEGORI);
        foreach (['Sembako', 'Makanan', 'Minuman', 'Bumbu dan saus', 'Kemasan', 'Sabun dan kebersihan'] as $lama) {
            $this->assertContains($lama, PilihanAwal::KATEGORI, "Kategori lama {$lama} harus tetap ada.");
        }

        foreach (PilihanAwal::KATEGORI as $kategori) {
            $berkas = GambarBarang::berkas('Barang tanpa kata kunci', $kategori);
            $this->assertNotNull($berkas, "Kategori {$kategori} belum punya ikon.");
            $this->assertFileExists(public_path('aset/'.$berkas));
        }
    }

    public function test_ikon_baru_bergaya_sama_dengan_ikon_barang(): void
    {
        foreach (glob(public_path('aset/kategori-*.svg')) as $berkas) {
            $isi = file_get_contents($berkas);
            $this->assertStringStartsWith('<svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">', $isi, basename($berkas));
            $this->assertStringContainsString('stroke="#23472F" stroke-width="2"', $isi, basename($berkas));
            $this->assertStringNotContainsString('<script', $isi);
        }
        $this->assertCount(15, glob(public_path('aset/kategori-*.svg')));
    }

    public function test_urutan_nama_lalu_kategori_lalu_sinonim_lalu_paket(): void
    {
        // Nama barang menang atas kategori.
        $this->assertSame('barang-minyak.svg', GambarBarang::berkas('Minyak goreng 1 liter', 'Bumbu dan saus'));
        $this->assertSame('barang-air.svg', GambarBarang::berkas('Air mineral 600 ml', 'Kemasan'));
        // Kategori menang atas sinonim di nama.
        $this->assertSame('kategori-susu.svg', GambarBarang::berkas('Kecap manis', 'Susu'));
        // Sinonim di nama barang, lalu di nama kategori.
        $this->assertSame('kategori-saus.svg', GambarBarang::berkas('Kecap manis', 'Lainnya'));
        $this->assertSame('kategori-saus.svg', GambarBarang::berkas('Saos tomat', null));
        $this->assertSame('kategori-saus.svg', GambarBarang::berkas('Botol merah', 'Sambal dan saos'));
        $this->assertSame('kategori-sabun.svg', GambarBarang::berkas('Deterjen bubuk', 'Lainnya'));
        $this->assertSame('kategori-sabun.svg', GambarBarang::berkas('Sampo sachet', null));
        $this->assertSame('kategori-gas.svg', GambarBarang::berkas('Galon isi ulang', null));
        $this->assertSame('kategori-gas.svg', GambarBarang::berkas('Elpiji 3 kg', null));
        $this->assertSame('kategori-permen.svg', GambarBarang::berkas('Wafer cokelat', null));
        // Tanpa kecocokan: null, tampilan memakai ikon paket.
        $this->assertNull(GambarBarang::berkas('Barang aneh', 'Lainnya'));
    }

    public function test_pencocokan_tanpa_beda_huruf_besar_kecil(): void
    {
        $this->assertSame('kategori-kopi.svg', GambarBarang::berkas('Barang', '  KOPI   dan TEH '));
        $this->assertSame('kategori-gas.svg', GambarBarang::berkas('GAS LPG', null));
        $this->assertSame('barang-beras.svg', GambarBarang::berkas('BERAS PULEN', null));
    }

    public function test_url_barang_dan_peta_pratinjau(): void
    {
        $toko = $this->buatToko();
        $kategori = Kategori::create(['toko_id' => $toko['toko']->id, 'nama' => 'Roti dan kue']);
        $barang = $this->buatBarang($toko, ['nama' => 'Bolu pandan', 'kategori_id' => $kategori->id]);

        $this->assertSame(asset('aset/kategori-roti.svg'), GambarBarang::url($barang->load('kategori')));

        $peta = GambarBarang::peta();
        $this->assertSame(asset('aset/kategori-saus.svg'), $peta['sinonim']['kecap']);
        $this->assertSame(asset('aset/kategori-bayi.svg'), $peta['kategori']['bayi dan kewanitaan']);
        $this->assertSame(asset('aset/barang-mi.svg'), $peta['nama']['mie']);
    }

    public function test_toko_baru_mendapat_18_kategori_dan_toko_lama_tidak_berubah(): void
    {
        $lama = $this->buatToko(); // helper membuat satu kategori "Sembako"
        $baru = \App\Models\Toko::factory()->create();
        PilihanAwal::isi($baru);

        $this->assertSame(18, Kategori::withoutGlobalScopes()->where('toko_id', $baru->id)->count());
        $this->assertSame(1, Kategori::withoutGlobalScopes()->where('toko_id', $lama['toko']->id)->count());
    }
}
