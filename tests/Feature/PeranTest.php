<?php

namespace Tests\Feature;

use App\Models\Pengetahuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** CLAUDE.md "Aturan peran": pekerja hanya Catat jual, Pesanan online, Sisa stok, Riwayat, Catatan toko (baca). */
class PeranTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private array $url;

    protected function setUp(): void
    {
        parent::setUp();

        $this->toko = $this->buatToko();
        $barang = $this->buatBarang($this->toko, stokAwal: 36);
        $pesanan = $this->buatPesanan($this->toko, [[$barang, 2]]);
        $catatan = Pengetahuan::factory()->create(['dibuat_oleh' => $this->toko['pemilik']->id, 'toko_id' => $this->toko['toko']->id]);

        $this->url = [
            '{barang}' => $barang->id,
            '{pesanan}' => $pesanan->id,
            '{catatan}' => $catatan->id,
        ];
    }

    public static function rutePekerja(): array
    {
        return [
            'Catat jual' => ['/jual'],
            'Pesanan online' => ['/pesanan'],
            'Detail pesanan' => ['/pesanan/{pesanan}'],
            'Sisa stok' => ['/stok'],
            'Riwayat' => ['/stok/{barang}'],
            'Catatan toko' => ['/catatan'],
            'Baca catatan' => ['/catatan/{catatan}'],
        ];
    }

    public static function rutePemilik(): array
    {
        return [
            'Beranda' => ['/beranda'],
            'Barang masuk' => ['/barang-masuk'],
            'Pesan ke pemasok' => ['/pesan-pemasok'],
            'Rekap harian' => ['/rekap'],
            'Data barang' => ['/barang'],
            'Tambah barang' => ['/barang/tambah'],
            'Ubah barang' => ['/barang/{barang}/ubah'],
            'Retur dan penyesuaian' => ['/penyesuaian'],
            'Pemasok' => ['/pemasok'],
            'Pengaturan' => ['/pengaturan'],
            'Tulis catatan' => ['/catatan/tulis'],
            'Ubah catatan' => ['/catatan/{catatan}/ubah'],
        ];
    }

    #[DataProvider('rutePekerja')]
    public function test_pekerja_boleh_membuka_rutenya(string $url): void
    {
        $this->actingAs($this->toko['pekerja'])->get($this->isi($url))->assertOk();
    }

    #[DataProvider('rutePekerja')]
    public function test_pemilik_juga_boleh_membuka_rute_pekerja(string $url): void
    {
        $this->actingAs($this->toko['pemilik'])->get($this->isi($url))->assertOk();
    }

    #[DataProvider('rutePemilik')]
    public function test_pekerja_ditolak_403_di_rute_pemilik(string $url): void
    {
        Log::spy();

        $this->actingAs($this->toko['pekerja'])->get($this->isi($url))->assertForbidden();

        // Penolakan dicatat ke log (keamanan.md: "Percobaan ini tercatat.").
        Log::shouldHaveReceived('warning')->withArgs(fn ($pesan) => $pesan === 'Akses ditolak')->once();
    }

    #[DataProvider('rutePemilik')]
    public function test_pemilik_boleh_membuka_rute_pemilik(string $url): void
    {
        $this->actingAs($this->toko['pemilik'])->get($this->isi($url))->assertOk();
    }

    public function test_policy_catatan_pekerja_hanya_membaca(): void
    {
        $catatan = Pengetahuan::findOrFail($this->url['{catatan}']);
        $pekerja = $this->toko['pekerja'];
        $pemilik = $this->toko['pemilik'];

        $this->assertTrue($pekerja->can('view', $catatan));
        $this->assertFalse($pekerja->can('create', Pengetahuan::class));
        $this->assertFalse($pekerja->can('update', $catatan));
        $this->assertFalse($pekerja->can('delete', $catatan));

        $this->assertTrue($pemilik->can('create', Pengetahuan::class));
        $this->assertTrue($pemilik->can('update', $catatan));
    }

    private function isi(string $url): string
    {
        return strtr($url, array_map('strval', $this->url));
    }
}
