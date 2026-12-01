<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\NotaMasuk;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Services\CariService;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Pencarian di header dan halaman nota barang masuk (layar/00-kerangka.md "Pencarian", layar/barang-masuk.md). */
class CariTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    /** Harga beli yang tidak dipakai di tempat lain, supaya kebocorannya mudah dikenali. */
    private const HARGA_BELI = 193_571;

    private array $toko;

    private Barang $barang;

    private NotaMasuk $nota;

    protected function setUp(): void
    {
        parent::setUp();

        $this->toko = $this->buatToko();
        [$this->barang, $this->nota] = $this->isiToko($this->toko, 'Sinar', '081234567890');
    }

    /** Satu data di setiap kelompok, semuanya memuat kata "Sinar". */
    private function isiToko(array $toko, string $kata, string $nomor): array
    {
        $toko['pemasok']->update(['nama' => "Agen {$kata}", 'no_whatsapp' => $nomor]);
        $barang = $this->buatBarang($toko, ['nama' => "Sabun {$kata}", 'kode_barcode' => '8991234500017'], 36);
        $nota = $this->buatNota($toko, $barang, "{$kata}-102");
        $this->buatPesanan($toko, [[$barang, 2]], kode: 'PSN-7F3K')->update(['nama_pelanggan' => "Pelanggan {$kata}"]);

        return [$barang->fresh(), $nota];
    }

    private function buatNota(array $toko, Barang $barang, ?string $nomor, string $tanggal = '2026-11-30'): NotaMasuk
    {
        return app(StokService::class)->simpanBarangMasuk($toko['pemilik'], $toko['pemasok']->id, $tanggal, $nomor, [
            ['barang_id' => $barang->id, 'jumlah' => '1', 'satuan_id' => $toko['satuan']['karton']->id, 'harga_satuan' => self::HARGA_BELI],
        ]);
    }

    private function cari(Pengguna $pengguna, string $kata, array $tambahan = []): TestResponse
    {
        return $this->actingAs($pengguna)->getJson(route('cari', ['q' => $kata] + $tambahan))->assertOk();
    }

    /** @return array<int, string> */
    private function kunci(TestResponse $respons): array
    {
        return array_column($respons->json('kelompok'), 'kunci');
    }

    /** @return array<int, string> judul hasil satu kelompok */
    private function judul(TestResponse $respons, string $kunci): array
    {
        $kelompok = collect($respons->json('kelompok'))->firstWhere('kunci', $kunci);

        return array_column($kelompok['hasil'] ?? [], 'judul');
    }

    // ---------------------------------------------------------------- Pemilik

    public function test_pemilik_mendapat_empat_kelompok_dengan_tautan_yang_bisa_dibuka(): void
    {
        $respons = $this->cari($this->toko['pemilik'], 'sinar');

        $this->assertSame(['barang', 'nota', 'pemasok', 'pesanan'], $this->kunci($respons));
        $this->assertSame(['Sabun Sinar'], $this->judul($respons, 'barang'));
        $this->assertSame(['Nota Sinar-102'], $this->judul($respons, 'nota'));
        $this->assertSame(['Agen Sinar'], $this->judul($respons, 'pemasok'));
        $this->assertSame(['Pelanggan Sinar'], $this->judul($respons, 'pesanan'));
        $respons->assertJsonFragment(['ket' => 'Agen Sinar, 30 Nov 2026, Rp193.571']);
        $this->assertStringContainsString('no-store', $respons->headers->get('Cache-Control'));

        foreach ($respons->json('kelompok') as $kelompok) {
            foreach ($kelompok['hasil'] as $hasil) {
                $this->get($hasil['url'])->assertOk();
            }
        }
    }

    public function test_setiap_kolom_yang_diminta_bisa_dicari(): void
    {
        $pemilik = $this->toko['pemilik'];

        $this->assertSame(['Sabun Sinar'], $this->judul($this->cari($pemilik, 'SABUN'), 'barang'));
        $this->assertSame(['Sabun Sinar'], $this->judul($this->cari($pemilik, '8991234500017'), 'barang'));
        $this->assertSame(['Nota Sinar-102'], $this->judul($this->cari($pemilik, 'r-102'), 'nota'));
        $this->assertSame(['Nota Sinar-102'], $this->judul($this->cari($pemilik, 'agen'), 'nota'));
        $this->assertSame(['Pelanggan Sinar'], $this->judul($this->cari($pemilik, '7f3k'), 'pesanan'));

        foreach (['0812345', '0812 3456 7890', '+62 812-3456', '4567'] as $nomor) {
            $this->assertSame(['Agen Sinar'], $this->judul($this->cari($pemilik, $nomor), 'pemasok'), "Nomor {$nomor}");
        }
        // "62" tidak boleh berubah jadi "0" lalu cocok dengan semua nomor.
        $this->assertSame([], $this->judul($this->cari($pemilik, '62'), 'pemasok'));
    }

    public function test_nota_dari_pemasok_yang_sudah_dihapus_tetap_ditemukan(): void
    {
        $this->toko['pemasok']->delete();
        $respons = $this->cari($this->toko['pemilik'], 'agen');

        $this->assertSame(['Nota Sinar-102'], $this->judul($respons, 'nota'));
        $this->assertSame([], $this->judul($respons, 'pemasok'));
    }

    // ---------------------------------------------------------------- Batas hasil dan isian

    public function test_paling_banyak_lima_hasil_per_kelompok(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $barang = $this->buatBarang($this->toko, ['nama' => "Sinar {$i}"]);
            $this->buatNota($this->toko, $barang, "Sinar-N{$i}");
            Pemasok::create(['toko_id' => $this->toko['toko']->id, 'nama' => "Sinar P{$i}"]);
            $this->buatPesanan($this->toko, [[$barang, 1]], kode: "SINAR-{$i}");
        }

        $respons = $this->cari($this->toko['pemilik'], 'sinar');

        $this->assertCount(4, $respons->json('kelompok'));
        foreach ($respons->json('kelompok') as $kelompok) {
            $this->assertCount(CariService::MAKS, $kelompok['hasil'], $kelompok['kunci']);
        }
        // Nama yang diawali kata cari didahulukan.
        $this->assertSame('Sinar 1', $this->judul($respons, 'barang')[0]);
    }

    public function test_kurang_dari_dua_huruf_tidak_mencari(): void
    {
        foreach (['', 's', '  s  '] as $kata) {
            $this->cari($this->toko['pemilik'], $kata)->assertExactJson(['kelompok' => []]);
        }
        $this->assertNotSame([], $this->cari($this->toko['pemilik'], 'sa')->json('kelompok'));
    }

    public function test_tanda_khusus_like_dibaca_sebagai_huruf_biasa(): void
    {
        foreach (['%%', '__', 'S%r', '\\\\'] as $kata) {
            $this->cari($this->toko['pemilik'], $kata)->assertExactJson(['kelompok' => []]);
        }
    }

    public function test_kata_cari_tidak_sah_ditolak(): void
    {
        $this->actingAs($this->toko['pemilik']);

        $this->getJson('/cari?q[]=sinar')->assertJsonValidationErrors('q');
        $this->getJson('/cari?q='.str_repeat('a', 101))->assertJsonValidationErrors('q');
    }

    public function test_tamu_tidak_bisa_mencari(): void
    {
        $this->getJson('/cari?q=sinar')->assertUnauthorized();
        $this->get('/cari?q=sinar')->assertRedirect(route('masuk'));
    }

    // ---------------------------------------------------------------- Toko lain

    public function test_hasil_tidak_bocor_ke_toko_lain(): void
    {
        $lain = $this->buatToko();
        [$barangLain, $notaLain] = $this->isiToko($lain, 'Rahasia', '089999999999');

        // Kata, barcode, dan kode pesanan yang sama ada di kedua toko; nama dan nomornya berbeda.
        foreach (['rahasia', 'sabun', 'agen', 'pelanggan', '8991234500017', 'PSN-7F3K', '102', '0899999'] as $kata) {
            foreach (['pemilik', 'pekerja'] as $peran) {
                $isi = $this->cari($this->toko[$peran], $kata)->getContent();
                $this->assertStringNotContainsStringIgnoringCase('Rahasia', $isi, "{$peran} mencari {$kata}");
                $this->assertStringNotContainsString('8999', $isi, "{$peran} mencari {$kata}");
            }
        }

        // Parameter toko_id dari luar tidak berpengaruh.
        $this->cari($this->toko['pemilik'], 'rahasia', ['toko_id' => $lain['toko']->id])->assertExactJson(['kelompok' => []]);

        // Toko lain tetap menemukan datanya sendiri, dan hanya itu.
        $respons = $this->cari($lain['pemilik'], 'rahasia');
        $this->assertSame(['barang', 'nota', 'pemasok', 'pesanan'], $this->kunci($respons));
        $this->assertStringNotContainsString('Sinar', $this->cari($lain['pemilik'], 'sabun')->getContent());

        // Halaman nota toko lain 404.
        $this->actingAs($this->toko['pemilik'])->get(route('barang-masuk.show', $notaLain))->assertNotFound();
    }

    // ---------------------------------------------------------------- Pekerja

    public function test_pekerja_tidak_mendapat_nota_dan_pemasok_walau_memanggil_rute_langsung(): void
    {
        $pekerja = $this->toko['pekerja'];

        // Kata yang cocok di semua kelompok: hanya barang dan pesanan yang dijawab, dan tautannya bisa dibuka pekerja.
        $respons = $this->cari($pekerja, 'sinar');
        $this->assertSame(['barang', 'pesanan'], $this->kunci($respons));
        $this->assertSame(route('stok.riwayat', $this->barang), $respons->json('kelompok.0.hasil.0.url'));
        foreach ($respons->json('kelompok') as $kelompok) {
            $this->get($kelompok['hasil'][0]['url'])->assertOk();
        }

        // Nama pemasok, nomor HP pemasok, dan nomor nota tidak menghasilkan apa pun, juga dengan parameter tambahan.
        foreach (['Agen Sinar', '081234567890', 'Sinar-102'] as $kata) {
            $this->cari($pekerja, $kata)->assertExactJson(['kelompok' => []]);
            $this->cari($pekerja, $kata, ['peran' => 'pemilik', 'kelompok' => 'nota', 'kunci' => ['nota', 'pemasok']])
                ->assertExactJson(['kelompok' => []]);
        }

        // Halaman tujuan nota dan pemasok juga ditolak.
        $this->get(route('barang-masuk.show', $this->nota))->assertForbidden();
        $this->get(route('pemasok.edit', $this->toko['pemasok']))->assertForbidden();
    }

    public function test_harga_beli_tidak_terkirim_ke_pekerja(): void
    {
        foreach (['sinar', 'sabun', '8991234500017', 'pelanggan', 'PSN-7F3K', (string) self::HARGA_BELI] as $kata) {
            $respons = $this->cari($this->toko['pekerja'], $kata);

            foreach ($respons->json('kelompok') as $kelompok) {
                foreach ($kelompok['hasil'] as $hasil) {
                    // Hanya tiga kolom ini yang dikirim, bukan isi model.
                    $this->assertSame(['judul', 'ket', 'url'], array_keys($hasil));
                }
            }

            $isi = $respons->getContent();
            $this->assertStringNotContainsString((string) self::HARGA_BELI, $isi);
            $this->assertStringNotContainsString('193.571', $isi);
            $this->assertStringNotContainsString('Rp', $isi);
            $this->assertStringNotContainsStringIgnoringCase('harga', $isi);
            $this->assertStringNotContainsString('Agen', $isi);
        }

        $this->cari($this->toko['pekerja'], 'sabun')->assertJsonPath('kelompok.0.hasil.0', [
            'judul' => 'Sabun Sinar',
            'ket' => 'Sisa 4 karton, menipis',
            'url' => route('stok.riwayat', $this->barang),
        ]);
    }

    // ---------------------------------------------------------------- Tampilan

    public function test_kotak_cari_menyesuaikan_peran_dan_ada_tombol_untuk_hp(): void
    {
        $pemilik = $this->actingAs($this->toko['pemilik'])->get('/jual')->assertOk()
            ->assertSee('placeholder="Cari barang, nota, pemasok, pesanan"', false);
        $pekerja = $this->actingAs($this->toko['pekerja'])->get('/jual')->assertOk()
            ->assertSee('placeholder="Cari barang atau pesanan"', false)
            ->assertDontSee('Cari barang, nota', false);

        foreach ([$pemilik, $pekerja] as $respons) {
            $respons->assertSee('data-s-cari-url="'.route('cari').'"', false)
                ->assertSee('data-bs-target="#panel-cari" aria-controls="panel-cari" aria-label="Cari"', false)
                ->assertSee('aria-label="Tutup pencarian"', false);
        }
    }

    public function test_halaman_nota_menampilkan_isi_nota_untuk_pemilik(): void
    {
        $this->actingAs($this->toko['pemilik'])->get(route('barang-masuk.show', $this->nota))->assertOk()
            ->assertSeeTextInOrder(['Barang masuk', 'Nota Sinar-102', 'Agen Sinar', '30 Nov 2026', 'Total', 'Rp193.571',
                'Barang di nota', 'Sabun Sinar', '1 karton', 'Rp193.571 per karton', 'Rp193.571'])
            ->assertSee('href="'.route('barang-masuk').'"', false);

        $tanpaNomor = $this->buatNota($this->toko, $this->barang, null);
        $this->get(route('barang-masuk.show', $tanpaNomor))->assertOk()->assertSeeText('Nota tanpa nomor');
        $this->get('/barang-masuk/999999999')->assertNotFound();
    }
}
