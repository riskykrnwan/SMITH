<?php

namespace Tests\Feature;

use App\Http\Requests\MasukRequest;
use App\Models\Barang;
use App\Models\NotaMasuk;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Models\Scopes\TokoScope;
use App\Models\Toko;
use App\Services\StokService;
use Database\Factories\PenggunaFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Aktor pemasok (layar/pemasok-masuk.md): akun yang dibuat pemilik, tiga halaman pemasok (Sisa stok, Riwayat kiriman,
 * Profil pemasok), dan batas aksesnya di server. Data uji.
 */
class PemasokMasukTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private const SANDI = PenggunaFactory::KATA_SANDI;

    /** Harga jual yang tidak dipakai di tempat lain, supaya kebocorannya mudah dikenali. */
    private const HARGA_JUAL = 18_371;

    private array $toko;

    private Pemasok $agen;

    private Pemasok $minuman;

    private Pengguna $akunAgen;

    private Pengguna $akunMinuman;

    /** @var array<string, Barang> */
    private array $barang = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->toko = $this->buatToko();
        $this->toko['toko']->update(['nama' => 'Toko Berkah Jaya', 'slug' => 'berkah-jaya', 'no_whatsapp' => '081277770000']);
        $this->toko['pemasok']->delete();
        $tokoId = $this->toko['toko']->id;
        $this->agen = Pemasok::create(['toko_id' => $tokoId, 'nama' => 'Agen Sembako Maju', 'no_whatsapp' => '081200000001']);
        $this->minuman = Pemasok::create(['toko_id' => $tokoId, 'nama' => 'Distributor Minuman', 'no_whatsapp' => '081200000002']);
        $this->akunAgen = $this->akunUntuk($this->agen, 'agen-sembako');
        $this->akunMinuman = $this->akunUntuk($this->minuman, 'minuman');

        // Agen: satu Aman, satu Menipis, satu Habis (batas pesan 5 karton isi 12). Minuman: satu barang.
        $agen = ['pemasok_id' => $this->agen->id, 'harga_jual' => self::HARGA_JUAL];
        $this->barang['beras'] = $this->buatBarang($this->toko, $agen + ['nama' => 'Beras'], 72);
        $this->barang['minyak'] = $this->buatBarang($this->toko, $agen + ['nama' => 'Minyak goreng'], 40);
        $this->barang['gula'] = $this->buatBarang($this->toko, $agen + ['nama' => 'Gula pasir'], 0);
        $this->barang['air'] = $this->buatBarang($this->toko, ['pemasok_id' => $this->minuman->id, 'nama' => 'Air mineral'], 24);
    }

    private function akunUntuk(Pemasok $pemasok, string $pendek): Pengguna
    {
        return Pengguna::factory()->pemasok()->create([
            'toko_id' => $pemasok->toko_id,
            'pemasok_id' => $pemasok->id,
            'nama' => $pemasok->nama,
            'nama_pengguna' => $pendek.'.'.Toko::find($pemasok->toko_id)->slug,
        ]);
    }

    private function nota(Pemasok $pemasok, Barang $barang, string $nomor, string $tanggal, int $harga = 195_000, ?array $toko = null): NotaMasuk
    {
        $toko ??= $this->toko;

        return app(StokService::class)->simpanBarangMasuk($toko['pemilik'], $pemasok->id, $tanggal, $nomor, [
            ['barang_id' => $barang->id, 'jumlah' => '2', 'satuan_id' => $toko['satuan']['karton']->id, 'harga_satuan' => $harga],
        ]);
    }

    private function masuk(string $nama, string $sandi = self::SANDI)
    {
        return $this->post('/masuk', ['nama_pengguna' => $nama, 'kata_sandi' => $sandi]);
    }

    private function sebagaiAgen()
    {
        return $this->actingAs($this->akunAgen->fresh());
    }

    // ---------------------------------------------------------------- Masuk dan kerangka

    public function test_pemasok_masuk_mendarat_di_sisa_stok_dengan_tiga_menu_tanpa_cari(): void
    {
        $this->masuk('agen-sembako.berkah-jaya')->assertRedirect(route('pemasok-saya.stok'));
        $this->assertAuthenticatedAs($this->akunAgen);
        $this->get('/')->assertRedirect(route('pemasok-saya.stok'));
        $this->get('/masuk')->assertRedirect(route('pemasok-saya.stok'));

        $this->get(route('pemasok-saya.stok'))->assertOk()
            ->assertSeeInOrder(['Sisa stok', 'Riwayat kiriman', 'Profil pemasok'])
            ->assertSee('href="'.route('pemasok-saya.kiriman').'"', false)
            ->assertSee('href="'.route('pemasok-saya.profil').'"', false)
            ->assertSeeText('Pemasok')
            // Tidak ada pencarian, bantuan Catatan toko, atau menu lain.
            ->assertDontSee('id="panel-cari"', false)
            ->assertDontSee('aria-controls="panel-cari"', false)
            ->assertDontSee('href="'.route('catatan.index').'"', false)
            ->assertDontSee('href="'.route('jual').'"', false)
            ->assertDontSee('href="'.route('stok.index').'"', false)
            ->assertDontSeeText('pesanan online baru');
    }

    public static function ruteTerlarang(): array
    {
        return [
            'Catat jual' => ['get', '/jual'],
            'Simpan penjualan' => ['post', '/jual'],
            'Rekap harian' => ['get', '/rekap'],
            'Beranda' => ['get', '/beranda'],
            'Pengaturan' => ['get', '/pengaturan'],
            'Ubah akun pemilik' => ['put', '/pengaturan/akun'],
            'Pesanan online' => ['get', '/pesanan'],
            'Pemeriksaan pesanan' => ['get', '/pesanan/cek'],
            'Cari' => ['get', '/cari?q=beras'],
            'Sisa stok toko' => ['get', '/stok'],
            'Riwayat barang' => ['get', '/stok/{barang}'],
            'Catatan toko' => ['get', '/catatan'],
            'Barang masuk' => ['get', '/barang-masuk'],
            'Nota barang masuk pemilik' => ['get', '/barang-masuk/{nota}'],
            'Pesan ke pemasok' => ['get', '/pesan-pemasok'],
            'Data barang' => ['get', '/barang'],
            'Pemasok' => ['get', '/pemasok'],
            'Ubah pemasok' => ['put', '/pemasok/{pemasok}'],
            'Akun pemasok' => ['get', '/pemasok/{pemasok}/akun'],
            'Retur dan penyesuaian' => ['get', '/penyesuaian'],
            'Panduan awal' => ['get', '/panduan'],
        ];
    }

    #[DataProvider('ruteTerlarang')]
    public function test_pemasok_ditolak_403_walau_mengetik_alamat_langsung(string $cara, string $url): void
    {
        Log::spy();
        $nota = $this->nota($this->agen, $this->barang['beras'], 'A-1', '2026-11-30');
        $url = strtr($url, ['{barang}' => $this->barang['beras']->id, '{nota}' => $nota->id, '{pemasok}' => $this->agen->id]);

        $this->sebagaiAgen()->{$cara.'Json'}($url, ['nama' => 'Diubah'])->assertForbidden();
        $this->sebagaiAgen()->{$cara}($url, ['nama' => 'Diubah'])->assertForbidden();

        $this->assertSame('Agen Sembako Maju', $this->agen->fresh()->nama);
        Log::shouldHaveReceived('warning')->withArgs(fn ($pesan) => $pesan === 'Akses ditolak');
    }

    public function test_halaman_403_untuk_pemasok_tetap_di_menunya(): void
    {
        $this->sebagaiAgen()->get('/rekap')->assertForbidden()
            ->assertSeeText('Halaman ini tidak tersedia')
            ->assertSeeText('Akun Anda (Pemasok) tidak punya akses ke')
            ->assertSee('<strong>Rekap harian</strong>', false)
            ->assertSeeText('Kembali ke Sisa stok')
            ->assertSee('href="'.route('pemasok-saya.kiriman').'"', false);
    }

    public function test_keluar_tetap_bisa(): void
    {
        $this->masuk('agen-sembako.berkah-jaya');
        $this->post('/keluar')->assertRedirect();
        $this->assertGuest();
    }

    public function test_pemilik_dan_pekerja_tidak_bisa_membuka_halaman_pemasok(): void
    {
        foreach (['pemilik', 'pekerja'] as $peran) {
            foreach (['/pemasok-saya/stok', '/pemasok-saya/kiriman', '/pemasok-saya/profil'] as $url) {
                $this->actingAs($this->toko[$peran])->get($url)->assertForbidden();
            }
        }
    }

    // ---------------------------------------------------------------- Sisa stok

    public function test_sisa_stok_hanya_barang_pemasok_ini_urut_habis_menipis_aman(): void
    {
        $respons = $this->sebagaiAgen()->get(route('pemasok-saya.stok'))->assertOk()
            ->assertSeeText('Barang yang Anda pasok ke Toko Berkah Jaya.')
            ->assertSeeText('3 barang')
            ->assertSeeInOrder(['Gula pasir', '0 botol (0 karton)', 'Habis',
                'Minyak goreng', '40 botol (3 karton 4 botol)', 'Menipis',
                'Beras', '72 botol (6 karton)', 'Aman'])
            ->assertDontSeeText('Air mineral');

        // Hanya baca: tidak ada tautan riwayat, ubah, atau form.
        $respons->assertDontSee('/stok/'.$this->barang['beras']->id, false)
            ->assertDontSee('/barang/'.$this->barang['beras']->id, false)
            ->assertDontSee('<form method="POST" action="'.route('jual.simpan'), false);
    }

    public function test_harga_jual_tidak_ikut_terkirim(): void
    {
        $isi = $this->sebagaiAgen()->get(route('pemasok-saya.stok'))->assertOk()->getContent();

        $this->assertStringNotContainsString((string) self::HARGA_JUAL, $isi);
        $this->assertStringNotContainsString('18.371', $isi);
        $this->assertTanpaRupiah($this->sebagaiAgen()->get(route('pemasok-saya.stok')));
        $this->assertStringNotContainsStringIgnoringCase('harga', $isi);
        $this->assertStringNotContainsStringIgnoringCase('terjual', $isi);
    }

    public function test_hubungi_toko_membuka_whatsapp_toko_atau_nonaktif_bila_nomor_belum_ada(): void
    {
        $pesan = rawurlencode('Halo Toko Berkah Jaya, ini Agen Sembako Maju.');
        $this->sebagaiAgen()->get(route('pemasok-saya.stok'))
            ->assertSee('href="https://wa.me/6281277770000?text='.$pesan.'"', false)
            ->assertSeeText('Hubungi toko');

        $this->toko['toko']->update(['no_whatsapp' => null]);
        $this->sebagaiAgen()->get(route('pemasok-saya.stok'))
            ->assertDontSee('wa.me', false)
            ->assertSee('disabled="disabled" aria-describedby="ket-hubungi-toko"', false)
            ->assertSeeText('Nomor WhatsApp toko belum diisi pemilik');
    }

    // ---------------------------------------------------------------- Riwayat kiriman

    public function test_riwayat_kiriman_hanya_nota_pemasok_ini_terbaru_dulu(): void
    {
        $lama = $this->nota($this->agen, $this->barang['minyak'], 'AGEN-LAMA', '2026-11-20', 190_000);
        $baru = $this->nota($this->agen, $this->barang['beras'], 'AGEN-BARU', '2026-11-30', 211_000);
        $lain = $this->nota($this->minuman, $this->barang['air'], 'MINUMAN-1', '2026-11-29', 35_000);

        $this->sebagaiAgen()->get(route('pemasok-saya.kiriman'))->assertOk()
            ->assertSeeInOrder(['Nota AGEN-BARU', '30 Nov 2026', 'Total', 'Rp422.000', 'Beras', '2 karton', 'Rp211.000 per karton',
                'Nota AGEN-LAMA', '20 Nov 2026', 'Rp380.000', 'Minyak goreng'])
            ->assertSee('href="'.route('pemasok-saya.nota', $baru).'"', false)
            ->assertDontSeeText('MINUMAN-1')
            ->assertDontSeeText('Rp35.000')
            ->assertDontSeeText('Air mineral');

        // Satu nota: hanya baca, tanpa nama pencatat. Nota pemasok lain 404.
        $this->get(route('pemasok-saya.nota', $lama))->assertOk()
            ->assertSeeTextInOrder(['Riwayat kiriman', 'Nota AGEN-LAMA', 'Agen Sembako Maju', '20 Nov 2026', 'Rp380.000'])
            ->assertDontSeeText('dicatat oleh')
            // Hanya form Keluar di kerangka; tidak ada form ubah atau hapus nota.
            ->assertDontSee('name="_method"', false)
            ->assertDontSee('href="'.route('barang-masuk').'"', false);
        $this->get(route('pemasok-saya.nota', $lain))->assertNotFound();
        $this->get('/pemasok-saya/kiriman/999999999')->assertNotFound();
    }

    public function test_riwayat_kiriman_berhalaman(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->nota($this->agen, $this->barang['beras'], sprintf('N-%02d', $i), sprintf('2026-11-%02d', $i));
        }

        $satu = $this->sebagaiAgen()->get(route('pemasok-saya.kiriman'))->assertOk()
            ->assertSeeText('Halaman 1 dari 2')
            ->assertSeeInOrder(['Nota N-12', 'Nota N-11'])
            ->assertDontSeeText('Nota N-02');
        $this->assertSame(10, substr_count($satu->getContent(), 'class="s-kartu s-kiriman__nota"'));

        $dua = $this->get(route('pemasok-saya.kiriman', ['page' => 2]))->assertOk()
            ->assertSeeText('Halaman 2 dari 2')
            ->assertSeeInOrder(['Nota N-02', 'Nota N-01'])
            ->assertDontSeeText('Nota N-03');
        $this->assertSame(2, substr_count($dua->getContent(), 'class="s-kartu s-kiriman__nota"'));

        $this->get(route('pemasok-saya.kiriman', ['page' => 9]))->assertOk()->assertSeeText('Tidak ada nota di halaman ini');
    }

    // ---------------------------------------------------------------- Toko lain

    public function test_pemasok_tidak_bisa_melihat_data_toko_lain(): void
    {
        $lain = $this->buatToko();
        $pemasokLain = $lain['pemasok'];
        $pemasokLain->update(['nama' => 'Pemasok Rahasia']);
        $barangLain = $this->buatBarang($lain, ['nama' => 'Barang Rahasia', 'pemasok_id' => $pemasokLain->id], 10);
        $notaLain = $this->nota($pemasokLain, $barangLain, 'RAHASIA-1', '2026-11-30', 123_457, $lain);

        foreach ([route('pemasok-saya.stok'), route('pemasok-saya.kiriman'), route('pemasok-saya.profil')] as $url) {
            $isi = $this->sebagaiAgen()->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('Rahasia', $isi);
            $this->assertStringNotContainsString('123.457', $isi);
        }
        $this->sebagaiAgen()->get(route('pemasok-saya.nota', $notaLain))->assertNotFound();
    }

    // ---------------------------------------------------------------- Profil

    public function test_profil_mengubah_nomor_dan_jadwal_lalu_terlihat_di_halaman_pemasok_pemilik(): void
    {
        $this->sebagaiAgen()->get(route('pemasok-saya.profil'))->assertOk()
            ->assertSeeText('Agen Sembako Maju')
            ->assertSeeText('Nama hanya bisa diubah pemilik toko.')
            ->assertDontSee('name="nama"', false);

        $this->sebagaiAgen()->put(route('pemasok-saya.profil.simpan'), [
            'no_whatsapp' => '+62 812-3333-4444', 'jadwal_kirim' => '  Senin   dan Kamis pagi ',
        ])->assertRedirect(route('pemasok-saya.profil'))->assertSessionHas('profil_kabar', 'Profil disimpan.');

        $this->assertSame(['081233334444', 'Senin dan Kamis pagi'], [$this->agen->fresh()->no_whatsapp, $this->agen->fresh()->jadwal_kirim]);

        $this->actingAs($this->toko['pemilik'])->get(route('pemasok'))->assertOk()
            ->assertSeeInOrder(['Agen Sembako Maju', '0812 3333 4444', 'Kirim Senin dan Kamis pagi']);
    }

    public function test_profil_menolak_nomor_tidak_sah_dan_jadwal_terlalu_panjang(): void
    {
        $this->sebagaiAgen()->put(route('pemasok-saya.profil.simpan'), ['no_whatsapp' => '12345', 'jadwal_kirim' => str_repeat('a', 121)])
            ->assertSessionHasErrors(['no_whatsapp', 'jadwal_kirim']);
        $this->assertSame('081200000001', $this->agen->fresh()->no_whatsapp);
    }

    public function test_pemasok_tidak_bisa_mengubah_nama_atau_profil_pemasok_lain_lewat_kiriman_langsung(): void
    {
        $lain = $this->buatToko();
        $semula = [
            $this->minuman->fresh()->only(['nama', 'no_whatsapp', 'jadwal_kirim']),
            $lain['pemasok']->fresh()->only(['nama', 'no_whatsapp', 'jadwal_kirim']),
        ];

        foreach ([$this->minuman->id, $lain['pemasok']->id] as $id) {
            $this->sebagaiAgen()->put(route('pemasok-saya.profil.simpan'), [
                'nama' => 'Nama Diambil Alih', 'id' => $id, 'pemasok_id' => $id, 'toko_id' => $lain['toko']->id,
                'no_whatsapp' => '081299990000', 'jadwal_kirim' => 'Setiap hari',
            ])->assertSessionHasNoErrors();
        }

        // Rute pemilik untuk mengubah pemasok ditolak: 403 untuk pemasok toko ini, 404 untuk toko lain (seperti pekerja).
        foreach ([[$this->agen->id, 403], [$this->minuman->id, 403], [$lain['pemasok']->id, 404]] as [$id, $status]) {
            $this->sebagaiAgen()->put(route('pemasok.update', $id), ['nama' => 'Nama Diambil Alih'])->assertStatus($status);
        }

        $this->assertSame('Agen Sembako Maju', $this->agen->fresh()->nama);
        $this->assertSame([$this->toko['toko']->id, '081299990000'], [$this->agen->fresh()->toko_id, $this->agen->fresh()->no_whatsapp]);
        $this->assertSame($semula, [
            $this->minuman->fresh()->only(['nama', 'no_whatsapp', 'jadwal_kirim']),
            Pemasok::withoutGlobalScope(TokoScope::class)->find($lain['pemasok']->id)->only(['nama', 'no_whatsapp', 'jadwal_kirim']),
        ]);
    }

    // ---------------------------------------------------------------- Akun pemasok (pemilik)

    public function test_pemilik_membuat_akun_pemasok_dan_status_tampil_di_halaman_pemasok(): void
    {
        Log::spy();
        $baru = Pemasok::create(['toko_id' => $this->toko['toko']->id, 'nama' => 'Toko Grosir Sinar']);
        $pemilik = $this->actingAs($this->toko['pemilik']);

        $pemilik->get(route('pemasok'))->assertOk()
            ->assertSeeInOrder(['Agen Sembako Maju', 'Aktif', 'Atur akun', 'Toko Grosir Sinar', 'Belum ada akun', 'Buat akun masuk']);
        $pemilik->get(route('pemasok.akun', $baru))->assertOk()
            ->assertSeeText('Buat akun masuk')
            ->assertSee('data-s-field-akhiran>.berkah-jaya</span>', false)
            ->assertSeeText('Kata sandi awal');

        $pemilik->post(route('pemasok.akun.simpan', $baru), ['nama_pendek' => 'Grosir.Sinar', 'kata_sandi' => 'sinar-rahasia-1',
            'toko_id' => 999, 'peran' => 'pemilik', 'nama_pengguna' => 'bos.toko-lain'])
            ->assertRedirect(route('pemasok'))
            ->assertSessionHas('pemasok_kabar', 'Akun masuk untuk Toko Grosir Sinar dibuat. Nama pengguna: grosir.sinar.berkah-jaya. Berikan nama pengguna ini dan kata sandinya kepada pemasok.');

        $akun = Pengguna::where('pemasok_id', $baru->id)->sole();
        $this->assertSame([$this->toko['toko']->id, Pengguna::PEMASOK, 'grosir.sinar.berkah-jaya', 'Toko Grosir Sinar', 'aktif', null],
            [$akun->toko_id, $akun->peran, $akun->nama_pengguna, $akun->nama, $akun->status, $akun->no_hp]);
        $this->assertTrue(Hash::check('sinar-rahasia-1', $akun->kata_sandi));
        Log::shouldHaveReceived('info')->with('Akun pemasok dibuat', \Mockery::on(fn ($c) => ! str_contains(json_encode($c), 'sinar-rahasia')))->once();

        // Satu pemasok satu akun.
        $pemilik->post(route('pemasok.akun.simpan', $baru), ['nama_pendek' => 'kedua', 'kata_sandi' => 'sinar-rahasia-2'])
            ->assertRedirect(route('pemasok.akun', $baru));
        $this->assertSame(1, Pengguna::where('pemasok_id', $baru->id)->count());

        $this->post('/keluar');
        $this->masuk('grosir.sinar.berkah-jaya', 'sinar-rahasia-1')->assertRedirect(route('pemasok-saya.stok'));
    }

    public function test_aturan_nama_pengguna_dan_kata_sandi_akun_pemasok(): void
    {
        $baru = Pemasok::create(['toko_id' => $this->toko['toko']->id, 'nama' => 'Toko Grosir Sinar']);
        $kirim = fn (array $isian) => $this->actingAs($this->toko['pemilik'])->post(route('pemasok.akun.simpan', $baru), $isian + ['kata_sandi' => 'sinar-rahasia-1']);

        $kirim(['nama_pendek' => 'agen-sembako'])->assertSessionHasErrors(['nama_pendek' => 'Nama pengguna ini sudah dipakai. Pilih nama lain, mis. agen-sembako2.']);
        foreach (['ab', 'grosir_sinar', 'grosir sinar', ''] as $salah) {
            $kirim(['nama_pendek' => $salah])->assertSessionHasErrors('nama_pendek');
        }
        $kirim(['nama_pendek' => 'grosir', 'kata_sandi' => ''])->assertSessionHasErrors(['kata_sandi' => 'Isi kata sandi.']);
        $kirim(['nama_pendek' => 'grosir', 'kata_sandi' => 'pendek'])->assertSessionHasErrors('kata_sandi');
        $kirim(['nama_pendek' => 'grosirsinar', 'kata_sandi' => 'grosirsinar'])
            ->assertSessionHasErrors(['kata_sandi' => 'Kata sandi tidak boleh sama dengan nama pengguna.']);

        $this->assertNull($baru->fresh()->akun);
    }

    public function test_pemilik_mengubah_nama_pengguna_kata_sandi_dan_status_akun_pemasok(): void
    {
        $this->masuk('agen-sembako.berkah-jaya');
        $sesiAgen = session()->all();
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $pemilik = $this->actingAs($this->toko['pemilik']);
        $pemilik->get(route('pemasok.akun', $this->agen))->assertOk()
            ->assertSee('value="agen-sembako"', false)
            ->assertSeeText('Nonaktifkan akun');

        // Ganti nama pengguna dan kata sandi: akun keluar dari semua perangkat.
        $pemilik->put(route('pemasok.akun.perbarui', $this->agen), ['nama_pendek' => 'agen-maju', 'kata_sandi' => 'agen-baru-123'])
            ->assertSessionHas('pemasok_kabar', 'Akun diperbarui. Nama pengguna untuk masuk sekarang agen-maju.berkah-jaya. Kata sandi baru berlaku dan akun ini keluar dari semua perangkat.');
        $this->assertSame('agen-maju.berkah-jaya', $this->akunAgen->fresh()->nama_pengguna);

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->withSession($sesiAgen)->get(route('pemasok-saya.stok'))->assertRedirect('/masuk');
        $this->masuk('agen-sembako.berkah-jaya', 'agen-baru-123')->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        $this->masuk('agen-maju.berkah-jaya', 'agen-baru-123')->assertRedirect(route('pemasok-saya.stok'));
        $this->post('/keluar');

        // Nonaktifkan: tidak bisa masuk. Aktifkan lagi: bisa.
        $this->actingAs($this->toko['pemilik'])->put(route('pemasok.akun.status', $this->agen), ['aktif' => '0'])
            ->assertSessionHas('pemasok_kabar', 'Akun masuk Agen Sembako Maju dinonaktifkan dan keluar dari semua perangkat.');
        $this->get(route('pemasok'))->assertSeeInOrder(['Agen Sembako Maju', 'Nonaktif', 'Atur akun']);
        $this->post('/keluar');
        $this->masuk('agen-maju.berkah-jaya', 'agen-baru-123')->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        $this->assertGuest();

        $this->actingAs($this->toko['pemilik'])->put(route('pemasok.akun.status', $this->agen), ['aktif' => '1']);
        $this->post('/keluar');
        $this->masuk('agen-maju.berkah-jaya', 'agen-baru-123')->assertRedirect(route('pemasok-saya.stok'));
    }

    public function test_akun_nonaktif_tidak_bisa_masuk_dan_sesinya_berakhir(): void
    {
        $this->masuk('agen-sembako.berkah-jaya');
        $this->get(route('pemasok-saya.stok'))->assertOk();
        $sesi = session()->all();

        $this->akunAgen->update(['status' => 'nonaktif']);

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->withSession($sesi)->get(route('pemasok-saya.stok'))->assertRedirect('/masuk');
        $this->assertGuest();
        $this->masuk('agen-sembako.berkah-jaya')->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        $this->assertGuest();
    }

    public function test_pemasok_dihapus_akunnya_ikut_nonaktif(): void
    {
        $this->masuk('agen-sembako.berkah-jaya');
        $this->get(route('pemasok-saya.stok'))->assertOk();
        $sesi = session()->all();
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->actingAs($this->toko['pemilik'])->delete(route('pemasok.destroy', $this->agen))->assertRedirect(route('pemasok'));
        $this->assertSame('nonaktif', $this->akunAgen->fresh()->status);

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->withSession($sesi)->get(route('pemasok-saya.stok'))->assertRedirect('/masuk');
        $this->masuk('agen-sembako.berkah-jaya')->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);

        // Walau statusnya diaktifkan lagi lewat basis data, pemasok yang sudah dihapus tetap tidak bisa masuk.
        $this->akunAgen->update(['status' => 'aktif']);
        $this->masuk('agen-sembako.berkah-jaya')->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        $this->assertGuest();
    }

    public function test_nama_akun_ikut_nama_pemasok_yang_diubah_pemilik(): void
    {
        $this->actingAs($this->toko['pemilik'])->put(route('pemasok.update', $this->agen), ['nama' => 'Agen Sembako Makmur', 'no_whatsapp' => '081200000001'])
            ->assertRedirect(route('pemasok'));
        $this->assertSame('Agen Sembako Makmur', $this->akunAgen->fresh()->nama);
    }

    public function test_batas_percobaan_masuk_sama_dengan_aktor_lain(): void
    {
        for ($i = 0; $i < MasukRequest::BATAS_PERCOBAAN; $i++) {
            $this->masuk('agen-sembako.berkah-jaya', 'salah-sekali')->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        }
        $this->masuk('agen-sembako.berkah-jaya')->assertSessionHasErrors('nama_pengguna');
        $this->assertStringStartsWith('Terlalu banyak percobaan masuk.', session('errors')->first('nama_pengguna'));
        $this->assertGuest();
    }

    public function test_pekerja_tidak_bisa_membuat_atau_mengubah_akun_pemasok(): void
    {
        Log::spy();
        $baru = Pemasok::create(['toko_id' => $this->toko['toko']->id, 'nama' => 'Toko Grosir Sinar']);
        $pekerja = $this->actingAs($this->toko['pekerja']);

        $pekerja->get(route('pemasok.akun', $baru))->assertForbidden();
        $pekerja->post(route('pemasok.akun.simpan', $baru), ['nama_pendek' => 'grosir', 'kata_sandi' => 'sinar-rahasia-1'])->assertForbidden();
        $pekerja->put(route('pemasok.akun.perbarui', $this->agen), ['nama_pendek' => 'diambil', 'kata_sandi' => 'sinar-rahasia-1'])->assertForbidden();
        $pekerja->put(route('pemasok.akun.status', $this->agen), ['aktif' => '0'])->assertForbidden();

        $this->assertNull($baru->fresh()->akun);
        $this->assertSame(['agen-sembako.berkah-jaya', 'aktif'], [$this->akunAgen->fresh()->nama_pengguna, $this->akunAgen->fresh()->status]);
    }

    public function test_pemilik_tidak_bisa_mengatur_akun_pemasok_toko_lain(): void
    {
        $lain = $this->buatToko();
        $akunLain = $this->akunUntuk($lain['pemasok'], 'agen-lain');
        $pemilik = $this->actingAs($this->toko['pemilik']);

        $pemilik->get(route('pemasok.akun', $lain['pemasok']))->assertNotFound();
        $pemilik->post(route('pemasok.akun.simpan', $lain['pemasok']), ['nama_pendek' => 'x-baru', 'kata_sandi' => 'sinar-rahasia-1'])->assertNotFound();
        $pemilik->put(route('pemasok.akun.perbarui', $lain['pemasok']), ['nama_pendek' => 'diambil', 'kata_sandi' => 'sinar-rahasia-1'])->assertNotFound();
        $pemilik->put(route('pemasok.akun.status', $lain['pemasok']), ['aktif' => '0'])->assertNotFound();

        $akunLain = Pengguna::withoutGlobalScope(TokoScope::class)->find($akunLain->id);
        $this->assertSame('aktif', $akunLain->status);
        $this->assertStringStartsWith('agen-lain.', $akunLain->nama_pengguna);
    }

    public function test_akun_pemasok_tidak_muncul_dan_tidak_bisa_diubah_lewat_akun_pekerja(): void
    {
        $pemilik = $this->actingAs($this->toko['pemilik']);
        $pemilik->get('/pengaturan')->assertOk()->assertDontSeeText('agen-sembako');
        $pemilik->get(route('pengaturan.pekerja.ubah', $this->akunAgen))->assertNotFound();
        $pemilik->put(route('pengaturan.pekerja.perbarui', $this->akunAgen), ['nama' => 'x', 'nama_pendek' => 'diambil', 'jabatan' => 'Kasir'])
            ->assertNotFound();
        $this->assertSame('agen-sembako.berkah-jaya', $this->akunAgen->fresh()->nama_pengguna);
    }
}
