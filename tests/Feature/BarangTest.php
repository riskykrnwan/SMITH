<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Pemasok;
use App\Models\Pesanan;
use App\Models\RiwayatStok;
use App\Models\Satuan;
use App\Models\Scopes\TokoScope;
use App\Services\PesananService;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Data barang, Tambah barang, Ubah barang (layar/data-barang.md). */
class BarangTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    protected function setUp(): void
    {
        parent::setUp();
        $this->toko = $this->buatToko();
    }

    /** Isian seperti desain: Air mineral 600 ml, Minuman, dus isi 24 botol, Rp4.000, pesan ulang 3 dus. */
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

    private function simpan(array $data)
    {
        return $this->actingAs($this->toko['pemilik'])->from(route('barang.create'))->post(route('barang.store'), $data);
    }

    private function barangBaru(): Barang
    {
        return Barang::withoutGlobalScope(TokoScope::class)->where('nama', 'Air mineral 600 ml')->sole();
    }

    // ---------------------------------------------------------------- Peran dan toko lain

    public function test_pekerja_ditolak_403_di_semua_rute_barang(): void
    {
        $barang = $this->buatBarang($this->toko, [], 12);
        $pekerja = $this->actingAs($this->toko['pekerja']);

        $pekerja->get(route('barang.index'))->assertForbidden();
        $pekerja->get(route('barang.create'))->assertForbidden();
        $pekerja->post(route('barang.store'), $this->isian())->assertForbidden();
        $pekerja->get(route('barang.edit', $barang))->assertForbidden();
        $pekerja->put(route('barang.update', $barang), $this->isian(['nama' => 'Diubah pekerja']))->assertForbidden();
        $pekerja->delete(route('barang.destroy', $barang))->assertForbidden();

        $this->assertSame(1, Barang::withoutGlobalScope(TokoScope::class)->count());
        $this->assertSame('Minyak goreng uji', $barang->fresh()->nama);
        $this->assertNull($barang->fresh()->deleted_at);
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('barang.index'))->assertRedirect(route('masuk'));
        $this->post(route('barang.store'), $this->isian())->assertRedirect(route('masuk'));
    }

    public function test_barang_toko_lain_menjawab_404(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, ['nama' => 'Barang toko lain'], 10);
        $pemilik = $this->actingAs($this->toko['pemilik']);

        $pemilik->get(route('barang.edit', $barangLain))->assertNotFound();
        $pemilik->put(route('barang.update', $barangLain), $this->isian())->assertNotFound();
        $pemilik->delete(route('barang.destroy', $barangLain))->assertNotFound();
        $pemilik->get(route('barang.index'))->assertOk()->assertDontSee('Barang toko lain');

        $this->assertSame('Barang toko lain', $barangLain->fresh()->nama);
        $this->assertNull($barangLain->fresh()->deleted_at);
    }

    // ---------------------------------------------------------------- Daftar

    public function test_daftar_menampilkan_satuan_harga_dan_batas_pesan(): void
    {
        $this->buatBarang($this->toko, [
            'nama' => 'Beras', 'satuan_beli_id' => $this->toko['satuan']['karung']->id,
            'satuan_jual_id' => $this->toko['satuan']['kg']->id, 'isi_per_satuan_beli' => 25, 'harga_jual' => 14_000, 'batas_pesan' => 2,
        ]);

        $this->actingAs($this->toko['pemilik'])->get(route('barang.index'))
            ->assertOk()
            ->assertSeeText('Satuan, harga jual, dan batas pesan ulang setiap barang.')
            ->assertSeeInOrder(['Beras', 'Sembako', 'karung, isi 25 kg', 'Rp14.000 / kg', '2 karung'])
            ->assertSeeText('Dibeli per karung, isi 25 kg') // daftar HP
            ->assertSee('aria-label="Ubah Beras"', false)
            ->assertSee(route('barang.create'), false)
            ->assertDontSee('Impor'); // Impor dari Excel belum dibangun
    }

    public function test_cari_barang_di_server(): void
    {
        $this->buatBarang($this->toko, ['nama' => 'Beras']);
        $this->buatBarang($this->toko, ['nama' => 'Gula pasir', 'kode_barcode' => '8991001']);

        $this->actingAs($this->toko['pemilik'])->get(route('barang.index', ['cari' => 'gula']))
            ->assertSee('Gula pasir')->assertDontSee('Beras');
        $this->actingAs($this->toko['pemilik'])->get(route('barang.index', ['cari' => '8991001']))
            ->assertSee('Gula pasir')->assertDontSee('Beras');
        $this->actingAs($this->toko['pemilik'])->get(route('barang.index', ['cari' => 'kopi']))
            ->assertSeeText('Tidak ada barang yang cocok dengan "kopi".');
    }

    public function test_daftar_kosong(): void
    {
        $this->actingAs($this->toko['pemilik'])->get(route('barang.index'))->assertSeeText('Belum ada barang');
    }

    // ---------------------------------------------------------------- Tambah barang

    public function test_form_tambah_memakai_bawaan_dus_dan_botol(): void
    {
        $this->actingAs($this->toko['pemilik'])->get(route('barang.create'))
            ->assertOk()
            ->assertSeeText('Tambah barang')
            ->assertSeeText('Diisi sekali, dipakai di semua pencatatan.')
            ->assertSeeInOrder(['Informasi barang', 'Satuan', 'Harga dan stok', 'Tampil di Catat jual'])
            ->assertSee('name="satuan_beli" value="'.$this->toko['satuan']['dus']->id.'"', false)
            ->assertSee('name="satuan_jual" value="'.$this->toko['satuan']['botol']->id.'"', false)
            ->assertSeeText('Isi satu dus')
            ->assertSeeText('Harga jual per botol')
            ->assertSeeText('Stok diisi saat barang masuk')
            ->assertSee('Tambah satuan', false)
            ->assertDontSee('Hapus barang')
            ->assertDontSee('Impor');
    }

    public function test_simpan_barang_baru_tanpa_stok_awal_dan_stok_konsisten(): void
    {
        $this->simpan($this->isian(['kode_barcode' => '8992761111111', 'stok_jual' => '999']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('barang.index'));

        $b = $this->barangBaru();
        $this->assertSame($this->toko['toko']->id, $b->toko_id);
        $this->assertSame($this->toko['kategori']->id, $b->kategori_id);
        $this->assertSame($this->toko['pemasok']->id, $b->pemasok_id);
        $this->assertSame($this->toko['satuan']['dus']->id, $b->satuan_beli_id);
        $this->assertSame($this->toko['satuan']['botol']->id, $b->satuan_jual_id);
        $this->assertSame('24.000', $b->isi_per_satuan_beli);
        $this->assertSame(4_000, $b->harga_jual);
        $this->assertSame('3.000', $b->batas_pesan);
        $this->assertSame('8992761111111', $b->kode_barcode);
        $this->assertTrue($b->tampil_di_kasir);

        // Desain tidak punya isian stok awal ("Stok diisi saat barang masuk"): stok 0, tanpa riwayat,
        // dan stok_jual dari peramban diabaikan.
        $this->assertSame('0.000', $b->stok_jual);
        $this->assertSame(0, RiwayatStok::where('barang_id', $b->id)->count());
        $this->assertStokKonsisten($this->toko['toko']->id);

        $this->actingAs($this->toko['pemilik'])->get(route('barang.index'))
            ->assertSeeText('Air mineral 600 ml disimpan.')
            ->assertSeeText('dus, isi 24 botol')
            ->assertSeeText('Rp4.000 / botol');
    }

    public function test_barang_baru_langsung_muncul_di_catat_jual_sisa_stok_dan_barang_masuk(): void
    {
        $this->simpan($this->isian())->assertSessionHasNoErrors();
        $b = $this->barangBaru();

        $this->actingAs($this->toko['pekerja'])->get(route('jual'))->assertOk()->assertSee('data-s-produk="'.$b->id.'"', false)->assertSee('Air mineral 600 ml');
        $this->actingAs($this->toko['pekerja'])->get(route('stok.index'))->assertOk()->assertSee('Air mineral 600 ml');
        $this->actingAs($this->toko['pemilik'])->get(route('barang-masuk'))->assertOk()->assertSee('Air mineral 600 ml');

        // Stok diisi lewat Barang masuk: 2 dus = 48 botol, tetap konsisten dengan riwayat.
        app(StokService::class)->simpanBarangMasuk($this->toko['pemilik'], $this->toko['pemasok']->id, today(), null, [
            ['barang_id' => $b->id, 'satuan_id' => $this->toko['satuan']['dus']->id, 'jumlah' => 2, 'harga_satuan' => 35_000],
        ]);
        $this->assertSame('48.000', $b->fresh()->stok_jual);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_tidak_tampil_di_catat_jual_bila_centang_dilepas(): void
    {
        $data = $this->isian();
        $data['tampil_di_kasir'] = '0';
        $this->simpan($data)->assertSessionHasNoErrors();

        $this->assertFalse($this->barangBaru()->tampil_di_kasir);
        $this->actingAs($this->toko['pekerja'])->get(route('jual'))->assertDontSee('Air mineral 600 ml');
        $this->actingAs($this->toko['pekerja'])->get(route('stok.index'))->assertSee('Air mineral 600 ml');
    }

    public function test_kategori_pemasok_dan_satuan_baru_dibuat_di_toko_ini(): void
    {
        $lain = $this->buatToko();

        $this->simpan($this->isian([
            'kategori' => 'Minuman', 'pemasok' => 'Distributor Minuman', 'satuan_beli' => 'Sisir', 'isi' => '10',
        ]))->assertSessionHasNoErrors();

        $b = $this->barangBaru();
        $tokoId = $this->toko['toko']->id;
        $minuman = Kategori::withoutGlobalScope(TokoScope::class)->where('nama', 'Minuman')->sole();
        $sisir = Satuan::withoutGlobalScope(TokoScope::class)->where('nama', 'sisir')->sole();
        $distributor = Pemasok::withoutGlobalScope(TokoScope::class)->where('nama', 'Distributor Minuman')->sole();

        $this->assertSame([$tokoId, $tokoId, $tokoId], [$minuman->toko_id, $sisir->toko_id, $distributor->toko_id]);
        $this->assertSame('beli', $sisir->jenis);
        $this->assertSame([$minuman->id, $distributor->id, $sisir->id], [$b->kategori_id, $b->pemasok_id, $b->satuan_beli_id]);
        $this->assertSame(0, Satuan::withoutGlobalScope(TokoScope::class)->where('toko_id', $lain['toko']->id)->where('nama', 'sisir')->count());

        // Satuan baru langsung ada di daftar form berikutnya.
        $this->actingAs($this->toko['pemilik'])->get(route('barang.create'))->assertSee('>sisir<', false);
    }

    public function test_nama_yang_sudah_ada_dipakai_ulang_dan_satuan_jual_dipakai_sebagai_beli_jadi_keduanya(): void
    {
        $this->simpan($this->isian([
            'nama' => 'Air mineral 600 ml', 'kategori' => 'sembako', 'pemasok' => 'PEMASOK UJI', 'satuan_beli' => 'kg', 'isi' => '1',
            'satuan_jual' => (string) $this->toko['satuan']['kg']->id,
        ]))->assertSessionHasNoErrors();

        $b = $this->barangBaru();
        $this->assertSame($this->toko['kategori']->id, $b->kategori_id);
        $this->assertSame($this->toko['pemasok']->id, $b->pemasok_id);
        $this->assertSame($this->toko['satuan']['kg']->id, $b->satuan_beli_id);
        $this->assertSame(1, Kategori::withoutGlobalScope(TokoScope::class)->where('toko_id', $this->toko['toko']->id)->count());
        $this->assertSame('keduanya', $this->toko['satuan']['kg']->fresh()->jenis);
    }

    public function test_nilai_baru_tidak_dibuat_bila_validasi_gagal(): void
    {
        $this->simpan($this->isian(['kategori' => 'Minuman', 'pemasok' => 'Toko Sinar', 'satuan_beli' => 'sisir', 'harga_jual' => '-5']))
            ->assertSessionHasErrors('harga_jual');

        $this->assertSame(0, Kategori::where('nama', 'Minuman')->count());
        $this->assertSame(0, Pemasok::where('nama', 'Toko Sinar')->count());
        $this->assertSame(0, Satuan::where('nama', 'sisir')->count());
        $this->assertSame(0, Barang::count());
    }

    public function test_isian_gaya_hp_dirapikan(): void
    {
        $this->simpan($this->isian(['nama' => '  Air   mineral 600 ml ', 'harga_jual' => 'Rp 4.500', 'isi' => '1,5', 'batas_pesan' => '0,5']))
            ->assertSessionHasNoErrors();

        $b = $this->barangBaru();
        $this->assertSame([4_500, '1.500', '0.500'], [$b->harga_jual, $b->isi_per_satuan_beli, $b->batas_pesan]);
    }

    // ---------------------------------------------------------------- Validasi

    public function test_validasi_wajib_dan_batas_angka(): void
    {
        $this->simpan($this->isian(['nama' => '']))->assertSessionHasErrors(['nama' => 'Isi nama barang.']);
        $this->simpan($this->isian(['kategori' => '']))->assertSessionHasErrors('kategori');
        $this->simpan($this->isian(['satuan_beli' => '']))->assertSessionHasErrors('satuan_beli');
        $this->simpan($this->isian(['satuan_jual' => '']))->assertSessionHasErrors('satuan_jual');
        $this->simpan($this->isian(['isi' => '0']))->assertSessionHasErrors(['isi' => 'Isi harus lebih dari 0, paling banyak 3 angka desimal.']);
        $this->simpan($this->isian(['isi' => '-2']))->assertSessionHasErrors('isi');
        $this->simpan($this->isian(['isi' => '1,2345']))->assertSessionHasErrors('isi');
        $this->simpan($this->isian(['harga_jual' => '']))->assertSessionHasErrors('harga_jual');
        $this->simpan($this->isian(['harga_jual' => '-1']))->assertSessionHasErrors('harga_jual');
        $this->simpan($this->isian(['batas_pesan' => '-1']))->assertSessionHasErrors('batas_pesan');
        $this->simpan($this->isian(['batas_pesan' => '']))->assertSessionHasErrors('batas_pesan');

        $this->assertSame(0, Barang::count());

        // Batas 0 dan harga 0 boleh.
        $this->simpan($this->isian(['harga_jual' => '0', 'batas_pesan' => '0']))->assertSessionHasNoErrors();
    }

    public function test_satuan_beli_dan_jual_sama_hanya_boleh_bila_isinya_satu(): void
    {
        $botol = (string) $this->toko['satuan']['botol']->id;

        $this->simpan($this->isian(['satuan_beli' => $botol, 'satuan_jual' => $botol, 'isi' => '24']))
            ->assertSessionHasErrors(['isi' => 'Dibeli dan dijual per botol, jadi isinya harus 1. Atau pilih satuan beli lain, mis. dus.']);
        // Satuan baru bernama sama dengan satuan jual juga dianggap sama.
        $this->simpan($this->isian(['satuan_beli' => 'Botol', 'satuan_jual' => $botol, 'isi' => '24']))->assertSessionHasErrors('isi');
        $this->assertSame(0, Barang::count());

        $this->simpan($this->isian(['satuan_beli' => $botol, 'satuan_jual' => $botol, 'isi' => '1']))->assertSessionHasNoErrors();
        $this->assertSame($this->barangBaru()->satuan_beli_id, $this->barangBaru()->satuan_jual_id);
    }

    public function test_kategori_pemasok_dan_satuan_toko_lain_ditolak(): void
    {
        $lain = $this->buatToko();

        $this->simpan($this->isian(['kategori' => (string) $lain['kategori']->id]))
            ->assertSessionHasErrors(['kategori' => 'Kategori ini tidak ada di toko Anda. Pilih dari daftar atau ketik kategori baru.']);
        $this->simpan($this->isian(['pemasok' => (string) $lain['pemasok']->id]))
            ->assertSessionHasErrors(['pemasok' => 'Pemasok ini tidak ada di toko Anda. Pilih dari daftar atau ketik nama baru.']);
        $this->simpan($this->isian(['satuan_beli' => (string) $lain['satuan']['dus']->id]))->assertSessionHasErrors('satuan_beli');
        $this->simpan($this->isian(['satuan_jual' => (string) $lain['satuan']['botol']->id]))->assertSessionHasErrors('satuan_jual');

        $this->assertSame(0, Barang::withoutGlobalScope(TokoScope::class)->where('toko_id', $this->toko['toko']->id)->count());
    }

    public function test_kode_barcode_unik_per_toko_termasuk_barang_terhapus(): void
    {
        $this->buatBarang($this->toko, ['nama' => 'Punya barcode', 'kode_barcode' => '111']);
        $terhapus = $this->buatBarang($this->toko, ['nama' => 'Sudah dihapus', 'kode_barcode' => '222']);
        $terhapus->delete();
        $lain = $this->buatToko();
        $this->buatBarang($lain, ['nama' => 'Barcode toko lain', 'kode_barcode' => '333']);

        $pesan = 'Kode barcode ini sudah dipakai barang lain di toko Anda (termasuk barang yang sudah dihapus).';
        $this->simpan($this->isian(['kode_barcode' => '111']))->assertSessionHasErrors(['kode_barcode' => $pesan]);
        $this->simpan($this->isian(['kode_barcode' => ' 222 ']))->assertSessionHasErrors(['kode_barcode' => $pesan]);
        $this->assertSame(0, Barang::where('nama', 'Air mineral 600 ml')->count());

        // Barcode yang sama di toko lain boleh; kosong boleh untuk banyak barang.
        $this->simpan($this->isian(['kode_barcode' => '333']))->assertSessionHasNoErrors();
        $this->simpan($this->isian(['nama' => 'Tanpa barcode 1']))->assertSessionHasNoErrors();
        $this->simpan($this->isian(['nama' => 'Tanpa barcode 2']))->assertSessionHasNoErrors();
        $this->assertSame(2, Barang::whereNull('kode_barcode')->count());
    }

    // ---------------------------------------------------------------- Ubah barang

    public function test_form_ubah_terisi_data_barang(): void
    {
        $barang = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng', 'kode_barcode' => '8990001'], 36);

        $this->actingAs($this->toko['pemilik'])->get(route('barang.edit', $barang))
            ->assertOk()
            ->assertSeeText('Ubah barang')
            ->assertSee('value="Minyak goreng"', false)
            ->assertSee('value="8990001"', false)
            ->assertSee('value="12"', false)
            ->assertSee('value="Rp18.000"', false)
            ->assertSeeText('Isi satu karton')
            ->assertSeeText('Sisa 36 botol')
            ->assertSeeText('Hapus barang')
            ->assertSee(route('barang.update', $barang), false);
    }

    public function test_ubah_barang_tidak_menyentuh_stok(): void
    {
        $barang = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng', 'kode_barcode' => '8990001'], 36);

        $this->actingAs($this->toko['pemilik'])->put(route('barang.update', $barang), $this->isian([
            'nama' => 'Minyak goreng 1 liter', 'kode_barcode' => '8990001', 'satuan_beli' => (string) $this->toko['satuan']['karton']->id,
            'isi' => '6', 'harga_jual' => '19000', 'batas_pesan' => '4', 'stok_jual' => '0',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('barang.index'));

        $b = $barang->fresh();
        $this->assertSame(['Minyak goreng 1 liter', '6.000', 19_000, '4.000'], [$b->nama, $b->isi_per_satuan_beli, $b->harga_jual, $b->batas_pesan]);
        $this->assertSame('36.000', $b->stok_jual);
        $this->assertSame('6 karton', $b->teksSisa()); // 36 botol / 6
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_satuan_jual_terkunci_bila_sudah_ada_riwayat_stok(): void
    {
        $denganRiwayat = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 36);
        $tanpaRiwayat = $this->buatBarang($this->toko, ['nama' => 'Barang baru']);
        $kg = (string) $this->toko['satuan']['kg']->id;

        $this->actingAs($this->toko['pemilik'])->get(route('barang.edit', $denganRiwayat))
            ->assertSeeText('Tidak bisa diganti karena barang ini sudah punya riwayat stok.');
        $this->actingAs($this->toko['pemilik'])->put(route('barang.update', $denganRiwayat), $this->isian(['nama' => 'Minyak goreng', 'satuan_jual' => $kg]))
            ->assertSessionHasNoErrors();
        $this->assertSame($this->toko['satuan']['botol']->id, $denganRiwayat->fresh()->satuan_jual_id);

        $this->actingAs($this->toko['pemilik'])->get(route('barang.edit', $tanpaRiwayat))
            ->assertDontSeeText('Tidak bisa diganti karena barang ini sudah punya riwayat stok.');
        $this->actingAs($this->toko['pemilik'])->put(route('barang.update', $tanpaRiwayat), $this->isian(['nama' => 'Barang baru', 'satuan_jual' => $kg]))
            ->assertSessionHasNoErrors();
        $this->assertSame($this->toko['satuan']['kg']->id, $tanpaRiwayat->fresh()->satuan_jual_id);
    }

    public function test_ubah_boleh_memakai_barcode_sendiri(): void
    {
        $barang = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng', 'kode_barcode' => '8990001']);
        $this->buatBarang($this->toko, ['nama' => 'Lain', 'kode_barcode' => '8990002']);

        $this->actingAs($this->toko['pemilik'])->put(route('barang.update', $barang), $this->isian(['nama' => 'Minyak goreng', 'kode_barcode' => '8990001']))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->toko['pemilik'])->from(route('barang.edit', $barang))
            ->put(route('barang.update', $barang), $this->isian(['nama' => 'Minyak goreng', 'kode_barcode' => '8990002']))
            ->assertSessionHasErrors('kode_barcode');
        $this->assertSame('8990001', $barang->fresh()->kode_barcode);
    }

    // ---------------------------------------------------------------- Hapus barang

    public function test_hapus_barang_soft_delete_dan_riwayat_tetap_utuh(): void
    {
        $barang = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 36);
        $penjualan = app(StokService::class)->simpanPenjualan($this->toko['pemilik'], [['barang_id' => $barang->id, 'jumlah' => 2]]);
        $riwayat = RiwayatStok::where('barang_id', $barang->id)->count();

        $this->actingAs($this->toko['pemilik'])->delete(route('barang.destroy', $barang))
            ->assertRedirect(route('barang.index'));

        $this->assertSoftDeleted($barang);
        $this->assertSame($riwayat, RiwayatStok::where('barang_id', $barang->id)->count());
        $this->assertSame(1, $penjualan->item()->count());
        $this->assertStokKonsisten($this->toko['toko']->id);

        $this->actingAs($this->toko['pemilik'])->get(route('barang.index'))
            ->assertSeeText('Minyak goreng dihapus. Riwayat stok dan penjualannya tetap tersimpan.');
        $this->actingAs($this->toko['pemilik'])->get(route('barang.index'))->assertDontSee('aria-label="Ubah Minyak goreng"', false);
        $this->actingAs($this->toko['pekerja'])->get(route('jual'))->assertDontSee('data-s-produk="'.$barang->id.'"', false);
        $this->actingAs($this->toko['pekerja'])->get(route('stok.index'))->assertDontSee('Minyak goreng');
        $this->actingAs($this->toko['pemilik'])->get(route('barang.edit', $barang))->assertNotFound();

        // Penjualan lama barang terhapus tetap bisa dibatalkan (stok kembali, riwayat bertambah).
        app(StokService::class)->batalkanPenjualan($penjualan->fresh(), $this->toko['pemilik']);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_form_ubah_punya_dialog_konfirmasi_hapus(): void
    {
        $barang = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng']);

        $this->actingAs($this->toko['pemilik'])->get(route('barang.edit', $barang))
            ->assertSee('data-bs-target="#dialog-hapus-barang"', false)
            ->assertSee('id="dialog-hapus-barang"', false)
            ->assertSeeText('Hapus Minyak goreng?')
            ->assertSee('action="'.route('barang.destroy', $barang).'"', false)
            ->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_hapus_ditolak_bila_barang_ada_di_pesanan_online_aktif(): void
    {
        $barang = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 36);
        $pesanan = $this->buatPesanan($this->toko, [[$barang, 1]], Pesanan::SIAP, 'PSN-AKTIF');

        $this->actingAs($this->toko['pemilik'])->delete(route('barang.destroy', $barang))
            ->assertRedirect(route('barang.edit', $barang));
        $this->assertNull($barang->fresh()->deleted_at);
        $this->actingAs($this->toko['pemilik'])->get(route('barang.edit', $barang))
            ->assertSeeText('Minyak goreng belum bisa dihapus karena masih ada di pesanan online PSN-AKTIF. Selesaikan atau batalkan pesanan itu dulu.');

        // Setelah pesanan selesai, barang boleh dihapus.
        app(PesananService::class)->selesaikan($pesanan, $this->toko['pemilik']);
        $this->actingAs($this->toko['pemilik'])->delete(route('barang.destroy', $barang))->assertRedirect(route('barang.index'));
        $this->assertSoftDeleted($barang);
    }

    public function test_tampil_di_toko_online_bawaan_mati_dan_bisa_dinyalakan_lalu_dimatikan(): void
    {
        $this->simpan($this->isian());
        $this->assertFalse($this->barangBaru()->tampil_online);

        $barang = $this->barangBaru();
        $this->actingAs($this->toko['pemilik'])->put(route('barang.update', $barang), $this->isian(['tampil_online' => '1']));
        $this->assertTrue($barang->fresh()->tampil_online);

        $this->actingAs($this->toko['pemilik'])->put(route('barang.update', $barang), $this->isian(['tampil_online' => '0']));
        $this->assertFalse($barang->fresh()->tampil_online);
    }
}
