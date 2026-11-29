<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Penyesuaian;
use App\Models\RiwayatStok;
use App\Models\Scopes\TokoScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Layar Retur dan penyesuaian (layar/retur-penyesuaian.md, database.md "Simpan penyesuaian" dan Keputusan 3). */
class PenyesuaianTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private Barang $minyak;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:00')); // Senin

        $this->toko = $this->buatToko();
        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 36);
    }

    private function simpan(array $data): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->toko['pemilik'])->post('/penyesuaian', $data + [
            'jenis' => 'retur', 'barang_id' => $this->minyak->id, 'jumlah' => '1', 'keterangan' => 'Botol bocor',
        ]);
    }

    public function test_halaman_menampilkan_tab_barang_dan_data_pratinjau(): void
    {
        $respons = $this->actingAs($this->toko['pemilik'])->get('/penyesuaian')->assertOk();

        $respons->assertSeeTextInOrder([
            'Retur dan penyesuaian', 'Catat penyesuaian',
            'Retur ke pemasok', 'Rusak atau kedaluwarsa', 'Hitung ulang',
            'Barang', 'Jumlah dikembalikan', 'Keterangan', 'Simpan penyesuaian', 'Terakhir dicatat',
        ]);
        $respons->assertSee('placeholder="Contoh: botol bocor"', false);
        $respons->assertSee('placeholder="Cari barang"', false);
        // Combobox barang tanpa "Tambah".
        $this->assertStringNotContainsString('data-tambah=', $respons->getContent());
        // Data pratinjau: stok dan satuan jual barang, label per tab.
        $respons->assertSee('"satuan":"botol","stok":36', false);
        $respons->assertSee('"hitung_ulang":"Jumlah hasil hitung"', false);
        $respons->assertSee('"rusak":"Jumlah rusak"', false);
    }

    public function test_retur_mengurangi_stok_dan_tercatat_di_riwayat(): void
    {
        $this->simpan([])->assertRedirect('/penyesuaian')->assertSessionHas('penyesuaian_disimpan', [
            'barang' => 'minyak goreng', 'perubahan' => '−1 botol', 'stok' => '35 botol',
            'riwayat' => route('stok.riwayat', $this->minyak),
        ]);

        $this->assertSame('35.000', $this->minyak->fresh()->stok_jual);
        $p = Penyesuaian::latest('id')->first();
        $this->assertSame(['retur', '1.000', '-1.000', 'Botol bocor', $this->toko['pemilik']->id],
            [$p->jenis, $p->jumlah, $p->perubahan, $p->keterangan, $p->dicatat_oleh]);

        $r = RiwayatStok::latest('id')->first();
        $this->assertSame(['retur', '-1.000', '35.000', 'penyesuaian', $p->id],
            [$r->jenis, $r->perubahan, $r->sisa_setelah, $r->sumber_tipe, $r->sumber_id]);

        // Muncul di Riwayat barang atas nama pemilik.
        $this->get("/stok/{$this->minyak->id}")->assertSeeText('Retur, botol bocor')->assertSeeText('−1 botol');
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_rusak_mengurangi_stok_dengan_pecahan(): void
    {
        $this->simpan(['jenis' => 'rusak', 'jumlah' => '1,5', 'keterangan' => 'Sudah lewat tanggal'])->assertSessionHasNoErrors();

        $this->assertSame('34.500', $this->minyak->fresh()->stok_jual);
        $this->get("/stok/{$this->minyak->id}")->assertSeeText('Rusak atau kedaluwarsa, sudah lewat tanggal');
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_retur_dan_rusak_melebihi_stok_ditolak(): void
    {
        foreach (['retur', 'rusak'] as $jenis) {
            $this->simpan(['jenis' => $jenis, 'jumlah' => '36.001'])
                ->assertRedirect('/penyesuaian')
                ->assertSessionHasErrors(['jumlah' => 'Jumlah melebihi stok tercatat (36 botol).']);
        }

        $this->assertSame('36.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame(1, Penyesuaian::count()); // hanya stok awal
        $this->assertStokKonsisten($this->toko['toko']->id);

        // Tepat sama dengan stok boleh (stok menjadi 0, tidak negatif).
        $this->simpan(['jumlah' => '36'])->assertSessionHasNoErrors();
        $this->assertSame('0.000', $this->minyak->fresh()->stok_jual);
    }

    public function test_hitung_ulang_mengganti_stok_dan_mencatat_selisih(): void
    {
        $this->simpan(['jenis' => 'hitung_ulang', 'jumlah' => '41', 'keterangan' => 'Hitung gudang mingguan'])
            ->assertSessionHas('penyesuaian_disimpan.perubahan', '+5 botol');

        $this->assertSame('41.000', $this->minyak->fresh()->stok_jual);
        $p = Penyesuaian::latest('id')->first();
        $this->assertSame(['hitung_ulang', '41.000', '5.000'], [$p->jenis, $p->jumlah, $p->perubahan]);

        // Hasil hitung lebih kecil: selisih negatif. Hasil hitung 0 boleh.
        $this->simpan(['jenis' => 'hitung_ulang', 'jumlah' => '38,25'])->assertSessionHasNoErrors();
        $this->assertSame('-2.750', Penyesuaian::latest('id')->first()->perubahan);
        $this->simpan(['jenis' => 'hitung_ulang', 'jumlah' => '0'])->assertSessionHasNoErrors();
        $this->assertSame('0.000', $this->minyak->fresh()->stok_jual);

        $this->assertSame('hitung_ulang', RiwayatStok::latest('id')->first()->jenis);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_hitung_ulang_memperbaiki_stok_negatif(): void
    {
        app(\App\Services\StokService::class)->simpanPenjualan($this->toko['pemilik'], [['barang_id' => $this->minyak->id, 'jumlah' => 40]], tetapCatat: true);
        $this->assertSame('-4.000', $this->minyak->fresh()->stok_jual);

        $this->simpan(['jenis' => 'hitung_ulang', 'jumlah' => '2'])->assertSessionHasNoErrors();
        $this->assertSame('6.000', Penyesuaian::latest('id')->first()->perubahan);
        $this->assertSame('2.000', $this->minyak->fresh()->stok_jual);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_validasi_jumlah_jenis_dan_keterangan(): void
    {
        $this->simpan(['jumlah' => ''])->assertSessionHasErrors(['jumlah' => 'Isi jumlahnya.']);
        $this->simpan(['jumlah' => '0'])->assertSessionHasErrors(['jumlah' => 'Jumlah harus lebih dari 0.']);
        $this->simpan(['jenis' => 'rusak', 'jumlah' => '0'])->assertSessionHasErrors('jumlah');
        $this->simpan(['jumlah' => '-1'])->assertSessionHasErrors('jumlah');
        $this->simpan(['jumlah' => '1,2345'])->assertSessionHasErrors(['jumlah' => 'Jumlah berupa angka, paling banyak 3 angka di belakang koma.']);
        $this->simpan(['jumlah' => 'dua'])->assertSessionHasErrors('jumlah');
        $this->simpan(['jenis' => 'hitung_ulang', 'jumlah' => '1234567890'])->assertSessionHasErrors('jumlah');
        $this->simpan(['jenis' => 'hapus'])->assertSessionHasErrors('jenis');
        $this->simpan(['keterangan' => str_repeat('a', 256)])->assertSessionHasErrors(['keterangan' => 'Keterangan paling panjang 255 karakter.']);
        $this->simpan(['barang_id' => ''])->assertSessionHasErrors(['barang_id' => 'Pilih barang dari daftar.']);
        $this->simpan(['barang_id' => '999999'])->assertSessionHasErrors(['barang_id' => 'Barang ini tidak ada di toko Anda. Pilih dari daftar.']);

        $this->assertSame('36.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame(1, Penyesuaian::count());
    }

    public function test_jumlah_tiga_desimal_diterima(): void
    {
        $this->simpan(['jumlah' => '0,125'])->assertSessionHasNoErrors();
        $this->assertSame('35.875', $this->minyak->fresh()->stok_jual);
    }

    public function test_terakhir_dicatat_terbaru_dulu_dengan_pil_perubahan(): void
    {
        $mi = $this->buatBarang($this->toko, [
            'nama' => 'Mi instan', 'satuan_jual_id' => \App\Models\Satuan::create(['toko_id' => $this->toko['toko']->id, 'nama' => 'bungkus', 'jenis' => 'jual'])->id,
        ], 100);

        Carbon::setTestNow(Carbon::parse('2026-12-07 06:45')); // Senin
        $this->simpan(['barang_id' => $mi->id, 'jenis' => 'hitung_ulang', 'jumlah' => '105', 'keterangan' => 'Hitung gudang mingguan']);
        Carbon::setTestNow(Carbon::parse('2026-12-08 19:30')); // Selasa
        $this->simpan(['keterangan' => 'Botol bocor']);
        Carbon::setTestNow(Carbon::parse('2026-12-09 10:00')); // Rabu

        $respons = $this->actingAs($this->toko['pemilik'])->get('/penyesuaian');
        $respons->assertSeeTextInOrder([
            'Terakhir dicatat',
            'Retur minyak goreng', 'Kemarin, botol bocor', '−1 botol',
            'Hitung ulang mi instan', 'Senin, hitung gudang mingguan', '+5 bungkus',
        ]);

        // Pil merah untuk minus, hijau untuk plus.
        $html = $respons->getContent();
        $this->assertMatchesRegularExpression('/s-badge--bad s-badge--polos s-sesuai__pil">−1 botol</', $html);
        $this->assertMatchesRegularExpression('/s-badge--ok s-badge--polos s-sesuai__pil">\+5 bungkus</', $html);
    }

    public function test_terakhir_dicatat_paling_banyak_lima(): void
    {
        for ($i = 0; $i < 7; $i++) {
            $this->simpan(['keterangan' => "Retur ke-{$i}"]);
        }

        $html = $this->actingAs($this->toko['pemilik'])->get('/penyesuaian')->getContent();
        $this->assertSame(5, substr_count($html, 's-sesuai__pil'));
        $this->assertStringContainsString('retur ke-6', $html);
        $this->assertStringNotContainsString('retur ke-1', $html);
    }

    public function test_pekerja_403(): void
    {
        $this->actingAs($this->toko['pekerja']);
        $this->get('/penyesuaian')->assertForbidden();
        $this->post('/penyesuaian', ['jenis' => 'retur', 'barang_id' => $this->minyak->id, 'jumlah' => '1'])->assertForbidden();

        $this->assertSame('36.000', $this->minyak->fresh()->stok_jual);
    }

    public function test_barang_toko_lain_ditolak_dan_tidak_terbaca(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, ['nama' => 'Barang toko lain'], 10);

        $this->simpan(['barang_id' => $barangLain->id])->assertSessionHasErrors('barang_id');
        $this->assertSame('10.000', Barang::withoutGlobalScope(TokoScope::class)->find($barangLain->id)->stok_jual);

        $html = $this->actingAs($this->toko['pemilik'])->get('/penyesuaian')
            ->assertDontSeeText('Barang toko lain')
            ->getContent();
        // Hanya stok awal minyak goreng toko ini; penyesuaian toko lain tidak ikut di Terakhir dicatat.
        $this->assertSame(1, substr_count($html, 's-sesuai__pil'));
        $this->assertStokKonsisten();
    }
}
