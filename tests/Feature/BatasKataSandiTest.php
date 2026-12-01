<?php

namespace Tests\Feature;

use App\Http\Requests\MasukRequest;
use App\Models\Pengguna;
use Database\Factories\PenggunaFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Batas percobaan kata sandi saat ini di form Ubah akun dan Ganti kata sandi pemilik: 5 kali salah per menit,
 * satu hitungan per akun untuk kedua form (keamanan.md "Pembatasan percobaan", App\Rules\KataSandiSaatIni).
 */
class BatasKataSandiTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private const SANDI = PenggunaFactory::KATA_SANDI;

    private const SALAH = 'tebakan-salah';

    private const SANDI_BARU = 'sandi-baru-123';

    private Pengguna $pemilik;

    protected function setUp(): void
    {
        parent::setUp();

        // Waktu dibekukan supaya sisa detik di pesan pasti.
        $this->freezeSecond();
        $this->pemilik = $this->siapkanPemilik('berkah-jaya', '081200000001');
    }

    private function siapkanPemilik(string $slug, string $noHp): Pengguna
    {
        $toko = $this->buatToko();
        $toko['toko']->update(['slug' => $slug]);
        $toko['pemilik']->update(['nama_pengguna' => "pemilik.{$slug}", 'no_hp' => $noHp]);

        return $toko['pemilik'];
    }

    private function kirim(string $form, string $sandi, ?Pengguna $pemilik = null): TestResponse
    {
        $pemilik = ($pemilik ?? $this->pemilik)->fresh();
        $this->actingAs($pemilik);

        return $form === 'akun'
            ? $this->put(route('pengaturan.akun.simpan'), [
                'nama' => $pemilik->nama, 'nama_pendek' => 'juragan', 'no_hp' => $pemilik->no_hp, 'kata_sandi_lama' => $sandi,
            ])
            : $this->put(route('pengaturan.kata-sandi.simpan'), ['kata_sandi_lama' => $sandi, 'kata_sandi_baru' => self::SANDI_BARU]);
    }

    private function salah(string $form, int $kali): void
    {
        for ($i = 1; $i <= $kali; $i++) {
            $this->kirim($form, self::SALAH)->assertSessionHasErrors('kata_sandi_lama');
            $this->assertStringContainsString('tidak cocok', session('errors')->first('kata_sandi_lama'), "Percobaan salah ke-{$i}");
        }
    }

    private function assertTerkunci(TestResponse $respons, int $detik): void
    {
        $respons->assertSessionHasErrors([
            'kata_sandi_lama' => "Terlalu banyak percobaan kata sandi. Coba lagi dalam {$detik} detik.",
        ]);
    }

    private function assertTidakBerubah(): void
    {
        $pemilik = $this->pemilik->fresh();
        $this->assertSame('pemilik.berkah-jaya', $pemilik->nama_pengguna);
        $this->assertTrue(Hash::check(self::SANDI, $pemilik->kata_sandi));
    }

    public static function form(): array
    {
        return ['Ubah akun' => ['akun'], 'Ganti kata sandi' => ['sandi']];
    }

    public function test_batasnya_sama_dengan_halaman_masuk(): void
    {
        $this->assertSame([5, 60], [MasukRequest::BATAS_PERCOBAAN, MasukRequest::DETIK_TUNGGU]);
    }

    #[DataProvider('form')]
    public function test_percobaan_keenam_ditolak_walau_kata_sandinya_benar_lalu_bisa_lagi_setelah_menunggu(string $form): void
    {
        $this->salah($form, 5);

        $this->assertTerkunci($this->kirim($form, self::SANDI), 60);
        $this->assertTidakBerubah();

        // Sisa waktu di pesan ikut berkurang, dan mencoba saat terkunci tidak memperpanjangnya.
        $this->travel(45)->seconds();
        $this->assertTerkunci($this->kirim($form, self::SALAH), 15);
        $this->assertTerkunci($this->kirim($form, self::SANDI), 15);
        $this->assertTidakBerubah();

        $this->travel(16)->seconds();
        $this->kirim($form, self::SANDI)->assertSessionHasNoErrors();
        $form === 'akun'
            ? $this->assertSame('juragan.berkah-jaya', $this->pemilik->fresh()->nama_pengguna)
            : $this->assertTrue(Hash::check(self::SANDI_BARU, $this->pemilik->fresh()->kata_sandi));
    }

    #[DataProvider('form')]
    public function test_pesan_tunggu_tampil_di_form(string $form): void
    {
        $this->salah($form, 5);
        $halaman = route($form === 'akun' ? 'pengaturan.akun' : 'pengaturan.kata-sandi');

        $this->from($halaman);
        $this->kirim($form, self::SANDI)->assertRedirect($halaman);
        $this->assertNull(session()->getOldInput('kata_sandi_lama'));
        $this->get($halaman)->assertOk()->assertSeeText('Terlalu banyak percobaan kata sandi. Coba lagi dalam 60 detik.');
    }

    public function test_kedua_form_memakai_satu_hitungan(): void
    {
        $this->salah('akun', 3);
        $this->salah('sandi', 2);

        $this->assertTerkunci($this->kirim('akun', self::SANDI), 60);
        $this->assertTerkunci($this->kirim('sandi', self::SANDI), 60);
        $this->assertTidakBerubah();
    }

    public function test_kata_sandi_benar_menghapus_hitungan(): void
    {
        $this->salah('sandi', 4);
        $this->kirim('akun', self::SANDI)->assertSessionHasNoErrors();

        $this->salah('sandi', 5);
        $this->assertTerkunci($this->kirim('sandi', self::SANDI), 60);
    }

    public function test_isian_kosong_dan_ubah_nama_saja_tidak_dihitung(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->kirim('akun', '')->assertSessionHasErrors('kata_sandi_lama');
            $this->kirim('sandi', '')->assertSessionHasErrors('kata_sandi_lama');
            $this->ubahNama("Nama {$i}", self::SALAH)->assertSessionHasNoErrors();
        }

        $this->salah('akun', 5);
        $this->assertTerkunci($this->kirim('akun', self::SANDI), 60);

        // Mengubah nama saja tidak memerlukan kata sandi, jadi tetap bisa saat terkunci.
        $this->ubahNama('Nama saat terkunci', '')->assertSessionHasNoErrors();
        $this->assertSame('Nama saat terkunci', $this->pemilik->fresh()->nama);
        $this->assertTidakBerubah();
    }

    private function ubahNama(string $nama, string $sandi): TestResponse
    {
        return $this->actingAs($this->pemilik->fresh())->put(route('pengaturan.akun.simpan'), [
            'nama' => $nama, 'nama_pendek' => 'pemilik', 'no_hp' => '081200000001', 'kata_sandi_lama' => $sandi,
        ]);
    }

    public function test_ganti_jaringan_atau_masuk_ulang_tidak_mengulang_hitungan(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1']);
        $this->salah('akun', 5);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2']);
        $this->assertTerkunci($this->kirim('akun', self::SANDI), 60);

        // Halaman Masuk punya hitungan sendiri, dan berhasil masuk di sana tidak membuka kunci ini.
        $this->post('/keluar');
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->post('/masuk', ['nama_pengguna' => 'pemilik.berkah-jaya', 'kata_sandi' => self::SANDI])->assertRedirect('/beranda');
        $this->assertTerkunci($this->kirim('sandi', self::SANDI), 60);
        $this->assertTidakBerubah();
    }

    public function test_akun_lain_tidak_ikut_terkunci(): void
    {
        $lain = $this->siapkanPemilik('toko-lain', '081200000002');
        $this->salah('akun', 5);

        $this->kirim('akun', self::SANDI, $lain)->assertSessionHasNoErrors();
        $this->assertSame('juragan.toko-lain', $lain->fresh()->nama_pengguna);
        $this->assertTerkunci($this->kirim('akun', self::SANDI), 60);
    }

    public function test_percobaan_dicatat_di_log_tanpa_kata_sandi(): void
    {
        Log::spy();
        $this->salah('akun', 5);
        $this->assertTerkunci($this->kirim('sandi', self::SANDI), 60);

        $aman = fn (string $rute) => Mockery::on(fn ($c) => $c['pengguna_id'] === $this->pemilik->id && $c['rute'] === $rute
            && ! str_contains(json_encode($c), self::SALAH) && ! str_contains(json_encode($c), self::SANDI));
        Log::shouldHaveReceived('warning')->with('Kata sandi saat ini salah', $aman('pengaturan.akun.simpan'))->times(5);
        Log::shouldHaveReceived('warning')->with('Kata sandi saat ini terkunci', $aman('pengaturan.kata-sandi.simpan'))->once();
    }
}
