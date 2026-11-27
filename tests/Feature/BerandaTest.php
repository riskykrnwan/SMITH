<?php

namespace Tests\Feature;

use App\Http\Controllers\BerandaController;
use App\Models\Barang;
use App\Models\Penjualan;
use App\Models\Penyesuaian;
use App\Models\Pesanan;
use App\Models\Satuan;
use App\Services\BerandaService;
use App\Services\PesananService;
use App\Services\StokService;
use App\Support\SaranPesan;
use App\Support\SkalaGrafik;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Beranda dasbor (layar/beranda.md, database.md "Perhitungan untuk layar" dan Keputusan 14).
 * "Hari ini" = Senin 7 Des 2026 WIB; tujuh hari terakhir = 1 sampai 7 Des.
 */
class BerandaTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private const SEKARANG = '2026-12-07 10:00:00';

    private array $toko;

    private Barang $minyak;

    private Barang $air;

    private Barang $beras;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse(self::SEKARANG));
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $this->toko = $this->buatToko();
        // Minyak goreng: karton isi 12 botol, Rp18.000/botol, batas 5 karton. Stok awal besar; tiap uji mengatur sendiri.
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
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---------------------------------------------------------------- Bantuan

    /** Jalankan $aksi seolah-olah pada waktu WIB tertentu, lalu kembali ke "sekarang". */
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

    /** Stok diatur lewat hitung ulang (StokService), sehingga riwayat tetap konsisten. */
    private function aturStok(Barang $b, int|string $stok, ?array $toko = null): void
    {
        $toko ??= $this->toko;
        app(StokService::class)->simpanPenyesuaian($toko['pemilik'], $b->id, Penyesuaian::HITUNG_ULANG, $stok, 'Atur stok uji');
    }

    private function beranda()
    {
        return $this->actingAs($this->toko['pemilik'])->get(route('beranda'))->assertOk();
    }

    /** Toko lain dengan angka besar di semua bagian. Tidak boleh ikut terhitung. */
    private function tokoLainRamai(): array
    {
        $lain = $this->buatToko();
        $barang = $this->buatBarang($lain, ['nama' => 'Barang toko lain'], 1000);
        $this->jual('2026-12-07 08:00', [[$barang, 100]], $lain);
        $this->jual('2026-12-06 08:00', [[$barang, 100]], $lain);
        $this->buatPesanan($lain, [[$barang, 1]], Pesanan::BARU, 'PSN-LAIN1');
        $siap = $this->buatPesanan($lain, [[$barang, 50]], Pesanan::SIAP, 'PSN-LAIN2');
        app(PesananService::class)->selesaikan($siap, $lain['pemilik']);
        app(StokService::class)->simpanBarangMasuk($lain['pemilik'], $lain['pemasok']->id, Carbon::today(), null, [
            ['barang_id' => $barang->id, 'satuan_id' => $lain['satuan']['karton']->id, 'jumlah' => 10, 'harga_satuan' => 100_000],
        ]);

        return $lain;
    }

    // ---------------------------------------------------------------- Peran

    public function test_pekerja_ditolak_403_untuk_beranda_dan_unduhan(): void
    {
        $this->actingAs($this->toko['pekerja'])->get(route('beranda'))->assertForbidden();
        $this->actingAs($this->toko['pekerja'])->get(route('beranda.analisis'))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('beranda'))->assertRedirect(route('masuk'));
        $this->get(route('beranda.analisis'))->assertRedirect(route('masuk'));
    }

    public function test_pemilik_melihat_semua_bagian_dasbor(): void
    {
        $this->beranda()
            ->assertSeeText('Selamat pagi')
            ->assertSeeText("Ringkasan {$this->toko['toko']->nama} hari ini.")
            ->assertSeeText('Senin, 7 Des 2026')
            ->assertSeeInOrder(['Penjualan hari ini', 'Barang masuk', 'Perlu dipesan', 'Penjualan 7 hari terakhir',
                'Stok menipis', 'Paling sering dibeli, 7 hari', 'Pesanan online', 'Analisis stok dan penjualan, 7 hari',
                'Penjualan terakhir'])
            ->assertSee(route('beranda.analisis'), false)
            ->assertSee(route('pesanan.index'), false)
            ->assertSee(route('rekap'), false);
    }

    // ---------------------------------------------------------------- Kartu statistik

    public function test_penjualan_hari_ini_dan_perbandingan_kemarin_dalam_wib_tanpa_yang_dibatalkan(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-12-05 12:00', [[$this->minyak, 50]]);                 // kemarin lusa: tidak dibandingkan
        $this->jual('2026-12-06 23:59:59', [[$this->minyak, 10]]);              // kemarin: Rp180.000
        $this->jual('2026-12-07 00:00:00', [[$this->minyak, 10]]);              // hari ini: Rp180.000
        $this->jual('2026-12-07 08:00', [[$this->air, 2]]);                     // hari ini: Rp8.000
        $this->batalkan($this->jual('2026-12-07 09:00', [[$this->minyak, 5]])); // dibatalkan: tidak dihitung

        $respons = $this->beranda();
        $stat = $respons->viewData('stat')['penjualan'];

        // (188.000 - 180.000) / 180.000 = 4,4% dibulatkan ke arah nol.
        $this->assertSame(['nilai' => 'Rp188.000', 'badge' => '+4%', 'varian' => 'ok', 'catatan' => 'dari kemarin'], $stat);
        $respons->assertSeeText('Rp188.000')->assertSeeText('+4%');
    }

    public function test_penjualan_turun_dari_kemarin(): void
    {
        $this->jual('2026-12-06 10:00', [[$this->minyak, 10]]); // Rp180.000
        $this->jual('2026-12-07 08:00', [[$this->minyak, 9]]);  // Rp162.000, turun 10%
        $this->assertSame(['nilai' => 'Rp162.000', 'badge' => '-10%', 'varian' => 'warn', 'catatan' => 'dari kemarin'],
            $this->beranda()->viewData('stat')['penjualan']);
    }

    public function test_kemarin_tanpa_penjualan_tidak_memberi_persen(): void
    {
        $this->batalkan($this->jual('2026-12-06 10:00', [[$this->minyak, 10]])); // kemarin hanya penjualan dibatalkan
        $this->jual('2026-12-07 08:00', [[$this->air, 1]]);
        $this->assertSame(['nilai' => 'Rp4.000', 'badge' => null, 'varian' => 'netral', 'catatan' => 'kemarin belum ada penjualan'],
            $this->beranda()->viewData('stat')['penjualan']);
    }

    public function test_barang_masuk_hari_ini_jumlah_nota_dan_pemasok(): void
    {
        $this->tokoLainRamai();
        $stok = app(StokService::class);
        $pemilik = $this->toko['pemilik'];
        $stok->simpanBarangMasuk($pemilik, $this->toko['pemasok']->id, Carbon::today(), 'N-1', [
            ['barang_id' => $this->minyak->id, 'satuan_id' => $this->toko['satuan']['karton']->id, 'jumlah' => 5, 'harga_satuan' => 195_000],
        ]);
        $stok->simpanBarangMasuk($pemilik, 'Distributor uji', Carbon::today(), null, [
            ['barang_id' => $this->air->id, 'satuan_id' => $this->toko['satuan']['dus']->id, 'jumlah' => 5, 'harga_satuan' => 35_000],
        ]);
        $stok->simpanBarangMasuk($pemilik, $this->toko['pemasok']->id, Carbon::yesterday(), null, [
            ['barang_id' => $this->minyak->id, 'satuan_id' => $this->toko['satuan']['karton']->id, 'jumlah' => 1, 'harga_satuan' => 100_000],
        ]);

        $this->assertSame(['nilai' => 'Rp1.150.000', 'badge' => '2 nota', 'varian' => 'netral', 'catatan' => 'dari 2 pemasok'],
            $this->beranda()->viewData('stat')['masuk']);
    }

    public function test_perlu_dipesan_menghitung_menipis_dan_habis(): void
    {
        $this->aturStok($this->minyak, 36); // 3 karton < 5: menipis
        $this->aturStok($this->air, 0);     // habis
        $this->aturStok($this->beras, 75);  // 3 karung >= 2: aman

        $respons = $this->beranda();
        $this->assertSame(['nilai' => '2 barang', 'badge' => '1 habis', 'varian' => 'bad', 'catatan' => 'air mineral'],
            $respons->viewData('stat')['perlu']);

        // Stok menipis: habis dulu, lalu menipis; bilah = sisa dibanding batas pesan.
        $this->assertSame([
            ['nama' => 'Air mineral', 'habis' => true, 'sisa' => 'Habis', 'persen' => 0, 'batas' => 'Batas pesan 3 dus'],
            ['nama' => 'Minyak goreng', 'habis' => false, 'sisa' => '3 karton', 'persen' => 60, 'batas' => 'Batas pesan 5 karton'],
        ], $respons->viewData('menipis')->map(fn ($b) => collect($b)->except('gambar')->all())->all());
        $respons->assertSee(route('pesan-pemasok'), false);
    }

    // ---------------------------------------------------------------- Grafik 7 hari

    public function test_grafik_tujuh_hari_hanya_penjualan_tersimpan(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-11-30 12:00', [[$this->minyak, 1]]);       // 8 hari lalu: di luar grafik
        $this->jual('2026-12-01 00:00', [[$this->minyak, 100]]);     // Rp1.800.000
        $this->jual('2026-12-03 12:00', [[$this->air, 250]]);        // Rp1.000.000
        $this->batalkan($this->jual('2026-12-04 12:00', [[$this->minyak, 10]]));
        $this->jual('2026-12-07 09:59', [[$this->beras, 50]]);       // Rp700.000

        $respons = $this->beranda();
        $grafik = $respons->viewData('grafik');

        $this->assertSame([1_800_000, 0, 1_000_000, 0, 0, 0, 700_000], array_column($grafik, 'nilai'));
        $this->assertSame(['Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min', 'Hari ini'], array_column($grafik, 'label'));
        $this->assertSame('Selasa, 1 Des', $grafik[0]['judul']);
        $this->assertSame('Senin, 7 Des', $grafik[6]['judul']);

        // Tabel alternatif untuk pembaca layar dan tooltip bawaan di hari ini.
        $respons->assertSee('<caption>Penjualan per hari, 7 hari terakhir</caption>', false)
            ->assertSee('<tr><th scope="row">Selasa, 1 Des</th><td>Rp1.800.000</td></tr>', false)
            ->assertSee('aria-label="Senin, 7 Des: Rp700.000"', false)
            ->assertSeeInOrder(['data-s-grafik-tooltip', 'Senin, 7 Des', 'Rp700.000'], false);
    }

    public function test_skala_sumbu_grafik_rapi(): void
    {
        $label = fn (int $puncak) => array_column(SkalaGrafik::untuk($puncak)['garis'], 'label');

        $this->assertSame(['0', '1 jt', '2 jt', '3 jt'], $label(2_450_000));
        $this->assertSame(3_000_000, SkalaGrafik::untuk(2_450_000)['maks']);
        $this->assertSame(['0', '50 rb', '100 rb', '150 rb', '200 rb'], $label(180_000));
        $this->assertSame(['0', '2 jt', '4 jt', '6 jt', '8 jt'], $label(7_000_000));
        $this->assertSame(['0', '2,5 jt', '5 jt', '7,5 jt', '10 jt'], $label(9_000_000));
        $this->assertSame(['0', '100 rb'], $label(0));
    }

    // ---------------------------------------------------------------- Paling sering dibeli

    public function test_paling_sering_dibeli_menghitung_transaksi_berbeda_tujuh_hari(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-11-30 12:00', [[$this->beras, 1]]);                       // di luar 7 hari
        $this->jual('2026-12-01 12:00', [[$this->minyak, 1], [$this->air, 99]]);
        $this->jual('2026-12-02 12:00', [[$this->minyak, 1], [$this->minyak, 1]]);   // satu transaksi walau dua baris
        $this->jual('2026-12-07 08:00', [[$this->minyak, 1], [$this->air, 1], [$this->beras, 1]]);
        $this->batalkan($this->jual('2026-12-07 09:00', [[$this->beras, 1]]));       // dibatalkan
        $this->batalkan($this->jual('2026-12-07 09:10', [[$this->beras, 1]]));

        $respons = $this->beranda();

        $this->assertSame([['Minyak goreng', 3, 100], ['Air mineral', 2, 67], ['Beras', 1, 33]],
            $respons->viewData('laku')->map(fn ($r) => [$r['nama'], $r['transaksi'], $r['persen']])->all());
        $respons->assertSeeText('Jumlah transaksi yang memuat barang itu, 1 sampai 7 Des.')
            ->assertDontSee('Barang toko lain');
    }

    // ---------------------------------------------------------------- Pesanan online

    public function test_ringkasan_pesanan_online_dan_bagian_penjualan_online(): void
    {
        $this->tokoLainRamai();
        $this->buatPesanan($this->toko, [[$this->minyak, 1]], Pesanan::BARU, 'PSN-B1');
        $this->buatPesanan($this->toko, [[$this->minyak, 1]], Pesanan::BARU, 'PSN-B2');
        $this->buatPesanan($this->toko, [[$this->minyak, 1]], Pesanan::DIPROSES, 'PSN-D1');
        $this->buatPesanan($this->toko, [[$this->minyak, 1]], Pesanan::SIAP, 'PSN-S1');
        $this->buatPesanan($this->toko, [[$this->minyak, 1]], Pesanan::DIBATALKAN, 'PSN-X1');

        // Pesanan selesai 2 Des: penjualan online Rp36.000. Penjualan kasir Rp144.000. Total 7 hari Rp180.000.
        $selesai = $this->buatPesanan($this->toko, [[$this->minyak, 2]], Pesanan::SIAP, 'PSN-OK1');
        $this->pada('2026-12-02 10:00', fn () => app(PesananService::class)->selesaikan($selesai, $this->toko['pemilik']));
        $this->jual('2026-12-03 10:00', [[$this->minyak, 8]]);
        // Pesanan selesai 8 hari lalu: di luar 7 hari.
        $lama = $this->buatPesanan($this->toko, [[$this->minyak, 5]], Pesanan::SIAP, 'PSN-LAMA');
        $this->pada('2026-11-30 10:00', fn () => app(PesananService::class)->selesaikan($lama, $this->toko['pemilik']));

        $respons = $this->beranda();
        $this->assertSame(['baru' => 2, 'diproses' => 1, 'siap' => 1, 'online' => 36_000, 'bagian' => '20%'],
            $respons->viewData('pesanan'));
        $respons->assertSeeText('Rp36.000')->assertSeeText('20%');
    }

    public function test_bagian_online_dibatalkan_tidak_dihitung_dan_pembulatan(): void
    {
        $selesai = $this->buatPesanan($this->toko, [[$this->minyak, 2]], Pesanan::SIAP, 'PSN-OK1');
        $penjualan = app(PesananService::class)->selesaikan($selesai, $this->toko['pemilik']);
        $this->batalkan($penjualan);

        $this->assertSame(0, $this->beranda()->viewData('pesanan')['online']);
        $this->assertSame('0%', \App\Services\BerandaService::persenBagian(0, 100));
        $this->assertSame('<1%', \App\Services\BerandaService::persenBagian(1, 1000));
        $this->assertSame('2%', \App\Services\BerandaService::persenBagian(312_000, 14_750_000));
    }

    // ---------------------------------------------------------------- Analisis stok dan penjualan

    /** Lima barang dengan hasil seperti data-contoh.md: 0, 2, 3, 7 hari, dan tidak laku. */
    private function siapkanAnalisis(): void
    {
        $bungkus = Satuan::create(['toko_id' => $this->toko['toko']->id, 'nama' => 'bungkus', 'jenis' => 'jual']);
        $atribut = fn (string $nama) => ['nama' => $nama, 'satuan_jual_id' => $bungkus->id, 'isi_per_satuan_beli' => 20, 'harga_jual' => 3_000, 'batas_pesan' => 2];
        $gula = $this->buatBarang($this->toko, $atribut('Gula pasir'), 500);
        $mi = $this->buatBarang($this->toko, $atribut('Mi instan'), 500);
        $dihapus = $this->buatBarang($this->toko, $atribut('Barang dihapus'), 500);

        $this->jual('2026-11-30 12:00', [[$this->minyak, 100], [$mi, 100]]);           // di luar 7 hari
        $this->jual('2026-12-01 08:00', [[$this->air, 168], [$this->beras, 84]]);
        $this->jual('2026-12-04 08:00', [[$this->minyak, 70], [$gula, 70], [$dihapus, 10]]);
        $this->batalkan($this->jual('2026-12-05 08:00', [[$this->beras, 50], [$mi, 30]])); // dibatalkan

        $this->aturStok($this->air, 0);       // rata 24, cukup 0: pesan sekarang
        $this->aturStok($this->beras, 25);    // rata 12, 25/12 = 2,08: pesan sekarang
        $this->aturStok($this->minyak, 36);   // rata 10, 3,6: pesan minggu ini (3 bukan < 3)
        $this->aturStok($gula, 70);           // rata 10, 7: aman (7 bukan < 7)
        $this->aturStok($mi, 50);             // tidak terjual 7 hari
        $dihapus->delete();
    }

    public function test_analisis_terjual_rata_rata_sisa_cukup_untuk_dan_saran(): void
    {
        $this->tokoLainRamai();
        $this->siapkanAnalisis();

        $respons = $this->beranda();
        $baris = $respons->viewData('analisis')->map(fn ($a) => [$a['nama'], $a['terjual'], $a['rata'], $a['sisa'], $a['cukup'], $a['saran_label'], $a['varian']])->all();

        $this->assertSame([
            ['Air mineral', '168 botol', '24 botol', '0 botol', '0 hari', 'Pesan sekarang', 'bad'],
            ['Beras', '84 kg', '12 kg', '25 kg', '2 hari', 'Pesan sekarang', 'bad'],
            ['Minyak goreng', '70 botol', '10 botol', '36 botol', '3 hari', 'Pesan minggu ini', 'warn'],
            ['Gula pasir', '70 bungkus', '10 bungkus', '70 bungkus', '7 hari', 'Aman', 'ok'],
            ['Mi instan', '0 bungkus', '0 bungkus', '50 bungkus', null, 'Tidak laku 7 hari', 'netral'],
        ], $baris);

        $respons->assertSeeText('Tidak laku 7 hari')
            ->assertSeeText('Saran: kurang dari 3 hari, pesan sekarang; kurang dari 7 hari, pesan minggu ini.')
            ->assertDontSee('Barang dihapus')
            ->assertDontSee('Barang toko lain');
    }

    public function test_rata_rata_dibulatkan_ke_bawah_untuk_tampilan_tetapi_cukup_untuk_memakai_nilai_asli(): void
    {
        $this->jual('2026-12-03 08:00', [[$this->minyak, 10]]); // rata 10/7 = 1,428 botol per hari
        $this->aturStok($this->minyak, 12);                      // 12 / 1,428 = 8,4: 8 hari

        $minyak = $this->beranda()->viewData('analisis')->firstWhere('nama', 'Minyak goreng');
        $this->assertSame(['1 botol', '8 hari', 'Aman'], [$minyak['rata'], $minyak['cukup'], $minyak['saran_label']]);
    }

    public function test_rata_rata_di_bawah_satu_tampil_satu_desimal_dan_cukup_untuk_tetap_dibulatkan_ke_bawah(): void
    {
        $this->jual('2026-12-03 08:00', [[$this->minyak, 3]]); // rata 3/7 = 0,428 botol per hari
        $this->aturStok($this->minyak, 10);                     // 10 / 0,428 = 23,36: 23 hari

        $respons = $this->beranda();
        $minyak = $respons->viewData('analisis')->firstWhere('nama', 'Minyak goreng');
        $this->assertSame(['3 botol', '0,4 botol', '23 hari', 'Aman'], [$minyak['terjual'], $minyak['rata'], $minyak['cukup'], $minyak['saran_label']]);
        $respons->assertSeeText('0,4 botol');

        // Dibulatkan ke bawah, bukan ke terdekat: 0,49 jadi 0,4; 0,999 jadi 0,9; 1,999 jadi 1.
        $this->assertSame('0,4', BerandaService::tampilRata('0.490'));
        $this->assertSame('0,9', BerandaService::tampilRata('0.999'));
        $this->assertSame('1', BerandaService::tampilRata('1.999'));
        $this->assertSame('0', BerandaService::tampilRata('0.000'));
    }

    public function test_aturan_saran_ambang_tiga_dan_tujuh_hari(): void
    {
        $this->assertSame(3, SaranPesan::AMBANG_SEKARANG);
        $this->assertSame(7, SaranPesan::AMBANG_MINGGU_INI);
        $this->assertSame(7, SaranPesan::HARI);

        // Terjual 49 dalam 7 hari = rata 7 per hari.
        $kasus = [
            ['20.999', 2, SaranPesan::SEKARANG],   // 2,99 hari
            ['21', 3, SaranPesan::MINGGU_INI],     // tepat 3 hari
            ['48.999', 6, SaranPesan::MINGGU_INI], // 6,99 hari
            ['49', 7, SaranPesan::AMAN],           // tepat 7 hari
        ];
        foreach ($kasus as [$stok, $cukup, $saran]) {
            $hasil = SaranPesan::hitung($stok, '49');
            $this->assertSame([$cukup, $saran], [$hasil['cukup'], $hasil['saran']], "stok {$stok}");
        }

        // Rata-rata 0: tidak laku, tanpa angka cukup untuk.
        $this->assertSame(['rata' => '0.000', 'cukup' => null, 'saran' => SaranPesan::TIDAK_LAKU], SaranPesan::hitung('50', '0'));
        // Stok 0 atau minus selalu pesan sekarang, juga bila tidak terjual 7 hari.
        $this->assertSame(['cukup' => 0, 'saran' => SaranPesan::SEKARANG], collect(SaranPesan::hitung('0', '0'))->only(['cukup', 'saran'])->all());
        $this->assertSame(['cukup' => 0, 'saran' => SaranPesan::SEKARANG], collect(SaranPesan::hitung('-3', '70'))->only(['cukup', 'saran'])->all());
        $this->assertSame('Tidak laku 7 hari', SaranPesan::label(SaranPesan::TIDAK_LAKU));
        $this->assertSame('netral', SaranPesan::varian(SaranPesan::TIDAK_LAKU));
    }

    // ---------------------------------------------------------------- Unduh CSV

    public function test_unduh_csv_berisi_data_yang_sama_dengan_tabel(): void
    {
        $this->tokoLainRamai();
        $this->siapkanAnalisis();

        $respons = $this->actingAs($this->toko['pemilik'])->get(route('beranda.analisis'))->assertOk();

        $this->assertStringStartsWith('text/csv', $respons->headers->get('Content-Type'));
        $disposisi = $respons->headers->get('Content-Disposition');
        $this->assertStringStartsWith('attachment;', $disposisi);
        $this->assertStringContainsString('analisis-stok-7-hari-'.$this->toko['toko']->slug.'-2026-12-07.csv', $disposisi);

        $isi = $respons->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        // Pemisah titik koma (keputusan 4); BOM tetap.
        $this->assertStringStartsWith('Barang;Kategori;Terjual;', substr($isi, 3));
        $baris = array_map(fn ($b) => str_getcsv($b, ';'), explode("\n", trim(substr($isi, 3))));

        $this->assertSame(BerandaController::KOLOM_CSV, $baris[0]);
        $this->assertSame([
            ['Air mineral', 'Sembako', '168 botol', '24 botol', '0 botol', '0 hari', 'Pesan sekarang'],
            ['Beras', 'Sembako', '84 kg', '12 kg', '25 kg', '2 hari', 'Pesan sekarang'],
            ['Minyak goreng', 'Sembako', '70 botol', '10 botol', '36 botol', '3 hari', 'Pesan minggu ini'],
            ['Gula pasir', 'Sembako', '70 bungkus', '10 bungkus', '70 bungkus', '7 hari', 'Aman'],
            ['Mi instan', 'Sembako', '0 bungkus', '0 bungkus', '50 bungkus', '-', 'Tidak laku 7 hari'],
        ], array_slice($baris, 1));
        $this->assertStringNotContainsString('Barang toko lain', $isi);
    }

    public function test_unduh_csv_menetralkan_rumus_spreadsheet_di_nama_barang(): void
    {
        $this->buatBarang($this->toko, ['nama' => '=HYPERLINK("http://contoh.invalid")'], 10);

        $isi = $this->actingAs($this->toko['pemilik'])->get(route('beranda.analisis'))->streamedContent();

        $this->assertStringContainsString('"\'=HYPERLINK(""http://contoh.invalid"")"', $isi);
    }

    // ---------------------------------------------------------------- Penjualan terakhir

    public function test_penjualan_terakhir_empat_terbaru_dengan_sumber_dan_status(): void
    {
        $this->tokoLainRamai();
        $this->jual('2026-12-07 08:00', [[$this->beras, 1]]); // tergeser (urutan kelima)
        $online = $this->buatPesanan($this->toko, [[$this->minyak, 1], [$this->air, 2]], Pesanan::SIAP, 'PSN-4T8H');
        $this->pada('2026-12-07 09:55', fn () => app(PesananService::class)->selesaikan($online, $this->toko['pemilik']));
        $this->jual('2026-12-07 10:05', [[$this->beras, 1]]);
        $this->batalkan($this->jual('2026-12-07 10:18', [[$this->air, 2]]));
        $this->jual('2026-12-07 10:42', [[$this->beras, 2], [$this->minyak, 1]]);

        $respons = $this->beranda();
        $nama = $this->toko['pemilik']->nama;

        $this->assertSame([
            // Urutan barang mengikuti urutan item yang disimpan StokService (urut id barang).
            ['10.42', 'Minyak goreng 1 botol, beras 2 kg', $nama, false, 46_000, true],
            ['10.18', 'Air mineral 2 botol', $nama, false, 8_000, false],
            ['10.05', 'Beras 1 kg', $nama, false, 14_000, true],
            ['09.55', 'Pesanan PSN-4T8H: minyak goreng, air mineral', $nama, true, 26_000, true],
        ], $respons->viewData('terakhir')->map(fn ($p) => [$p['waktu'], $p['barang'], $p['oleh'], $p['online'], $p['total'], $p['tersimpan']])->all());

        $respons->assertSeeText('Dibatalkan')->assertSeeText('Online')->assertSeeText('Kasir');
    }

    // ---------------------------------------------------------------- Toko lain

    public function test_data_toko_lain_tidak_ikut_terhitung(): void
    {
        $this->tokoLainRamai();

        $respons = $this->beranda();

        $this->assertSame('Rp0', $respons->viewData('stat')['penjualan']['nilai']);
        $this->assertSame('Rp0', $respons->viewData('stat')['masuk']['nilai']);
        $this->assertSame([0, 0, 0, 0, 0, 0, 0], array_column($respons->viewData('grafik'), 'nilai'));
        $this->assertTrue($respons->viewData('laku')->isEmpty());
        $this->assertSame(['baru' => 0, 'diproses' => 0, 'siap' => 0, 'online' => 0, 'bagian' => '0%'], $respons->viewData('pesanan'));
        $this->assertTrue($respons->viewData('terakhir')->isEmpty());
        $this->assertSame(['Air mineral', 'Beras', 'Minyak goreng'], $respons->viewData('analisis')->pluck('nama')->sort()->values()->all());
        $respons->assertDontSee('Barang toko lain')->assertSeeText('Belum ada penjualan');
    }
}
