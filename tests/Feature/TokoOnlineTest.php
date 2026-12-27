<?php

namespace Tests\Feature;

use App\Http\Controllers\TokoPublikController;
use App\Http\Requests\CekPesananRequest;
use App\Http\Requests\KirimPesananRequest;
use App\Models\Barang;
use App\Models\Penyesuaian;
use App\Models\Pesanan;
use App\Models\Scopes\TokoScope;
use App\Providers\AppServiceProvider;
use App\Services\PesananService;
use App\Services\StokService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Halaman toko publik untuk pelanggan tanpa akun (layar/toko-online.md, database.md "Kirim pesanan online",
 * Keputusan 12 dan 13). Nama, nomor, dan alamat di sini adalah data uji.
 */
class TokoOnlineTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private Barang $beras;

    private Barang $minyak;

    private Barang $gula;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:48:00'));

        $this->toko = $this->buatToko();
        $this->toko['toko']->update(['nama' => 'Toko Berkah Jaya', 'slug' => 'berkah-jaya', 'terima_pesanan_online' => true,
            'lokasi' => 'Pasar Sentral, Blok B no. 12', 'jam_buka' => '07:00:00', 'jam_tutup' => '21:00:00']);

        $this->beras = $this->buatBarang($this->toko, [
            'nama' => 'Beras', 'satuan_beli_id' => $this->toko['satuan']['karung']->id, 'satuan_jual_id' => $this->toko['satuan']['kg']->id,
            'isi_per_satuan_beli' => 25, 'harga_jual' => 14_000, 'batas_pesan' => 2, 'tampil_online' => true,
        ], 25);
        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng', 'tampil_online' => true], 36);
        $this->gula = $this->buatBarang($this->toko, ['nama' => 'Gula pasir', 'harga_jual' => 17_000, 'tampil_online' => true], 80);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function url(string $rute = 'toko.katalog', array $lain = []): string
    {
        return route($rute, ['toko' => 'berkah-jaya'] + $lain);
    }

    private function pemesan(array $ganti = []): array
    {
        return array_merge([
            'nama_pelanggan' => 'Rina uji',
            'no_hp' => '0812 3456 4410',
            'cara_terima' => 'antar',
            'alamat_antar' => 'Pasar Sentral, Blok C no. 3',
            'catatan' => 'Antar sebelum jam 12, ya.',
            'situs' => '',
        ], $ganti);
    }

    /** Pilih barang (keranjang) lalu kirim data pemesan. */
    private function pesan(array $jumlah, array $pemesan = [], string $ip = '10.0.0.1')
    {
        $this->withServerVariables(['REMOTE_ADDR' => $ip]);
        $this->post($this->url('toko.keranjang'), ['jumlah' => $jumlah]);

        return $this->from($this->url('toko.pesan'))->post($this->url('toko.kirim'), $this->pemesan($pemesan));
    }

    private function pesananTerakhir(): ?Pesanan
    {
        return Pesanan::withoutGlobalScope(TokoScope::class)->with('item')->latest('id')->first();
    }

    // ---------------------------------------------------------------- Katalog

    public function test_katalog_hanya_barang_tampil_online_dengan_stok_tanpa_kerangka_aplikasi(): void
    {
        $this->buatBarang($this->toko, ['nama' => 'Barang tersembunyi', 'tampil_online' => false], 10);
        $this->buatBarang($this->toko, ['nama' => 'Air mineral habis', 'tampil_online' => true], 0);
        $this->buatBarang($this->toko, ['nama' => 'Barang dihapus', 'tampil_online' => true], 10)->delete();
        $lain = $this->buatToko();
        $this->buatBarang($lain, ['nama' => 'Barang toko lain', 'tampil_online' => true], 10);

        $this->get($this->url())->assertOk()
            ->assertSeeText('Toko Berkah Jaya')
            ->assertSeeText('Pasar Sentral, Blok B no. 12. Buka 07.00 sampai 21.00')
            ->assertSeeText('Buka')
            ->assertSeeText('Pesan dari rumah, ambil atau diantar')
            ->assertSeeText('Pilih barang, kirim pesanan, lalu toko menghubungi Anda. Bayar saat barang diterima.')
            ->assertSee('placeholder="Cari barang"', false)
            ->assertSeeInOrder(['Beras', 'Rp14.000', '/ kg', 'Minyak goreng', 'Gula pasir'])
            ->assertSee('name="jumlah['.$this->beras->id.']"', false)
            ->assertSee('data-max="25"', false)
            ->assertSeeText('Barang yang habis tidak ditampilkan. Halaman ini dibuat dengan WarungKita.')
            ->assertSeeText('Lanjut pesan')
            ->assertSee('href="'.$this->url('toko.cek').'"', false)
            ->assertDontSeeText('Barang tersembunyi')
            ->assertDontSeeText('Air mineral habis')
            ->assertDontSeeText('Barang dihapus')
            ->assertDontSeeText('Barang toko lain')
            ->assertDontSee('class="s-samping"', false);
    }

    public function test_badge_tutup_di_luar_jam_buka_tetapi_pesanan_tetap_bisa_dikirim(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 22:30:00'));

        $this->get($this->url())->assertOk()->assertSee('s-badge--netral', false)->assertSeeText('Tutup');
        $this->pesan([$this->gula->id => 1])->assertRedirect();
        $this->assertNotNull($this->pesananTerakhir());
    }

    public function test_toko_yang_belum_menerima_pesanan_online(): void
    {
        $this->toko['toko']->update(['terima_pesanan_online' => false]);

        foreach (['toko.katalog', 'toko.pesan', 'toko.cek'] as $rute) {
            $this->get($this->url($rute))->assertOk()->assertSeeText(TokoPublikController::PESAN_TUTUP)->assertDontSeeText('Beras');
        }
        $this->post($this->url('toko.keranjang'), ['jumlah' => [$this->beras->id => 1]])->assertRedirect($this->url());
        $this->post($this->url('toko.kirim'), $this->pemesan())->assertRedirect($this->url());
        $this->assertNull($this->pesananTerakhir());
    }

    public function test_slug_yang_tidak_ada_404(): void
    {
        $this->get('/toko/tidak-ada')->assertNotFound();
        $this->post('/toko/tidak-ada/pesan', $this->pemesan())->assertNotFound();
    }

    // ---------------------------------------------------------------- Alur pelanggan

    public function test_alur_lengkap_dari_katalog_sampai_status_tanpa_mengurangi_stok(): void
    {
        $this->post($this->url('toko.keranjang'), ['jumlah' => [
            $this->beras->id => '5', $this->minyak->id => '2', $this->gula->id => '1', 999999 => '0',
        ]])->assertRedirect($this->url('toko.pesan'));

        // Katalog mengingat pilihan; halaman data pemesan meringkas dengan harga database.
        $this->get($this->url())->assertSee('data-nilai="5"', false);
        $this->get($this->url('toko.pesan'))->assertOk()
            ->assertSeeText('Kembali pilih barang')
            ->assertSeeText('Data pemesan')
            ->assertSeeText('Dipakai bersama kode pesanan untuk melihat status.')
            ->assertSeeText('Wajib bila memilih Diantar.')
            ->assertSeeText('(boleh kosong)')
            ->assertSeeInOrder(['Beras 5 kg', 'Rp70.000', 'Minyak goreng 2 botol', 'Rp36.000', 'Gula pasir 1 botol', 'Rp17.000'])
            ->assertSeeText('Total, bayar saat diterima')
            ->assertSeeText('Rp123.000')
            ->assertSeeText('Nama, nomor HP, dan alamat hanya dilihat oleh Toko Berkah Jaya untuk pesanan ini.')
            ->assertSee('name="situs"', false)
            ->assertSeeText('Kirim pesanan');

        $respons = $this->post($this->url('toko.kirim'), $this->pemesan(['no_hp' => '+62 812-3456-4410']));

        $pesanan = $this->pesananTerakhir();
        $respons->assertRedirect($this->url('toko.status', ['kode' => $pesanan->kode]));
        $this->assertMatchesRegularExpression('/^PSN-['.PesananService::HURUF_KODE.']{6}$/', $pesanan->kode);
        $this->assertSame([$this->toko['toko']->id, 'Rina uji', '081234564410', 'antar', 'Pasar Sentral, Blok C no. 3', 'Antar sebelum jam 12, ya.', Pesanan::BARU, 123_000],
            [$pesanan->toko_id, $pesanan->nama_pelanggan, $pesanan->no_hp, $pesanan->cara_terima, $pesanan->alamat_antar, $pesanan->catatan, $pesanan->status, $pesanan->total]);
        $this->assertSame([[$this->beras->id, '5.000', 14_000, 70_000], [$this->minyak->id, '2.000', 18_000, 36_000], [$this->gula->id, '1.000', 17_000, 17_000]],
            $pesanan->item->sortBy('barang_id')->map(fn ($i) => [$i->barang_id, $i->jumlah, $i->harga_satuan, $i->subtotal])->values()->all());

        // Keputusan 12: stok tidak berubah sampai Selesai.
        $this->assertEquals(25, (float) $this->beras->fresh()->stok_jual);
        $this->assertStokKonsisten();

        $this->get($this->url('toko.status', ['kode' => $pesanan->kode]))->assertOk()
            ->assertSeeText('Pesanan terkirim')
            ->assertSeeText('Toko Berkah Jaya akan menghubungi Anda lewat WhatsApp.')
            ->assertSeeText($pesanan->kode)
            ->assertSeeText('Simpan kode ini. Untuk melihat status, buka halaman toko lalu pilih Cek pesanan.')
            ->assertSeeInOrder(['Baru', 'Pesanan diterima toko, 10.48', 'Diproses', 'Siap', 'Selesai'])
            ->assertSeeText('Kembali ke halaman toko')
            ->assertDontSeeText('Rina uji')
            ->assertDontSee('4410')
            ->assertDontSeeText('Pasar Sentral, Blok C');

        // Keranjang dikosongkan setelah terkirim.
        $this->get($this->url('toko.pesan'))->assertRedirect($this->url());
    }

    public function test_ambil_di_toko_tidak_menyimpan_alamat(): void
    {
        $this->pesan([$this->gula->id => 2], ['cara_terima' => 'ambil', 'alamat_antar' => 'Tidak dipakai']);

        $this->assertSame(['ambil', null, 34_000], [$this->pesananTerakhir()->cara_terima, $this->pesananTerakhir()->alamat_antar, $this->pesananTerakhir()->total]);
    }

    public function test_harga_diambil_dari_database_saat_kirim_dan_tidak_berubah_setelahnya(): void
    {
        $this->post($this->url('toko.keranjang'), ['jumlah' => [$this->gula->id => 2], 'harga' => [$this->gula->id => 1]]);
        $this->gula->update(['harga_jual' => 18_500]);

        $this->get($this->url('toko.pesan'))
            ->assertSeeText('Harga sudah diperbarui sesuai harga toko saat ini.')
            ->assertSeeText('Rp37.000');

        $this->post($this->url('toko.kirim'), $this->pemesan());
        $this->gula->update(['harga_jual' => 20_000]);

        $item = $this->pesananTerakhir()->item->first();
        $this->assertSame([18_500, 37_000], [$item->harga_satuan, $item->subtotal]);
        $this->assertSame(37_000, $this->pesananTerakhir()->total);
    }

    // ---------------------------------------------------------------- Validasi keranjang

    public function test_keranjang_menolak_barang_tidak_tampil_habis_toko_lain_dan_jumlah_salah(): void
    {
        $tersembunyi = $this->buatBarang($this->toko, ['nama' => 'Tersembunyi', 'tampil_online' => false], 10);
        $habis = $this->buatBarang($this->toko, ['nama' => 'Habis', 'tampil_online' => true], 0);
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, ['nama' => 'Toko lain', 'tampil_online' => true], 10);

        foreach ([[$tersembunyi->id => 1], [$habis->id => 1], [$barangLain->id => 1]] as $jumlah) {
            $this->from($this->url())->post($this->url('toko.keranjang'), ['jumlah' => $jumlah])
                ->assertRedirect($this->url())
                ->assertSessionHasErrors(['jumlah' => 'Ada barang yang sudah tidak dijual online. Muat ulang halaman lalu pilih lagi.']);
        }

        $this->from($this->url())->post($this->url('toko.keranjang'), ['jumlah' => [$this->beras->id => 26]])
            ->assertSessionHasErrors(['jumlah' => 'Sisa beras tinggal 25 kg.']);
        $this->from($this->url())->post($this->url('toko.keranjang'), ['jumlah' => [$this->beras->id => '1.2345']])
            ->assertSessionHasErrors('jumlah.'.$this->beras->id);
        $this->from($this->url())->post($this->url('toko.keranjang'), ['jumlah' => [$this->beras->id => '-1']])
            ->assertSessionHasErrors('jumlah.'.$this->beras->id);
        $this->from($this->url())->post($this->url('toko.keranjang'), ['jumlah' => [$this->beras->id => '0']])
            ->assertSessionHasErrors(['jumlah' => 'Pilih paling sedikit satu barang.']);
        $this->from($this->url())->post($this->url('toko.keranjang'), [])
            ->assertSessionHasErrors(['jumlah' => 'Pilih paling sedikit satu barang.']);

        // Jumlah pecahan sampai 3 desimal boleh (satuan kg).
        $this->post($this->url('toko.keranjang'), ['jumlah' => [$this->beras->id => '1.5']])->assertRedirect($this->url('toko.pesan'));
        $this->assertNull($this->pesananTerakhir());
    }

    public function test_barang_yang_disembunyikan_atau_habis_setelah_dipilih_ditolak_saat_kirim(): void
    {
        $this->post($this->url('toko.keranjang'), ['jumlah' => [$this->beras->id => 10]]);
        $this->aturStok($this->beras, 5);

        $this->from($this->url('toko.pesan'))->post($this->url('toko.kirim'), $this->pemesan())
            ->assertRedirect($this->url('toko.pesan'))
            ->assertSessionHasErrors(['keranjang' => 'Sisa beras tinggal 5 kg.']);

        $this->beras->update(['tampil_online' => false]);
        $this->get($this->url('toko.pesan'))->assertRedirect($this->url());
        $this->assertNull($this->pesananTerakhir());
    }

    private function aturStok(Barang $b, int $stok): void
    {
        app(StokService::class)->simpanPenyesuaian($this->toko['pemilik'], $b->id, Penyesuaian::HITUNG_ULANG, $stok, 'uji');
    }

    // ---------------------------------------------------------------- Validasi pemesan

    public function test_validasi_data_pemesan_tidak_menyimpan_apa_pun(): void
    {
        $kasus = [
            [['nama_pelanggan' => ''], 'nama_pelanggan', 'Isi nama Anda.'],
            [['nama_pelanggan' => 'R'], 'nama_pelanggan', 'Nama paling sedikit 2 huruf.'],
            [['nama_pelanggan' => str_repeat('a', 121)], 'nama_pelanggan', 'Nama paling panjang 120 karakter.'],
            [['no_hp' => ''], 'no_hp', 'Isi nomor HP atau WhatsApp.'],
            [['no_hp' => '0812-abc'], 'no_hp', 'Nomor HP hanya berisi angka, mis. 0812 3456 7890.'],
            [['no_hp' => '081234'], 'no_hp', KirimPesananRequest::PESAN_NO_HP],
            [['no_hp' => '0212345678'], 'no_hp', KirimPesananRequest::PESAN_NO_HP],
            [['no_hp' => '0812345678901234'], 'no_hp', KirimPesananRequest::PESAN_NO_HP],
            [['cara_terima' => 'kirim'], 'cara_terima', 'Pilih Ambil di toko atau Diantar.'],
            [['alamat_antar' => '  '], 'alamat_antar', 'Isi alamat antar, karena Anda memilih Diantar.'],
            [['catatan' => str_repeat('a', 256)], 'catatan', 'Catatan paling panjang 255 karakter.'],
        ];

        foreach ($kasus as [$ganti, $kolom, $pesan]) {
            $this->pesan([$this->gula->id => 1], $ganti)->assertRedirect($this->url('toko.pesan'))->assertSessionHasErrors([$kolom => $pesan]);
        }

        $this->assertNull($this->pesananTerakhir());
    }

    public function test_galat_tampil_di_bawah_kolom_dan_teks_bebas_di_escape(): void
    {
        $this->pesan([$this->gula->id => 1], ['nama_pelanggan' => '<script>alert(1)</script>', 'alamat_antar' => '']);

        $this->get($this->url('toko.pesan'))
            ->assertSee('id="isian-alamat_antar-galat"', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_jebakan_robot_menolak_pesanan(): void
    {
        $this->pesan([$this->gula->id => 1], ['situs' => 'https://spam.example'])
            ->assertSessionHasErrors(['situs' => KirimPesananRequest::PESAN_JEBAKAN]);

        $this->assertNull($this->pesananTerakhir());
    }

    public function test_kirim_dibatasi_5_pesanan_per_10_menit_per_ip_tanpa_menghitung_salah_ketik(): void
    {
        // Salah ketik tidak dihitung.
        for ($i = 1; $i <= 6; $i++) {
            $this->pesan([$this->gula->id => 1], ['no_hp' => '0812'])->assertSessionHasErrors('no_hp');
        }

        for ($i = 1; $i <= 5; $i++) {
            $this->pesan([$this->gula->id => 1])->assertRedirect();
        }
        $this->assertSame(5, Pesanan::withoutGlobalScope(TokoScope::class)->count());

        $this->pesan([$this->gula->id => 1])
            ->assertRedirect($this->url('toko.pesan'))
            ->assertSessionHasErrors(['keranjang' => AppServiceProvider::PESAN_PESANAN_DIBATASI]);
        $this->assertSame(5, Pesanan::withoutGlobalScope(TokoScope::class)->count());

        $this->pesan([$this->gula->id => 1], [], '10.0.0.2')->assertRedirect();
        $this->assertSame(6, Pesanan::withoutGlobalScope(TokoScope::class)->count());

        $this->travel(11)->minutes();
        $this->pesan([$this->gula->id => 1])->assertRedirect();
        $this->assertSame(7, Pesanan::withoutGlobalScope(TokoScope::class)->count());
    }

    public function test_kode_acak_unik_per_toko(): void
    {
        $kode = collect(range(1, 40))->map(fn () => PesananService::kodeBaru($this->toko['toko']));
        $this->assertSame(40, $kode->unique()->count());
        $kode->each(fn ($k) => $this->assertMatchesRegularExpression('/^PSN-[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{6}$/', $k));

        // Kode yang sama boleh ada di toko lain (unik per toko).
        $lain = $this->buatToko();
        $this->buatPesanan($lain, [], Pesanan::BARU, 'PSN-AAAAAA');
        $this->buatPesanan($this->toko, [], Pesanan::BARU, 'PSN-AAAAAA');
        $this->assertSame(2, Pesanan::withoutGlobalScope(TokoScope::class)->where('kode', 'PSN-AAAAAA')->count());
    }

    public function test_419_di_halaman_toko_kembali_ke_katalog(): void
    {
        $this->app->singleton(PreventRequestForgery::class, fn (Application $app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        $this->post($this->url('toko.kirim'), $this->pemesan() + ['_token' => 'kedaluwarsa'])
            ->assertRedirect($this->url())
            ->assertSessionHas('toko_kabar', 'Halaman sudah terlalu lama terbuka. Silakan pilih barang lagi.');
        $this->assertNull($this->pesananTerakhir());
    }

    // ---------------------------------------------------------------- Status dan cek pesanan

    public function test_status_hanya_untuk_pemilik_pesanan_kode_dan_hp_harus_cocok(): void
    {
        $this->pesan([$this->gula->id => 1]);
        $kode = $this->pesananTerakhir()->kode;

        // Peramban lain (sesi baru): form cek, bukan status. Kode yang tidak ada dijawab sama persis.
        $this->flushSession();
        $ada = $this->get($this->url('toko.status', ['kode' => $kode]))->assertOk()->assertSeeText('Cek pesanan')->assertDontSeeText('Rina uji');
        $tidakAda = $this->get($this->url('toko.status', ['kode' => 'PSN-ZZZZZZ']))->assertOk()->assertSeeText('Cek pesanan');
        $this->assertSame(
            preg_replace('/value="PSN-[A-Z0-9]+"|name="_token" value="[^"]+"|content="[^"]+"/', '', $ada->getContent()),
            preg_replace('/value="PSN-[A-Z0-9]+"|name="_token" value="[^"]+"|content="[^"]+"/', '', $tidakAda->getContent()),
        );

        // Kode benar + HP salah, dan kode salah + HP benar: pesan yang sama.
        $this->post($this->url('toko.cek.kirim'), ['kode' => $kode, 'no_hp' => '081299999999'])
            ->assertRedirect($this->url('toko.cek'))->assertSessionHasErrors(['cek' => CekPesananRequest::PESAN_TIDAK_COCOK]);
        $this->post($this->url('toko.cek.kirim'), ['kode' => 'PSN-ZZZZZZ', 'no_hp' => '0812 3456 4410'])
            ->assertSessionHasErrors(['cek' => CekPesananRequest::PESAN_TIDAK_COCOK]);

        // Cocok (kode tanpa awalan dan huruf kecil, nomor format 62): status terbuka.
        $this->post($this->url('toko.cek.kirim'), ['kode' => strtolower(substr($kode, 4)), 'no_hp' => '+62 812 3456 4410'])
            ->assertRedirect($this->url('toko.status', ['kode' => $kode]));
        $this->get($this->url('toko.status', ['kode' => $kode]))->assertOk()
            ->assertSeeText('Status pesanan')->assertDontSeeText('Pesanan terkirim')->assertSeeText($kode)->assertDontSeeText('Rina uji');
    }

    public function test_percobaan_cek_dibatasi(): void
    {
        $this->pesan([$this->gula->id => 1]);
        $kode = $this->pesananTerakhir()->kode;
        $this->flushSession();

        for ($i = 0; $i < CekPesananRequest::BATAS_GAGAL; $i++) {
            $this->post($this->url('toko.cek.kirim'), ['kode' => $kode, 'no_hp' => '0812000000'.$i]);
        }

        // Ke-6, walau benar, ditolak.
        $this->post($this->url('toko.cek.kirim'), ['kode' => $kode, 'no_hp' => '081234564410'])->assertSessionHasErrors('cek');
        $this->assertMatchesRegularExpression('/^Terlalu banyak percobaan\. Coba lagi dalam \d+ menit\.$/', session('errors')->first('cek'));
        $this->get($this->url('toko.status', ['kode' => $kode]))->assertSeeText('Cek pesanan');
    }

    public function test_status_mengikuti_langkah_dan_pesanan_dibatalkan(): void
    {
        $this->pesan([$this->gula->id => 1]);
        $pesanan = $this->pesananTerakhir();
        $layanan = app(PesananService::class);

        $layanan->proses($pesanan, $this->toko['pekerja']);
        $layanan->tandaiSiap($pesanan, $this->toko['pekerja']);
        $html = $this->get($this->url('toko.status', ['kode' => $pesanan->kode]))->getContent();
        $this->assertSame(3, substr_count($html, 's-toko-langkah__baris is-lewat'));

        $layanan->batalkan($pesanan, $this->toko['pemilik'], 'Alasan internal toko');
        $this->get($this->url('toko.status', ['kode' => $pesanan->kode]))
            ->assertSeeText('Pesanan ini dibatalkan toko. Hubungi toko bila ada pertanyaan.')
            ->assertDontSeeText('Alasan internal toko');
    }

    public function test_hubungi_toko_memakai_nomor_whatsapp_toko_bila_ada(): void
    {
        $this->pesan([$this->gula->id => 1]);
        $kode = $this->pesananTerakhir()->kode;

        // Nomor pemilik tidak dipakai; toko tanpa nomor: tombol tidak tampil.
        $this->toko['pemilik']->update(['no_hp' => '081199990000']);
        $this->get($this->url('toko.status', ['kode' => $kode]))->assertDontSeeText('Hubungi toko')->assertDontSee('6281199990000');

        // Nomor disamarkan (data contoh) juga tidak tampil.
        $this->toko['toko']->update(['no_whatsapp' => '08xx xxxx xxxx']);
        $this->get($this->url('toko.status', ['kode' => $kode]))->assertDontSeeText('Hubungi toko');

        $this->toko['toko']->update(['no_whatsapp' => '081100002222']);
        $this->get($this->url('toko.status', ['kode' => $kode]))
            ->assertSeeText('Hubungi toko')
            ->assertSee('https://wa.me/6281100002222?text=', false)
            ->assertDontSee('6281199990000');
    }
}
