<?php

namespace Tests\Feature;

use App\Http\Requests\MasukRequest;
use App\Models\Pengguna;
use App\Models\Scopes\TokoScope;
use App\Services\AkunService;
use Database\Factories\PenggunaFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Ubah akun di Pengaturan: akun pemilik sendiri ("Akun saya") dan nama pengguna pekerja
 * (layar/pengaturan.md "Ubah akun", database.md Keputusan 1). Data uji.
 */
class UbahAkunTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private const SANDI = PenggunaFactory::KATA_SANDI;

    private array $toko;

    private Pengguna $pemilik;

    private Pengguna $pekerja;

    protected function setUp(): void
    {
        parent::setUp();

        $this->toko = $this->buatToko();
        $this->toko['toko']->update(['slug' => 'berkah-jaya', 'terima_pesanan_online' => true]);
        $this->pemilik = $this->toko['pemilik'];
        $this->pemilik->update(['nama' => 'Pemilik toko', 'nama_pengguna' => 'pemilik.berkah-jaya', 'no_hp' => '081200000001']);
        $this->pekerja = $this->toko['pekerja'];
        $this->pekerja->update(['nama' => 'Kasir satu', 'nama_pengguna' => 'kasir1.berkah-jaya', 'jabatan' => 'Kasir']);
    }

    private function ubahSendiri(array $ganti = [])
    {
        return $this->actingAs($this->pemilik->fresh())->from(route('pengaturan.akun'))->put(route('pengaturan.akun.simpan'), $ganti + [
            'nama' => 'Pemilik toko', 'nama_pendek' => 'pemilik', 'no_hp' => '0812 0000 0001', 'kata_sandi_lama' => '',
        ]);
    }

    private function ubahPekerja(array $ganti = [])
    {
        return $this->actingAs($this->pemilik->fresh())->put(route('pengaturan.pekerja.perbarui', $this->pekerja), $ganti + [
            'nama' => 'Kasir satu', 'nama_pendek' => 'kasir1', 'jabatan' => 'Kasir', 'no_hp' => '', 'kata_sandi' => '',
        ]);
    }

    private function masuk(string $nama, bool $tetap = false)
    {
        return $this->post('/masuk', ['nama_pengguna' => $nama, 'kata_sandi' => self::SANDI] + ($tetap ? ['tetap_masuk' => '1'] : []));
    }

    private function perangkatBaru(): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }

    /** @return array{0: string, 1: string, 2: ?string} */
    private function data(Pengguna $pengguna): array
    {
        $p = Pengguna::withoutGlobalScope(TokoScope::class)->findOrFail($pengguna->id);

        return [$p->nama, $p->nama_pengguna, $p->no_hp];
    }

    // ---------------------------------------------------------------- Tampilan

    public function test_tombol_dan_form_ubah_akun(): void
    {
        $this->actingAs($this->pemilik)->get('/pengaturan')->assertOk()
            ->assertSeeInOrder(['Akun saya', route('pengaturan.akun'), 'Ubah akun', route('pengaturan.kata-sandi'), 'Ganti kata sandi'], false);

        // Hanya bagian depan yang jadi isian; bagian toko berupa teks.
        $this->get(route('pengaturan.akun'))->assertOk()
            ->assertSee('value="pemilik"', false)
            ->assertSee('data-s-field-akhiran>.berkah-jaya</span>', false)
            ->assertSee('value="0812 0000 0001"', false)
            ->assertSeeText('Wajib diisi kalau nama pengguna atau nomor HP berubah.');

        $this->get(route('pengaturan.pekerja.ubah', $this->pekerja))->assertOk()
            ->assertSee('value="kasir1"', false)
            ->assertSee('data-s-field-akhiran>.berkah-jaya</span>', false)
            ->assertDontSee('name="kata_sandi_lama"', false);
    }

    // ---------------------------------------------------------------- Akun pemilik

    public function test_hanya_nama_yang_berubah_tidak_perlu_kata_sandi(): void
    {
        // Nomor yang sama dalam format lain tidak dianggap berubah, dan kata sandi yang terisi otomatis diabaikan.
        $this->ubahSendiri(['nama' => '  Ibu   Contoh ', 'no_hp' => '+62 812-0000-0001', 'kata_sandi_lama' => 'salah'])
            ->assertRedirect(route('pengaturan').'#akun-saya')
            ->assertSessionHas('pengaturan_kabar', 'Akun diperbarui.');

        $this->assertSame(['Ibu Contoh', 'pemilik.berkah-jaya', '081200000001'], $this->data($this->pemilik));
        $this->get('/pengaturan')->assertSeeText('Akun diperbarui');
    }

    public static function perubahanDataMasuk(): array
    {
        return [
            'nama pengguna' => [['nama_pendek' => 'juragan']],
            'nomor HP' => [['no_hp' => '0812 9999 0000']],
            'keduanya' => [['nama_pendek' => 'juragan', 'no_hp' => '0812 9999 0000']],
        ];
    }

    #[DataProvider('perubahanDataMasuk')]
    public function test_ganti_data_masuk_tanpa_kata_sandi_yang_benar_ditolak(array $ganti): void
    {
        $semula = $this->data($this->pemilik);

        $this->ubahSendiri($ganti + ['nama' => 'Nama baru'])
            ->assertSessionHasErrors(['kata_sandi_lama' => 'Isi kata sandi saat ini untuk mengubah nama pengguna atau nomor HP.']);
        $this->ubahSendiri($ganti + ['nama' => 'Nama baru', 'kata_sandi_lama' => 'salah-sekali'])
            ->assertSessionHasErrors(['kata_sandi_lama' => 'Kata sandi saat ini tidak cocok.']);
        $this->assertNull(session()->getOldInput('kata_sandi_lama'));
        $this->ubahSendiri($ganti + ['kata_sandi_lama' => [self::SANDI]])->assertSessionHasErrors('kata_sandi_lama');

        // Tidak ada yang tersimpan, termasuk namanya.
        $this->assertSame($semula, $this->data($this->pemilik));

        $this->ubahSendiri($ganti + ['kata_sandi_lama' => self::SANDI])->assertSessionHasNoErrors();
        $this->assertNotSame($semula, $this->data($this->pemilik));
    }

    public function test_akun_pemilik_tidak_bisa_diubah_lewat_rute_pekerja_yang_tanpa_kata_sandi(): void
    {
        $semula = $this->data($this->pemilik);

        $this->actingAs($this->pemilik)->put(route('pengaturan.pekerja.perbarui', $this->pemilik), [
            'nama' => 'Diambil alih', 'nama_pendek' => 'ambilalih', 'jabatan' => 'Kasir', 'no_hp' => '081299990000', 'kata_sandi' => '',
        ])->assertNotFound();

        $this->assertSame($semula, $this->data($this->pemilik));
    }

    public function test_nomor_hp_pemilik_dirapikan_wajib_dan_unik(): void
    {
        $lain = $this->buatToko();
        $lain['pekerja']->update(['no_hp' => '081299990000']);

        foreach (['0812 9999 0000', '+62 812-9999-0000', '6281299990000'] as $nomor) {
            $this->ubahSendiri(['no_hp' => $nomor, 'kata_sandi_lama' => self::SANDI])
                ->assertSessionHasErrors(['no_hp' => 'Nomor HP ini sudah dipakai akun lain.']);
        }
        foreach (['', '12345', 'bukan nomor', '08xx xxxx xxxx'] as $nomor) {
            $this->ubahSendiri(['no_hp' => $nomor, 'kata_sandi_lama' => self::SANDI])->assertSessionHasErrors('no_hp');
        }
        $this->assertSame('081200000001', $this->data($this->pemilik)[2]);

        $this->ubahSendiri(['no_hp' => '+62 812-7777 0000', 'kata_sandi_lama' => self::SANDI])->assertSessionHasNoErrors();
        $this->assertSame('081277770000', $this->data($this->pemilik)[2]);

        // Nomor baru bisa dipakai masuk, nomor lama tidak.
        $this->perangkatBaru();
        $this->masuk('0812 0000 0001')->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        $this->masuk('0812 7777 0000')->assertRedirect('/beranda');
    }

    public function test_pemilik_tanpa_nomor_hp_tetap_bisa_mengubah_nama(): void
    {
        $this->pemilik->update(['no_hp' => null]);

        $this->ubahSendiri(['nama' => 'Nama baru', 'no_hp' => ''])->assertSessionHasNoErrors();
        $this->ubahSendiri(['nama' => 'Nama baru', 'no_hp' => 'abc'])->assertSessionHasErrors('no_hp');
        // Menambah nomor berarti nomornya berubah.
        $this->ubahSendiri(['nama' => 'Nama baru'])->assertSessionHasErrors('kata_sandi_lama');

        $this->assertSame(['Nama baru', 'pemilik.berkah-jaya', null], $this->data($this->pemilik));
    }

    public function test_pemilik_tetap_masuk_lalu_bisa_masuk_dengan_nama_baru_saja(): void
    {
        Log::spy();
        $recaller = $this->app['auth']->guard('web')->getRecallerName();
        $cookie = $this->masuk('pemilik.berkah-jaya', tetap: true)->getCookie($recaller)->getValue();
        $this->get('/pengaturan')->assertOk();
        $sesiLama = session()->all();

        $this->put(route('pengaturan.akun.simpan'), [
            'nama' => 'Pemilik toko', 'nama_pendek' => 'Pak.Juragan-1', 'no_hp' => '081200000001', 'kata_sandi_lama' => self::SANDI,
        ])->assertSessionHas('pengaturan_kabar', 'Akun diperbarui.');
        $this->assertSame('pak.juragan-1.berkah-jaya', $this->data($this->pemilik)[1]);

        // Sesi dari sebelum perubahan masih berlaku tanpa masuk ulang, begitu juga cookie "tetap masuk".
        $this->perangkatBaru();
        $this->withSession($sesiLama)->get('/pengaturan')->assertOk()->assertSeeText('pak.juragan-1.berkah-jaya');
        $this->assertAuthenticatedAs($this->pemilik);
        $this->perangkatBaru();
        $this->withCookie($recaller, $cookie)->get('/pengaturan')->assertOk();

        // Log hanya memuat nama kolom.
        Log::shouldHaveReceived('info')->with('Akun pemilik diubah', Mockery::on(fn ($c) => $c['kolom'] === ['nama_pengguna']
            && ! str_contains(json_encode($c), self::SANDI)))->once();

        $this->post('/keluar');
        $this->perangkatBaru();
        $this->withCookies([$recaller => '']);
        $this->masuk('pemilik.berkah-jaya')->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        $this->assertGuest();
        $this->masuk('pak.juragan-1.berkah-jaya')->assertRedirect('/beranda');
        $this->assertAuthenticatedAs($this->pemilik);
    }

    public function test_kata_sandi_baru_tidak_boleh_sama_dengan_bagian_depan_yang_bertitik(): void
    {
        $this->pemilik->update(['nama_pengguna' => 'pak.juragan.berkah-jaya']);

        $this->actingAs($this->pemilik)->put(route('pengaturan.kata-sandi.simpan'), [
            'kata_sandi_lama' => self::SANDI, 'kata_sandi_baru' => 'pak.juragan',
        ])->assertSessionHasErrors(['kata_sandi_baru' => 'Kata sandi tidak boleh sama dengan nama pengguna.']);
    }

    // ---------------------------------------------------------------- Aturan nama pengguna

    public function test_nama_pengguna_yang_sudah_dipakai_ditolak(): void
    {
        $this->ubahSendiri(['nama_pendek' => 'kasir1', 'kata_sandi_lama' => self::SANDI])
            ->assertSessionHasErrors(['nama_pendek' => 'Nama pengguna ini sudah dipakai. Pilih nama lain, mis. kasir12.']);
        $this->ubahPekerja(['nama_pendek' => 'PEMILIK'])->assertSessionHasErrors('nama_pendek');

        $this->assertSame('pemilik.berkah-jaya', $this->data($this->pemilik)[1]);
        $this->assertSame('kasir1.berkah-jaya', $this->data($this->pekerja)[1]);

        // Yang harus unik adalah nama lengkap: bagian depan yang sama di toko lain boleh.
        $lain = $this->buatToko();
        $lain['pekerja']->update(['nama_pengguna' => 'kasir9.'.$lain['toko']->slug]);
        $this->ubahPekerja(['nama_pendek' => 'kasir9'])->assertSessionHasNoErrors();
        $this->assertSame('kasir9.berkah-jaya', $this->data($this->pekerja)[1]);
    }

    public function test_dua_perubahan_bersamaan_menampilkan_pesan_bukan_galat_server(): void
    {
        $this->pekerja->fill(['nama_pengguna' => 'pemilik.berkah-jaya']);

        try {
            app(AkunService::class)->simpan($this->pekerja);
            $this->fail('Nama pengguna ganda seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nama_pendek', $e->errors());
        }
    }

    public function test_pola_bagian_depan_nama_pengguna(): void
    {
        $salah = ['', 'ab', 'kasir 2', 'kasir_2', 'kasir@2', 'kasír', 'kasir/2', str_repeat('a', 31), ['kasir2']];
        foreach ($salah as $nama) {
            $this->ubahSendiri(['nama_pendek' => $nama, 'kata_sandi_lama' => self::SANDI])->assertSessionHasErrors('nama_pendek');
            $this->ubahPekerja(['nama_pendek' => $nama])->assertSessionHasErrors('nama_pendek');
        }
        $this->assertSame('pemilik.berkah-jaya', $this->data($this->pemilik)[1]);
        $this->assertSame('kasir1.berkah-jaya', $this->data($this->pekerja)[1]);

        foreach (['abc', 'kasir-2', 'kasir.2', str_repeat('a', 30)] as $nama) {
            $this->ubahPekerja(['nama_pendek' => $nama])->assertSessionHasNoErrors();
            $this->assertSame("{$nama}.berkah-jaya", $this->data($this->pekerja)[1]);
        }
    }

    public function test_nama_lama_bergaris_bawah_tetap_bisa_disimpan_selama_tidak_diganti(): void
    {
        $this->pekerja->update(['nama_pengguna' => 'kasir_lama.berkah-jaya']);

        $this->ubahPekerja(['nama_pendek' => 'kasir_lama', 'jabatan' => 'Pelayan'])->assertSessionHasNoErrors()
            ->assertSessionMissing('akun_ganti_nama');
        $this->assertSame(['Pelayan', 'kasir_lama.berkah-jaya'], [$this->pekerja->fresh()->jabatan, $this->data($this->pekerja)[1]]);

        $this->ubahPekerja(['nama_pendek' => 'kasir_baru'])->assertSessionHasErrors('nama_pendek');
    }

    public function test_bagian_toko_tidak_bisa_diubah_walau_dikirim_langsung(): void
    {
        $lain = $this->buatToko();
        $palsu = [
            'nama_pengguna' => 'bebas.toko-lain', 'slug' => 'toko-lain', 'akhiran' => '.toko-lain',
            'toko_id' => $lain['toko']->id, 'toko' => ['slug' => 'toko-lain'], 'peran' => 'pemilik', 'id' => $lain['pemilik']->id,
        ];

        // Kolom tambahan diabaikan bila bagian depan tidak berubah.
        $this->ubahSendiri($palsu)->assertSessionHasNoErrors();
        $this->ubahPekerja($palsu)->assertSessionHasNoErrors();
        $this->assertSame('pemilik.berkah-jaya', $this->data($this->pemilik)[1]);
        $this->assertSame('kasir1.berkah-jaya', $this->data($this->pekerja)[1]);

        // Bagian toko lain yang ditulis di bagian depan tetap diberi bagian toko sendiri di belakangnya.
        $this->ubahSendiri($palsu + ['nama_pendek' => 'bos.toko-lain', 'kata_sandi_lama' => self::SANDI])->assertSessionHasNoErrors();
        $this->ubahPekerja($palsu + ['nama_pendek' => 'kasir.toko-lain'])->assertSessionHasNoErrors();
        $this->assertSame('bos.toko-lain.berkah-jaya', $this->data($this->pemilik)[1]);
        $this->assertSame('kasir.toko-lain.berkah-jaya', $this->data($this->pekerja)[1]);

        // Toko, peran, dan tautan toko tidak berubah.
        foreach ([[$this->pemilik, 'pemilik'], [$this->pekerja, 'pekerja']] as [$akun, $peran]) {
            $this->assertSame([$this->toko['toko']->id, $peran], [$akun->fresh()->toko_id, $akun->fresh()->peran]);
        }
        $this->assertSame('berkah-jaya', $this->toko['toko']->fresh()->slug);
        $this->get('/toko/berkah-jaya')->assertOk();
    }

    // ---------------------------------------------------------------- Akun pekerja

    public function test_pemilik_mengganti_nama_pengguna_pekerja_tanpa_kata_sandi_pemilik(): void
    {
        $this->ubahPekerja(['nama_pendek' => 'kasir-pagi'])
            ->assertRedirect(route('pengaturan').'#akun-pekerja')
            ->assertSessionHas('pengaturan_kabar', 'Akun diperbarui.')
            ->assertSessionHas('akun_ganti_nama', 'kasir-pagi.berkah-jaya');
        $this->get('/pengaturan')->assertSeeText('Nama pengguna untuk masuk sekarang kasir-pagi.berkah-jaya.');

        $this->post('/keluar');
        $this->perangkatBaru();
        $this->masuk('kasir1.berkah-jaya')->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        $this->assertGuest();
        $this->masuk('kasir-pagi.berkah-jaya')->assertRedirect('/jual');
        $this->assertAuthenticatedAs($this->pekerja);
    }

    public function test_kata_sandi_pekerja_dibandingkan_dengan_nama_pengguna_baru(): void
    {
        $this->ubahPekerja(['nama_pendek' => 'kasir-pagi', 'kata_sandi' => 'Kasir-Pagi'])
            ->assertSessionHasErrors(['kata_sandi' => 'Kata sandi tidak boleh sama dengan nama pengguna.']);
        $this->assertSame('kasir1.berkah-jaya', $this->data($this->pekerja)[1]);
    }

    public function test_pekerja_tidak_bisa_mengubah_nama_pengguna_siapa_pun(): void
    {
        $rekan = Pengguna::factory()->pekerja()->create(['toko_id' => $this->toko['toko']->id, 'nama_pengguna' => 'rekan.berkah-jaya']);
        $isian = ['nama' => 'Diubah', 'nama_pendek' => 'diubah', 'jabatan' => 'Kasir', 'no_hp' => '081299990000', 'kata_sandi_lama' => self::SANDI];
        $akun = [$this->pekerja, $rekan, $this->pemilik];
        $semula = array_map($this->data(...), $akun);

        $this->actingAs($this->pekerja)->get(route('pengaturan.akun'))->assertForbidden();
        $this->put(route('pengaturan.akun.simpan'), $isian)->assertForbidden();
        foreach ($akun as $a) {
            $this->get(route('pengaturan.pekerja.ubah', $a))->assertForbidden();
            $this->put(route('pengaturan.pekerja.perbarui', $a), $isian)->assertForbidden();
        }

        $this->assertSame($semula, array_map($this->data(...), $akun));
    }

    public function test_pemilik_tidak_bisa_mengubah_akun_toko_lain(): void
    {
        $lain = $this->buatToko();
        $isian = ['nama' => 'Diubah', 'nama_pendek' => 'diubah', 'jabatan' => 'Kasir', 'no_hp' => '', 'kata_sandi' => ''];

        foreach ([$lain['pekerja'], $lain['pemilik']] as $akun) {
            $semula = $this->data($akun);
            $this->actingAs($this->pemilik)->get(route('pengaturan.pekerja.ubah', $akun))->assertNotFound();
            $this->put(route('pengaturan.pekerja.perbarui', $akun), $isian)->assertNotFound();
            $this->assertSame($semula, $this->data($akun));
        }
    }

    public function test_tamu_tidak_bisa_mengubah_akun(): void
    {
        $this->get(route('pengaturan.akun'))->assertRedirect(route('masuk'));
        $this->put(route('pengaturan.akun.simpan'), ['nama' => 'x'])->assertRedirect(route('masuk'));
    }
}
