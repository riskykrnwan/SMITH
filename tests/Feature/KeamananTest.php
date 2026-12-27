<?php

namespace Tests\Feature;

use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Requests\MasukRequest;
use App\Models\Penjualan;
use App\Support\PenandaSesi;
use Database\Factories\PenggunaFactory;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Keamanan (tugas MIS 8): layar Masuk, keadaan terkunci, keluar, sesi berakhir, 419, header keamanan, cookie sesi,
 * halaman galat, jejak log, dan Policy barang. docs/desain/keamanan.md, layar/keamanan.md, layar/masuk-daftar.md.
 */
class KeamananTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    protected function setUp(): void
    {
        parent::setUp();
        $this->toko = $this->buatToko();
        $this->toko['pekerja']->update(['nama_pengguna' => 'kasir1.toko-uji']);
    }

    private function masukGagal(string $nama = 'kasir1.toko-uji', int $kali = 1): void
    {
        for ($i = 0; $i < $kali; $i++) {
            $this->from('/masuk')->post('/masuk', ['nama_pengguna' => $nama, 'kata_sandi' => 'salah-sekali']);
        }
    }

    /** CSRF dimatikan Laravel selama uji; nyalakan untuk menguji 419. */
    private function nyalakanCsrf(): void
    {
        $this->app->singleton(PreventRequestForgery::class, fn (Application $app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    // ---------------------------------------------------------------- Layar Masuk

    public function test_halaman_masuk_sesuai_desain(): void
    {
        $this->get('/masuk')->assertOk()
            ->assertSeeText('Toko Anda, tercatat rapi setiap hari')
            ->assertSeeText('Masuk ke toko Anda')
            ->assertSeeText('Pemilik dan pekerja masuk di sini. Menu yang tampil menyesuaikan peran.')
            ->assertSeeInOrder(['Masuk', 'Daftar toko baru', 'Nama pengguna atau nomor HP', 'Kata sandi', 'Lupa kata sandi?',
                'Tampilkan', 'Tetap masuk di perangkat ini', 'Pekerja memakai nama pengguna dan kata sandi yang dibuat pemilik toko.'])
            // Kotak dibiarkan kosong, tanpa contoh data (masuk-daftar.md keputusan 3).
            ->assertDontSee('placeholder=', false)
            ->assertSee('type="password"', false)
            ->assertSee('data-s-sandi aria-controls="isian-kata_sandi"', false)
            ->assertSee('name="tetap_masuk" value="1" checked', false)
            ->assertSee('href="'.route('daftar').'"', false)
            ->assertSee('aset/ilustrasi-toko.svg', false)
            ->assertSeeText('Halaman depan')
            ->assertDontSee('Halaman sementara');
    }

    public function test_lupa_kata_sandi_membuka_keterangan_tanpa_pemulihan_otomatis(): void
    {
        $this->get('/masuk')
            ->assertSee('data-bs-target="#dialog-lupa-sandi"', false)
            ->assertSee('id="dialog-lupa-sandi"', false)
            ->assertSeeText('minta pemilik toko mengganti kata sandi Anda di Pengaturan.')
            ->assertSeeText('hubungi admin WarungKita untuk memulihkan akun.');
    }

    public function test_galat_masuk_di_kotak_tanpa_menyebut_kolom_dan_kata_sandi_tidak_disimpan_di_sesi(): void
    {
        $this->masukGagal();
        $this->assertSame('kasir1.toko-uji', session()->getOldInput('nama_pengguna'));
        $this->assertNull(session()->getOldInput('kata_sandi'));
        $this->assertStringNotContainsString('salah-sekali', serialize(session()->all()));

        $halaman = $this->get('/masuk')->assertOk();
        $halaman->assertSee('s-info--bahaya', false)
            ->assertSeeText(MasukRequest::PESAN_GAGAL)
            ->assertDontSee('aria-invalid="true"', false)
            ->assertDontSee('s-field__galat', false)
            ->assertDontSee('salah-sekali')
            ->assertSee('value="kasir1.toko-uji"', false)
            ->assertSee('name="tetap_masuk" value="1"', false)
            ->assertDontSee('name="tetap_masuk" value="1" checked', false); // tidak dicentang pada percobaan tadi
        $this->assertSame(1, substr_count($halaman->getContent(), MasukRequest::PESAN_GAGAL));
    }

    public function test_isian_kosong_tetap_di_bawah_kolom(): void
    {
        $this->from('/masuk')->post('/masuk', []);
        $this->get('/masuk')
            ->assertSee('id="isian-nama_pengguna-galat"', false)
            ->assertSeeText('Isi nama pengguna atau nomor HP.');
    }

    public function test_akun_nonaktif_tampil_di_kotak(): void
    {
        $this->toko['pekerja']->update(['status' => 'nonaktif']);
        $this->actingAs($this->toko['pekerja'])->get('/jual')->assertRedirect('/masuk');
        $this->get('/masuk')->assertSee('s-info--bahaya', false)->assertSeeText(PastikanAkunAktif::PESAN);
    }

    // ---------------------------------------------------------------- Terkunci

    public function test_setelah_lima_gagal_layar_terkunci_dengan_hitung_mundur_dan_tombol_nonaktif(): void
    {
        $this->masukGagal(kali: MasukRequest::BATAS_PERCOBAAN);
        $this->get('/masuk')->assertDontSee('data-s-tunggu=', false); // percobaan ke-5 masih galat biasa

        $this->masukGagal(); // ke-6: ditolak karena terkunci

        $halaman = $this->get('/masuk')->assertOk();
        $halaman->assertSee('ph-lock-key', false)
            ->assertSeeText('Terlalu banyak percobaan masuk.')
            ->assertSeeText('Lupa kata sandi? Pekerja minta pemilik toko mengganti kata sandi.')
            ->assertDontSeeText(MasukRequest::PESAN_GAGAL);
        $this->assertMatchesRegularExpression('/Coba lagi dalam <span data-s-tunggu-angka>\d+<\/span> detik\./', $halaman->getContent());
        $this->assertMatchesRegularExpression('/<button type="submit" [^>]*disabled="disabled"[^>]*data-s-tunggu="\d+"[^>]*>\s*Masuk \(tunggu \d+ detik\)/',
            $halaman->getContent());
    }

    public function test_server_menolak_selama_terkunci_walau_tanpa_skrip_lalu_membuka_setelah_waktunya(): void
    {
        $this->masukGagal(kali: MasukRequest::BATAS_PERCOBAAN);

        $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI]);
        $this->assertGuest();

        $this->travel(MasukRequest::DETIK_TUNGGU + 1)->seconds();
        $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI])
            ->assertRedirect('/jual');
        $this->assertAuthenticatedAs($this->toko['pekerja']);
    }

    // ---------------------------------------------------------------- Tetap masuk, keluar

    public function test_tetap_masuk_memakai_remember_token(): void
    {
        $recaller = auth()->guard('web')->getRecallerName();

        $tanpa = $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI]);
        $tanpa->assertCookieMissing($recaller);
        $this->post('/keluar');

        $dengan = $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI, 'tetap_masuk' => '1']);
        $dengan->assertCookie($recaller);
        $this->assertNotNull($this->toko['pekerja']->fresh()->remember_token);
    }

    public function test_keluar_menampilkan_toast_dan_menghapus_penanda_sesi(): void
    {
        $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI])
            ->assertCookie(PenandaSesi::COOKIE);

        $keluar = $this->post('/keluar')->assertRedirect('/masuk');
        $this->assertTrue($keluar->getCookie(PenandaSesi::COOKIE, false)->isCleared());
        $this->assertGuest();

        $this->get('/masuk')
            ->assertSee('data-s-toast', false)
            ->assertSee('role="status"', false)
            ->assertSeeText('Anda sudah keluar.')
            ->assertSee('aria-label="Tutup pesan"', false)
            ->assertDontSee('id="dialog-sesi-berakhir"', false);
    }

    // ---------------------------------------------------------------- Jejak log

    public function test_jejak_log_masuk_terkunci_keluar_dan_akses_ditolak_tanpa_kata_sandi(): void
    {
        Log::spy();
        $tanpaSandi = Mockery::on(fn (array $isi) => ! str_contains(json_encode($isi), 'salah-sekali')
            && ! str_contains(json_encode($isi), PenggunaFactory::KATA_SANDI));

        $this->masukGagal(kali: MasukRequest::BATAS_PERCOBAAN + 1);
        $this->travel(MasukRequest::DETIK_TUNGGU + 1)->seconds();
        $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI]);
        $this->get('/rekap')->assertForbidden();
        $this->post('/keluar');

        Log::shouldHaveReceived('warning')->with('Masuk gagal', $tanpaSandi)->times(MasukRequest::BATAS_PERCOBAAN);
        Log::shouldHaveReceived('warning')->with('Masuk terkunci', $tanpaSandi)->once();
        Log::shouldHaveReceived('info')->with('Masuk berhasil', Mockery::on(fn (array $isi) => ($isi['pengguna_id'] ?? null) === $this->toko['pekerja']->id
            && ! str_contains(json_encode($isi), PenggunaFactory::KATA_SANDI)))->once();
        Log::shouldHaveReceived('warning')->with('Akses ditolak', Mockery::on(fn (array $isi) => ($isi['rute'] ?? null) === 'rekap'))->once();
        Log::shouldHaveReceived('info')->with('Keluar', Mockery::on(fn (array $isi) => ($isi['pengguna_id'] ?? null) === $this->toko['pekerja']->id))->once();
    }

    // ---------------------------------------------------------------- Sesi berakhir

    public function test_konfigurasi_sesi_120_menit_dan_cookie_aman(): void
    {
        $this->assertSame(120, (int) config('session.lifetime'));
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertNull(config('session.secure')); // null = aman otomatis bila permintaan lewat HTTPS
        $contoh = file_get_contents(base_path('.env.example'));
        $this->assertStringContainsString("SESSION_DRIVER=database\n", $contoh);
        $this->assertStringContainsString("SESSION_LIFETIME=120\n", $contoh);

        $cookie = $this->get('/masuk')->getCookie(config('session.cookie'));
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());

        $aman = $this->get('https://localhost/masuk')->getCookie(config('session.cookie'));
        $this->assertTrue($aman->isSecure());
    }

    public function test_tamu_yang_sesinya_habis_melihat_lembar_sesi_berakhir_di_halaman_masuk(): void
    {
        $respons = $this->withCookie(PenandaSesi::COOKIE, '1')->get('/jual')->assertRedirect('/masuk');
        $this->assertTrue($respons->getCookie(PenandaSesi::COOKIE, false)->isCleared());

        $this->get('/masuk')
            ->assertSee('id="dialog-sesi-berakhir"', false)
            ->assertSee('data-s-modal-buka', false)
            ->assertSeeText('Sesi berakhir')
            ->assertSeeText('Anda keluar otomatis setelah 2 jam tanpa aktivitas, supaya akun aman bila HP dipakai orang lain.')
            ->assertSeeText('Penjualan yang sudah disimpan tetap aman.')
            ->assertSee('data-s-sesi-fokus="#isian-nama_pengguna"', false)
            ->assertSeeText('Masuk lagi');
    }

    public function test_tamu_baru_tanpa_penanda_tidak_melihat_lembar_sesi_berakhir(): void
    {
        $this->get('/jual')->assertRedirect('/masuk');
        $this->get('/masuk')->assertDontSee('id="dialog-sesi-berakhir"', false);
    }

    public function test_form_yang_terkirim_setelah_sesi_habis_tidak_menyimpan_apa_pun(): void
    {
        $this->nyalakanCsrf();
        $barang = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 100);

        $respons = $this->withCookie(PenandaSesi::COOKIE, '1')
            ->withHeader('referer', url('/jual'))
            ->post('/jual', ['item' => [['barang_id' => $barang->id, 'jumlah' => 2]], '_token' => 'token-lama']);

        $respons->assertRedirect('/masuk')->assertSessionHas('sesi_berakhir', true);
        $this->assertSame(0, Penjualan::withoutGlobalScopes()->count());
        $this->assertEquals(100, (float) $barang->fresh()->stok_jual);

        // Setelah masuk lagi (form baru dengan token yang sah) kembali ke halaman tadi.
        $this->get('/masuk')->assertSee('id="dialog-sesi-berakhir"', false);
        $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI, '_token' => session()->token()])
            ->assertRedirect('/jual');
    }

    public function test_form_masuk_yang_terlalu_lama_terbuka_kembali_dengan_pesan(): void
    {
        $this->nyalakanCsrf();

        $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => 'apa-saja', '_token' => 'token-lama'])
            ->assertRedirect('/masuk');
        $this->assertGuest();
        $this->assertNull(session()->getOldInput('kata_sandi'));

        $this->get('/masuk')
            ->assertSeeText('Halaman sudah terlalu lama terbuka. Silakan coba lagi.')
            ->assertSee('value="kasir1.toko-uji"', false)
            ->assertDontSee('id="dialog-sesi-berakhir"', false);
    }

    public function test_419_saat_masih_masuk_tampil_di_dalam_kerangka_tanpa_menyimpan(): void
    {
        $this->nyalakanCsrf();
        $barang = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 100);

        $this->actingAs($this->toko['pekerja'])
            ->post('/jual', ['item' => [['barang_id' => $barang->id, 'jumlah' => 2]], '_token' => 'token-lama'])
            ->assertStatus(419)
            ->assertSeeText('Halaman kedaluwarsa')
            ->assertSeeText('Isian tadi belum tersimpan')
            ->assertSeeText('Muat ulang halaman')
            ->assertSeeText('Kode 419.')
            ->assertSee('class="s-samping"', false);
        $this->assertSame(0, Penjualan::withoutGlobalScopes()->count());
    }

    public function test_lembar_sesi_berakhir_dipasang_di_kerangka_kecuali_tetap_masuk(): void
    {
        $this->actingAs($this->toko['pekerja'])->get('/jual')
            ->assertSee('data-s-sesi="7200"', false)
            ->assertSee('data-bs-backdrop="static"', false)
            ->assertSee('href="'.route('masuk').'"', false);

        $this->actingAs($this->toko['pekerja'])
            ->withCookie(auth()->guard('web')->getRecallerName(), 'apa-saja')
            ->get('/jual')
            ->assertDontSee('data-s-sesi=', false);
    }

    // ---------------------------------------------------------------- Header keamanan

    public function test_header_keamanan_di_semua_jawaban(): void
    {
        $barang = $this->buatBarang($this->toko, [], 10);

        $jawaban = [
            'masuk' => $this->get('/masuk'),
            'alihkan' => $this->get('/beranda'),
            'aplikasi' => $this->actingAs($this->toko['pemilik'])->get('/beranda'),
            'unduhan' => $this->actingAs($this->toko['pemilik'])->get(route('beranda.analisis')),
            '403' => $this->actingAs($this->toko['pekerja'])->get('/rekap'),
            '404' => $this->get('/tidak-ada-di-sini'),
            'riwayat' => $this->actingAs($this->toko['pekerja'])->get(route('stok.riwayat', $barang)),
        ];

        foreach ($jawaban as $nama => $respons) {
            foreach (HeaderKeamanan::HEADER as $header => $nilai) {
                $this->assertSame($nilai, $respons->headers->get($header), "{$header} pada jawaban {$nama}");
            }
            $this->assertNull($respons->headers->get('Strict-Transport-Security'), "HSTS tanpa HTTPS pada {$nama}");
        }

        $this->assertSame('DENY', HeaderKeamanan::HEADER['X-Frame-Options']);
        $this->assertStringContainsString("frame-ancestors 'none'", HeaderKeamanan::HEADER['Content-Security-Policy']);
        $this->assertStringContainsString('camera=(self)', HeaderKeamanan::HEADER['Permissions-Policy']);
        $this->assertSame('max-age=31536000', $this->get('https://localhost/masuk')->headers->get('Strict-Transport-Security'));
    }

    // ---------------------------------------------------------------- Halaman galat

    public function test_404_tamu_berbahasa_indonesia_tanpa_detail_teknis(): void
    {
        $this->get('/alamat/yang/tidak/ada')->assertNotFound()
            ->assertSeeText('Halaman ini tidak ada')
            ->assertSeeText('Kode 404.')
            ->assertSeeText('Ke halaman masuk')
            ->assertDontSee('Symfony')
            ->assertDontSee('NotFoundHttpException')
            ->assertDontSee('class="s-samping"', false);
    }

    public function test_404_di_dalam_kerangka_bila_sudah_masuk_termasuk_data_toko_lain(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, ['nama' => 'Barang toko lain'], 5);

        foreach (['/alamat-acak', "/stok/{$barangLain->id}", "/barang/{$barangLain->id}/ubah"] as $url) {
            $this->actingAs($this->toko['pemilik'])->get($url)->assertNotFound()
                ->assertSeeText('Halaman tidak ditemukan')
                ->assertSeeText('Kembali ke Beranda')
                ->assertSee('class="s-samping"', false)
                ->assertDontSeeText('Barang toko lain');
        }

        $this->actingAs($this->toko['pekerja'])->get("/stok/{$barangLain->id}")->assertNotFound()->assertSeeText('Kembali ke Catat jual');
    }

    public function test_429_berbahasa_indonesia_dengan_lama_tunggu(): void
    {
        Route::middleware(['web', 'throttle:1,1'])->get('/_uji-429', fn () => 'ok');

        $this->get('/_uji-429')->assertOk();
        $respons = $this->get('/_uji-429')->assertStatus(429)
            ->assertSeeText('Terlalu banyak permintaan')
            ->assertSeeText('Tunggu sebentar')
            ->assertSeeText('Kode 429.');
        $this->assertMatchesRegularExpression('/Coba lagi dalam \d+ detik\./', $respons->getContent());
    }

    public function test_500_tanpa_detail_teknis_dan_tanpa_kerangka(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_uji-500', fn () => throw new RuntimeException('rahasia-teknis-db'));

        $this->actingAs($this->toko['pemilik'])->get('/_uji-500')->assertStatus(500)
            ->assertSeeText('Terjadi kesalahan')
            ->assertSeeText('Ada masalah di server')
            ->assertSeeText('Data yang sudah tersimpan tetap aman.')
            ->assertSeeText('Kode 500.')
            ->assertDontSee('rahasia-teknis-db')
            ->assertDontSee('RuntimeException')
            ->assertDontSee('class="s-samping"', false);
    }

    public function test_403_tetap_memakai_kartu_akses_ditolak(): void
    {
        $this->actingAs($this->toko['pekerja'])->get('/barang')->assertForbidden()
            ->assertSeeText('Halaman ini khusus pemilik')
            ->assertSeeText('Kode 403. Percobaan ini tercatat.')
            ->assertSee('class="s-samping"', false);
    }

    // ---------------------------------------------------------------- Policy, pembatas, keluaran

    public function test_barang_policy_pemilik_mengelola_pekerja_melihat_toko_lain_404(): void
    {
        $barang = $this->buatBarang($this->toko, [], 5);
        $lain = $this->buatToko();

        $this->assertTrue(Gate::forUser($this->toko['pemilik'])->allows('kelola', $barang));
        $this->assertTrue(Gate::forUser($this->toko['pekerja'])->allows('view', $barang));

        $pekerja = Gate::forUser($this->toko['pekerja'])->inspect('kelola', $barang);
        $this->assertTrue($pekerja->denied());
        $this->assertNull($pekerja->status()); // 403 biasa

        foreach (['view', 'kelola'] as $aksi) {
            $tokoLain = Gate::forUser($lain['pemilik'])->inspect($aksi, $barang);
            $this->assertTrue($tokoLain->denied());
            $this->assertSame(404, $tokoLain->status());
        }
    }

    public function test_pembatas_pesanan_online_5_per_10_menit_per_ip(): void
    {
        $batas = RateLimiter::limiter('pesanan-online')(Request::create('/', 'POST', server: ['REMOTE_ADDR' => '10.1.1.1']));

        $this->assertSame(5, $batas->maxAttempts);
        $this->assertSame(600, $batas->decaySeconds);
        $this->assertSame('10.1.1.1', $batas->key);
    }

    public function test_tidak_ada_keluaran_blade_tanpa_escape(): void
    {
        $berkas = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($f) => Str::contains($f->getContents(), '{!!'))
            ->map(fn ($f) => $f->getRelativePathname())
            ->values()
            ->all();

        $this->assertSame([], $berkas);
    }
}
