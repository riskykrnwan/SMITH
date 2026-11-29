<?php

namespace Tests\Feature;

use App\Http\Controllers\RekapController;
use App\Http\Requests\RekapRequest;
use App\Models\Barang;
use App\Models\Penjualan;
use App\Models\Penyesuaian;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Services\StokService;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Rekap harian dan halaman cetaknya (layar/rekap.md keputusan 1 sampai 3, database.md "Perhitungan untuk layar").
 * "Hari ini" = Senin 7 Des 2026 10.00 WIB.
 */
class RekapTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private const SEKARANG = '2026-12-07 10:00:00';

    private array $toko;

    private Barang $minyak;

    private Barang $air;

    private Barang $beras;

    private Barang $mi;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse(self::SEKARANG));
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $this->toko = $this->buatToko();
        // Minyak goreng: karton isi 12 botol, Rp18.000/botol, batas 5 karton. Stok awal besar (aman); tiap uji mengatur sendiri.
        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 500);
        $this->air = $this->buatBarang($this->toko, [
            'nama' => 'Air mineral', 'satuan_beli_id' => $this->toko['satuan']['dus']->id,
            'isi_per_satuan_beli' => 24, 'harga_jual' => 4_000, 'batas_pesan' => 3,
        ], 500);
        $this->beras = $this->buatBarang($this->toko, [
            'nama' => 'Beras', 'satuan_beli_id' => $this->toko['satuan']['karung']->id,
            'satuan_jual_id' => $this->toko['satuan']['kg']->id, 'isi_per_satuan_beli' => 25,
            'harga_jual' => 14_000, 'batas_pesan' => 2,
        ], 500);
        $this->mi = $this->buatBarang($this->toko, [
            'nama' => 'Mi instan', 'satuan_beli_id' => $this->toko['satuan']['dus']->id,
            'isi_per_satuan_beli' => 40, 'harga_jual' => 3_500, 'batas_pesan' => 3,
        ], 500);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---------------------------------------------------------------- Bantuan

    private function pada(string $waktu, Closure $aksi): mixed
    {
        Carbon::setTestNow(Carbon::parse($waktu));
        try {
            return $aksi();
        } finally {
            Carbon::setTestNow(Carbon::parse(self::SEKARANG));
        }
    }

    /** @param  array<int, array{0: Barang, 1: int|string}>  $isi */
    private function jual(string $waktu, array $isi, ?array $toko = null): Penjualan
    {
        $toko ??= $this->toko;

        return $this->pada($waktu, fn () => app(StokService::class)->simpanPenjualan(
            $toko['pemilik'],
            array_map(fn ($b) => ['barang_id' => $b[0]->id, 'jumlah' => $b[1]], $isi),
            true,
        ));
    }

    private function batalkan(Penjualan $p): void
    {
        app(StokService::class)->batalkanPenjualan($p, $this->toko['pemilik']);
    }

    private function masuk(string $tanggal, Barang $barang, int $jumlah, int $harga, ?array $toko = null): void
    {
        $toko ??= $this->toko;
        app(StokService::class)->simpanBarangMasuk($toko['pemilik'], $toko['pemasok']->id, Carbon::parse($tanggal), null, [
            ['barang_id' => $barang->id, 'satuan_id' => $barang->satuan_beli_id, 'jumlah' => $jumlah, 'harga_satuan' => $harga],
        ]);
    }

    private function aturStok(Barang $b, int|string $stok): void
    {
        app(StokService::class)->simpanPenyesuaian($this->toko['pemilik'], $b->id, Penyesuaian::HITUNG_ULANG, $stok, 'Atur stok uji');
    }

    private function rekap(array $query = [])
    {
        return $this->actingAs($this->toko['pemilik'])->get(route('rekap', $query))->assertOk();
    }

    private function cetak(array $query = [])
    {
        return $this->actingAs($this->toko['pemilik'])->get(route('rekap.cetak', $query))->assertOk();
    }

    /** @return array<string, array{nilai: string, catatan: string}> per label */
    private function stat($respons): array
    {
        return collect($respons->viewData('stat'))
            ->mapWithKeys(fn (array $s) => [$s['label'] => ['nilai' => $s['nilai'], 'catatan' => $s['catatan']]])
            ->all();
    }

    /** Toko lain dengan penjualan dan nota besar hari ini. Tidak boleh ikut terhitung. */
    private function tokoLainRamai(): void
    {
        $lain = $this->buatToko();
        $barang = $this->buatBarang($lain, ['nama' => 'Barang toko lain'], 1000);
        $this->jual('2026-12-07 08:00', [[$barang, 100]], $lain);
        $this->jual('2026-12-05 08:00', [[$barang, 100]], $lain);
        $this->masuk('2026-12-07', $barang, 10, 100_000, $lain);
    }

    // ---------------------------------------------------------------- Peran dan rute

    public function test_pekerja_ditolak_403_untuk_rekap_dan_halaman_cetak(): void
    {
        $this->actingAs($this->toko['pekerja'])->get(route('rekap'))->assertForbidden();
        $this->actingAs($this->toko['pekerja'])->get(route('rekap', ['tanggal' => '2026-12-05']))->assertForbidden();
        $this->actingAs($this->toko['pekerja'])->get(route('rekap.cetak'))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('rekap'))->assertRedirect(route('masuk'));
        $this->get(route('rekap.cetak'))->assertRedirect(route('masuk'));
    }

    public function test_pemilik_melihat_semua_bagian_rekap(): void
    {
        $this->rekap()
            ->assertSeeText('Rekap harian')
            ->assertSeeText('Ringkasan uang dan barang dalam satu hari.')
            ->assertSeeText('Senin, 7 Des 2026')
            ->assertSeeInOrder(['Penjualan', 'Barang masuk', 'Selisih uang', 'Paling sering dibeli', 'Perlu dipesan'])
            ->assertSeeText('Belum dikurangi sewa, listrik, gaji')
            ->assertSee('max="2026-12-07"', false)
            ->assertSee('value="2026-12-07"', false)
            ->assertSee(e(route('rekap.cetak', ['tanggal' => '2026-12-07'])), false)
            ->assertSeeText('Unduh rekap');
    }

    // ---------------------------------------------------------------- Angka

    public function test_penjualan_dan_jumlah_transaksi_hari_ini_dalam_wib_tanpa_yang_dibatalkan(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-12-06 23:59:59', [[$this->minyak, 10]]);              // kemarin: tidak dihitung
        $this->jual('2026-12-07 00:00:00', [[$this->minyak, 2]]);               // Rp36.000
        $this->jual('2026-12-07 08:00', [[$this->air, 2], [$this->mi, 4]]);     // Rp8.000 + Rp14.000
        $this->batalkan($this->jual('2026-12-07 09:00', [[$this->minyak, 5]])); // dibatalkan: tidak dihitung

        $stat = $this->stat($this->rekap());

        $this->assertSame(['nilai' => 'Rp58.000', 'catatan' => '2 transaksi'], $stat['Penjualan']);
    }

    public function test_penjualan_setelah_jam_sekarang_hari_ini_tetap_dihitung_sampai_23_59(): void
    {
        // Penjualan dicatat malam hari, rekap dibuka keesokan harinya untuk tanggal itu.
        $this->jual('2026-12-06 23:59:59', [[$this->air, 1]]);
        $this->jual('2026-12-07 00:00:01', [[$this->air, 5]]);

        $this->assertSame(['nilai' => 'Rp4.000', 'catatan' => '1 transaksi'], $this->stat($this->rekap(['tanggal' => '2026-12-06']))['Penjualan']);
    }

    public function test_barang_masuk_jumlah_nota_dan_selisih_uang(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-12-07 08:00', [[$this->minyak, 100]]);   // Rp1.800.000
        $this->masuk('2026-12-07', $this->minyak, 2, 195_000);     // Rp390.000
        $this->masuk('2026-12-07', $this->air, 3, 35_000);         // Rp105.000
        $this->masuk('2026-12-06', $this->air, 10, 35_000);        // kemarin: tidak dihitung

        $stat = $this->stat($this->rekap());

        $this->assertSame(['nilai' => 'Rp495.000', 'catatan' => '2 nota pemasok'], $stat['Barang masuk']);
        $this->assertSame(['nilai' => 'Rp1.305.000', 'catatan' => RekapController::CATATAN_SELISIH], $stat['Selisih uang']);
    }

    public function test_selisih_negatif_bila_barang_masuk_lebih_besar(): void
    {
        $this->jual('2026-12-07 08:00', [[$this->air, 10]]);       // Rp40.000
        $this->masuk('2026-12-07', $this->minyak, 1, 190_000);

        $respons = $this->rekap();
        $this->assertSame('-Rp150.000', $this->stat($respons)['Selisih uang']['nilai']);
        $respons->assertSeeText('-Rp150.000')->assertSeeText('Belum dikurangi sewa, listrik, gaji');
    }

    public function test_hari_tanpa_data_bernilai_nol(): void
    {
        $stat = $this->stat($this->rekap());

        $this->assertSame(['nilai' => 'Rp0', 'catatan' => '0 transaksi'], $stat['Penjualan']);
        $this->assertSame(['nilai' => 'Rp0', 'catatan' => '0 nota pemasok'], $stat['Barang masuk']);
        $this->assertSame('Rp0', $stat['Selisih uang']['nilai']);
        $this->rekap()->assertSeeText('Belum ada penjualan');
    }

    public function test_penjualan_online_yang_selesai_ikut_dihitung(): void
    {
        $pesanan = $this->buatPesanan($this->toko, [[$this->mi, 2]], Pesanan::SIAP); // Rp7.000
        app(PesananService::class)->selesaikan($pesanan, $this->toko['pemilik']);
        $this->buatPesanan($this->toko, [[$this->mi, 50]], Pesanan::BARU, 'PSN-UJI2'); // belum selesai: tidak dihitung

        $this->assertSame(['nilai' => 'Rp7.000', 'catatan' => '1 transaksi'], $this->stat($this->rekap())['Penjualan']);
    }

    // ---------------------------------------------------------------- Paling sering dibeli

    public function test_paling_sering_dibeli_menghitung_transaksi_hari_itu_saja(): void
    {
        $this->tokoLainRamai();
        foreach (range(1, 4) as $i) {
            $this->jual("2026-12-07 0{$i}:00", [[$this->mi, 1]]);
        }
        $this->jual('2026-12-07 06:00', [[$this->air, 1], [$this->mi, 3]]);
        $this->jual('2026-12-07 07:00', [[$this->air, 2]]);
        $this->jual('2026-12-07 07:30', [[$this->air, 1]]);
        $this->jual('2026-12-07 08:00', [[$this->beras, 1]]);
        $this->jual('2026-12-07 08:30', [[$this->beras, 1]]);
        $this->jual('2026-12-07 09:00', [[$this->minyak, 1]]);              // keempat: tidak tampil (tiga teratas)
        $this->batalkan($this->jual('2026-12-07 09:30', [[$this->minyak, 1]]));
        $this->batalkan($this->jual('2026-12-07 09:40', [[$this->minyak, 1]]));
        $this->jual('2026-12-06 12:00', [[$this->minyak, 1]]);              // kemarin: tidak dihitung
        $this->jual('2026-12-06 12:30', [[$this->minyak, 1]]);

        $laku = $this->rekap()->viewData('laku')->map(fn ($r) => [$r['nama'], $r['transaksi'], $r['persen']])->all();

        // Mi instan 5 transaksi (satu memuat dua barang tetap satu transaksi), air 3, beras 2. Bilah penuh = terbesar.
        $this->assertSame([['Mi instan', 5, 100], ['Air mineral', 3, 60], ['Beras', 2, 40]], $laku);
    }

    public function test_barang_yang_dihapus_tidak_tampil_di_paling_sering_dibeli_tetapi_uangnya_dihitung(): void
    {
        $this->jual('2026-12-07 08:00', [[$this->air, 1]]);
        $this->jual('2026-12-07 08:10', [[$this->minyak, 1]]);
        $this->minyak->delete();

        $respons = $this->rekap();
        $this->assertSame(['Air mineral'], $respons->viewData('laku')->pluck('nama')->all());
        $this->assertSame('Rp22.000', $this->stat($respons)['Penjualan']['nilai']);
    }

    // ---------------------------------------------------------------- Perlu dipesan

    public function test_perlu_dipesan_habis_dulu_dengan_badge_dan_tombol_buat_pesan(): void
    {
        $this->aturStok($this->air, 0);       // Habis
        $this->aturStok($this->minyak, 36);   // 3 karton < batas 5: Menipis
        $this->aturStok($this->beras, 25);    // 1 karung < batas 2: Menipis

        $respons = $this->rekap();
        $perlu = $respons->viewData('perlu')->map(fn ($b) => [$b['nama'], $b['sisa'], $b['habis']])->all();

        $this->assertSame([
            ['Air mineral', 'Habis', true],
            ['Minyak goreng', 'Sisa 3 karton', false],
            ['Beras', 'Sisa 1 karung', false],
        ], $perlu);
        $respons->assertSeeInOrder(['Air mineral', 'Habis', 'Minyak goreng', 'Sisa 3 karton', 'Beras', 'Sisa 1 karung'])
            ->assertSee(route('pesan-pemasok'), false)
            ->assertSeeText('Buat pesan')
            ->assertDontSeeText(RekapController::CATATAN_STOK_KINI);
    }

    public function test_semua_stok_aman_tanpa_tombol_buat_pesan(): void
    {
        $this->rekap()
            ->assertSeeText('Semua stok aman')
            ->assertDontSeeText('Buat pesan'); // menu tetap menautkan Pesan ke pemasok; tombol kartu tidak tampil
    }

    // ---------------------------------------------------------------- Tanggal

    public function test_tanggal_lampau_menampilkan_angka_hari_itu(): void
    {
        $this->jual('2026-12-05 09:00', [[$this->beras, 2]]);              // Rp28.000
        $this->jual('2026-12-05 10:00', [[$this->beras, 1], [$this->air, 1]]); // Rp18.000
        $this->batalkan($this->jual('2026-12-05 11:00', [[$this->minyak, 3]]));
        $this->masuk('2026-12-05', $this->air, 1, 35_000);
        $this->jual('2026-12-07 08:00', [[$this->minyak, 10]]);            // hari ini: tidak ikut
        $this->aturStok($this->air, 0);

        $respons = $this->rekap(['tanggal' => '2026-12-05']);
        $stat = $this->stat($respons);

        $this->assertSame(['nilai' => 'Rp46.000', 'catatan' => '2 transaksi'], $stat['Penjualan']);
        $this->assertSame(['nilai' => 'Rp35.000', 'catatan' => '1 nota pemasok'], $stat['Barang masuk']);
        $this->assertSame('Rp11.000', $stat['Selisih uang']['nilai']);
        $this->assertSame([['Beras', 2], ['Air mineral', 1]],
            $respons->viewData('laku')->map(fn ($r) => [$r['nama'], $r['transaksi']])->all());

        // Perlu dipesan tetap keadaan stok saat ini, dan itu dijelaskan.
        $this->assertSame(['Air mineral'], $respons->viewData('perlu')->pluck('nama')->all());
        $respons->assertSeeText('Sabtu, 5 Des 2026')
            ->assertSee('value="2026-12-05"', false)
            ->assertSee(e(route('rekap.cetak', ['tanggal' => '2026-12-05'])), false)
            ->assertSeeText(RekapController::CATATAN_STOK_KINI);
    }

    public function test_tanggal_masa_depan_ditolak_dan_kembali_ke_hari_ini(): void
    {
        $this->jual('2026-12-07 08:00', [[$this->air, 1]]);

        $this->actingAs($this->toko['pemilik'])
            ->get(route('rekap', ['tanggal' => '2026-12-08']))
            ->assertRedirect(route('rekap'))
            ->assertSessionHasErrors(['tanggal' => RekapRequest::PESAN_MASA_DEPAN]);

        $respons = $this->actingAs($this->toko['pemilik'])->followingRedirects()
            ->get(route('rekap', ['tanggal' => '2027-01-01']))
            ->assertOk()
            ->assertSeeText(RekapRequest::PESAN_MASA_DEPAN)
            ->assertSeeText('Senin, 7 Des 2026');
        $this->assertSame('Rp4.000', $this->stat($respons)['Penjualan']['nilai']);
    }

    public function test_hari_ini_boleh_dipilih_lewat_query(): void
    {
        $this->rekap(['tanggal' => '2026-12-07'])->assertSeeText('Senin, 7 Des 2026');
    }

    /** @return array<string, array{0: mixed}> */
    public static function tanggalTidakSah(): array
    {
        return [
            'format lain' => ['07-12-2026'],
            'tanggal tidak ada' => ['2026-02-30'],
            'teks' => ['kemarin'],
            'larik' => [['2026-12-05']],
        ];
    }

    #[DataProvider('tanggalTidakSah')]
    public function test_tanggal_tidak_sah_kembali_ke_hari_ini(mixed $tanggal): void
    {
        $this->actingAs($this->toko['pemilik'])
            ->get(route('rekap').'?'.http_build_query(['tanggal' => $tanggal]))
            ->assertRedirect(route('rekap'))
            ->assertSessionHasErrors(['tanggal' => RekapRequest::PESAN_TIDAK_SAH]);
    }

    // ---------------------------------------------------------------- Halaman cetak

    public function test_halaman_cetak_berisi_rekap_hari_terpilih(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-12-05 09:00', [[$this->beras, 2]]);   // Rp28.000
        $this->batalkan($this->jual('2026-12-05 10:00', [[$this->minyak, 3]]));
        $this->masuk('2026-12-05', $this->air, 1, 35_000);
        $this->jual('2026-12-07 08:00', [[$this->minyak, 10]]); // hari ini: tidak ikut
        $this->aturStok($this->air, 0);

        $respons = $this->cetak(['tanggal' => '2026-12-05']);
        $stat = $this->stat($respons);

        $this->assertSame(['nilai' => 'Rp28.000', 'catatan' => '1 transaksi'], $stat['Penjualan']);
        $this->assertSame(['nilai' => 'Rp35.000', 'catatan' => '1 nota pemasok'], $stat['Barang masuk']);
        $this->assertSame('-Rp7.000', $stat['Selisih uang']['nilai']);

        $respons->assertSee('<title>Rekap harian 5 Des 2026 | SMITH</title>', false)
            ->assertSeeText($this->toko['toko']->nama)
            ->assertSeeText('Sabtu, 5 Des 2026')
            ->assertSeeInOrder(['Ringkasan uang', 'Penjualan', 'Rp28.000', 'Barang masuk', 'Rp35.000', 'Selisih uang', '-Rp7.000',
                'Paling sering dibeli', 'Beras', '1 transaksi', 'Perlu dipesan', 'Air mineral', 'Habis'])
            ->assertSeeText('Belum dikurangi sewa, listrik, gaji')
            ->assertSeeText(RekapController::CATATAN_STOK_KINI)
            ->assertSeeText('Cetak atau simpan PDF')
            ->assertSee('data-s-tidak-dicetak', false)
            ->assertSee(e(route('rekap', ['tanggal' => '2026-12-05'])), false)
            ->assertSeeText('oleh '.$this->toko['pemilik']->nama)
            ->assertDontSeeText('Barang toko lain')
            ->assertDontSeeText('Rp1.800.000');
    }

    public function test_halaman_cetak_tanpa_tanggal_adalah_hari_ini(): void
    {
        $this->jual('2026-12-07 08:00', [[$this->air, 3]]);

        $respons = $this->cetak();
        $this->assertSame('Rp12.000', $this->stat($respons)['Penjualan']['nilai']);
        $respons->assertSeeText('Senin, 7 Des 2026')->assertDontSeeText(RekapController::CATATAN_STOK_KINI);
    }

    public function test_halaman_cetak_menolak_tanggal_masa_depan_dan_tidak_sah(): void
    {
        $this->actingAs($this->toko['pemilik'])
            ->get(route('rekap.cetak', ['tanggal' => '2026-12-08']))
            ->assertRedirect(route('rekap.cetak'))
            ->assertSessionHasErrors(['tanggal' => RekapRequest::PESAN_MASA_DEPAN]);

        $this->actingAs($this->toko['pemilik'])
            ->get(route('rekap.cetak', ['tanggal' => '2026-13-01']))
            ->assertRedirect(route('rekap.cetak'))
            ->assertSessionHasErrors(['tanggal' => RekapRequest::PESAN_TIDAK_SAH]);
    }

    public function test_tombol_unduh_rekap_di_beranda_membuka_halaman_cetak_hari_ini(): void
    {
        $this->actingAs($this->toko['pemilik'])->get(route('beranda'))->assertOk()
            ->assertSeeText('Unduh rekap')
            ->assertSee('href="'.route('rekap.cetak').'"', false);
    }

    // ---------------------------------------------------------------- Rute "/"

    public function test_akar_menampilkan_halaman_depan_untuk_tamu(): void
    {
        // Sejak tahap 8 tamu melihat Landing (LandingTest), bukan dialihkan ke halaman masuk.
        $this->get('/')->assertOk()->assertSeeText('Catat jualan, stok toko terhitung sendiri');
    }

    public function test_akar_mengarahkan_pengguna_ke_halaman_awal_perannya(): void
    {
        $this->actingAs($this->toko['pemilik'])->get('/')->assertRedirect(route('beranda'));
        $this->actingAs($this->toko['pekerja'])->get('/')->assertRedirect(route('jual'));
    }

    public function test_halaman_bawaan_laravel_sudah_tidak_ada(): void
    {
        $this->assertFalse(view()->exists('welcome'));
        $this->get('/')->assertDontSee('Laravel');
    }
}
