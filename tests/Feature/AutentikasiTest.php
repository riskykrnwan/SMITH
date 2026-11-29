<?php

namespace Tests\Feature;

use App\Http\Requests\MasukRequest;
use App\Models\Pengguna;
use Database\Factories\PenggunaFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** keamanan.md kontrol 1–4 dan pembatasan percobaan masuk. */
class AutentikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_masuk_dengan_nama_pengguna(): void
    {
        $pekerja = Pengguna::factory()->pekerja()->create(['nama_pengguna' => 'kasir1.toko-uji']);

        $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI])
            ->assertRedirect('/jual');

        $this->assertAuthenticatedAs($pekerja);
    }

    public function test_masuk_dengan_nomor_hp_dalam_format_apa_pun(): void
    {
        $pemilik = Pengguna::factory()->pemilik()->create(['no_hp' => '081234567890']);

        $this->post('/masuk', ['nama_pengguna' => '0812-3456 7890', 'kata_sandi' => PenggunaFactory::KATA_SANDI])
            ->assertRedirect('/beranda');

        $this->assertAuthenticatedAs($pemilik);
    }

    public function test_kata_sandi_salah_ditolak_tanpa_menyebut_kolom_yang_salah(): void
    {
        Pengguna::factory()->create(['nama_pengguna' => 'kasir1.toko-uji']);

        $this->from('/masuk')
            ->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => 'salah-sekali'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);

        $this->from('/masuk')
            ->post('/masuk', ['nama_pengguna' => 'tidak-ada', 'kata_sandi' => 'salah-sekali'])
            ->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);

        $this->assertGuest();
    }

    public function test_isian_kosong_ditolak_form_request(): void
    {
        $this->from('/masuk')->post('/masuk', [])
            ->assertSessionHasErrors(['nama_pengguna', 'kata_sandi']);

        $this->assertGuest();
    }

    public function test_kata_sandi_tersimpan_sebagai_hash(): void
    {
        $pengguna = Pengguna::factory()->create();
        $tersimpan = Pengguna::withoutGlobalScopes()->whereKey($pengguna->id)->value('kata_sandi');

        $this->assertNotSame(PenggunaFactory::KATA_SANDI, $tersimpan);
        $this->assertTrue(Hash::check(PenggunaFactory::KATA_SANDI, $tersimpan));
        $this->assertStringStartsWith('$2y$', $tersimpan);
        $this->assertArrayNotHasKey('kata_sandi', $pengguna->toArray());
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        Pengguna::factory()->nonaktif()->create(['nama_pengguna' => 'lama.toko-uji']);

        $this->post('/masuk', ['nama_pengguna' => 'lama.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI])
            ->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);

        $this->assertGuest();
    }

    public function test_akun_yang_dinonaktifkan_dikeluarkan_pada_permintaan_berikutnya(): void
    {
        $pekerja = Pengguna::factory()->pekerja()->create();

        $this->actingAs($pekerja)->get('/jual')->assertOk();

        $pekerja->forceFill(['status' => 'nonaktif'])->save();

        $this->get('/jual')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_percobaan_masuk_keenam_dalam_semenit_ditolak(): void
    {
        Pengguna::factory()->create(['nama_pengguna' => 'kasir1.toko-uji']);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => "salah-{$i}"])
                ->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        }

        // Percobaan ke-6, bahkan dengan kata sandi yang benar, ditolak.
        $respons = $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI]);

        $respons->assertSessionHasErrors('nama_pengguna');
        $this->assertMatchesRegularExpression(
            '/^Terlalu banyak percobaan masuk\. Coba lagi dalam \d+ detik\.$/',
            session('errors')->first('nama_pengguna'),
        );
        $this->assertGuest();
    }

    public function test_batas_percobaan_dihitung_per_nama_pengguna(): void
    {
        Pengguna::factory()->create(['nama_pengguna' => 'kasir1.toko-uji']);
        $lain = Pengguna::factory()->create(['nama_pengguna' => 'kasir2.toko-uji']);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/masuk', ['nama_pengguna' => 'kasir1.toko-uji', 'kata_sandi' => 'salah']);
        }

        $this->post('/masuk', ['nama_pengguna' => 'kasir2.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI]);
        $this->assertAuthenticatedAs($lain);
    }

    public function test_id_sesi_diganti_saat_masuk(): void
    {
        Pengguna::factory()->pemilik()->create(['nama_pengguna' => 'pemilik.toko-uji']);
        $cookie = config('session.cookie');

        $idLama = $this->get('/masuk')->getCookie($cookie)->getValue();

        $idBaru = $this->withCookie($cookie, $idLama)
            ->post('/masuk', ['nama_pengguna' => 'pemilik.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI])
            ->assertRedirect('/beranda')
            ->getCookie($cookie)->getValue();

        $this->assertNotSame($idLama, $idBaru);
    }

    public function test_keluar_menghapus_sesi(): void
    {
        $pemilik = Pengguna::factory()->pemilik()->create(['nama_pengguna' => 'pemilik.toko-uji']);
        $cookie = config('session.cookie');

        $idMasuk = $this->post('/masuk', ['nama_pengguna' => 'pemilik.toko-uji', 'kata_sandi' => PenggunaFactory::KATA_SANDI])
            ->getCookie($cookie)->getValue();
        $this->assertAuthenticatedAs($pemilik);

        $respons = $this->withCookie($cookie, $idMasuk)->post('/keluar');

        $respons->assertRedirect('/masuk')->assertSessionHas('status', 'Anda sudah keluar.');
        $this->assertGuest();
        $this->assertNotSame($idMasuk, $respons->getCookie($cookie)->getValue());

        // Sesi lama tidak bisa dipakai lagi.
        $this->withCookie($cookie, $idMasuk)->get('/beranda')->assertRedirect('/masuk');
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        foreach (['/beranda', '/jual', '/stok', '/pesanan', '/catatan', '/pengaturan'] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }

        $this->post('/keluar')->assertRedirect('/masuk');
    }

    public function test_pengguna_yang_sudah_masuk_tidak_melihat_halaman_masuk(): void
    {
        $this->actingAs(Pengguna::factory()->pemilik()->create())->get('/masuk')->assertRedirect('/beranda');
        $this->actingAs(Pengguna::factory()->pekerja()->create())->get('/masuk')->assertRedirect('/jual');
    }

    // ---------------------------------------------------------------- Nama pengguna dari keyboard HP (tahap 10)

    public function test_masuk_berhasil_walau_ada_spasi_dan_huruf_besar_dari_keyboard_hp(): void
    {
        $pekerja = Pengguna::factory()->pekerja()->create(['nama_pengguna' => 'kasir1.berkah-jaya']);

        $this->post('/masuk', ['nama_pengguna' => ' Kasir1. berkah-jaya ', 'kata_sandi' => PenggunaFactory::KATA_SANDI])
            ->assertRedirect('/jual');

        $this->assertAuthenticatedAs($pekerja);
    }

    public function test_spasi_tak_terputus_dan_tab_di_nama_pengguna_juga_dibuang(): void
    {
        $pekerja = Pengguna::factory()->pekerja()->create(['nama_pengguna' => 'kasir1.berkah-jaya']);

        $this->post('/masuk', ['nama_pengguna' => "KASIR1.\u{00A0}Berkah-\tJaya\u{200B}", 'kata_sandi' => PenggunaFactory::KATA_SANDI])
            ->assertRedirect('/jual');

        $this->assertAuthenticatedAs($pekerja);
    }

    public function test_kata_sandi_tidak_dinormalkan_spasi_tetap_dianggap_berbeda(): void
    {
        Pengguna::factory()->pekerja()->create(['nama_pengguna' => 'kasir1.berkah-jaya']);

        foreach ([' '.PenggunaFactory::KATA_SANDI, PenggunaFactory::KATA_SANDI.' ', mb_strtoupper(PenggunaFactory::KATA_SANDI)] as $salah) {
            $this->post('/masuk', ['nama_pengguna' => 'kasir1.berkah-jaya', 'kata_sandi' => $salah])
                ->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
            $this->assertGuest();
        }
    }

    public function test_batas_percobaan_memakai_nama_pengguna_yang_sudah_dinormalkan(): void
    {
        Pengguna::factory()->pekerja()->create(['nama_pengguna' => 'kasir1.berkah-jaya']);

        // Lima variasi tulisan nama yang sama dihitung sebagai satu nama pengguna.
        foreach (['kasir1.berkah-jaya', 'Kasir1.berkah-jaya', 'kasir1. berkah-jaya', ' KASIR1.BERKAH-JAYA', 'kasir1 .berkah - jaya'] as $i => $nama) {
            $this->post('/masuk', ['nama_pengguna' => $nama, 'kata_sandi' => "salah-{$i}"])
                ->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        }

        $this->post('/masuk', ['nama_pengguna' => 'Kasir1. Berkah-jaya', 'kata_sandi' => PenggunaFactory::KATA_SANDI])
            ->assertSessionHasErrors('nama_pengguna');
        $this->assertStringStartsWith('Terlalu banyak percobaan masuk.', session('errors')->first('nama_pengguna'));
        $this->assertGuest();
    }

    public function test_kolom_nama_pengguna_mematikan_huruf_besar_dan_koreksi_otomatis(): void
    {
        $this->get('/masuk')->assertOk()
            ->assertSee('autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false"', false);
    }
}
