<?php

namespace Tests\Feature;

use App\Http\Requests\DaftarRequest;
use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Satuan;
use App\Models\Toko;
use App\Services\PendaftaranService;
use App\Support\PenandaSesi;
use App\Support\PilihanAwal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Mockery;
use RuntimeException;
use Tests\TestCase;

/**
 * Daftar toko baru (layar/masuk-daftar.md keputusan dan catatan penerapan 4 sampai 8, keamanan.md kontrol 3 dan 5).
 * Nama toko dan nomor di sini adalah data uji.
 */
class DaftarTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI = 'rahasia-toko-1';

    private function isian(array $ganti = []): array
    {
        return array_merge([
            'nama' => 'Pemilik uji',
            'no_whatsapp' => '0812 3456 7890',
            'nama_toko' => 'Toko Berkah Jaya',
            'kata_sandi' => self::SANDI,
        ], $ganti);
    }

    private function daftar(array $ganti = [], string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->from('/daftar')->post('/daftar', $this->isian($ganti));
    }

    // ---------------------------------------------------------------- Tampilan

    public function test_tab_daftar_sesuai_desain(): void
    {
        $this->get('/daftar')->assertOk()
            ->assertSeeText('Daftarkan toko Anda')
            ->assertSeeText('Isi empat hal ini. Setelah itu kami pandu menyiapkan toko dalam empat langkah.')
            ->assertSeeInOrder(['Nama Anda', 'Nomor WhatsApp', 'Dipakai untuk masuk dan memulihkan akun.', 'Nama toko',
                'Kata sandi', 'Paling sedikit 8 karakter.', 'Daftar dan siapkan toko',
                'Hanya pemilik yang mendaftar. Akun pekerja dibuat pemilik setelah toko siap.'])
            // Kotak dibiarkan kosong, tanpa contoh data (masuk-daftar.md keputusan 3).
            ->assertDontSee('placeholder=', false)
            ->assertSee('href="'.route('masuk').'"', false)
            ->assertSee('aria-current="page"', false)
            // Tautan "Halaman depan" tampil lagi setelah Landing dibangun (tahap 8).
            ->assertSeeText('Halaman depan')
            ->assertSee('href="'.route('awal').'"', false);
    }

    public function test_pengguna_yang_sudah_masuk_tidak_melihat_halaman_daftar(): void
    {
        $this->actingAs(Pengguna::factory()->pemilik()->create())->get('/daftar')->assertRedirect('/beranda');
    }

    // ---------------------------------------------------------------- Berhasil

    public function test_daftar_membuat_toko_pemilik_dan_pilihan_awal_lalu_langsung_masuk_ke_panduan_awal(): void
    {
        Log::spy();

        $this->daftar()->assertRedirect('/panduan/toko')->assertCookie(PenandaSesi::COOKIE);

        $toko = Toko::sole();
        $this->assertSame('Toko Berkah Jaya', $toko->nama);
        $this->assertSame('berkah-jaya', $toko->slug);
        $this->assertSame('uji_coba', $toko->paket);
        $this->assertSame('', $toko->jenis);
        $this->assertNull($toko->uji_coba_sampai);
        $this->assertFalse($toko->terima_pesanan_online);

        $pemilik = Pengguna::withoutGlobalScopes()->sole();
        $this->assertSame($toko->id, $pemilik->toko_id);
        $this->assertSame('Pemilik uji', $pemilik->nama);
        $this->assertSame('pemilik.berkah-jaya', $pemilik->nama_pengguna);
        $this->assertSame('081234567890', $pemilik->no_hp);
        $this->assertSame(Pengguna::PEMILIK, $pemilik->peran);
        $this->assertSame('aktif', $pemilik->status);
        $this->assertNotSame(self::SANDI, $pemilik->kata_sandi);
        $this->assertTrue(Hash::check(self::SANDI, $pemilik->kata_sandi));
        $this->assertAuthenticatedAs($pemilik);

        $kategori = Kategori::withoutGlobalScopes()->where('toko_id', $toko->id)->pluck('nama')->all();
        $this->assertEqualsCanonicalizing(PilihanAwal::KATEGORI, $kategori);
        $satuan = Satuan::withoutGlobalScopes()->where('toko_id', $toko->id)->pluck('jenis', 'nama')->all();
        $this->assertCount(20, $satuan);
        $this->assertSame('beli', $satuan['karton']);
        $this->assertSame('jual', $satuan['botol']);
        $this->assertSame(['pak' => 'keduanya', 'papan' => 'keduanya', 'renteng' => 'keduanya'],
            collect($satuan)->filter(fn ($j) => $j === 'keduanya')->sortKeys()->all());

        $this->get('/beranda')->assertOk();

        // Jejak tanpa kata sandi dan tanpa nomor HP.
        Log::shouldHaveReceived('info')->with('Toko didaftarkan', Mockery::on(function (array $isi) {
            $teks = json_encode($isi);

            return ! str_contains($teks, self::SANDI) && ! str_contains($teks, '081234567890') && isset($isi['toko_id']);
        }));
    }

    public function test_pemilik_baru_bisa_masuk_lagi_dengan_nomor_whatsapp_atau_nama_pengguna(): void
    {
        $this->daftar();
        $this->post('/keluar');

        // Panduan awal belum selesai, jadi halaman awal pemilik baru adalah Panduan awal (tahap 8).
        $this->post('/masuk', ['nama_pengguna' => '+62 812-3456-7890', 'kata_sandi' => self::SANDI])->assertRedirect('/panduan');
        $this->post('/keluar');
        $this->post('/masuk', ['nama_pengguna' => 'pemilik.berkah-jaya', 'kata_sandi' => self::SANDI])->assertRedirect('/panduan');
    }

    // ---------------------------------------------------------------- Slug

    public function test_slug_ganda_diberi_akhiran_angka(): void
    {
        $this->daftar(['no_whatsapp' => '081100000001']);
        $this->post('/keluar');
        $this->daftar(['no_whatsapp' => '081100000002', 'nama_toko' => 'Berkah Jaya']);
        $this->post('/keluar');
        $this->daftar(['no_whatsapp' => '081100000003', 'nama_toko' => 'TOKO  berkah  jaya!']);

        $this->assertSame(['berkah-jaya', 'berkah-jaya-2', 'berkah-jaya-3'], Toko::orderBy('id')->pluck('slug')->all());
        $this->assertSame(['pemilik.berkah-jaya', 'pemilik.berkah-jaya-2', 'pemilik.berkah-jaya-3'],
            Pengguna::withoutGlobalScopes()->orderBy('id')->pluck('nama_pengguna')->all());
    }

    public function test_slug_paling_panjang_19_karakter_dipotong_di_batas_kata(): void
    {
        $this->assertSame('sumber-rezeki', PendaftaranService::slugDasar('Toko Sumber Rezeki Makmur Abadi'));
        $this->assertSame('warungsembakomurahm', PendaftaranService::slugDasar('Warungsembakomurahmeriah'));
        $this->assertSame('toko', PendaftaranService::slugDasar('!!!'));
        $this->assertSame('toko', PendaftaranService::slugDasar('Toko'));
        $this->assertSame('ibu-ani', PendaftaranService::slugDasar('Ibu Ani'));

        Toko::factory()->create(['slug' => 'sumber-rezeki']);
        $this->assertSame('sumber-rezeki-2', PendaftaranService::slugUnik('Toko Sumber Rezeki Makmur Abadi'));

        Toko::factory()->create(['slug' => 'warungsembakomurahm']);
        $slug = PendaftaranService::slugUnik('Warungsembakomurahmeriah');
        $this->assertSame('warungsembakomura-2', $slug);
        $this->assertLessThanOrEqual(PendaftaranService::SLUG_MAKS, strlen($slug));

        // Nama pendek pekerja terpanjang (30) tetap muat di nama_pengguna varchar(50).
        $this->assertLessThanOrEqual(50, strlen(str_repeat('a', 30).'.'.$slug));
    }

    // ---------------------------------------------------------------- Validasi

    public function test_nomor_whatsapp_ganda_ditolak_dalam_format_apa_pun(): void
    {
        Pengguna::factory()->create(['no_hp' => '081234567890']);
        $tokoAwal = Toko::count();

        $this->daftar(['no_whatsapp' => '+62 812-3456-7890'])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['no_whatsapp' => PendaftaranService::PESAN_NO_HP_TERPAKAI]);

        $this->assertSame($tokoAwal, Toko::count());
        $this->assertSame(1, Pengguna::withoutGlobalScopes()->count());
        $this->assertGuest();
    }

    public function test_kata_sandi_minimal_8_karakter_dan_tidak_sama_dengan_nomor(): void
    {
        $this->daftar(['kata_sandi' => 'pendek7'])->assertSessionHasErrors(['kata_sandi' => 'Kata sandi paling sedikit 8 karakter.']);
        $this->daftar(['kata_sandi' => '081234567890'])->assertSessionHasErrors(['kata_sandi' => 'Kata sandi tidak boleh sama dengan nomor WhatsApp.']);
        $this->daftar(['kata_sandi' => '0812 3456 7890'])->assertSessionHasErrors(['kata_sandi' => 'Kata sandi tidak boleh sama dengan nomor WhatsApp.']);
        $this->daftar(['kata_sandi' => '6281234567890'])->assertSessionHasErrors('kata_sandi');

        $this->assertSame(0, Toko::count());
    }

    public function test_isian_kosong_dan_nomor_tidak_sah_tidak_menyimpan_apa_pun(): void
    {
        $this->from('/daftar')->post('/daftar', [])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors([
                'nama' => 'Isi nama Anda.',
                'no_whatsapp' => 'Isi nomor WhatsApp.',
                'nama_toko' => 'Isi nama toko.',
                'kata_sandi' => 'Isi kata sandi.',
            ]);

        $this->daftar(['no_whatsapp' => '08123'])->assertSessionHasErrors(['no_whatsapp' => 'Nomor WhatsApp harus berisi 10 sampai 15 angka.']);
        $this->daftar(['no_whatsapp' => '0812-abc-7890'])->assertSessionHasErrors('no_whatsapp');
        $this->daftar(['no_whatsapp' => '1234567890'])->assertSessionHasErrors('no_whatsapp');

        $this->assertSame(0, Toko::count());
        $this->assertSame(0, Pengguna::withoutGlobalScopes()->count());
        $this->assertGuest();
    }

    public function test_galat_tampil_di_bawah_kolom_dan_kata_sandi_tidak_dikembalikan(): void
    {
        $this->daftar(['kata_sandi' => 'pendek7', 'nama' => '']);
        $this->assertNull(session()->getOldInput('kata_sandi'));
        $this->assertSame('Toko Berkah Jaya', session()->getOldInput('nama_toko'));

        $this->get('/daftar')
            ->assertSee('id="isian-nama-galat"', false)
            ->assertSee('id="isian-kata_sandi-galat"', false)
            ->assertSee('value="Toko Berkah Jaya"', false)
            ->assertDontSee('pendek7');
    }

    // ---------------------------------------------------------------- Transaksi dan batas

    public function test_toko_akun_dan_pilihan_awal_dalam_satu_transaksi(): void
    {
        Satuan::creating(function (Satuan $s) {
            if ($s->nama === 'botol') {
                throw new RuntimeException('gagal di tengah jalan');
            }
        });

        $this->daftar()->assertServerError();

        $this->assertSame(0, Toko::count());
        $this->assertSame(0, Pengguna::withoutGlobalScopes()->count());
        $this->assertSame(0, Kategori::withoutGlobalScopes()->count());
        $this->assertSame(0, Satuan::withoutGlobalScopes()->count());
        $this->assertGuest();
    }

    public function test_pendaftaran_dibatasi_per_alamat_ip(): void
    {
        foreach (range(1, DaftarRequest::BATAS_PER_JAM) as $i) {
            $this->daftar(['no_whatsapp' => "08110000000{$i}"])->assertRedirect('/panduan/toko');
            $this->post('/keluar');
        }

        // Catatan: assertSessionHasErrors menghabiskan isi flash, jadi halaman diperiksa lebih dulu.
        $this->daftar(['no_whatsapp' => '081100000009'])->assertRedirect('/daftar');
        $halaman = $this->get('/daftar')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/Terlalu banyak pendaftaran dari jaringan ini\. Coba lagi dalam \d+ menit\./', $halaman);
        $this->assertSame(DaftarRequest::BATAS_PER_JAM, Toko::count());

        // Alamat IP lain tidak terpengaruh.
        $this->daftar(['no_whatsapp' => '081100000009'], '10.0.0.2')->assertRedirect('/panduan/toko');
    }

    public function test_percobaan_yang_gagal_validasi_tidak_menghabiskan_batas(): void
    {
        foreach (range(1, 6) as $i) {
            $this->daftar(['kata_sandi' => 'pendek']);
        }

        $this->daftar()->assertRedirect('/panduan/toko');
    }
}
