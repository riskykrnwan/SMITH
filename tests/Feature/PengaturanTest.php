<?php

namespace Tests\Feature;

use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Requests\MasukRequest;
use App\Models\Pengguna;
use App\Rules\NomorHp;
use App\Services\AkunService;
use Database\Factories\PenggunaFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Pengaturan (layar/pengaturan.md, database.md toko dan pengguna, Keputusan 1 dan 11, keamanan.md kontrol 3 dan 4,
 * kebijakan 2 dan 3). Data uji.
 */
class PengaturanTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private const SANDI_BARU = 'sandi-baru-123';

    private array $toko;

    protected function setUp(): void
    {
        parent::setUp();
        $this->toko = $this->buatToko();
        $this->toko['toko']->update(['nama' => 'Toko Berkah Jaya', 'slug' => 'berkah-jaya', 'lokasi' => 'Pasar Sentral, Blok B no. 12',
            'jam_buka' => '07:00:00', 'jam_tutup' => '21:00:00', 'terima_pesanan_online' => true]);
        $this->toko['pemilik']->update(['nama' => 'Pemilik toko', 'nama_pengguna' => 'pemilik.berkah-jaya']);
        $this->toko['pekerja']->update(['nama' => 'kasir1', 'nama_pengguna' => 'kasir1.berkah-jaya', 'jabatan' => 'Kasir']);
    }

    private function pemilik()
    {
        return $this->actingAs($this->toko['pemilik']);
    }

    private function isianPekerja(array $ganti = []): array
    {
        return array_merge([
            'nama' => 'Budi',
            'nama_pendek' => 'kasir2',
            'jabatan' => 'Kasir',
            'no_hp' => '',
            'kata_sandi' => 'rahasia-kasir-2',
        ], $ganti);
    }

    private function masuk(string $nama, string $sandi, bool $tetap = false)
    {
        return $this->post('/masuk', ['nama_pengguna' => $nama, 'kata_sandi' => $sandi] + ($tetap ? ['tetap_masuk' => '1'] : []));
    }

    /** Perangkat lain: sesi dan pengguna yang tersimpan di guard dilupakan, seperti peramban berbeda. */
    private function perangkatBaru(): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }

    // ---------------------------------------------------------------- Akses

    public function test_pekerja_403_untuk_semua_rute_pengaturan(): void
    {
        $pekerja = $this->toko['pekerja'];
        $lain = Pengguna::factory()->pekerja()->create(['toko_id' => $this->toko['toko']->id]);

        foreach (['pengaturan', 'pengaturan.profil', 'pengaturan.pekerja.tambah', 'pengaturan.kata-sandi'] as $rute) {
            $this->actingAs($pekerja)->get(route($rute))->assertForbidden();
        }
        $this->actingAs($pekerja)->get(route('pengaturan.pekerja.ubah', $lain))->assertForbidden();
        $this->actingAs($pekerja)->put(route('pengaturan.profil.simpan'), ['nama' => 'Diubah pekerja'])->assertForbidden();
        $this->actingAs($pekerja)->put(route('pengaturan.pesanan-online'), ['terima' => '0'])->assertForbidden();
        $this->actingAs($pekerja)->post(route('pengaturan.pekerja.simpan'), $this->isianPekerja())->assertForbidden();
        $this->actingAs($pekerja)->put(route('pengaturan.pekerja.perbarui', $lain), ['nama' => 'x', 'jabatan' => 'x'])->assertForbidden();
        $this->actingAs($pekerja)->put(route('pengaturan.pekerja.status', $lain), ['aktif' => '0'])->assertForbidden();
        $this->actingAs($pekerja)->put(route('pengaturan.kata-sandi.simpan'), [])->assertForbidden();

        $this->assertSame('Toko Berkah Jaya', $this->toko['toko']->fresh()->nama);
        $this->assertTrue($this->toko['toko']->fresh()->terima_pesanan_online);
        $this->assertSame('aktif', $lain->fresh()->status);
        $this->assertFalse(Pengguna::where('nama_pengguna', 'kasir2.berkah-jaya')->exists());
    }

    public function test_akun_toko_lain_dan_akun_pemilik_404(): void
    {
        $lain = $this->buatToko();

        $this->pemilik()->get(route('pengaturan.pekerja.ubah', $lain['pekerja']))->assertNotFound();
        $this->pemilik()->put(route('pengaturan.pekerja.status', $lain['pekerja']), ['aktif' => '0'])->assertNotFound();
        $this->pemilik()->put(route('pengaturan.pekerja.perbarui', $lain['pekerja']), ['nama' => 'x', 'jabatan' => 'Kasir'])->assertNotFound();
        $this->assertSame('aktif', $lain['pekerja']->fresh()->status);

        // Pemilik tidak bisa menonaktifkan dirinya sendiri lewat sini.
        $this->pemilik()->get(route('pengaturan.pekerja.ubah', $this->toko['pemilik']))->assertNotFound();
        $this->pemilik()->put(route('pengaturan.pekerja.status', $this->toko['pemilik']), ['aktif' => '0'])->assertNotFound();
        $this->assertSame('aktif', $this->toko['pemilik']->fresh()->status);

        $this->pemilik()->get('/pengaturan')->assertDontSeeText($lain['pekerja']->nama_pengguna);
    }

    // ---------------------------------------------------------------- Halaman

    public function test_halaman_pengaturan_sesuai_desain(): void
    {
        $this->buatBarang($this->toko, ['nama' => 'Beras', 'tampil_online' => true], 10);
        $this->buatBarang($this->toko, ['nama' => 'Air mineral', 'tampil_online' => true], 0);
        $this->buatBarang($this->toko, ['nama' => 'Tidak online'], 10);
        $this->toko['toko']->update(['no_whatsapp' => '081234560000']);

        $this->pemilik()->get('/pengaturan')->assertOk()
            ->assertSeeText('Profil toko, akun pekerja, dan paket langganan.')
            ->assertSeeInOrder(['Profil toko', 'Ubah', 'Nama toko', 'Toko Berkah Jaya', 'Lokasi', 'Pasar Sentral, Blok B no. 12',
                'Jam buka', '07.00 sampai 21.00', 'Nomor WhatsApp toko', '0812 3456 0000'])
            ->assertSeeInOrder(['Akun pekerja', 'Pekerja hanya bisa membuka Catat jual, Pesanan online, Sisa stok, dan Catatan toko.',
                'Tambah akun', 'Nama pengguna', 'Jabatan', 'Status', 'kasir1', 'Kasir', 'Aktif', 'Ubah'])
            ->assertDontSee('kasir1.berkah-jaya</td>', false)
            ->assertSeeInOrder(['Pesanan online', 'role="switch" aria-checked="true"', 'Alamat halaman toko', 'berkah-jaya', 'Salin', 'Bagikan',
                'Alamat ini tidak bisa diubah'], false)
            ->assertSeeText('1 barang tampil di halaman toko.')
            ->assertSeeText('1 barang lain dicentang tampil tetapi sisanya 0')
            ->assertSee('href="'.route('barang.index').'"', false)
            ->assertSee('data-s-salin="'.route('toko.katalog', 'berkah-jaya').'"', false)
            ->assertSeeInOrder(['Akun saya', 'Ganti kata sandi', 'pemilik.berkah-jaya'])
            ->assertSee('id="paket"', false)
            ->assertSeeInOrder(['Paket', 'Masa uji coba', 'Semua fitur terbuka selama uji coba. Setelah itu, toko memilih salah satu paket.',
                'Gratis', 'Satu akun, jumlah barang dan rekap dibatasi', 'Toko', 'Semua fitur dan beberapa akun pekerja',
                'Pendampingan', 'Kami isi data barang dan melatih pekerja', 'Harga diumumkan setelah masa uji coba.'])
            ->assertDontSeeText('Tanya lewat WhatsApp')
            // Kartu Masa uji coba di sidebar disembunyikan bawaan (tahap 10, config warungkita.tampil_paket).
            ->assertDontSee('href="'.route('pengaturan').'#paket"', false);
    }

    public function test_form_pekerja_dan_profil_tanpa_contoh_data(): void
    {
        foreach (['pengaturan.pekerja.tambah', 'pengaturan.profil'] as $rute) {
            $this->pemilik()->get(route($rute))->assertOk()
                ->assertDontSee('placeholder="contoh', false)
                ->assertDontSee('placeholder="08xx', false);
        }

        // Teks bantuan di bawah kotak tetap ada.
        $this->pemilik()->get(route('pengaturan.pekerja.tambah'))
            ->assertSeeText('Pekerja juga bisa masuk dengan nomor ini.')
            ->assertSeeText('Paling sedikit 8 karakter');
    }

    // ---------------------------------------------------------------- Profil toko

    public function test_ubah_profil_toko_dan_slug_tidak_berubah(): void
    {
        Log::spy();

        $this->pemilik()->get(route('pengaturan.profil'))->assertOk()
            ->assertSee('value="07:00"', false)
            ->assertSeeText('tidak bisa diubah');

        $this->pemilik()->put(route('pengaturan.profil.simpan'), [
            'nama' => '  Toko  Berkah  Jaya Baru ', 'lokasi' => 'Jalan uji no. 1', 'jam_buka' => '06:30', 'jam_tutup' => '22:00',
            'no_whatsapp' => '+62 812-3456-0000', 'slug' => 'slug-lain',
        ])->assertRedirect(route('pengaturan'))->assertSessionHas('pengaturan_kabar', 'Profil toko disimpan.');

        $toko = $this->toko['toko']->fresh();
        $this->assertSame(['Toko Berkah Jaya Baru', 'Jalan uji no. 1', '06:30:00', '22:00:00', '081234560000', 'berkah-jaya'],
            [$toko->nama, $toko->lokasi, $toko->jam_buka, $toko->jam_tutup, $toko->no_whatsapp, $toko->slug]);

        Log::shouldHaveReceived('info')->with('Profil toko diubah', Mockery::on(fn ($c) => in_array('nama', $c['kolom'], true)))->once();

        // Lokasi dan nomor boleh dikosongkan.
        $this->pemilik()->put(route('pengaturan.profil.simpan'), ['nama' => 'Toko Berkah Jaya', 'lokasi' => '', 'jam_buka' => '07:00', 'jam_tutup' => '21:00', 'no_whatsapp' => '']);
        $this->assertSame([null, null], [$this->toko['toko']->fresh()->lokasi, $this->toko['toko']->fresh()->no_whatsapp]);
    }

    public function test_validasi_profil_toko(): void
    {
        $dasar = ['nama' => 'Toko', 'lokasi' => '', 'jam_buka' => '07:00', 'jam_tutup' => '21:00', 'no_whatsapp' => ''];
        $kasus = [
            [['nama' => ''], 'nama', 'Isi nama toko.'],
            [['jam_buka' => '25:00'], 'jam_buka', 'Isi jam buka, mis. 07.00.'],
            [['jam_tutup' => '07:00'], 'jam_tutup', 'Jam tutup harus berbeda dari jam buka.'],
            [['no_whatsapp' => '0812'], 'no_whatsapp', NomorHp::PESAN],
            [['no_whatsapp' => '0812-abc'], 'no_whatsapp', 'Nomor HP hanya berisi angka, mis. 0812 3456 7890.'],
        ];
        foreach ($kasus as [$ganti, $kolom, $pesan]) {
            $this->pemilik()->from(route('pengaturan.profil'))->put(route('pengaturan.profil.simpan'), array_merge($dasar, $ganti))
                ->assertSessionHasErrors([$kolom => $pesan]);
        }
        $this->assertSame('Toko Berkah Jaya', $this->toko['toko']->fresh()->nama);
    }

    // ---------------------------------------------------------------- Pesanan online

    public function test_sakelar_pesanan_online_mematikan_dan_menyalakan_halaman_toko(): void
    {
        Log::spy();
        $this->buatBarang($this->toko, ['nama' => 'Beras', 'tampil_online' => true], 10);

        $this->pemilik()->put(route('pengaturan.pesanan-online'), ['terima' => '0'])
            ->assertRedirect(route('pengaturan').'#pesanan-online');
        $this->assertFalse($this->toko['toko']->fresh()->terima_pesanan_online);
        $this->get('/toko/berkah-jaya')->assertSeeText('Toko ini belum menerima pesanan online.')->assertDontSeeText('Beras');
        $this->pemilik()->get('/pengaturan')->assertSee('role="switch" aria-checked="false"', false);

        $this->pemilik()->put(route('pengaturan.pesanan-online'), ['terima' => '1']);
        $this->assertTrue($this->toko['toko']->fresh()->terima_pesanan_online);
        $this->get('/toko/berkah-jaya')->assertSeeText('Beras');

        $this->pemilik()->put(route('pengaturan.pesanan-online'), ['terima' => 'mungkin'])->assertSessionHasErrors('terima');
        Log::shouldHaveReceived('info')->with('Pesanan online diubah', Mockery::any())->twice();
    }

    // ---------------------------------------------------------------- Akun pekerja

    public function test_tambah_pekerja_lalu_pekerja_itu_bisa_masuk(): void
    {
        Log::spy();

        $this->pemilik()->get(route('pengaturan.pekerja.tambah'))->assertOk()
            ->assertSeeText('Tambah akun pekerja')
            ->assertSeeText('.berkah-jaya')
            ->assertSee('data-nilai="Pelayan"', false);

        $this->pemilik()->post(route('pengaturan.pekerja.simpan'), $this->isianPekerja(['nama_pendek' => 'Kasir2', 'jabatan' => 'kasir pagi', 'no_hp' => '+62 811-0000-2222']))
            ->assertRedirect(route('pengaturan').'#akun-pekerja')
            ->assertSessionHas('akun_baru', 'kasir2.berkah-jaya');

        $baru = Pengguna::where('nama_pengguna', 'kasir2.berkah-jaya')->sole();
        $this->assertSame([$this->toko['toko']->id, 'Budi', Pengguna::PEKERJA, 'Kasir pagi', '081100002222', 'aktif'],
            [$baru->toko_id, $baru->nama, $baru->peran, $baru->jabatan, $baru->no_hp, $baru->status]);
        $this->assertTrue(Hash::check('rahasia-kasir-2', $baru->kata_sandi));
        Log::shouldHaveReceived('info')->with('Akun pekerja dibuat', Mockery::on(fn ($c) => ! str_contains(json_encode($c), 'rahasia')))->once();

        $this->pemilik()->get('/pengaturan')->assertSeeText('Nama pengguna untuk masuk: kasir2.berkah-jaya.');

        $this->post('/keluar');
        $this->masuk('kasir2.berkah-jaya', 'rahasia-kasir-2')->assertRedirect('/jual');
        $this->assertAuthenticatedAs($baru);
        $this->get('/pengaturan')->assertForbidden();
    }

    public function test_nama_pendek_dan_nomor_hp_ganda_ditolak(): void
    {
        $lain = $this->buatToko();
        $lain['pekerja']->update(['no_hp' => '081100002222']);

        $this->pemilik()->post(route('pengaturan.pekerja.simpan'), $this->isianPekerja(['nama_pendek' => 'kasir1']))
            ->assertSessionHasErrors(['nama_pendek' => 'Nama pengguna ini sudah dipakai. Pilih nama lain, mis. kasir12.']);
        $this->pemilik()->post(route('pengaturan.pekerja.simpan'), $this->isianPekerja(['nama_pendek' => 'pemilik']))
            ->assertSessionHasErrors('nama_pendek');
        $this->pemilik()->post(route('pengaturan.pekerja.simpan'), $this->isianPekerja(['no_hp' => '0811 0000 2222']))
            ->assertSessionHasErrors(['no_hp' => 'Nomor HP ini sudah dipakai akun lain.']);

        foreach (['ab', 'kasir 2', 'kasir_2', str_repeat('a', 31)] as $salah) {
            $this->pemilik()->post(route('pengaturan.pekerja.simpan'), $this->isianPekerja(['nama_pendek' => $salah]))
                ->assertSessionHasErrors(['nama_pendek' => 'Nama pengguna 3 sampai 30 karakter: huruf kecil, angka, titik, atau strip.']);
        }

        $this->assertSame(1, Pengguna::where('peran', Pengguna::PEKERJA)->count());
    }

    public function test_kata_sandi_lemah_ditolak(): void
    {
        $kasus = [
            [['kata_sandi' => 'pendek7'], 'Kata sandi paling sedikit 8 karakter.'],
            [['kata_sandi' => 'kasir2bb', 'nama_pendek' => 'kasir2bb'], 'Kata sandi tidak boleh sama dengan nama pengguna.'],
            [['kata_sandi' => 'KASIR2.berkah-jaya'], 'Kata sandi tidak boleh sama dengan nama pengguna.'],
            [['kata_sandi' => '081100003333', 'no_hp' => '0811 0000 3333'], 'Kata sandi tidak boleh sama dengan nomor HP.'],
            [['kata_sandi' => '6281100003333', 'no_hp' => '0811 0000 3333'], 'Kata sandi tidak boleh sama dengan nomor HP.'],
            [['kata_sandi' => ''], 'Isi kata sandi.'],
        ];
        foreach ($kasus as [$ganti, $pesan]) {
            $this->pemilik()->post(route('pengaturan.pekerja.simpan'), $this->isianPekerja($ganti))
                ->assertSessionHasErrors(['kata_sandi' => $pesan]);
        }
        $this->assertNull(session()->getOldInput('kata_sandi'));
        $this->assertSame(1, Pengguna::where('peran', Pengguna::PEKERJA)->count());
    }

    public function test_ubah_jabatan_tanpa_mengganti_kata_sandi(): void
    {
        $pekerja = $this->toko['pekerja'];
        $hashLama = $pekerja->kata_sandi;
        $tokenLama = $pekerja->remember_token;

        $this->pemilik()->get(route('pengaturan.pekerja.ubah', $pekerja))->assertOk()
            ->assertSee('value="kasir1"', false)
            ->assertSeeText('.berkah-jaya')
            ->assertSeeText('Kata sandi baru')
            ->assertSeeText('Nonaktifkan akun');

        $this->pemilik()->put(route('pengaturan.pekerja.perbarui', $pekerja), ['nama' => 'Siti', 'nama_pendek' => 'kasir1', 'jabatan' => 'Pelayan', 'no_hp' => '', 'kata_sandi' => ''])
            ->assertSessionHas('pengaturan_kabar', 'Akun diperbarui.');

        $pekerja->refresh();
        $this->assertSame(['Siti', 'Pelayan', 'kasir1.berkah-jaya', $hashLama, $tokenLama],
            [$pekerja->nama, $pekerja->jabatan, $pekerja->nama_pengguna, $pekerja->kata_sandi, $pekerja->remember_token]);
    }

    public function test_ganti_kata_sandi_pekerja_mengeluarkannya_dari_semua_perangkat(): void
    {
        Log::spy();
        $pekerja = $this->toko['pekerja'];

        // Pekerja masuk dengan "tetap masuk" di HP-nya.
        $recaller = $this->app['auth']->guard('web')->getRecallerName();
        $cookieTetap = $this->masuk('kasir1.berkah-jaya', PenggunaFactory::KATA_SANDI, tetap: true)->getCookie($recaller)->getValue();
        $this->get('/jual')->assertOk();
        $sesiPekerja = session()->all();

        // Sebelum diganti, cookie "tetap masuk" itu masih bisa memasukkan pekerja (tanpa sesi).
        $this->perangkatBaru();
        $this->withCookie($recaller, $cookieTetap)->get('/jual')->assertOk();

        // Pemilik mengganti kata sandinya dari perangkat lain.
        $this->perangkatBaru();
        $this->pemilik()->put(route('pengaturan.pekerja.perbarui', $pekerja), ['nama' => 'kasir1', 'nama_pendek' => 'kasir1', 'jabatan' => 'Kasir', 'kata_sandi' => self::SANDI_BARU])
            ->assertSessionHas('pengaturan_kabar', 'Akun diperbarui. Kata sandi baru berlaku dan akun ini keluar dari semua perangkat.');
        $this->assertTrue(Hash::check(self::SANDI_BARU, $pekerja->fresh()->kata_sandi));
        $this->assertNotSame($pekerja->remember_token, $pekerja->fresh()->remember_token);
        Log::shouldHaveReceived('info')->with('Akun pekerja diubah', Mockery::on(fn ($c) => $c['kata_sandi_diganti'] === true
            && ! str_contains(json_encode($c), self::SANDI_BARU)))->once();

        // Sesi lama pekerja (hash kata sandi lama) ditolak pada permintaan berikutnya.
        $this->perangkatBaru();
        $this->withSession($sesiPekerja)->get('/jual')->assertRedirect('/masuk');
        $this->assertGuest();

        // Cookie "tetap masuk" lama tidak lagi berlaku.
        $this->perangkatBaru();
        $this->withCookie($recaller, $cookieTetap)->get('/jual')->assertRedirect('/masuk');
        $this->assertGuest();

        // Kata sandi lama ditolak, yang baru diterima.
        $this->perangkatBaru();
        $this->masuk('kasir1.berkah-jaya', PenggunaFactory::KATA_SANDI)->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        $this->masuk('kasir1.berkah-jaya', self::SANDI_BARU)->assertRedirect('/jual');
    }

    public function test_pekerja_nonaktif_tidak_bisa_masuk_dan_sesinya_berakhir(): void
    {
        Log::spy();
        $pekerja = $this->toko['pekerja'];

        $this->masuk('kasir1.berkah-jaya', PenggunaFactory::KATA_SANDI);
        $this->get('/jual')->assertOk();
        $sesiPekerja = session()->all();

        $this->perangkatBaru();
        $this->pemilik()->get(route('pengaturan.pekerja.ubah', $pekerja))
            ->assertSee('id="dialog-nonaktifkan"', false)
            ->assertSeeText('Nonaktifkan akun kasir1?');
        $this->pemilik()->put(route('pengaturan.pekerja.status', $pekerja), ['aktif' => '0'])
            ->assertSessionHas('pengaturan_kabar', 'Akun kasir1 dinonaktifkan dan keluar dari semua perangkat.');
        $this->assertSame('nonaktif', $pekerja->fresh()->status);
        $this->pemilik()->get('/pengaturan')->assertSeeInOrder(['kasir1', 'Nonaktif']);
        Log::shouldHaveReceived('info')->with('Akun pekerja dinonaktifkan', Mockery::any())->once();

        // Sesi pekerja yang masih terbuka berakhir pada permintaan berikutnya.
        $this->perangkatBaru();
        $this->withSession($sesiPekerja)->get('/jual')->assertRedirect('/masuk');
        $this->assertGuest();
        $this->get('/masuk')->assertSeeText(PastikanAkunAktif::PESAN);

        // Tidak bisa masuk lagi; pesan tidak menyebut kolom yang salah.
        $this->masuk('kasir1.berkah-jaya', PenggunaFactory::KATA_SANDI)->assertSessionHasErrors(['nama_pengguna' => MasukRequest::PESAN_GAGAL]);
        $this->assertGuest();

        // Diaktifkan lagi: bisa masuk.
        $this->pemilik()->get(route('pengaturan.pekerja.ubah', $pekerja))->assertSeeText('Aktifkan akun');
        $this->pemilik()->put(route('pengaturan.pekerja.status', $pekerja), ['aktif' => '1']);
        $this->perangkatBaru();
        $this->masuk('kasir1.berkah-jaya', PenggunaFactory::KATA_SANDI)->assertRedirect('/jual');
    }

    public function test_keluarkan_dari_semua_perangkat_menghapus_baris_sesi_database(): void
    {
        config(['session.driver' => 'database']);
        $pekerja = $this->toko['pekerja'];
        foreach (['sesi-a', 'sesi-b'] as $id) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $pekerja->id, 'payload' => '', 'last_activity' => time()]);
        }
        DB::table('sessions')->insert(['id' => 'sesi-pemilik', 'user_id' => $this->toko['pemilik']->id, 'payload' => '', 'last_activity' => time()]);

        app(AkunService::class)->keluarkanDariSemuaPerangkat($pekerja, 'sesi-b');

        $this->assertSame(['sesi-b', 'sesi-pemilik'], DB::table('sessions')->orderBy('id')->pluck('id')->all());
    }

    // ---------------------------------------------------------------- Akun saya

    public function test_pemilik_mengganti_kata_sandi_sendiri_dan_sesi_lain_keluar(): void
    {
        Log::spy();
        $pemilik = $this->toko['pemilik'];

        // Perangkat lain milik pemilik.
        $this->masuk('pemilik.berkah-jaya', PenggunaFactory::KATA_SANDI);
        $this->get('/beranda')->assertOk();
        $sesiLain = session()->all();

        // Perangkat ini.
        $this->perangkatBaru();
        $this->masuk('pemilik.berkah-jaya', PenggunaFactory::KATA_SANDI);
        $this->get(route('pengaturan.kata-sandi'))->assertOk()->assertSeeText('Ganti kata sandi')->assertSeeText('Kata sandi lama');

        $kasus = [
            [['kata_sandi_lama' => 'salah-sekali', 'kata_sandi_baru' => self::SANDI_BARU], 'kata_sandi_lama', 'Kata sandi lama tidak cocok.'],
            [['kata_sandi_lama' => '', 'kata_sandi_baru' => self::SANDI_BARU], 'kata_sandi_lama', 'Isi kata sandi lama.'],
            [['kata_sandi_lama' => PenggunaFactory::KATA_SANDI, 'kata_sandi_baru' => 'pendek'], 'kata_sandi_baru', 'Kata sandi paling sedikit 8 karakter.'],
            [['kata_sandi_lama' => PenggunaFactory::KATA_SANDI, 'kata_sandi_baru' => PenggunaFactory::KATA_SANDI], 'kata_sandi_baru', 'Kata sandi baru harus berbeda dari kata sandi lama.'],
            [['kata_sandi_lama' => PenggunaFactory::KATA_SANDI, 'kata_sandi_baru' => 'pemilik.berkah-jaya'], 'kata_sandi_baru', 'Kata sandi tidak boleh sama dengan nama pengguna.'],
        ];
        foreach ($kasus as [$isian, $kolom, $pesan]) {
            $this->from(route('pengaturan.kata-sandi'))->put(route('pengaturan.kata-sandi.simpan'), $isian)->assertSessionHasErrors([$kolom => $pesan]);
            $this->assertNull(session()->getOldInput('kata_sandi_lama'));
            $this->assertNull(session()->getOldInput('kata_sandi_baru'));
        }

        $this->put(route('pengaturan.kata-sandi.simpan'), ['kata_sandi_lama' => PenggunaFactory::KATA_SANDI, 'kata_sandi_baru' => self::SANDI_BARU])
            ->assertRedirect(route('pengaturan'))
            ->assertSessionHas('pengaturan_kabar', 'Kata sandi diganti. Perangkat lain sudah keluar.');
        $this->assertTrue(Hash::check(self::SANDI_BARU, $pemilik->fresh()->kata_sandi));
        Log::shouldHaveReceived('info')->with('Kata sandi pemilik diganti', Mockery::on(fn ($c) => ! str_contains(json_encode($c), self::SANDI_BARU)))->once();

        // Perangkat ini tetap masuk.
        $this->get('/pengaturan')->assertOk();
        $this->assertAuthenticatedAs($pemilik);

        // Perangkat lain keluar.
        $this->perangkatBaru();
        $this->withSession($sesiLain)->get('/beranda')->assertRedirect('/masuk');
        $this->assertGuest();
    }
}
