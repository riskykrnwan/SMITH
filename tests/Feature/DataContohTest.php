<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\NotaMasuk;
use App\Models\Pengetahuan;
use App\Models\Pengguna;
use App\Models\Penjualan;
use App\Models\Pesanan;
use App\Models\Toko;
use Database\Seeders\DataContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Seeder data contoh cocok dengan docs/desain/data-contoh.md dan konsisten dengan riwayat_stok.
 * RefreshDatabase hanya men-seed saat migrasi pertama, jadi seeder dipanggil di setUp.
 */
class DataContohTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DataContohSeeder::class);
    }

    public function test_sisa_stok_cocok_dan_konsisten_dengan_riwayat(): void
    {
        $harapan = [
            'Beras' => ['1 karung', '25 kg', 'Menipis'],
            'Minyak goreng' => ['3 karton', '36 botol', 'Menipis'],
            'Gula pasir' => ['4 bal', '80 bungkus', 'Aman'],
            'Mi instan' => ['6 dus', '240 bungkus', 'Aman'],
            'Air mineral' => ['0 dus', '0 botol', 'Habis'],
        ];

        foreach ($harapan as $nama => [$sisa, $setara, $status]) {
            $barang = Barang::where('nama', $nama)->with('satuanBeli', 'satuanJual')->firstOrFail();
            $this->assertSame($sisa, $barang->teksSisa(), $nama);
            $this->assertSame($setara, $barang->teksSetara(), $nama);
            $this->assertSame($status, $barang->statusStok()->label(), $nama);
        }

        $this->assertSame(3, Barang::get()->filter->perluDipesan()->count());
        $this->assertStokKonsisten();
    }

    public function test_angka_beranda_dan_rekap(): void
    {
        $hariIni = Penjualan::where('status', Penjualan::TERSIMPAN)->whereDate('waktu', today());

        $this->assertSame(2_350_000, (int) (clone $hariIni)->sum('total'));
        $this->assertSame(62, (clone $hariIni)->count());
        $this->assertSame(2, NotaMasuk::whereDate('tanggal', today())->count());
        $this->assertSame(1_150_000, (int) NotaMasuk::whereDate('tanggal', today())->sum('total'));

        $grafik = Penjualan::where('status', Penjualan::TERSIMPAN)
            ->selectRaw('DATE(waktu) as tanggal, SUM(total) as total')
            ->groupBy('tanggal')->orderBy('tanggal')->pluck('total')->map(fn ($t) => (int) $t)->all();
        $this->assertSame([1_900_000, 2_100_000, 2_000_000, 1_750_000, 2_450_000, 2_200_000, 2_350_000], $grafik);

        $palingSering = DB::table('item_penjualan as i')
            ->join('penjualan as p', 'p.id', '=', 'i.penjualan_id')
            ->join('barang as b', 'b.id', '=', 'i.barang_id')
            ->where('p.status', 'tersimpan')->whereDate('p.waktu', today())
            ->selectRaw('b.nama, COUNT(DISTINCT p.id) as n')->groupBy('b.nama')->orderByDesc('n')->limit(3)
            ->pluck('n', 'b.nama')->map(fn ($n) => (int) $n)->all();
        $this->assertSame(['Mi instan' => 24, 'Air mineral' => 18, 'Beras' => 15], $palingSering);

        $terakhir = Penjualan::with('pencatat')->whereDate('waktu', today())->orderByDesc('waktu')->limit(4)->get()
            ->map(fn ($p) => [$p->waktu->format('H.i'), $p->pencatat->nama, $p->total, $p->status])->all();
        $this->assertSame([
            ['10.42', 'kasir1', 46_000, 'tersimpan'],
            ['10.31', 'pelayan1', 17_500, 'tersimpan'],
            ['10.18', 'kasir1', 8_000, 'dibatalkan'],
            ['10.05', 'pelayan1', 17_000, 'tersimpan'],
        ], $terakhir);
    }

    public function test_pesanan_online_dan_akun_contoh(): void
    {
        $status = Pesanan::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n);
        $this->assertSame([2, 1, 1], [$status['baru'], $status['diproses'], $status['siap']]);

        $rina = Pesanan::where('kode', 'PSN-7F3K')->firstOrFail();
        $this->assertSame([123_000, 'antar', 'Pasar Sentral, Blok C no. 3'], [$rina->total, $rina->cara_terima, $rina->alamat_antar]);

        $selesai = Pesanan::where('kode', 'PSN-4T8H')->with('penjualan.pencatat')->firstOrFail();
        $this->assertSame(['09.55', 'kasir1', 38_000], [
            $selesai->penjualan->waktu->format('H.i'), $selesai->penjualan->pencatat->nama, $selesai->penjualan->total,
        ]);

        $online7Hari = Penjualan::whereHas('pesanan')->where('status', 'tersimpan')
            ->where('waktu', '>=', today()->subDays(6))->sum('total');
        $this->assertSame(312_000, (int) $online7Hari);
        $this->assertNotNull(Pesanan::where('status', 'dibatalkan')->value('alasan_batal'));

        $this->assertSame(4, Pengguna::count());
        $this->post('/masuk', ['nama_pengguna' => 'kasir1.berkah-jaya', 'kata_sandi' => DataContohSeeder::kataSandi()])
            ->assertRedirect('/jual');
        $this->post('/keluar');
        $this->post('/masuk', ['nama_pengguna' => 'pemilik.berkah-jaya', 'kata_sandi' => DataContohSeeder::kataSandi()])
            ->assertRedirect('/beranda');
        $this->post('/keluar');

        // Akun pemasok contoh untuk Agen Sembako Maju: hanya barang dan nota Agen Sembako Maju.
        $agen = Pengguna::where('nama_pengguna', 'agen-sembako.berkah-jaya')->sole();
        $this->assertSame([Pengguna::PEMASOK, 'Agen Sembako Maju'], [$agen->peran, $agen->pemasok->nama]);
        $this->post('/masuk', ['nama_pengguna' => 'agen-sembako.berkah-jaya', 'kata_sandi' => DataContohSeeder::kataSandi()])
            ->assertRedirect(route('pemasok-saya.stok'));
        $this->get(route('pemasok-saya.stok'))->assertOk()
            ->assertSeeText('4 barang')
            ->assertSeeText('Minyak goreng')
            ->assertDontSeeText('Air mineral');
    }

    public function test_toko_contoh_menerima_pesanan_online_dan_halaman_tokonya_terbuka(): void
    {
        $this->assertTrue((bool) Toko::where('slug', 'berkah-jaya')->value('terima_pesanan_online'));
        // Nomor WhatsApp toko contoh disamarkan: tombol "Hubungi toko" tidak tampil sampai pemilik mengisi nomor asli.
        $this->assertSame('08xx xxxx xxxx', Toko::where('slug', 'berkah-jaya')->value('no_whatsapp'));
        $this->assertGreaterThanOrEqual(2, Pesanan::where('status', 'selesai')->count());

        // Semua barang tampil_online; air mineral tidak tampil karena stok 0 (data-contoh.md).
        $this->get('/toko/berkah-jaya')->assertOk()
            ->assertSeeText('Toko Berkah Jaya')
            ->assertSeeInOrder(['Beras', 'Minyak goreng', 'Gula pasir', 'Mi instan'])
            ->assertDontSeeText('Air mineral');
    }

    public function test_pemasok_contoh_punya_nomor_sah_dan_tombol_whatsapp_tampil(): void
    {
        $this->assertSame(['081200000001', '081200000002'],
            \App\Models\Pemasok::withoutGlobalScopes()->orderBy('nama')->pluck('no_whatsapp')->all());

        $pemilik = Pengguna::where('nama_pengguna', 'pemilik.berkah-jaya')->sole();
        $html = $this->actingAs($pemilik)->get('/pesan-pemasok')->assertOk()
            ->assertSeeText('WhatsApp 0812 0000 0001')
            ->assertDontSeeText('Lengkapi nomor di Pemasok')
            ->getContent();
        $this->assertStringContainsString('https://wa.me/6281200000001?text=', $html);
        $this->assertStringContainsString('https://wa.me/6281200000002?text=', $html);
    }

    public function test_catatan_toko_contoh_sesuai_data_contoh(): void
    {
        $catatan = Pengetahuan::orderBy('id')->get(['jenis', 'kategori', 'judul', 'terkait_layar'])
            ->map(fn ($c) => [$c->jenis, $c->kategori, $c->judul, $c->terkait_layar])->all();

        $this->assertSame([
            ['sop', 'Stok', 'Menerima barang dari pemasok', 'barang-masuk'],
            ['sop', 'Stok', 'Hitung ulang stok mingguan', 'penyesuaian'],
            ['sop', 'Pemasok', 'Retur barang rusak ke pemasok', 'penyesuaian'],
            ['sop', 'Pesanan online', 'Memproses pesanan online', 'pesanan'],
            ['faq', 'Kasir', 'Pembeli minta barang yang tercatat habis', 'jual'],
            ['faq', 'Kasir', 'Salah mencatat penjualan', 'jual'],
        ], $catatan);

        $kasir = Pengguna::where('nama_pengguna', 'kasir1.berkah-jaya')->firstOrFail();
        $this->actingAs($kasir)->get('/catatan')->assertOk()
            ->assertSeeText('Menerima barang dari pemasok')
            ->assertSeeInOrder(['<li value="1">', '<li value="5">'], false);
    }
}
