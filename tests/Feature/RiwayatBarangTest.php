<?php

namespace Tests\Feature;

use App\Http\Controllers\StokController;
use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Penyesuaian;
use App\Models\Pesanan;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Layar Riwayat satu barang (layar/riwayat.md, Keputusan 6). */
class RiwayatBarangTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private Barang $minyak;

    private Pengguna $kasir;

    private Pengguna $pelayan;

    private Pengguna $pemilik;

    private StokService $stok;

    /** "Sekarang" selama uji: hari ini pukul 12.00. */
    private Carbon $sekarang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sekarang = Carbon::today()->setTime(12, 0);
        Carbon::setTestNow($this->sekarang);

        $this->toko = $this->buatToko();
        $slug = $this->toko['toko']->slug;
        $this->pemilik = $this->toko['pemilik'];
        $this->pemilik->forceFill(['nama_pengguna' => "pemilik.{$slug}"])->save();
        $this->kasir = Pengguna::factory()->pekerja()->create(['toko_id' => $this->toko['toko']->id, 'nama_pengguna' => "kasir1.{$slug}"]);
        $this->pelayan = Pengguna::factory()->pekerja()->create(['toko_id' => $this->toko['toko']->id, 'nama_pengguna' => "pelayan1.{$slug}"]);
        $this->stok = app(StokService::class);
        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pada(string $kapan, callable $aksi): void
    {
        Carbon::setTestNow(Carbon::parse($kapan));
        $aksi();
        Carbon::setTestNow($this->sekarang);
    }

    private function jual(Pengguna $oleh, int $jumlah): void
    {
        $this->stok->simpanPenjualan($oleh, [['barang_id' => $this->minyak->id, 'jumlah' => $jumlah]]);
    }

    /** Menyusun riwayat seperti data-contoh.md bagian "Riwayat Minyak goreng". */
    private function susunSepertiContoh(): void
    {
        $kemarin = Carbon::yesterday()->toDateString();
        $hariIni = Carbon::today()->toDateString();

        $this->pada("{$kemarin} 08:10", fn () => $this->stok->simpanBarangMasuk($this->pemilik, $this->toko['pemasok']->id, now(), null, [
            ['barang_id' => $this->minyak->id, 'satuan_id' => $this->toko['satuan']['karton']->id, 'jumlah' => 5, 'harga_satuan' => 0],
        ]));
        // 14 transaksi kemarin, total 20 botol.
        foreach ([2, 2, 2, 2, 2, 2, 1, 1, 1, 1, 1, 1, 1, 1] as $i => $n) {
            $this->pada(sprintf('%s %02d:%02d', $kemarin, 9 + intdiv($i, 2), ($i % 2) * 30), fn () => $this->jual($this->kasir, $n));
        }
        $this->pada("{$kemarin} 19:30", fn () => $this->stok->simpanPenyesuaian($this->pemilik, $this->minyak->id, Penyesuaian::RETUR, 1, 'Botol bocor'));
        $this->pada("{$hariIni} 08:15", fn () => $this->jual($this->pelayan, 2));
        $this->pada("{$hariIni} 10:42", fn () => $this->jual($this->kasir, 1));
    }

    public function test_riwayat_sama_dengan_data_contoh_terbaru_dulu_dengan_nama_pengguna_pendek(): void
    {
        $this->susunSepertiContoh();

        $this->actingAs($this->pemilik)->get(route('stok.riwayat', $this->minyak))
            ->assertOk()
            ->assertSee('Riwayat minyak goreng')
            ->assertSee('Semua kejadian yang mengubah stok barang ini.')
            ->assertSee('<a href="'.route('stok.index').'" class="s-kembali">', false)
            // Ringkasan
            ->assertSee('Sembako, dari Pemasok uji')
            ->assertSeeInOrder(['Sisa sekarang', '3 karton', '36 botol', 'Batas pesan', '5 karton', 'Menipis'])
            // Tabel, terbaru dulu
            ->assertSeeInOrder([
                '<tbody>',
                'Hari ini 10.42', 'Terjual', 'kasir1', '−1 botol', '36',
                'Hari ini 08.15', 'Terjual', 'pelayan1', '−2 botol', '37',
                'Kemarin 19.30', 'Retur, botol bocor', 'pemilik', '−1 botol', '39',
                'Kemarin', 'Terjual, 14 transaksi', 'kasir1', '−20 botol', '40',
                'Kemarin 08.10', 'Masuk dari Pemasok uji', 'pemilik', '+5 karton', '60',
                '</tbody>',
            ], false)
            // Daftar HP
            ->assertSee('Hari ini 10.42, kasir1')
            ->assertSee('sisa 36')
            ->assertDontSee('.'.$this->toko['toko']->slug.'<', false);
    }

    public function test_hari_ini_tidak_digabung_dan_hari_lampau_digabung_per_hari_dengan_semua_pencatat(): void
    {
        $kemarin = Carbon::yesterday()->toDateString();
        $lusa = Carbon::today()->subDays(2)->toDateString();
        $this->pada(Carbon::today()->subDays(3)->toDateString().' 08:00', fn () => $this->stok->simpanPenyesuaian($this->pemilik, $this->minyak->id, Penyesuaian::HITUNG_ULANG, 100, null));

        $this->pada("{$lusa} 09:00", fn () => $this->jual($this->kasir, 1));
        $this->pada("{$lusa} 10:00", fn () => $this->jual($this->pelayan, 1));
        $this->pada("{$kemarin} 09:00", fn () => $this->jual($this->kasir, 3));
        $this->pada("{$kemarin} 10:00", fn () => $this->jual($this->kasir, 4));
        $this->jual($this->kasir, 1);
        $this->jual($this->pelayan, 1);

        $html = $this->actingAs($this->pekerjaLain())->get(route('stok.riwayat', $this->minyak))->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, '<td class="s-riwayat__kejadian">Terjual</td>'));
        $this->assertStringContainsString('Terjual, 2 transaksi', $html);
        $this->assertSame(2, substr_count($html, 'Terjual, 2 transaksi</td>'));
        $this->assertStringContainsString('kasir1, pelayan1', $html);
        $this->assertStringContainsString('−7 botol', $html);
    }

    public function test_penjualan_dipisah_kejadian_lain_tidak_digabung_supaya_sisa_tetap_berantai(): void
    {
        $kemarin = Carbon::yesterday()->toDateString();
        $this->pada("{$kemarin} 07:00", fn () => $this->stok->simpanPenyesuaian($this->pemilik, $this->minyak->id, Penyesuaian::HITUNG_ULANG, 50, null));

        $this->pada("{$kemarin} 09:00", fn () => $this->jual($this->kasir, 1));
        $this->pada("{$kemarin} 10:00", fn () => $this->jual($this->kasir, 1));
        $this->pada("{$kemarin} 11:00", fn () => $this->stok->simpanPenyesuaian($this->pemilik, $this->minyak->id, Penyesuaian::RUSAK, 2, 'Kemasan sobek'));
        $this->pada("{$kemarin} 12:00", fn () => $this->jual($this->kasir, 1));
        $this->pada("{$kemarin} 13:00", fn () => $this->jual($this->kasir, 1));

        $this->actingAs($this->pemilik)->get(route('stok.riwayat', $this->minyak))
            ->assertSeeInOrder(['Terjual, 2 transaksi', '−2 botol', '44', 'Rusak atau kedaluwarsa, kemasan sobek', '−2 botol', '46', 'Terjual, 2 transaksi', '−2 botol', '48']);
    }

    public function test_pembatalan_penjualan_online_dan_hitung_ulang_tampil_dengan_label_sendiri(): void
    {
        $this->stok->simpanPenyesuaian($this->pemilik, $this->minyak->id, Penyesuaian::HITUNG_ULANG, 40, 'Hitung gudang mingguan');
        $penjualan = $this->stok->simpanPenjualan($this->kasir, [['barang_id' => $this->minyak->id, 'jumlah' => 2]]);
        $this->stok->batalkanPenjualan($penjualan, $this->kasir);
        $pesanan = $this->buatPesanan($this->toko, [[$this->minyak, 3]], Pesanan::SIAP, 'PSN-AB12');
        $this->stok->selesaikanPesanan($pesanan, $this->kasir);

        $this->actingAs($this->pemilik)->get(route('stok.riwayat', $this->minyak))
            ->assertSeeInOrder([
                'Terjual, pesanan online PSN-AB12', '−3 botol', '37',
                'Penjualan dibatalkan', '+2 botol', '40',
                'Terjual', '−2 botol', '38',
                'Hitung ulang, hitung gudang mingguan', '+40 botol', '40',
            ]);
    }

    public function test_stok_minus_ditandai_perlu_dicek_di_ringkasan(): void
    {
        $this->stok->simpanPenjualan($this->kasir, [['barang_id' => $this->minyak->id, 'jumlah' => 2]], tetapCatat: true);

        $this->actingAs($this->kasir)->get(route('stok.riwayat', $this->minyak))
            ->assertSeeInOrder(['Sisa sekarang', '0 karton', '-2 botol', 'Habis', 'Perlu dicek'])
            ->assertSeeInOrder(['Terjual', 'kasir1', '−2 botol', '-2']);
    }

    public function test_pekerja_bisa_membuka_dan_tidak_melihat_angka_rupiah(): void
    {
        $this->susunSepertiContoh();

        $respons = $this->actingAs($this->kasir)->get(route('stok.riwayat', $this->minyak))
            ->assertOk()
            ->assertSee('Terjual, 14 transaksi');
        $this->assertTanpaRupiah($respons);
    }

    public function test_barang_tanpa_kejadian_menampilkan_keadaan_kosong(): void
    {
        $this->actingAs($this->pemilik)->get(route('stok.riwayat', $this->minyak))
            ->assertOk()
            ->assertSee('Belum ada kejadian untuk barang ini.')
            ->assertDontSee('<table', false);
    }

    public function test_keterangan_diloloskan(): void
    {
        $this->stok->simpanPenyesuaian($this->pemilik, $this->minyak->id, Penyesuaian::HITUNG_ULANG, 5, null);
        $this->stok->simpanPenyesuaian($this->pemilik, $this->minyak->id, Penyesuaian::RETUR, 1, '<script>alert(1)</script>');

        $this->actingAs($this->pemilik)->get(route('stok.riwayat', $this->minyak))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Retur, &lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_halaman_berikutnya_lewat_cursor_dan_kelompok_harian_tidak_terpotong(): void
    {
        $kemarin = Carbon::yesterday()->toDateString();
        $this->pada("{$kemarin} 07:00", fn () => $this->stok->simpanPenyesuaian($this->pemilik, $this->minyak->id, Penyesuaian::HITUNG_ULANG, 500, null));
        // 10 penjualan kemarin (satu kelompok) lalu 95 penjualan hari ini: 106 kejadian.
        for ($i = 0; $i < 10; $i++) {
            $this->pada(sprintf('%s 09:%02d', $kemarin, $i * 5), fn () => $this->jual($this->kasir, 1));
        }
        for ($i = 0; $i < 95; $i++) {
            $this->jual($this->kasir, 1);
        }

        $pertama = $this->actingAs($this->pemilik)->get(route('stok.riwayat', $this->minyak))->assertOk();
        $html = $pertama->getContent();

        // 95 hari ini di halaman pertama; kelompok kemarin dipindah utuh ke halaman berikutnya.
        $this->assertSame(95, substr_count($html, '<td class="s-riwayat__kejadian">Terjual</td>'));
        $this->assertStringNotContainsString('transaksi', $html);
        $this->assertSame(1, preg_match('/href="([^"]+sebelum=\d+)"[^>]*>\s*Kejadian lebih lama/', $html, $m));

        $this->actingAs($this->pemilik)->get(html_entity_decode($m[1]))
            ->assertOk()
            ->assertSee('Terjual, 10 transaksi')
            ->assertSee('Hitung ulang')
            ->assertSee('Kejadian terbaru')
            ->assertDontSee('Kejadian lebih lama');

        $this->assertSame(100, StokController::PER_HALAMAN);
    }

    public function test_barang_toko_lain_menjawab_404_dan_tamu_diarahkan_masuk(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, [], 10);

        $this->actingAs($this->pemilik)->get(route('stok.riwayat', $barangLain))->assertNotFound();
        $this->actingAs($this->kasir)->get(route('stok.riwayat', $barangLain))->assertNotFound();
        auth()->logout();
        $this->get(route('stok.riwayat', $this->minyak))->assertRedirect(route('masuk'));
    }

    private function pekerjaLain(): Pengguna
    {
        return $this->toko['pekerja'];
    }
}
