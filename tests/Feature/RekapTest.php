<?php

namespace Tests\Feature;

use App\Http\Controllers\RekapController;
use App\Http\Requests\RekapRequest;
use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penjualan;
use App\Models\Penyesuaian;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Services\StokService;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Rekap harian, mingguan, bulanan, tahunan dan halaman cetaknya (layar/rekap.md, database.md "Perhitungan untuk
 * layar"). "Hari ini" = Senin 7 Des 2026 10.00 WIB. Minggu berjalan: Senin 7 sampai Minggu 13 Des 2026.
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
        // Minyak goreng Rp18.000/botol (karton isi 12, batas 5 karton), air Rp4.000/botol, beras Rp14.000/kg, mi Rp3.500.
        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 5000);
        $this->air = $this->buatBarang($this->toko, [
            'nama' => 'Air mineral', 'satuan_beli_id' => $this->toko['satuan']['dus']->id,
            'isi_per_satuan_beli' => 24, 'harga_jual' => 4_000, 'batas_pesan' => 3,
        ], 5000);
        $this->beras = $this->buatBarang($this->toko, [
            'nama' => 'Beras', 'satuan_beli_id' => $this->toko['satuan']['karung']->id,
            'satuan_jual_id' => $this->toko['satuan']['kg']->id, 'isi_per_satuan_beli' => 25,
            'harga_jual' => 14_000, 'batas_pesan' => 2,
        ], 5000);
        $this->mi = $this->buatBarang($this->toko, [
            'nama' => 'Mi instan', 'satuan_beli_id' => $this->toko['satuan']['dus']->id,
            'isi_per_satuan_beli' => 40, 'harga_jual' => 3_500, 'batas_pesan' => 3,
        ], 5000);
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

    /** @return array<string, array{nilai: string, badge: ?string, catatan: string}> per label */
    private function stat($respons): array
    {
        return collect($respons->viewData('stat'))
            ->mapWithKeys(fn (array $s) => [$s['label'] => ['nilai' => $s['nilai'], 'badge' => $s['badge'], 'catatan' => $s['catatan']]])
            ->all();
    }

    /** @return array<int, int> nilai tiap batang grafik */
    private function grafik($respons): array
    {
        return array_column($respons->viewData('grafik')['data'], 'nilai');
    }

    /** Toko lain dengan penjualan dan nota besar di setiap periode. Tidak boleh ikut terhitung. */
    private function tokoLainRamai(): void
    {
        $lain = $this->buatToko();
        $barang = $this->buatBarang($lain, ['nama' => 'Barang toko lain'], 10_000);
        foreach (['2026-12-07 08:00', '2026-12-05 08:00', '2026-11-10 08:00', '2026-02-01 08:00', '2025-06-01 08:00'] as $waktu) {
            $this->jual($waktu, [[$barang, 100]], $lain); // Rp1.800.000
        }
        $this->masuk('2026-12-07', $barang, 10, 100_000, $lain);
        $pesanan = $this->buatPesanan($lain, [[$barang, 1]], Pesanan::SIAP, 'PSN-LAIN');
        $this->pada('2026-12-07 09:00', fn () => app(PesananService::class)->selesaikan($pesanan, $lain['pemilik']));
    }

    public static function periode(): array
    {
        return ['harian' => ['harian'], 'mingguan' => ['mingguan'], 'bulanan' => ['bulanan'], 'tahunan' => ['tahunan']];
    }

    // ---------------------------------------------------------------- Peran dan rute

    #[DataProvider('periode')]
    public function test_pekerja_dan_pemasok_ditolak_403_di_rekap_dan_halaman_cetak(string $periode): void
    {
        $agen = Pemasok::create(['toko_id' => $this->toko['toko']->id, 'nama' => 'Agen uji']);
        $akunAgen = Pengguna::factory()->pemasok()->create(['toko_id' => $this->toko['toko']->id, 'pemasok_id' => $agen->id]);

        foreach ([$this->toko['pekerja'], $akunAgen] as $akun) {
            foreach (['rekap', 'rekap.cetak'] as $rute) {
                $this->actingAs($akun)->get(route($rute, ['periode' => $periode]))->assertForbidden();
                $this->actingAs($akun)->get(route($rute, ['periode' => $periode, 'tanggal' => '2026-11-20']))->assertForbidden();
            }
        }
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('rekap', ['periode' => 'tahunan']))->assertRedirect(route('masuk'));
        $this->get(route('rekap.cetak'))->assertRedirect(route('masuk'));
    }

    public function test_tanpa_periode_adalah_harian_dan_menu_bernama_rekap(): void
    {
        $respons = $this->rekap();

        $this->assertSame('harian', $respons->viewData('periode')->jenis);
        $respons->assertSeeText('Senin, 7 Des 2026')
            ->assertSee('aria-label="Rekap" title="Rekap"', false)
            ->assertDontSeeText('Rekap harian');
        $this->assertMatchesRegularExpression(
            '#<a href="'.preg_quote(route('rekap'), '#').'" class="s-segmen__item"\s+aria-current="page"\s*>#',
            $respons->getContent(),
        );
        $respons
            ->assertDontSeeText('Rekap harian');

        // Tautan lama ?tanggal= tetap rekap harian tanggal itu.
        $this->assertSame('harian', $this->rekap(['tanggal' => '2026-12-05'])->viewData('periode')->jenis);
    }

    public function test_semua_bagian_rekap_dan_perlu_dipesan_hanya_di_tab_harian(): void
    {
        $this->rekap()
            ->assertSeeText('Ringkasan uang dan barang per hari, minggu, bulan, atau tahun.')
            ->assertSeeInOrder(['Harian', 'Mingguan', 'Bulanan', 'Tahunan'])
            ->assertSeeInOrder(['Penjualan', 'Transaksi', 'Barang masuk', 'Selisih uang', 'Penjualan per jam', 'Pembayaran',
                'Paling laris', 'Pesanan online', 'Perlu dipesan'])
            ->assertSeeText('Belum dikurangi sewa, listrik, gaji')
            ->assertDontSeeText('Laba');

        foreach (['mingguan' => 'Penjualan per hari', 'bulanan' => 'Penjualan per tanggal', 'tahunan' => 'Penjualan per bulan'] as $periode => $judul) {
            $respons = $this->rekap(['periode' => $periode])
                ->assertSeeInOrder(['Penjualan', 'Transaksi', 'Barang masuk', 'Selisih uang', $judul, 'Pembayaran', 'Paling laris', 'Pesanan online'])
                ->assertDontSeeText('Perlu dipesan')
                ->assertDontSeeText('Laba');
            $this->assertNull($respons->viewData('perlu'));
        }
    }

    // ---------------------------------------------------------------- Total dan batas periode (WIB)

    public function test_harian_menghitung_00_00_sampai_23_59_tanpa_yang_dibatalkan(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-12-06 23:59:59', [[$this->minyak, 10]]);              // kemarin
        $this->jual('2026-12-07 00:00:00', [[$this->minyak, 2]]);               // Rp36.000
        $this->jual('2026-12-07 08:00', [[$this->air, 2], [$this->mi, 4]]);     // Rp22.000
        $this->batalkan($this->jual('2026-12-07 09:00', [[$this->minyak, 5]])); // dibatalkan
        $this->jual('2026-12-07 23:59:59', [[$this->air, 1]]);                  // Rp4.000 (dicatat malam)

        $stat = $this->stat($this->rekap());
        $this->assertSame('Rp62.000', $stat['Penjualan']['nilai']);
        $this->assertSame('3 transaksi', $stat['Transaksi']['nilai']);

        $this->assertSame('Rp180.000', $this->stat($this->rekap(['tanggal' => '2026-12-06']))['Penjualan']['nilai']);
    }

    public function test_mingguan_senin_sampai_minggu_dengan_batas_minggu_23_59_dan_senin_00_00(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-11-29 23:59:59', [[$this->air, 100]]);  // Minggu sebelum: minggu 23–29 Nov
        $this->jual('2026-11-30 00:00:00', [[$this->air, 1]]);    // Senin: Rp4.000
        $this->jual('2026-12-03 12:00', [[$this->beras, 2]]);     // Rp28.000
        $this->jual('2026-12-06 23:59:59', [[$this->mi, 2]]);     // Minggu 23.59: Rp7.000
        $this->jual('2026-12-07 00:00:00', [[$this->minyak, 1]]); // Senin berikutnya: minggu berjalan Rp18.000

        $lalu = $this->rekap(['periode' => 'mingguan', 'tanggal' => '2026-12-02']);
        $this->assertSame('30 Nov – 6 Des 2026', $lalu->viewData('teksPeriode'));
        $this->assertSame(['Rp39.000', '3 transaksi'], [$this->stat($lalu)['Penjualan']['nilai'], $this->stat($lalu)['Transaksi']['nilai']]);
        $this->assertSame([4_000, 0, 0, 28_000, 0, 0, 7_000], $this->grafik($lalu));

        $kini = $this->rekap(['periode' => 'mingguan']);
        $this->assertSame('7–13 Des 2026', $kini->viewData('teksPeriode'));
        $this->assertSame('Rp18.000', $this->stat($kini)['Penjualan']['nilai']);
        $this->assertSame([18_000, 0, 0, 0, 0, 0, 0], $this->grafik($kini));
    }

    public function test_bulanan_bulan_kalender_dengan_batas_akhir_bulan(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-10-31 23:59:59', [[$this->air, 100]]);  // Oktober
        $this->jual('2026-11-01 00:00:00', [[$this->air, 1]]);    // Rp4.000
        $this->jual('2026-11-15 12:00', [[$this->beras, 1]]);     // Rp14.000
        $this->jual('2026-11-30 23:59:59', [[$this->mi, 2]]);     // Rp7.000
        $this->jual('2026-12-01 00:00:00', [[$this->minyak, 1]]); // Desember: Rp18.000

        $november = $this->rekap(['periode' => 'bulanan', 'tanggal' => '2026-11-20']);
        $this->assertSame('Nov 2026', $november->viewData('teksPeriode'));
        $this->assertSame('Rp25.000', $this->stat($november)['Penjualan']['nilai']);
        $grafik = $this->grafik($november);
        $this->assertCount(30, $grafik);
        $this->assertSame([4_000, 14_000, 7_000], [$grafik[0], $grafik[14], $grafik[29]]);
        $this->assertSame(25_000, array_sum($grafik));

        $desember = $this->rekap(['periode' => 'bulanan']);
        $this->assertSame('Rp18.000', $this->stat($desember)['Penjualan']['nilai']);
        $this->assertCount(31, $this->grafik($desember));
    }

    public function test_tahunan_1_januari_sampai_31_desember_dengan_batas_tahun(): void
    {
        $this->tokoLainRamai();
        $this->jual('2025-01-01 00:00:00', [[$this->air, 1]]);     // 2025: Rp4.000
        $this->jual('2025-07-15 12:00', [[$this->beras, 1]]);      // Rp14.000
        $this->jual('2025-12-31 23:59:59', [[$this->mi, 2]]);      // Rp7.000
        $this->jual('2026-01-01 00:00:00', [[$this->minyak, 1]]);  // 2026: Rp18.000
        $this->jual('2026-12-07 08:00', [[$this->minyak, 1]]);     // Rp18.000
        $this->batalkan($this->jual('2026-06-01 08:00', [[$this->minyak, 50]]));

        $lalu = $this->rekap(['periode' => 'tahunan', 'tanggal' => '2025-03-03']);
        $this->assertSame('2025', $lalu->viewData('teksPeriode'));
        $this->assertSame(['Rp25.000', '3 transaksi'], [$this->stat($lalu)['Penjualan']['nilai'], $this->stat($lalu)['Transaksi']['nilai']]);
        $this->assertSame([4_000, 0, 0, 0, 0, 0, 14_000, 0, 0, 0, 0, 7_000], $this->grafik($lalu));

        $kini = $this->rekap(['periode' => 'tahunan']);
        $this->assertSame(['Rp36.000', '2 transaksi'], [$this->stat($kini)['Penjualan']['nilai'], $this->stat($kini)['Transaksi']['nilai']]);
        $this->assertSame([18_000, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 18_000], $this->grafik($kini));
    }

    public function test_grafik_harian_per_jam_dan_batang_yang_disorot(): void
    {
        $this->jual('2026-12-07 00:30', [[$this->air, 1]]);
        $this->jual('2026-12-07 08:15', [[$this->mi, 2]]);
        $this->jual('2026-12-07 08:45', [[$this->air, 1]]);
        $this->jual('2026-12-05 23:59:59', [[$this->beras, 2]]);

        $kini = $this->rekap();
        $grafik = $this->grafik($kini);
        $this->assertCount(24, $grafik);
        $this->assertSame([4_000, 11_000], [$grafik[0], $grafik[8]]);
        $this->assertSame(15_000, array_sum($grafik));
        // Hari berjalan: batang jam sekarang (10.00) yang disorot.
        $this->assertSame(10, $kini->viewData('grafik')['aktif']);
        $this->assertSame(['00', '', '', '03'], array_slice(array_column($kini->viewData('grafik')['data'], 'label'), 0, 4));

        // Hari lampau: batang terbesar yang disorot.
        $lalu = $this->rekap(['tanggal' => '2026-12-05']);
        $this->assertSame(23, $lalu->viewData('grafik')['aktif']);
        $this->assertSame('Pukul 23.00 sampai 23.59', $lalu->viewData('grafik')['data'][23]['judul']);
    }

    public function test_data_toko_lain_tidak_ikut_di_semua_periode(): void
    {
        $this->tokoLainRamai();

        foreach (['harian', 'mingguan', 'bulanan', 'tahunan'] as $periode) {
            foreach ([[], ['tanggal' => '2026-02-01'], ['tanggal' => '2025-06-01']] as $tanggal) {
                $respons = $this->rekap(['periode' => $periode] + $tanggal);
                $stat = $this->stat($respons);
                $this->assertSame(['Rp0', '0 transaksi', 'Rp0'], [$stat['Penjualan']['nilai'], $stat['Transaksi']['nilai'], $stat['Barang masuk']['nilai']], $periode);
                $this->assertSame(0, array_sum($this->grafik($respons)));
                $this->assertSame(['selesai' => 0, 'dibatalkan' => 0], $respons->viewData('pesanan'));
                $respons->assertDontSeeText('Barang toko lain');
            }
        }
    }

    // ---------------------------------------------------------------- Perbandingan

    public function test_periode_lampau_dibandingkan_penuh_dengan_penuh(): void
    {
        // Minggu 23–29 Nov: Rp40.000, 2 transaksi. Minggu 30 Nov–6 Des: Rp51.500, 2 transaksi.
        $this->jual('2026-11-22 08:00', [[$this->air, 5]]);   // Minggu 22 Nov: Rp20.000 (minggu 16–22 Nov)
        $this->jual('2026-11-23 08:00', [[$this->air, 5]]);   // Senin: Rp20.000
        $this->jual('2026-11-29 23:59', [[$this->air, 5]]);   // Minggu: Rp20.000
        $this->jual('2026-12-01 08:00', [[$this->air, 10]]);  // Rp40.000
        $this->jual('2026-12-06 09:00', [[$this->air, 2], [$this->mi, 1]]); // Minggu: Rp11.500

        $stat = $this->stat($this->rekap(['periode' => 'mingguan', 'tanggal' => '2026-12-02']));
        $this->assertSame(['nilai' => 'Rp51.500', 'badge' => 'Naik 28%', 'catatan' => 'dari minggu sebelumnya'], $stat['Penjualan']);
        $this->assertSame(['nilai' => '2 transaksi', 'badge' => 'Sama', 'catatan' => 'dari minggu sebelumnya'], $stat['Transaksi']);

        // Hari lampau: 23 Nov (Rp20.000) dibanding 22 Nov (Rp20.000) sama; 2 Des (Rp0) dibanding 1 Des turun 100%;
        // 1 Des dibanding 30 Nov (Rp0): belum ada pembanding.
        $this->assertSame('Sama', $this->stat($this->rekap(['tanggal' => '2026-11-23']))['Penjualan']['badge']);
        $this->assertSame(['nilai' => 'Rp0', 'badge' => 'Turun 100%', 'catatan' => 'dari hari sebelumnya'],
            $this->stat($this->rekap(['tanggal' => '2026-12-02']))['Penjualan']);
        $this->assertSame(['nilai' => 'Rp40.000', 'badge' => null, 'catatan' => RekapController::TANPA_PEMBANDING],
            $this->stat($this->rekap(['tanggal' => '2026-12-01']))['Penjualan']);

        // Bulan dan tahun pertama berjualan: belum ada pembanding.
        $this->assertSame(RekapController::TANPA_PEMBANDING, $this->stat($this->rekap(['periode' => 'bulanan', 'tanggal' => '2026-11-15']))['Penjualan']['catatan']);
        $this->assertSame(RekapController::TANPA_PEMBANDING, $this->stat($this->rekap(['periode' => 'tahunan']))['Penjualan']['catatan']);
        $this->rekap(['periode' => 'tahunan'])->assertSeeText('Belum ada pembanding');
    }

    public function test_perbandingan_kenaikan_kecil_dan_turun(): void
    {
        $this->jual('2026-10-15 08:00', [[$this->minyak, 1000]]); // Oktober Rp18.000.000
        $this->jual('2026-11-15 08:00', [[$this->minyak, 1001]]); // November Rp18.018.000: naik 0,1%
        $this->assertSame('Naik <1%', $this->stat($this->rekap(['periode' => 'bulanan', 'tanggal' => '2026-11-15']))['Penjualan']['badge']);

        $this->jual('2026-09-15 08:00', [[$this->minyak, 2000]]); // September Rp36.000.000; Oktober turun 50%
        $this->assertSame('Turun 50%', $this->stat($this->rekap(['periode' => 'bulanan', 'tanggal' => '2026-10-31']))['Penjualan']['badge']);
    }

    // ---------------------------------------------------------------- Perbandingan periode berjalan

    /** Rekap dibuka pada $sekarang (WIB), setelah data dicatat. */
    private function rekapPada(string $sekarang, array $query = [])
    {
        Carbon::setTestNow(Carbon::parse($sekarang));

        return $this->rekap($query);
    }

    public function test_harian_berjalan_dibanding_kemarin_sampai_jam_yang_sama(): void
    {
        $this->jual('2026-12-06 09:00', [[$this->air, 5]]);   // kemarin 09.00: ikut (Rp20.000)
        $this->jual('2026-12-06 10:00', [[$this->air, 50]]);  // kemarin tepat 10.00: tidak ikut
        $this->jual('2026-12-06 18:00', [[$this->air, 50]]);  // kemarin sore: tidak ikut
        $this->jual('2026-12-07 08:00', [[$this->air, 10]]);  // hari ini: Rp40.000

        $stat = $this->stat($this->rekap());
        $this->assertSame(['nilai' => 'Rp40.000', 'badge' => 'Naik 100%', 'catatan' => 'dibanding kemarin sampai pukul 10.00'], $stat['Penjualan']);
        $this->assertSame(['nilai' => '1 transaksi', 'badge' => 'Sama', 'catatan' => 'dibanding kemarin sampai pukul 10.00'], $stat['Transaksi']);

        // Kemarin (hari lampau) tetap penuh dengan penuh: Rp420.000 dibanding Sabtu (Rp0).
        $this->assertSame(RekapController::TANPA_PEMBANDING, $this->stat($this->rekap(['tanggal' => '2026-12-06']))['Penjualan']['catatan']);
    }

    public function test_mingguan_berjalan_dibanding_senin_sampai_hari_yang_sama_minggu_lalu(): void
    {
        $this->jual('2026-11-25 08:00', [[$this->air, 5]]);   // minggu 23–29 Nov, untuk pembanding minggu lampau
        $this->jual('2026-11-30 08:00', [[$this->air, 5]]);   // Senin lalu: Rp20.000
        $this->jual('2026-12-02 23:59', [[$this->air, 5]]);   // Rabu lalu: Rp20.000
        $this->jual('2026-12-03 08:00', [[$this->air, 50]]);  // Kamis lalu: tidak ikut
        $this->jual('2026-12-07 08:00', [[$this->air, 10]]);  // Senin ini: Rp40.000

        // Senin: dibanding Senin minggu lalu saja.
        $this->assertSame(['nilai' => 'Rp40.000', 'badge' => 'Naik 100%', 'catatan' => 'dibanding Senin minggu lalu'],
            $this->stat($this->rekap(['periode' => 'mingguan']))['Penjualan']);

        // Rabu: dibanding Senin sampai Rabu minggu lalu (Rp40.000), tanpa Kamis.
        $respons = $this->rekapPada('2026-12-09 15:00', ['periode' => 'mingguan']);
        $this->assertSame(['nilai' => 'Rp40.000', 'badge' => 'Sama', 'catatan' => 'dibanding Senin–Rabu minggu lalu'], $this->stat($respons)['Penjualan']);
        $respons->assertSeeInOrder(['Penjualan', 'Rp40.000', 'Sama', 'dibanding Senin–Rabu minggu lalu']);

        // Minggu lampau tetap penuh dengan penuh.
        $this->assertSame('dari minggu sebelumnya', $this->stat($this->rekapPada('2026-12-09 15:00', ['periode' => 'mingguan', 'tanggal' => '2026-12-01']))['Penjualan']['catatan']);
    }

    public function test_bulanan_berjalan_dibanding_tanggal_yang_sama_bulan_lalu(): void
    {
        $this->jual('2026-11-01 08:00', [[$this->air, 5]]);   // ikut (Rp20.000)
        $this->jual('2026-11-07 23:59', [[$this->air, 5]]);   // ikut (Rp20.000)
        $this->jual('2026-11-08 00:00', [[$this->air, 50]]);  // tidak ikut
        $this->jual('2026-12-03 08:00', [[$this->air, 15]]);  // Desember: Rp60.000

        $this->assertSame(['nilai' => 'Rp60.000', 'badge' => 'Naik 50%', 'catatan' => 'dibanding 1–7 November'],
            $this->stat($this->rekap(['periode' => 'bulanan']))['Penjualan']);
    }

    public function test_31_maret_dibanding_seluruh_februari(): void
    {
        $this->jual('2026-02-01 08:00', [[$this->air, 5]]);   // Rp20.000
        $this->jual('2026-02-28 23:59', [[$this->air, 5]]);   // tanggal terakhir Februari: ikut (Rp20.000)
        $this->jual('2026-03-01 08:00', [[$this->air, 10]]);  // Maret: Rp40.000
        $this->jual('2026-03-31 08:00', [[$this->air, 5]]);   // Rp20.000

        $stat = $this->stat($this->rekapPada('2026-03-31 12:00', ['periode' => 'bulanan']));
        $this->assertSame(['nilai' => 'Rp60.000', 'badge' => 'Naik 50%', 'catatan' => 'dibanding 1–28 Februari'], $stat['Penjualan']);
        $this->assertSame(['nilai' => '2 transaksi', 'badge' => 'Sama', 'catatan' => 'dibanding 1–28 Februari'], $stat['Transaksi']);

        // 30 Maret juga dibanding seluruh Februari. 1 Maret dibanding 1 Februari saja (Rp20.000); angka Maret yang
        // tampil tetap seluruh bulan, di uji ini termasuk penjualan bertanggal 31 Maret (Rp60.000).
        $this->assertSame('dibanding 1–28 Februari', $this->stat($this->rekapPada('2026-03-30 12:00', ['periode' => 'bulanan']))['Penjualan']['catatan']);
        $this->assertSame(['nilai' => 'Rp60.000', 'badge' => 'Naik 200%', 'catatan' => 'dibanding 1 Februari'],
            $this->stat($this->rekapPada('2026-03-01 12:00', ['periode' => 'bulanan']))['Penjualan']);
    }

    public function test_januari_dibanding_desember_tahun_lalu(): void
    {
        $this->jual('2025-12-05 08:00', [[$this->air, 5]]);   // ikut
        $this->jual('2025-12-06 08:00', [[$this->air, 50]]);  // tidak ikut
        $this->jual('2026-01-02 08:00', [[$this->air, 5]]);

        $this->assertSame(['nilai' => 'Rp20.000', 'badge' => 'Sama', 'catatan' => 'dibanding 1–5 Desember 2025'],
            $this->stat($this->rekapPada('2026-01-05 09:00', ['periode' => 'bulanan']))['Penjualan']);
    }

    public function test_tahunan_berjalan_dibanding_1_januari_sampai_tanggal_yang_sama_tahun_lalu(): void
    {
        $this->jual('2025-01-01 00:00', [[$this->air, 5]]);   // ikut (Rp20.000)
        $this->jual('2025-12-07 23:59', [[$this->air, 5]]);   // ikut (Rp20.000)
        $this->jual('2025-12-08 08:00', [[$this->air, 50]]);  // tidak ikut
        $this->jual('2026-06-01 08:00', [[$this->air, 10]]);  // 2026: Rp40.000

        $this->assertSame(['nilai' => 'Rp40.000', 'badge' => 'Sama', 'catatan' => 'dibanding 1 Januari – 7 Desember 2025'],
            $this->stat($this->rekap(['periode' => 'tahunan']))['Penjualan']);

        // 1 Januari dibanding 1 Januari tahun lalu saja (Rp20.000). Angka 2026 yang tampil tetap seluruh tahun, di uji
        // ini termasuk penjualan bertanggal Juni (Rp40.000).
        $this->assertSame(['nilai' => 'Rp40.000', 'badge' => 'Naik 100%', 'catatan' => 'dibanding 1 Januari 2025'],
            $this->stat($this->rekapPada('2026-01-01 09:00', ['periode' => 'tahunan']))['Penjualan']);

        // Tahun lampau tetap penuh dengan penuh: 2025 dibanding 2024 (Rp0).
        $this->assertSame(RekapController::TANPA_PEMBANDING, $this->stat($this->rekap(['periode' => 'tahunan', 'tanggal' => '2025-05-05']))['Penjualan']['catatan']);
    }
    // ---------------------------------------------------------------- Isi lain

    public function test_barang_masuk_nota_dan_selisih_per_periode(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-12-07 08:00', [[$this->minyak, 100]]); // Rp1.800.000
        $this->masuk('2026-12-07', $this->minyak, 2, 195_000);   // Rp390.000
        $this->masuk('2026-11-30', $this->air, 3, 35_000);       // Senin minggu lalu: Rp105.000
        $this->masuk('2026-11-29', $this->air, 10, 35_000);      // Minggu 29 Nov: Rp350.000

        $harian = $this->stat($this->rekap());
        $this->assertSame(['Rp390.000', '1 nota pemasok'], [$harian['Barang masuk']['nilai'], $harian['Barang masuk']['catatan']]);
        $this->assertSame(['Rp1.410.000', RekapController::CATATAN_SELISIH], [$harian['Selisih uang']['nilai'], $harian['Selisih uang']['catatan']]);

        $mingguLalu = $this->stat($this->rekap(['periode' => 'mingguan', 'tanggal' => '2026-11-30']));
        $this->assertSame(['Rp105.000', '1 nota pemasok', '-Rp105.000'],
            [$mingguLalu['Barang masuk']['nilai'], $mingguLalu['Barang masuk']['catatan'], $mingguLalu['Selisih uang']['nilai']]);

        $november = $this->stat($this->rekap(['periode' => 'bulanan', 'tanggal' => '2026-11-01']));
        $this->assertSame(['Rp455.000', '2 nota pemasok'], [$november['Barang masuk']['nilai'], $november['Barang masuk']['catatan']]);
        $tahun = $this->stat($this->rekap(['periode' => 'tahunan']));
        $this->assertSame(['Rp845.000', '3 nota pemasok'], [$tahun['Barang masuk']['nilai'], $tahun['Barang masuk']['catatan']]);
    }

    public function test_penjualan_per_cara_bayar_mengikuti_periode(): void
    {
        $this->pada('2026-12-03 08:00', fn () => app(StokService::class)->simpanPenjualan($this->toko['pemilik'],
            [['barang_id' => $this->air->id, 'jumlah' => 5]], true, 'qris'));
        $this->pada('2026-12-07 08:00', fn () => app(StokService::class)->simpanPenjualan($this->toko['pemilik'],
            [['barang_id' => $this->air->id, 'jumlah' => 2]], true, 'tunai', 10_000));
        $this->jual('2026-11-20 08:00', [[$this->air, 1]]); // tanpa metode: Belum tercatat, November

        $metode = fn ($respons) => collect($respons->viewData('perMetode'))->mapWithKeys(fn ($m) => [$m['label'] => [$m['total'], $m['transaksi']]])->all();

        $this->assertSame(['Tunai' => [0, 0], 'QRIS' => [20_000, 1], 'Transfer' => [0, 0]], $metode($this->rekap(['periode' => 'mingguan', 'tanggal' => '2026-12-03'])));
        $this->assertSame(['Tunai' => [8_000, 1], 'QRIS' => [0, 0], 'Transfer' => [0, 0]], $metode($this->rekap(['periode' => 'mingguan'])));
        $this->assertSame(['Tunai' => [8_000, 1], 'QRIS' => [20_000, 1], 'Transfer' => [0, 0]], $metode($this->rekap(['periode' => 'bulanan'])));
        $this->assertSame(['Tunai' => [8_000, 1], 'QRIS' => [20_000, 1], 'Transfer' => [0, 0], 'Belum tercatat' => [4_000, 1]],
            $metode($this->rekap(['periode' => 'tahunan'])));
    }

    public function test_paling_laris_lima_barang_menurut_nilai_penjualan_dalam_periode(): void
    {
        $gula = $this->buatBarang($this->toko, ['nama' => 'Gula pasir'], 5000);
        $kopi = $this->buatBarang($this->toko, ['nama' => 'Kopi bubuk'], 5000);
        $teh = $this->buatBarang($this->toko, ['nama' => 'Teh celup'], 5000);

        $this->jual('2026-12-01 08:00', [[$this->mi, 20], [$this->air, 3]]);
        $this->jual('2026-12-02 08:00', [[$this->mi, 10]]);
        $this->jual('2026-12-03 08:00', [[$this->beras, 12]]);
        $this->jual('2026-12-04 08:00', [[$this->air, 3], [$gula, 5]]);
        $this->jual('2026-12-05 08:00', [[$kopi, 4], [$teh, 1]]);
        $this->batalkan($this->jual('2026-12-05 09:00', [[$teh, 500]]));  // dibatalkan: tidak ikut
        $this->jual('2026-11-10 08:00', [[$this->minyak, 900]]);           // bulan lalu: tidak ikut di Desember

        $respons = $this->rekap(['periode' => 'bulanan']);
        $laku = $respons->viewData('laku')->map(fn ($r) => [$r['nama'], $r['nilai'], $r['jumlah'], $r['transaksi'], $r['persen']])->all();

        // Menurut nilai penjualan, bukan jumlah: mi 30 bungkus (Rp105.000) kalah dari beras 12 kg (Rp168.000), dan
        // air 6 botol (Rp24.000) di bawah gula dan kopi. Teh (Rp18.000) tidak masuk lima besar.
        $this->assertSame([
            ['Beras', 'Rp168.000', '12 kg', 1, 100],
            ['Mi instan', 'Rp105.000', '30 botol', 2, 63],
            ['Gula pasir', 'Rp90.000', '5 botol', 1, 54],
            ['Kopi bubuk', 'Rp72.000', '4 botol', 1, 43],
            ['Air mineral', 'Rp24.000', '6 botol', 2, 14],
        ], $laku);
        $respons->assertSeeText('Paling laris')
            ->assertDontSeeText('Paling sering dibeli')
            ->assertSeeInOrder(['Beras', 'Rp168.000', '12 kg, 1 transaksi', 'Mi instan', 'Rp105.000', '30 botol, 2 transaksi']);
        $this->cetak(['periode' => 'bulanan'])->assertSeeInOrder(['Paling laris', 'Beras', '12 kg', '1 transaksi', 'Rp168.000']);

        // Barang yang dihapus tidak tampil, uangnya tetap dihitung.
        $this->mi->delete();
        $respons = $this->rekap(['periode' => 'bulanan']);
        $this->assertSame(['Beras', 'Gula pasir', 'Kopi bubuk', 'Air mineral', 'Teh celup'], $respons->viewData('laku')->pluck('nama')->all());
        $this->assertSame('Rp477.000', $this->stat($respons)['Penjualan']['nilai']);
    }

    public function test_pesanan_online_selesai_dan_dibatalkan_dalam_periode(): void
    {
        $this->tokoLainRamai();
        $layanan = app(PesananService::class);
        $selesai = fn (string $kode, string $waktu) => $this->pada($waktu, fn () => $layanan->selesaikan(
            $this->buatPesanan($this->toko, [[$this->mi, 1]], Pesanan::SIAP, $kode), $this->toko['pemilik']));
        $batal = fn (string $kode, string $waktu) => $this->pada($waktu, fn () => $layanan->batalkan(
            $this->buatPesanan($this->toko, [[$this->mi, 1]], Pesanan::BARU, $kode), $this->toko['pemilik'], 'Uji'));

        $selesai('PSN-A1', '2026-12-07 08:00');
        $selesai('PSN-A2', '2026-12-06 23:59:59');
        $batal('PSN-B1', '2026-12-07 09:00');
        $batal('PSN-B2', '2026-11-30 10:00');
        $this->buatPesanan($this->toko, [[$this->mi, 1]], Pesanan::BARU, 'PSN-C1'); // masih baru: tidak dihitung

        $this->assertSame(['selesai' => 1, 'dibatalkan' => 1], $this->rekap()->viewData('pesanan'));
        $this->assertSame(['selesai' => 1, 'dibatalkan' => 1], $this->rekap(['periode' => 'mingguan', 'tanggal' => '2026-12-01'])->viewData('pesanan'));
        $this->assertSame(['selesai' => 2, 'dibatalkan' => 1], $this->rekap(['periode' => 'bulanan'])->viewData('pesanan'));
        $this->rekap(['periode' => 'tahunan'])->assertSeeInOrder(['Pesanan online', 'Selesai', '2 pesanan', 'Dibatalkan', '2 pesanan']);
    }

    public function test_perlu_dipesan_di_tab_harian_mengikuti_stok_saat_ini(): void
    {
        $this->aturStok($this->air, 0);
        $this->aturStok($this->minyak, 36);

        $respons = $this->rekap();
        $this->assertSame([['Air mineral', 'Habis', true], ['Minyak goreng', 'Sisa 3 karton', false]],
            $respons->viewData('perlu')->map(fn ($b) => [$b['nama'], $b['sisa'], $b['habis']])->all());
        $respons->assertSee(route('pesan-pemasok'), false)->assertSeeText('Buat pesan')->assertDontSeeText(RekapController::CATATAN_STOK_KINI);

        $this->rekap(['tanggal' => '2026-12-05'])->assertSeeText(RekapController::CATATAN_STOK_KINI);
    }

    public function test_query_agregat_tidak_bertambah_dengan_jumlah_transaksi(): void
    {
        $hitung = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->rekap(['periode' => 'tahunan']);
            $log = DB::getQueryLog();
            DB::disableQueryLog();

            return $log;
        };

        $this->jual('2026-03-01 08:00', [[$this->air, 1]]);
        $sedikit = count($hitung());
        foreach (range(1, 40) as $i) {
            $this->jual(sprintf('2026-%02d-%02d 08:00', $i % 11 + 1, $i % 27 + 1), [[$this->air, 1], [$this->mi, 1]]);
        }
        $log = $hitung();

        // Jumlah query tetap kecil walau transaksinya bertambah (selisih kecil hanya dari pemuatan kategori dan satuan
        // barang yang tampil), dan penjualan tidak pernah diambil per baris: setiap query ke penjualan memakai agregat.
        $this->assertLessThanOrEqual(20, $sedikit);
        $this->assertLessThanOrEqual($sedikit + 2, count($log));
        foreach ($log as $q) {
            if (preg_match('/from `penjualan`/', $q['query'])) {
                $this->assertMatchesRegularExpression('/(sum|count)\(/i', $q['query'], $q['query']);
            }
        }
    }

    // ---------------------------------------------------------------- Pindah periode dan tanggal

    public function test_tombol_sebelumnya_dan_berikutnya_mati_di_periode_berjalan(): void
    {
        $kini = $this->rekap(['periode' => 'mingguan']);
        $this->assertSame(route('rekap', ['periode' => 'mingguan', 'tanggal' => '2026-11-30']), $kini->viewData('sebelumnya'));
        $this->assertNull($kini->viewData('berikutnya'));
        $kini->assertSee('disabled="disabled" aria-label="Minggu berikutnya belum ada"', false);

        $lalu = $this->rekap(['periode' => 'mingguan', 'tanggal' => '2026-11-30']);
        $this->assertSame(route('rekap', ['periode' => 'mingguan']), $lalu->viewData('berikutnya'));

        $this->assertSame(route('rekap', ['periode' => 'tahunan', 'tanggal' => '2025-01-01']), $this->rekap(['periode' => 'tahunan'])->viewData('sebelumnya'));
        $this->assertSame(route('rekap', ['tanggal' => '2026-12-06']), $this->rekap()->viewData('sebelumnya'));
        $this->assertSame(route('rekap', ['periode' => 'bulanan', 'tanggal' => '2026-11-01']),
            $this->rekap(['periode' => 'bulanan', 'tanggal' => '2026-10-31'])->viewData('berikutnya'));

        // Tab membawa tanggal yang sedang dilihat.
        $tab = $this->rekap(['tanggal' => '2026-11-20'])->viewData('tab');
        $this->assertSame(route('rekap', ['periode' => 'mingguan', 'tanggal' => '2026-11-16']), $tab['mingguan']);
        $this->assertSame(route('rekap', ['periode' => 'tahunan']), $tab['tahunan']);
    }

    #[DataProvider('periode')]
    public function test_periode_di_masa_depan_ditolak(string $periode): void
    {
        $tujuan = $periode === 'harian' ? route('rekap') : route('rekap').'?periode='.$periode;

        foreach (['2026-12-08', '2027-01-01'] as $tanggal) {
            $this->actingAs($this->toko['pemilik'])
                ->get(route('rekap', ['periode' => $periode, 'tanggal' => $tanggal]))
                ->assertRedirect($tujuan)
                ->assertSessionHasErrors(['tanggal' => RekapRequest::PESAN_MASA_DEPAN]);
            $this->actingAs($this->toko['pemilik'])
                ->get(route('rekap.cetak', ['periode' => $periode, 'tanggal' => $tanggal]))
                ->assertSessionHasErrors(['tanggal' => RekapRequest::PESAN_MASA_DEPAN]);
        }

        $this->actingAs($this->toko['pemilik'])->followingRedirects()
            ->get(route('rekap', ['periode' => $periode, 'tanggal' => '2027-01-01']))
            ->assertOk()
            ->assertSeeText(RekapRequest::PESAN_MASA_DEPAN);
    }

    public function test_periode_tidak_sah_kembali_ke_harian(): void
    {
        foreach (['triwulan', ['mingguan']] as $periode) {
            $this->actingAs($this->toko['pemilik'])
                ->get(route('rekap').'?'.http_build_query(['periode' => $periode]))
                ->assertRedirect(route('rekap'))
                ->assertSessionHasErrors(['periode' => RekapRequest::PESAN_PERIODE]);
        }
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
    public function test_tanggal_tidak_sah_kembali_ke_periode_berjalan(mixed $tanggal): void
    {
        $this->actingAs($this->toko['pemilik'])
            ->get(route('rekap').'?'.http_build_query(['tanggal' => $tanggal]))
            ->assertRedirect(route('rekap'))
            ->assertSessionHasErrors(['tanggal' => RekapRequest::PESAN_TIDAK_SAH]);
        $this->actingAs($this->toko['pemilik'])
            ->get(route('rekap').'?'.http_build_query(['periode' => 'bulanan', 'tanggal' => $tanggal]))
            ->assertRedirect(route('rekap').'?periode=bulanan');
    }

    // ---------------------------------------------------------------- Halaman cetak

    public static function judulCetak(): array
    {
        return [
            'harian' => ['harian', '2026-12-05', 'Rekap harian Sabtu, 5 Desember 2026', 'Rp28.000'],
            'mingguan berjalan' => ['mingguan', null, 'Rekap mingguan 7–13 Desember 2026', 'Rp18.000'],
            'mingguan lintas bulan' => ['mingguan', '2026-12-01', 'Rekap mingguan 30 November – 6 Desember 2026', 'Rp28.000'],
            'bulanan' => ['bulanan', null, 'Rekap bulanan Desember 2026', 'Rp46.000'],
            'tahunan' => ['tahunan', '2025-05-05', 'Rekap tahunan 2025', 'Rp4.000'],
        ];
    }

    #[DataProvider('judulCetak')]
    public function test_halaman_cetak_untuk_keempat_periode(string $periode, ?string $tanggal, string $judul, string $penjualan): void
    {
        $this->tokoLainRamai();
        $this->jual('2025-05-05 09:00', [[$this->air, 1]]);     // Rp4.000
        $this->jual('2026-12-05 09:00', [[$this->beras, 2]]);   // Rp28.000
        $this->batalkan($this->jual('2026-12-05 10:00', [[$this->minyak, 3]]));
        $this->jual('2026-12-07 08:00', [[$this->minyak, 1]]);  // Rp18.000
        $this->aturStok($this->air, 0);

        $respons = $this->cetak(array_filter(['periode' => $periode, 'tanggal' => $tanggal]));

        $this->assertSame($penjualan, $this->stat($respons)['Penjualan']['nilai']);
        $respons->assertSee('<title>'.$judul.' | WarungKita</title>', false)
            ->assertSee('<h1>'.$judul.'</h1>', false)
            ->assertSeeText($this->toko['toko']->nama)
            ->assertSeeInOrder(['Ringkasan uang', 'Penjualan', $penjualan, 'Transaksi', 'Barang masuk', 'Selisih uang',
                'Pembayaran', 'Penjualan per', 'Paling laris', 'Pesanan online'])
            ->assertSeeText('Belum dikurangi sewa, listrik, gaji')
            ->assertSeeText('Cetak atau simpan PDF')
            ->assertSee('data-s-tidak-dicetak', false)
            ->assertSee('href="'.e($respons->viewData('tautanRekap')).'" class="s-kembali"', false)
            ->assertSeeText('oleh '.$this->toko['pemilik']->nama)
            ->assertDontSeeText('Barang toko lain')
            ->assertDontSeeText('Rp1.800.000');

        $periode === 'harian'
            ? $respons->assertSeeInOrder(['Perlu dipesan', 'Air mineral', 'Habis'])->assertSeeText(RekapController::CATATAN_STOK_KINI)
            : $respons->assertDontSeeText('Perlu dipesan');
    }

    public function test_halaman_cetak_tanpa_parameter_adalah_hari_ini(): void
    {
        $this->jual('2026-12-07 08:00', [[$this->air, 3]]);

        $respons = $this->cetak();
        $this->assertSame('Rp12.000', $this->stat($respons)['Penjualan']['nilai']);
        $respons->assertSee('<h1>Rekap harian Senin, 7 Desember 2026</h1>', false)->assertDontSeeText(RekapController::CATATAN_STOK_KINI);
    }

    public function test_tombol_unduh_rekap_mengikuti_periode(): void
    {
        $this->rekap(['periode' => 'mingguan', 'tanggal' => '2026-11-30'])
            ->assertSee('href="'.e(route('rekap.cetak', ['periode' => 'mingguan', 'tanggal' => '2026-11-30'])).'"', false);
        $this->rekap(['periode' => 'tahunan'])->assertSee('href="'.e(route('rekap.cetak', ['periode' => 'tahunan'])).'"', false);

        // Beranda: Unduh rekap membuka cetak hari ini, Lihat rekap membuka Rekap.
        $this->actingAs($this->toko['pemilik'])->get(route('beranda'))->assertOk()
            ->assertSee('href="'.route('rekap.cetak').'"', false)
            ->assertSee('href="'.route('rekap').'"', false);
    }

    // ---------------------------------------------------------------- Rute "/"

    public function test_akar_mengarahkan_pengguna_ke_halaman_awal_perannya(): void
    {
        $this->get('/')->assertOk()->assertSeeText('Catat jualan, stok toko terhitung sendiri');
        $this->actingAs($this->toko['pemilik'])->get('/')->assertRedirect(route('beranda'));
        $this->actingAs($this->toko['pekerja'])->get('/')->assertRedirect(route('jual'));
        $this->assertFalse(view()->exists('welcome'));
    }
}
