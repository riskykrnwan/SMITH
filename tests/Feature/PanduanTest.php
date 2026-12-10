<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Penyesuaian;
use App\Models\RiwayatStok;
use App\Models\Satuan;
use App\Models\Scopes\TokoScope;
use App\Models\Toko;
use App\Support\PilihanAwal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Panduan awal (layar/panduan-awal.md): empat langkah untuk pemilik yang baru mendaftar. */
class PanduanTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private Toko $toko;

    private Pengguna $pemilik;

    /** @var array<string, Satuan> */
    private array $satuan;

    protected function setUp(): void
    {
        parent::setUp();

        // Seperti toko yang baru mendaftar: jenis kosong, panduan belum selesai, kategori dan satuan awal.
        $this->toko = Toko::factory()->belumDipandu()->create(['nama' => 'Toko Berkah Jaya', 'slug' => 'berkah-jaya']);
        $this->pemilik = Pengguna::factory()->pemilik()->create(['toko_id' => $this->toko->id]);
        $this->satuan = PilihanAwal::isi($this->toko)['satuan'];
    }

    private function isiToko(array $ganti = []): array
    {
        return $ganti + [
            'nama' => 'Toko Berkah Jaya', 'jenis' => 'Kebutuhan harian', 'jenis_lain' => '',
            'lokasi' => 'Pasar Sentral, Blok B no. 12', 'jam_buka' => '07.00', 'jam_tutup' => '21.00',
        ];
    }

    private function isiBarang(array $ganti = []): array
    {
        return $ganti + [
            'aksi' => 'tambah', 'nama' => 'Air mineral 600 ml', 'kategori' => 'Minuman',
            'satuan_beli' => (string) $this->satuan['dus']->id, 'isi' => '24',
            'satuan_jual' => (string) $this->satuan['botol']->id, 'harga_jual' => 'Rp4.000', 'sisa' => '4',
        ];
    }

    private function isiPekerja(array $ganti = []): array
    {
        return $ganti + ['aksi' => 'tambah', 'nama_pendek' => 'kasir1', 'jabatan' => 'Kasir', 'kata_sandi' => 'kasir-satu-123'];
    }

    private function selesaikanLangkahToko(): void
    {
        $this->actingAs($this->pemilik)->post('/panduan/toko', $this->isiToko())->assertSessionHasNoErrors();
    }

    // ---------------------------------------------------------------- Masuk ke panduan

    public function test_pemilik_yang_baru_mendaftar_diarahkan_ke_panduan_awal(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->post('/daftar', [
            'nama' => 'Pemilik baru', 'no_whatsapp' => '081234500001', 'nama_toko' => 'Toko Sinar Contoh', 'kata_sandi' => 'rahasia-uji-123',
        ])->assertRedirect('/panduan/toko');

        $this->get('/panduan/toko')->assertOk()
            ->assertSeeText('Langkah 1 dari 4')
            ->assertSeeTextInOrder(['Toko', 'Barang', 'Pekerja', 'Selesai', 'Kenalkan toko Anda', 'Dipakai di pesan ke pemasok dan rekap harian.'])
            ->assertSee('value="Toko Sinar Contoh"', false);
    }

    public function test_halaman_awal_pemilik_adalah_panduan_sampai_selesai(): void
    {
        $this->assertSame(route('panduan'), $this->pemilik->halamanAwal());
        $this->actingAs($this->pemilik)->get('/panduan')->assertRedirect('/panduan/toko');

        $this->selesaikanLangkahToko();
        $this->get('/panduan')->assertRedirect('/panduan/barang');
    }

    public function test_langkah_dua_sampai_empat_menunggu_langkah_satu(): void
    {
        $this->actingAs($this->pemilik);

        foreach (['barang', 'pekerja', 'selesai'] as $langkah) {
            $this->get("/panduan/{$langkah}")->assertRedirect('/panduan/toko');
        }
        $this->post('/panduan/barang', $this->isiBarang())->assertRedirect('/panduan/toko');
        $this->post('/panduan/selesai')->assertRedirect('/panduan/toko');
        $this->assertSame(0, Barang::count());
        $this->assertNull($this->toko->fresh()->panduan_selesai_pada);
    }

    public function test_langkah_toko_dan_pekerja_tanpa_contoh_data(): void
    {
        $this->actingAs($this->pemilik)->get('/panduan/toko')->assertOk()->assertDontSee('placeholder="contoh', false);

        $this->selesaikanLangkahToko();
        $this->get('/panduan/pekerja')->assertOk()
            ->assertDontSee('placeholder="contoh', false)
            ->assertSeeText('3 sampai 30 huruf kecil, angka, titik, atau strip.');
    }

    // ---------------------------------------------------------------- Langkah 1

    public function test_langkah_toko_menyimpan_profil_dan_jenis(): void
    {
        $this->actingAs($this->pemilik)->get('/panduan/toko')->assertOk()
            ->assertSeeTextInOrder(['Nama toko', 'Jenis toko', 'Kebutuhan harian', 'Kelontong', 'Sembako', 'Grosir kecil', 'Minimarket', 'Jenis lain',
                'Lokasi', 'Jam buka', 'sampai', 'Dipakai untuk menentukan kapan rekap harian ditutup.', 'Lanjut'])
            ->assertSee('value="07.00"', false)
            ->assertSee('value="21.00"', false)
            ->assertDontSeeText('Kembali')
            ->assertDontSeeText('Lewati dulu');

        $this->post('/panduan/toko', $this->isiToko(['nama' => ' Toko  Berkah   Jaya ', 'jenis' => 'Sembako', 'jam_buka' => '6.30', 'jam_tutup' => '22:00']))
            ->assertRedirect('/panduan/barang');

        $toko = $this->toko->fresh();
        $this->assertSame(['Toko Berkah Jaya', 'Sembako', 'Pasar Sentral, Blok B no. 12', '06:30:00', '22:00:00'],
            [$toko->nama, $toko->jenis, $toko->lokasi, $toko->jam_buka, $toko->jam_tutup]);
        $this->assertSame('berkah-jaya', $toko->slug); // slug tidak berubah
    }

    public function test_jenis_lain_diketik_sendiri(): void
    {
        $this->actingAs($this->pemilik)
            ->post('/panduan/toko', $this->isiToko(['jenis' => 'lain', 'jenis_lain' => '  toko bangunan   kecil ']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Toko bangunan kecil', $this->toko->fresh()->jenis);
        $this->get('/panduan/toko')->assertSee('value="Toko bangunan kecil"', false)->assertSee('value="lain" checked', false);
    }

    public function test_validasi_langkah_toko(): void
    {
        $this->actingAs($this->pemilik)->from('/panduan/toko');

        $this->post('/panduan/toko', $this->isiToko(['nama' => '']))->assertSessionHasErrors(['nama' => 'Isi nama toko.']);
        $this->post('/panduan/toko', $this->isiToko(['jenis' => '']))->assertSessionHasErrors(['jenis' => 'Pilih jenis toko.']);
        $this->post('/panduan/toko', $this->isiToko(['jenis' => 'Toko emas']))->assertSessionHasErrors('jenis');
        $this->post('/panduan/toko', $this->isiToko(['jenis' => 'lain', 'jenis_lain' => '']))->assertSessionHasErrors(['jenis_lain' => 'Ketik jenis toko Anda.']);
        $this->post('/panduan/toko', $this->isiToko(['jenis' => 'lain', 'jenis_lain' => str_repeat('a', 61)]))->assertSessionHasErrors('jenis_lain');
        $this->post('/panduan/toko', $this->isiToko(['jam_buka' => 'pagi']))->assertSessionHasErrors(['jam_buka' => 'Isi jam buka, mis. 07.00.']);
        $this->post('/panduan/toko', $this->isiToko(['jam_buka' => '25.00']))->assertSessionHasErrors('jam_buka');
        $this->post('/panduan/toko', $this->isiToko(['jam_tutup' => '07.00']))->assertSessionHasErrors(['jam_tutup' => 'Jam tutup harus berbeda dari jam buka.']);
        $this->post('/panduan/toko', $this->isiToko(['lokasi' => str_repeat('a', 256)]))->assertSessionHasErrors('lokasi');

        $this->assertSame('', $this->toko->fresh()->jenis);
    }

    // ---------------------------------------------------------------- Langkah 2

    public function test_langkah_barang_menyimpan_barang_dan_stok_awal_lewat_stok_service(): void
    {
        $this->selesaikanLangkahToko();
        $this->get('/panduan/barang')->assertOk()
            ->assertSeeText('Langkah 2 dari 4')
            ->assertSeeTextInOrder(['Isi barang pertama', 'Isi sendiri', 'Minta dibantu', 'Nama barang', 'Kategori', 'Dibeli per',
                'Isi satu dus', 'Dijual per', 'Harga jual per botol', 'Sisa sekarang', 'Simpan dan tambah lagi', 'Kembali', 'Lewati dulu', 'Lanjut']);

        $this->post('/panduan/barang', $this->isiBarang())
            ->assertRedirect('/panduan/barang')
            ->assertSessionHas('panduan_kabar', 'Air mineral 600 ml disimpan. Tambahkan barang berikutnya, atau tekan Lanjut.');

        $barang = Barang::sole();
        $this->assertSame($this->toko->id, $barang->toko_id);
        $this->assertSame(['24.000', 4000, '0.000', true, false, null],
            [$barang->isi_per_satuan_beli, $barang->harga_jual, $barang->batas_pesan, $barang->tampil_di_kasir, $barang->tampil_online, $barang->pemasok_id]);
        $this->assertSame([$this->satuan['dus']->id, $this->satuan['botol']->id], [$barang->satuan_beli_id, $barang->satuan_jual_id]);
        $this->assertSame('Minuman', $barang->kategori->nama);

        // Sisa 4 dus x 24 = 96 botol, dicatat sebagai hitung ulang atas nama pemilik.
        $this->assertSame('96.000', $barang->stok_jual);
        $riwayat = RiwayatStok::sole();
        $this->assertSame(['hitung_ulang', '96.000', $this->pemilik->id, 'Stok awal (panduan awal)'],
            [$riwayat->jenis, $riwayat->perubahan, $riwayat->pengguna_id, $riwayat->keterangan]);
        $this->assertSame(1, Penyesuaian::count());
        $this->assertStokKonsisten($this->toko->id);

        $this->get('/panduan/barang')->assertSeeText('Air mineral 600 ml')->assertSeeText('Sisa 4 dus, dijual per botol');
    }

    public function test_barang_tanpa_sisa_tidak_menulis_riwayat_dan_pilihan_baru_masuk_toko_ini(): void
    {
        $this->selesaikanLangkahToko();
        $this->post('/panduan/barang', $this->isiBarang(['sisa' => '', 'kategori' => 'Jajanan', 'satuan_beli' => 'Sisir', 'satuan_jual' => 'pcs', 'isi' => '10']))
            ->assertSessionHasNoErrors();

        $barang = Barang::sole();
        $this->assertSame('0.000', $barang->stok_jual);
        $this->assertSame(0, RiwayatStok::count());
        $this->assertSame($this->toko->id, Kategori::where('nama', 'Jajanan')->sole()->toko_id);
        $this->assertSame($this->toko->id, Satuan::where('nama', 'sisir')->sole()->toko_id);
    }

    public function test_validasi_langkah_barang_sama_dengan_data_barang(): void
    {
        $this->selesaikanLangkahToko();
        $this->from('/panduan/barang');

        $this->post('/panduan/barang', $this->isiBarang(['harga_jual' => '']))->assertSessionHasErrors(['harga_jual' => 'Isi harga jual. Tulis 0 bila belum ada harga.']);
        $this->post('/panduan/barang', $this->isiBarang(['kategori' => '']))->assertSessionHasErrors('kategori');
        $this->post('/panduan/barang', $this->isiBarang(['isi' => '0']))->assertSessionHasErrors('isi');
        $this->post('/panduan/barang', $this->isiBarang(['satuan_jual' => (string) $this->satuan['dus']->id]))->assertSessionHasErrors('isi');
        $this->post('/panduan/barang', $this->isiBarang(['sisa' => '-1']))->assertSessionHasErrors('sisa');
        $this->post('/panduan/barang', $this->isiBarang(['sisa' => '1,2345']))->assertSessionHasErrors('sisa');

        // Nama ada tetapi tombol Lanjut: tetap divalidasi dan tidak pindah langkah.
        $this->post('/panduan/barang', $this->isiBarang(['aksi' => 'lanjut', 'harga_jual' => '']))->assertRedirect('/panduan/barang');

        $this->assertSame(0, Barang::count());
        $this->assertSame(0, RiwayatStok::count());
    }

    public function test_lanjut_dengan_form_kosong_atau_lewati_tidak_menyimpan(): void
    {
        $this->selesaikanLangkahToko();

        $this->post('/panduan/barang', ['aksi' => 'lanjut', 'nama' => '', 'cara' => 'bantu'])->assertRedirect('/panduan/pekerja');
        $this->get('/panduan/pekerja')->assertOk();
        $this->assertSame(0, Barang::count());

        // Lanjut dengan isian lengkap: barang disimpan lalu pindah langkah.
        $this->post('/panduan/barang', $this->isiBarang(['aksi' => 'lanjut']))->assertRedirect('/panduan/pekerja');
        $this->assertSame(1, Barang::count());
    }

    public function test_minta_dibantu_hanya_tautan_whatsapp_tim(): void
    {
        $this->selesaikanLangkahToko();

        config(['warungkita.whatsapp_tim' => '6281200000000']);
        $this->get('/panduan/barang')
            ->assertSeeTextInOrder(['Foto daftar barang, rak, atau nota pembelian terakhir.', 'Kirim lewat WhatsApp ke tim kami.',
                'Data barang muncul di toko Anda, lalu tinggal diperiksa.', 'Kirim foto lewat WhatsApp'])
            ->assertSee('href="https://wa.me/6281200000000?text=Halo%20tim%20WarungKita', false);

        config(['warungkita.whatsapp_tim' => null]);
        $this->get('/panduan/barang')->assertDontSee('wa.me', false)->assertSeeText('Nomor WhatsApp tim belum tersedia.');
    }

    // ---------------------------------------------------------------- Langkah 3

    public function test_langkah_pekerja_membuat_akun_dengan_aturan_pengaturan(): void
    {
        $this->selesaikanLangkahToko();
        $this->get('/panduan/pekerja')->assertOk()
            ->assertSeeText('Langkah 3 dari 4')
            ->assertSeeTextInOrder(['Buat akun pekerja', 'Nama pengguna', '.berkah-jaya', 'Peran', 'Kata sandi', 'Tambah akun', 'Kembali', 'Lewati dulu', 'Lanjut']);

        $this->post('/panduan/pekerja', $this->isiPekerja())
            ->assertRedirect('/panduan/pekerja')
            ->assertSessionHas('panduan_kabar', 'Akun kasir1.berkah-jaya dibuat. Bagikan nama pengguna dan kata sandinya ke pekerja.');

        $p = Pengguna::where('nama_pengguna', 'kasir1.berkah-jaya')->sole();
        $this->assertSame([$this->toko->id, Pengguna::PEKERJA, 'Kasir', 'kasir1', 'aktif'], [$p->toko_id, $p->peran, $p->jabatan, $p->nama, $p->status]);
        $this->assertTrue(Hash::check('kasir-satu-123', $p->kata_sandi));

        $this->get('/panduan/pekerja')->assertSeeText('kasir1.berkah-jaya');

        // Peran baru dari combobox.
        $this->post('/panduan/pekerja', $this->isiPekerja(['nama_pendek' => 'pelayan1', 'jabatan' => 'penjaga gudang', 'kata_sandi' => 'pelayan-satu-123']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Penjaga gudang', Pengguna::where('nama_pengguna', 'pelayan1.berkah-jaya')->sole()->jabatan);

        // Pekerja baru bisa masuk dan mendarat di Catat jual.
        $this->post('/keluar');
        $this->post('/masuk', ['nama_pengguna' => 'kasir1.berkah-jaya', 'kata_sandi' => 'kasir-satu-123'])->assertRedirect('/jual');
    }

    public function test_validasi_langkah_pekerja(): void
    {
        $this->selesaikanLangkahToko();
        $this->from('/panduan/pekerja');

        $this->post('/panduan/pekerja', $this->isiPekerja(['nama_pendek' => 'Ka']))->assertSessionHasErrors('nama_pendek');
        $this->post('/panduan/pekerja', $this->isiPekerja(['kata_sandi' => 'pendek']))->assertSessionHasErrors('kata_sandi');
        $this->post('/panduan/pekerja', $this->isiPekerja(['jabatan' => '']))->assertSessionHasErrors('jabatan');
        $this->post('/panduan/pekerja', $this->isiPekerja(['kata_sandi' => 'kasir1.berkah-jaya']))->assertSessionHasErrors('kata_sandi');
        $this->assertSame(0, Pengguna::where('peran', Pengguna::PEKERJA)->count());

        $this->post('/panduan/pekerja', $this->isiPekerja())->assertSessionHasNoErrors();
        $this->post('/panduan/pekerja', $this->isiPekerja(['kata_sandi' => 'kasir-dua-12345']))
            ->assertSessionHasErrors(['nama_pendek' => 'Nama pengguna ini sudah dipakai. Pilih nama lain, mis. kasir12.']);
        $this->assertSame(1, Pengguna::where('peran', Pengguna::PEKERJA)->count());
    }

    public function test_lanjut_pekerja_kosong_menuju_selesai(): void
    {
        $this->selesaikanLangkahToko();

        $this->post('/panduan/pekerja', ['aksi' => 'lanjut', 'nama_pendek' => ''])->assertRedirect('/panduan/selesai');
        $this->assertSame(0, Pengguna::where('peran', Pengguna::PEKERJA)->count());
    }

    // ---------------------------------------------------------------- Langkah 4 dan selesai

    public function test_ringkasan_selesai_dan_panduan_tidak_muncul_lagi(): void
    {
        $this->selesaikanLangkahToko();
        $this->post('/panduan/barang', $this->isiBarang());
        $this->post('/panduan/pekerja', $this->isiPekerja());

        $this->get('/panduan/selesai')->assertOk()
            ->assertSeeText('Langkah 4 dari 4')
            ->assertSeeTextInOrder(['Toko siap dipakai', 'Bagikan nama pengguna ke pekerja, lalu mulai mencatat penjualan.',
                'Profil toko', 'Toko Berkah Jaya', 'Data barang', '1 barang', 'Akun pekerja', '1 akun',
                'Buka beranda toko', 'Catat penjualan pertama'])
            ->assertDontSeeText('Lanjut');
        $this->assertNull($this->toko->fresh()->panduan_selesai_pada);

        $this->post('/panduan/selesai', ['tujuan' => 'beranda'])->assertRedirect('/beranda');
        $this->assertNotNull($this->toko->fresh()->panduan_selesai_pada);

        // Tidak muncul lagi: semua alamat panduan ke Beranda dan tidak mengubah data.
        foreach (['/panduan', '/panduan/toko', '/panduan/barang', '/panduan/pekerja', '/panduan/selesai'] as $url) {
            $this->get($url)->assertRedirect('/beranda');
        }
        $this->post('/panduan/toko', $this->isiToko(['nama' => 'Nama lain']))->assertRedirect('/beranda');
        $this->post('/panduan/barang', $this->isiBarang(['nama' => 'Barang lain']))->assertRedirect('/beranda');
        $this->assertSame('Toko Berkah Jaya', $this->toko->fresh()->nama);
        $this->assertSame(1, Barang::count());

        $this->post('/keluar');
        $this->post('/masuk', ['nama_pengguna' => $this->pemilik->nama_pengguna, 'kata_sandi' => \Database\Factories\PenggunaFactory::KATA_SANDI])->assertRedirect('/beranda');
        $this->assertStokKonsisten($this->toko->id);
    }

    public function test_semua_langkah_dilewati_lalu_catat_penjualan_pertama(): void
    {
        $this->selesaikanLangkahToko();
        $this->get('/panduan/barang')->assertSee('href="'.route('panduan.langkah', 'pekerja').'"', false);
        $this->get('/panduan/pekerja')->assertSee('href="'.route('panduan.langkah', 'selesai').'"', false);

        $this->get('/panduan/selesai')->assertOk()
            ->assertSeeText('Belum ada, bisa ditambah di Data barang')
            ->assertSeeText('Belum ada, bisa ditambah di Pengaturan');

        $this->post('/panduan/selesai', ['tujuan' => 'jual'])->assertRedirect('/jual');
        $this->assertNotNull($this->toko->fresh()->panduan_selesai_pada);
    }

    // ---------------------------------------------------------------- Akses

    public function test_pekerja_403_di_panduan(): void
    {
        $pekerja = Pengguna::factory()->pekerja()->create(['toko_id' => $this->toko->id]);
        $this->actingAs($pekerja);

        $this->get('/panduan')->assertForbidden();
        foreach (array_keys(\App\Http\Controllers\PanduanController::LANGKAH) as $langkah) {
            $this->get("/panduan/{$langkah}")->assertForbidden();
            $this->post("/panduan/{$langkah}", ['aksi' => 'lanjut'])->assertForbidden();
        }
        $this->assertSame('', $this->toko->fresh()->jenis);
        $this->assertNull($this->toko->fresh()->panduan_selesai_pada);
    }

    public function test_toko_lama_tidak_melihat_panduan_dan_data_toko_lain_tidak_tersentuh(): void
    {
        $lama = $this->buatToko();
        $this->actingAs($lama['pemilik'])->get('/panduan/toko')->assertRedirect('/beranda');

        // Pemilik toko baru menyimpan barang: hanya masuk ke tokonya sendiri.
        $this->selesaikanLangkahToko();
        $this->post('/panduan/barang', $this->isiBarang())->assertSessionHasNoErrors();

        $this->assertSame(0, Barang::withoutGlobalScope(TokoScope::class)->where('toko_id', $lama['toko']->id)->count());
        $this->assertSame(1, Barang::withoutGlobalScope(TokoScope::class)->where('toko_id', $this->toko->id)->count());
        // Id satuan toko lain ditolak seperti di Data barang.
        $this->post('/panduan/barang', $this->isiBarang(['nama' => 'Coba', 'satuan_beli' => (string) $lama['satuan']['dus']->id]))
            ->assertSessionHasErrors('satuan_beli');
    }
}
