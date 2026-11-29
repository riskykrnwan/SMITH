<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Scopes\TokoScope;
use App\Services\FotoBarangService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Foto barang (tahap 10): unggah di Tambah/Ubah barang, disimpan ulang dengan GD di disk public
 * barang/{toko_id}/ dengan nama acak, dan accessor gambar_url sebagai satu-satunya sumber gambar di tampilan.
 */
class FotoBarangTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->toko = $this->buatToko();
    }

    private function isian(array $ubah = []): array
    {
        return array_replace([
            'nama' => 'Air mineral 600 ml',
            'kategori' => (string) $this->toko['kategori']->id,
            'pemasok' => (string) $this->toko['pemasok']->id,
            'kode_barcode' => '',
            'satuan_beli' => (string) $this->toko['satuan']['dus']->id,
            'isi' => '24',
            'satuan_jual' => (string) $this->toko['satuan']['botol']->id,
            'harga_jual' => 'Rp4.000',
            'batas_pesan' => '3',
            'tampil_di_kasir' => '1',
        ], $ubah);
    }

    /** Isian ubah untuk barang buatan buatBarang() (Minyak goreng uji, karton isi 12 botol). */
    private function isianUbah(Barang $barang, array $ubah = []): array
    {
        return $this->isian(array_replace([
            'nama' => $barang->nama,
            'satuan_beli' => (string) $barang->satuan_beli_id,
            'isi' => '12',
            'satuan_jual' => (string) $barang->satuan_jual_id,
        ], $ubah));
    }

    private function tambah(array $data)
    {
        return $this->actingAs($this->toko['pemilik'])->from(route('barang.create'))->post(route('barang.store'), $data);
    }

    private function ubah(Barang $barang, array $data)
    {
        return $this->actingAs($this->toko['pemilik'])->from(route('barang.edit', $barang))->put(route('barang.update', $barang), $data);
    }

    private function barangBaru(): ?Barang
    {
        return Barang::withoutGlobalScope(TokoScope::class)->where('nama', 'Air mineral 600 ml')->first();
    }

    /** Barang yang sudah berfoto (diunggah lewat form supaya berkasnya benar-benar ada di disk). */
    private function barangBerfoto(): Barang
    {
        $barang = $this->buatBarang($this->toko);
        $this->ubah($barang, $this->isianUbah($barang, ['foto' => UploadedFile::fake()->image('lama.jpg', 400, 400)]))
            ->assertRedirect(route('barang.index'));

        return $barang->fresh();
    }

    // ---------------------------------------------------------------- Unggah

    public function test_unggah_foto_valid_tersimpan_dan_accessor_mengembalikan_url_foto(): void
    {
        $this->tambah($this->isian(['foto' => UploadedFile::fake()->image('Foto Rahasia Saya.jpg', 1600, 1200)]))
            ->assertRedirect(route('barang.index'))
            ->assertSessionHasNoErrors();

        $barang = $this->barangBaru();
        $path = $barang->foto_path;

        // Folder per toko, nama acak (bukan nama asli dari pengguna), diproses ulang menjadi WebP.
        $this->assertMatchesRegularExpression('#^barang/'.$this->toko['toko']->id.'/[a-z0-9]{40}\.webp$#', $path);
        $this->assertStringNotContainsStringIgnoringCase('rahasia', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame(asset('storage/'.$path), $barang->gambar_url);

        // Sisi terpanjang diperkecil menjadi 800 px, perbandingan sisi tetap.
        [$lebar, $tinggi, $jenis] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([800, 600, IMAGETYPE_WEBP], [$lebar, $tinggi, $jenis]);
    }

    public function test_foto_kecil_tidak_diperbesar_dan_png_diterima(): void
    {
        $this->tambah($this->isian(['foto' => UploadedFile::fake()->image('kecil.png', 300, 500)]))->assertSessionHasNoErrors();

        [$lebar, $tinggi] = getimagesizefromstring(Storage::disk('public')->get($this->barangBaru()->foto_path));
        $this->assertSame([300, 500], [$lebar, $tinggi]);
    }

    public function test_metadata_exif_dan_lokasi_dibuang(): void
    {
        // JPEG asli dengan segmen APP1 Exif berisi penanda lokasi.
        $jpeg = UploadedFile::fake()->image('hp.jpg', 640, 480)->getContent();
        $exif = "Exif\0\0".'GPSLatitude=-6.2088;GPSLongitude=106.8456;PENANDA-LOKASI';
        $berisiExif = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
        $this->assertStringContainsString('PENANDA-LOKASI', $berisiExif);

        $this->tambah($this->isian(['foto' => UploadedFile::fake()->createWithContent('hp.jpg', $berisiExif)]))
            ->assertSessionHasNoErrors();

        $isi = Storage::disk('public')->get($this->barangBaru()->foto_path);
        $this->assertStringNotContainsString('PENANDA-LOKASI', $isi);
        $this->assertStringNotContainsString('GPSLatitude', $isi);
        $this->assertStringNotContainsString('Exif', $isi);
    }

    // ---------------------------------------------------------------- Ditolak

    public function test_pdf_ditolak(): void
    {
        $this->tambah($this->isian(['foto' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf')]))
            ->assertRedirect(route('barang.create'))
            ->assertSessionHasErrors(['foto' => 'Foto harus berupa gambar JPG, PNG, atau WebP.']);

        $this->assertNull($this->barangBaru());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_svg_ditolak(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><script>alert(1)</script></svg>';

        $this->tambah($this->isian(['foto' => UploadedFile::fake()->createWithContent('ikon.svg', $svg)]))
            ->assertSessionHasErrors(['foto' => 'Foto harus berupa gambar JPG, PNG, atau WebP.']);

        // Isi SVG dengan nama .png juga ditolak: isi berkas ikut diperiksa, bukan hanya ekstensinya.
        $this->tambah($this->isian(['foto' => UploadedFile::fake()->createWithContent('ikon.png', $svg)]))
            ->assertSessionHasErrors('foto');

        $this->assertNull($this->barangBaru());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_berkas_di_atas_2_mb_ditolak(): void
    {
        $this->tambah($this->isian(['foto' => UploadedFile::fake()->image('besar.jpg', 800, 600)->size(2049)]))
            ->assertSessionHasErrors(['foto' => 'Ukuran foto paling besar 2 MB.']);

        $this->assertNull($this->barangBaru());

        // Tepat 2 MB masih diterima.
        $this->tambah($this->isian(['foto' => UploadedFile::fake()->image('pas.jpg', 800, 600)->size(2048)]))
            ->assertSessionHasNoErrors();
        $this->assertNotNull($this->barangBaru()->foto_path);
    }

    public function test_foto_ditolak_tidak_mengubah_barang_yang_ada(): void
    {
        $barang = $this->barangBerfoto();
        $lama = $barang->foto_path;

        $this->ubah($barang, $this->isianUbah($barang, ['foto' => UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('foto');

        $this->assertSame($lama, $barang->fresh()->foto_path);
        $this->assertSame([$lama], Storage::disk('public')->allFiles());
    }

    // ---------------------------------------------------------------- Ganti dan hapus

    public function test_ganti_foto_menghapus_berkas_lama(): void
    {
        $barang = $this->barangBerfoto();
        $lama = $barang->foto_path;
        Storage::disk('public')->assertExists($lama);

        $this->ubah($barang, $this->isianUbah($barang, ['foto' => UploadedFile::fake()->image('baru.jpg', 500, 500)]))
            ->assertRedirect(route('barang.index'));

        $baru = $barang->fresh()->foto_path;
        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($baru);
        $this->assertSame([$baru], Storage::disk('public')->allFiles());
    }

    public function test_simpan_tanpa_foto_baru_mempertahankan_foto(): void
    {
        $barang = $this->barangBerfoto();
        $lama = $barang->foto_path;

        $this->ubah($barang, $this->isianUbah($barang, ['harga_jual' => '5000', 'hapus_foto' => '0']))
            ->assertRedirect(route('barang.index'));

        $this->assertSame($lama, $barang->fresh()->foto_path);
        Storage::disk('public')->assertExists($lama);
    }

    public function test_hapus_foto_kembali_ke_ikon_kategori(): void
    {
        $barang = $this->barangBerfoto();
        $lama = $barang->foto_path;

        $this->ubah($barang, $this->isianUbah($barang, ['hapus_foto' => '1']))->assertRedirect(route('barang.index'));

        $barang = $barang->fresh();
        $this->assertNull($barang->foto_path);
        Storage::disk('public')->assertMissing($lama);
        $this->assertSame([], Storage::disk('public')->allFiles());
        // "Minyak goreng uji": kata "minyak" di nama punya ikon sendiri (GambarBarang).
        $this->assertSame(asset('aset/barang-minyak.svg'), $barang->gambar_url);
    }

    public function test_foto_baru_menang_atas_hapus_foto(): void
    {
        $barang = $this->barangBerfoto();
        $lama = $barang->foto_path;

        $this->ubah($barang, $this->isianUbah($barang, ['hapus_foto' => '1', 'foto' => UploadedFile::fake()->image('baru.jpg', 300, 300)]))
            ->assertRedirect(route('barang.index'));

        $baru = $barang->fresh()->foto_path;
        $this->assertNotNull($baru);
        $this->assertSame([$baru], Storage::disk('public')->allFiles());
        Storage::disk('public')->assertMissing($lama);
    }

    public function test_hapus_barang_soft_delete_tidak_menghapus_foto(): void
    {
        $barang = $this->barangBerfoto();

        $this->actingAs($this->toko['pemilik'])->delete(route('barang.destroy', $barang))->assertRedirect(route('barang.index'));

        $this->assertSoftDeleted('barang', ['id' => $barang->id]);
        Storage::disk('public')->assertExists($barang->foto_path);
    }

    public function test_barang_tanpa_foto_memakai_ikon_kategori(): void
    {
        $barang = $this->buatBarang($this->toko, ['nama' => 'Barang tanpa kata kunci']);

        $this->assertNull($barang->foto_path);
        // Kategori "Sembako" di MenyiapkanToko.
        $this->assertSame(asset('aset/barang-beras.svg'), $barang->gambar_url);
    }

    // ---------------------------------------------------------------- Hak akses

    public function test_barang_toko_lain_404_dan_tidak_ada_berkas_tersimpan(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain);

        $this->actingAs($this->toko['pemilik'])
            ->put(route('barang.update', $barangLain), $this->isianUbah($barangLain, [
                'foto' => UploadedFile::fake()->image('susup.jpg', 200, 200),
                'kategori' => (string) $lain['kategori']->id,
            ]))
            ->assertNotFound();
        $this->actingAs($this->toko['pemilik'])->get(route('barang.edit', $barangLain))->assertNotFound();

        $this->assertNull($barangLain->fresh()->foto_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_pekerja_tanpa_hak_403_dan_tidak_ada_berkas_tersimpan(): void
    {
        $barang = $this->buatBarang($this->toko);
        $pekerja = $this->actingAs($this->toko['pekerja']);

        $pekerja->put(route('barang.update', $barang), $this->isianUbah($barang, ['foto' => UploadedFile::fake()->image('a.jpg', 200, 200)]))
            ->assertForbidden();
        $pekerja->post(route('barang.store'), $this->isian(['foto' => UploadedFile::fake()->image('b.jpg', 200, 200)]))
            ->assertForbidden();
        $pekerja->put(route('barang.update', $barang), $this->isianUbah($barang, ['hapus_foto' => '1']))->assertForbidden();

        $this->assertNull($barang->fresh()->foto_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    // ---------------------------------------------------------------- Tampilan

    public function test_form_berisi_input_foto_dan_tombol_hapus_foto(): void
    {
        $pemilik = $this->actingAs($this->toko['pemilik']);

        $pemilik->get(route('barang.create'))->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('type="file" id="isian-foto" name="foto" accept="image/*"', false)
            ->assertSeeText('Pilih foto')
            ->assertSeeText('Memakai gambar dari kategori.')
            ->assertSee('data-ada-foto="0"', false);

        $barang = $this->barangBerfoto();
        $pemilik->get(route('barang.edit', $barang))->assertOk()
            ->assertSeeText('Ganti foto')
            ->assertSeeText('Hapus foto')
            ->assertSeeText('Memakai foto barang.')
            ->assertSee('data-ada-foto="1"', false)
            ->assertSee('src="'.$barang->gambar_url.'"', false);
    }

    public function test_foto_tampil_di_daftar_dengan_alt_nama_dan_lazy(): void
    {
        $barang = $this->barangBerfoto();
        $url = $barang->gambar_url;

        $this->actingAs($this->toko['pemilik'])->get(route('barang.index'))->assertOk()
            ->assertSee('<img src="'.$url.'" alt="Minyak goreng uji" width="28" height="28" loading="lazy" decoding="async">', false);

        // Pekerja melihat foto yang sama di Catat jual dan Sisa stok.
        $this->actingAs($this->toko['pekerja'])->get(route('jual'))->assertOk()
            ->assertSee('data-gambar="'.$url.'"', false)
            ->assertSee('alt="Minyak goreng uji"', false);
        $this->actingAs($this->toko['pekerja'])->get(route('stok.index'))->assertOk()->assertSee($url, false);
    }

    // ---------------------------------------------------------------- Foto besar di katalog dan Catat jual (tahap 10b)

    public function test_ada_foto_hanya_untuk_foto_unggahan(): void
    {
        $this->assertTrue($this->barangBerfoto()->ada_foto);
        $this->assertFalse($this->buatBarang($this->toko, ['nama' => 'Gula pasir'])->ada_foto);
    }

    public function test_katalog_pelanggan_foto_memenuhi_area_dan_ikon_di_area_yang_sama(): void
    {
        $this->toko['toko']->update(['slug' => 'berkah-jaya', 'terima_pesanan_online' => true]);
        $berfoto = $this->buatBarang($this->toko, ['tampil_online' => true], 24);
        $this->ubah($berfoto, $this->isianUbah($berfoto, ['tampil_online' => '1', 'foto' => UploadedFile::fake()->image('a.jpg', 600, 600)]))
            ->assertRedirect(route('barang.index'));
        $berfoto->refresh();
        $ikon = $this->buatBarang($this->toko, ['nama' => 'Gula pasir', 'tampil_online' => true], 10);

        $this->get(route('toko.katalog', $this->toko['toko']))->assertOk()
            // Foto: area 1:1 bertanda is-foto, ukuran tetap diisi supaya tata letak tidak melompat.
            ->assertSee('<span class="s-toko-barang__gambar is-foto">', false)
            ->assertSee('<img src="'.$berfoto->gambar_url.'" alt="Minyak goreng uji" width="400" height="400"', false)
            // Tanpa foto: area yang sama tanpa is-foto, ikon kategori di tengah.
            ->assertSee('<span class="s-toko-barang__gambar">', false)
            ->assertSee('<img src="'.$ikon->gambar_url.'" alt="Gula pasir" width="40" height="40"', false)
            ->assertDontSee('s-toko-barang__ubin', false);
    }

    public function test_catat_jual_ubin_foto_bertanda_is_foto_dan_ikon_tidak(): void
    {
        $berfoto = $this->barangBerfoto();
        $ikon = $this->buatBarang($this->toko, ['nama' => 'Gula pasir'], 10);

        $isi = $this->actingAs($this->toko['pekerja'])->get(route('jual'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<span class="s-ubin-barang s-produk__ubin is-foto">\s*<img src="'.preg_quote($berfoto->gambar_url, '#').'" alt="Minyak goreng uji" width="68" height="68"#', $isi);
        $this->assertMatchesRegularExpression('#<span class="s-ubin-barang s-produk__ubin">\s*<img src="'.preg_quote($ikon->gambar_url, '#').'" alt="Gula pasir" width="40" height="40"#', $isi);
    }

    public function test_layanan_hapus_mengabaikan_path_kosong(): void
    {
        $layanan = app(FotoBarangService::class);
        $layanan->hapus(null);
        $layanan->hapus('');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
