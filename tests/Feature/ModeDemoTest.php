<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Mode demo (tahap 9, docs/demo.md): APP_DEBUG=false. Halaman galat 403, 404, 419, 429, dan 500 tampil sebagai
 * halaman WarungKita berbahasa Indonesia, tanpa jejak teknis. Halaman uji /_ui tidak terdaftar.
 * Konfigurasi diubah hanya di dalam uji; berkas .env tidak disentuh.
 */
class ModeDemoTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private const JEJAK_TEKNIS = ['Symfony', 'Whoops', 'Stack trace', 'vendor/laravel', 'Exception', 'rahasia-teknis'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);
    }

    private function tanpaJejakTeknis(\Illuminate\Testing\TestResponse $respons): void
    {
        foreach (self::JEJAK_TEKNIS as $jejak) {
            $respons->assertDontSee($jejak, false);
        }
    }

    public function test_semua_halaman_galat_tampil_tanpa_jejak_teknis(): void
    {
        $toko = $this->buatToko();

        Route::middleware('web')->get('/_uji-419', fn () => throw new TokenMismatchException('rahasia-teknis-csrf'));
        Route::middleware(['web', 'throttle:1,1'])->get('/_uji-429', fn () => 'ok');
        Route::middleware('web')->get('/_uji-500', fn () => throw new RuntimeException('rahasia-teknis-db'));

        $galat = [
            403 => [$this->actingAs($toko['pekerja'])->get('/barang'), 'Halaman ini khusus pemilik'],
            404 => [$this->actingAs($toko['pemilik'])->get('/tidak-ada-di-sini'), 'Halaman tidak ditemukan'],
            419 => [$this->actingAs($toko['pemilik'])->get('/_uji-419'), 'Halaman kedaluwarsa'],
            500 => [$this->actingAs($toko['pemilik'])->get('/_uji-500'), 'Terjadi kesalahan'],
        ];
        $this->get('/_uji-429');
        $galat[429] = [$this->get('/_uji-429'), 'Terlalu banyak permintaan'];

        foreach ($galat as $kode => [$respons, $judul]) {
            $respons->assertStatus($kode)->assertSeeText($judul)->assertSeeText("Kode {$kode}.");
            $this->assertStringContainsString('<html lang="id">', $respons->getContent(), "Halaman {$kode}");
            $this->tanpaJejakTeknis($respons);
        }

        // 404 untuk tamu juga halaman WarungKita.
        auth()->logout();
        $tamu = $this->get('/alamat/acak')->assertNotFound()->assertSeeText('Halaman ini tidak ada');
        $this->tanpaJejakTeknis($tamu);
    }

    public function test_halaman_uji_tampilan_tidak_terdaftar_di_luar_lokal(): void
    {
        $this->assertFalse(Route::has('dev.ui'));
        $this->get('/_ui')->assertNotFound();
    }
}
