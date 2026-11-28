<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Penjualan;
use App\Models\Pesanan;
use App\Models\RiwayatStok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Layar Pesanan online untuk pemilik dan pekerja (layar/pesanan-online.md, database.md "Proses pesanan",
 * Keputusan 3, 11, 12, 15). Data uji.
 */
class PesananLayarTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private Barang $minyak;

    private Barang $gula;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 11:00:00'));

        $this->toko = $this->buatToko();
        $this->toko['toko']->update(['nama' => 'Toko Berkah Jaya', 'slug' => 'berkah-jaya', 'terima_pesanan_online' => true]);
        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng', 'tampil_online' => true], 36);
        $this->gula = $this->buatBarang($this->toko, ['nama' => 'Gula pasir', 'harga_jual' => 17_000, 'tampil_online' => true], 80);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pesanan(string $status = Pesanan::BARU, string $kode = 'PSN-UJI1', array $isi = [], array $atribut = []): Pesanan
    {
        $p = $this->buatPesanan($this->toko, $isi ?: [[$this->minyak, 2], [$this->gula, 1]], $status, $kode);
        $p->update($atribut + ['nama_pelanggan' => 'Ibu Rina uji', 'no_hp' => '081234564410', 'cara_terima' => 'antar',
            'alamat_antar' => 'Pasar Sentral, Blok C no. 3', 'catatan' => 'Antar sebelum jam 12, ya.']);

        return $p->fresh();
    }

    // ---------------------------------------------------------------- Tampilan

    public function test_daftar_dan_detail_sesuai_desain(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:21:00'));
        $dedi = $this->pesanan(kode: 'PSN-2M9Q', isi: [[$this->gula, 1]], atribut: ['nama_pelanggan' => 'Pak Dedi uji', 'cara_terima' => 'ambil', 'alamat_antar' => null, 'catatan' => null]);
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:48:00'));
        $rina = $this->pesanan(kode: 'PSN-7F3K');
        $this->pesanan(Pesanan::DIPROSES, 'PSN-PRO1');
        $this->pesanan(Pesanan::SIAP, 'PSN-SIA1');
        $this->pesanan(Pesanan::SELESAI, 'PSN-SEL1');
        Carbon::setTestNow(Carbon::parse('2026-12-07 11:00:00'));

        $this->actingAs($this->toko['pemilik'])->get('/pesanan')->assertOk()
            ->assertSeeText('Pesanan online')
            ->assertSeeText('Pesanan pelanggan dari halaman toko. Stok berkurang saat pesanan selesai.')
            ->assertSeeText('Salin tautan toko')
            ->assertSee('data-s-salin="'.route('toko.katalog', 'berkah-jaya').'"', false)
            // Segmented: angka hanya untuk status yang berjalan.
            ->assertSeeInOrder(['Baru', '<em class="s-segmen__angka">2</em>', 'Diproses', '<em class="s-segmen__angka">1</em>',
                'Siap', '<em class="s-segmen__angka">1</em>', 'Selesai', 'Dibatalkan'], false)
            // Daftar terbaru dulu; detail pesanan pertama.
            ->assertSeeInOrder(['Ibu Rina uji', 'PSN-7F3K', 'Masuk 10.48', 'Antar', '2 barang', 'Rp53.000',
                'Pak Dedi uji', 'PSN-2M9Q', 'Masuk 10.21', 'Ambil di toko', '1 barang', 'Rp17.000'])
            ->assertSeeText('Halaman toko:')
            ->assertSeeText('/toko/berkah-jaya')
            ->assertSeeText('Pesanan PSN-7F3K, hari ini 10.48')
            ->assertSeeInOrder(['Pelanggan', 'Ibu Rina uji', 'Nomor HP', '0812 3456 4410', 'Cara terima', 'Antar ke Pasar Sentral, Blok C no. 3',
                'Catatan pelanggan', 'Antar sebelum jam 12, ya.'])
            ->assertSeeInOrder(['Barang dipesan', 'Minyak goreng', '2 botol x Rp18.000', 'Rp36.000', 'Gula pasir', '1 botol x Rp17.000', 'Rp17.000'])
            ->assertSeeText('Total, dibayar saat diterima')
            ->assertSeeText('Stok belum berkurang. Saat pesanan ditandai Selesai, pesanan dicatat sebagai penjualan dan stok berkurang otomatis.')
            ->assertSeeInOrder(['Proses pesanan', 'Hubungi', 'Batalkan'])
            ->assertSee('href="'.route('pesanan.show', $rina).'" class="s-pesanan-kartu is-terpilih"', false)
            ->assertSee('href="'.route('pesanan.show', $dedi).'"', false);
    }

    public function test_detail_hp_punya_kepala_layar_anak_dan_menyaring_status(): void
    {
        $p = $this->pesanan(Pesanan::SIAP, 'PSN-SIA1');

        $this->actingAs($this->toko['pemilik'])->get(route('pesanan.show', $p))->assertOk()
            ->assertSee('s-pesanan--detail', false)
            ->assertSeeText('Masuk hari ini 11.00 lewat halaman toko.')
            ->assertSee('href="'.route('pesanan.index', ['status' => 'siap']).'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSeeText('Tandai selesai');

        $this->actingAs($this->toko['pemilik'])->get('/pesanan?status=siap')->assertSeeText('PSN-SIA1');
        $this->actingAs($this->toko['pemilik'])->get('/pesanan?status=bukan-status')->assertOk()->assertDontSeeText('PSN-SIA1');
    }

    public function test_keadaan_kosong(): void
    {
        $this->actingAs($this->toko['pemilik'])->get('/pesanan')->assertOk()
            ->assertSeeText('Belum ada pesanan baru')
            ->assertSeeText('Bagikan tautan toko ke pelanggan lewat WhatsApp.');
        $this->actingAs($this->toko['pemilik'])->get('/pesanan?status=selesai')->assertSeeText('Belum ada pesanan selesai');
    }

    public function test_hubungi_membuka_whatsapp_dengan_kode_pesanan(): void
    {
        $p = $this->pesanan();
        $html = $this->actingAs($this->toko['pekerja'])->get(route('pesanan.show', $p))->getContent();

        $this->assertStringContainsString('href="https://wa.me/6281234564410?text='.e(rawurlencode('Halo Ibu Rina uji, pesanan PSN-UJI1 di Toko Berkah Jaya sedang kami siapkan.')).'"', $html);
        $this->assertStringContainsString('target="_blank"', $html);

        // Nomor contoh yang disamarkan tidak bisa dihubungi: tombol nonaktif.
        $p->update(['no_hp' => '08xx xxxx 4410']);
        $this->actingAs($this->toko['pekerja'])->get(route('pesanan.show', $p))
            ->assertDontSee('wa.me', false)
            ->assertSee('title="Nomor HP pelanggan tidak lengkap"', false);
    }

    public function test_data_pelanggan_di_escape(): void
    {
        $p = $this->pesanan(atribut: ['nama_pelanggan' => '<img src=x onerror=alert(1)>', 'catatan' => '<script>alert(2)</script>']);

        $this->actingAs($this->toko['pemilik'])->get(route('pesanan.show', $p))
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false);
    }

    // ---------------------------------------------------------------- Transisi

    public function test_pekerja_memproses_baru_sampai_selesai_dan_stok_berkurang_saat_selesai(): void
    {
        $p = $this->pesanan();
        $pekerja = $this->toko['pekerja'];

        $this->actingAs($pekerja)->post(route('pesanan.proses', $p))
            ->assertRedirect(route('pesanan.show', $p))->assertSessionHas('pesanan_kabar', 'Pesanan PSN-UJI1 sedang diproses.');
        $this->assertSame([Pesanan::DIPROSES, $pekerja->id], [$p->fresh()->status, $p->fresh()->ditangani_oleh]);
        $this->assertEquals(36, (float) $this->minyak->fresh()->stok_jual);

        $this->actingAs($pekerja)->get(route('pesanan.show', $p))->assertSeeText('Tandai siap');
        $this->actingAs($pekerja)->post(route('pesanan.siap', $p))->assertSessionHas('pesanan_kabar');
        $this->assertSame(Pesanan::SIAP, $p->fresh()->status);
        $this->assertEquals(36, (float) $this->minyak->fresh()->stok_jual);

        $this->actingAs($pekerja)->post(route('pesanan.selesai', $p), ['metode_bayar' => 'qris'])
            ->assertSessionHas('pesanan_kabar', 'Pesanan PSN-UJI1 selesai dan dicatat sebagai penjualan. Stok sudah dikurangi.');

        $p->refresh();
        $this->assertSame(Pesanan::SELESAI, $p->status);
        $penjualan = Penjualan::findOrFail($p->penjualan_id);
        $this->assertSame([53_000, $pekerja->id, 'tersimpan'], [$penjualan->total, $penjualan->dicatat_oleh, $penjualan->status]);
        $this->assertEquals(34, (float) $this->minyak->fresh()->stok_jual);
        $this->assertEquals(79, (float) $this->gula->fresh()->stok_jual);
        $this->assertSame(2, RiwayatStok::where('jenis', 'terjual')->count());
        $this->assertStokKonsisten();

        // Selesai: tanpa tombol status dan batal; pekerja melihat keterangan penjualan tanpa tautan Rekap.
        $this->actingAs($pekerja)->get(route('pesanan.show', $p))
            ->assertSeeText('Stok sudah berkurang.')
            ->assertSeeText('Dicatat sebagai penjualan hari ini 11.00 oleh '.$pekerja->nama.'.')
            ->assertDontSeeText('Lihat penjualan')
            ->assertDontSeeText('Tandai selesai')
            ->assertDontSee('dialog-batal-pesanan', false);

        $this->actingAs($this->toko['pemilik'])->get(route('pesanan.show', $p))
            ->assertSeeText('Lihat penjualan')
            ->assertSee('href="'.route('rekap', ['tanggal' => '2026-12-07']).'"', false);
    }

    public function test_status_hanya_maju_sesuai_urutan(): void
    {
        $tidakSah = [
            [Pesanan::BARU, 'pesanan.siap'], [Pesanan::BARU, 'pesanan.selesai'],
            [Pesanan::DIPROSES, 'pesanan.proses'], [Pesanan::DIPROSES, 'pesanan.selesai'],
            [Pesanan::SIAP, 'pesanan.proses'], [Pesanan::SIAP, 'pesanan.siap'],
            [Pesanan::SELESAI, 'pesanan.proses'], [Pesanan::SELESAI, 'pesanan.batal'],
            [Pesanan::DIBATALKAN, 'pesanan.proses'], [Pesanan::DIBATALKAN, 'pesanan.selesai'], [Pesanan::DIBATALKAN, 'pesanan.batal'],
        ];

        foreach ($tidakSah as $i => [$status, $rute]) {
            $p = $this->pesanan($status, "PSN-TS{$i}");
            $this->actingAs($this->toko['pemilik'])->post(route($rute, $p), ['metode_bayar' => 'qris'])
                ->assertRedirect(route('pesanan.show', $p))
                ->assertSessionHas('pesanan_galat');
            $this->assertSame($status, $p->fresh()->status, "{$rute} dari {$status}");
        }

        $this->assertSame(0, Penjualan::count());
        $this->assertStokKonsisten();
    }

    public function test_tombol_yang_ditekan_dua_kali_tidak_mengubah_dua_kali(): void
    {
        $p = $this->pesanan(Pesanan::SIAP);

        $this->actingAs($this->toko['pemilik'])->post(route('pesanan.selesai', $p), ['metode_bayar' => 'qris'])->assertSessionHas('pesanan_kabar');
        $this->actingAs($this->toko['pekerja'])->post(route('pesanan.selesai', $p), ['metode_bayar' => 'qris'])
            ->assertSessionHas('pesanan_galat', 'Hanya pesanan berstatus Siap yang bisa ditandai selesai.');

        $this->assertSame(1, Penjualan::count());
        $this->assertEquals(34, (float) $this->minyak->fresh()->stok_jual);
        $this->assertStokKonsisten();

        $q = $this->pesanan(Pesanan::BARU, 'PSN-DUA1');
        $this->actingAs($this->toko['pemilik'])->post(route('pesanan.proses', $q));
        $this->actingAs($this->toko['pekerja'])->post(route('pesanan.proses', $q))
            ->assertSessionHas('pesanan_galat', 'Status pesanan sudah berubah. Muat ulang halaman ini.');
        $this->assertSame([Pesanan::DIPROSES, $this->toko['pemilik']->id], [$q->fresh()->status, $q->fresh()->ditangani_oleh]);
    }

    public function test_stok_kurang_saat_selesai_meminta_tetap_catat(): void
    {
        $p = $this->pesanan(Pesanan::SIAP, isi: [[$this->minyak, 40]]);

        $this->actingAs($this->toko['pemilik'])->post(route('pesanan.selesai', $p), ['metode_bayar' => 'qris'])->assertRedirect(route('pesanan.show', $p));
        $this->assertSame(Pesanan::SIAP, $p->fresh()->status);
        $this->assertSame(0, Penjualan::count());

        $this->actingAs($this->toko['pemilik'])->get(route('pesanan.show', $p))
            ->assertSee('id="dialog-stok-kurang"', false)
            ->assertSee('data-s-modal-buka', false)
            ->assertSeeText('Tetap catat?')
            ->assertSeeText('Minyak goreng: stok tercatat 36 botol, dipesan 40 botol.')
            ->assertSee('name="tetap_catat" value="1"', false);

        $this->actingAs($this->toko['pemilik'])->post(route('pesanan.selesai', $p), ['tetap_catat' => '1', 'metode_bayar' => 'qris'])->assertSessionHas('pesanan_kabar');
        $this->assertSame(Pesanan::SELESAI, $p->fresh()->status);
        $this->assertEquals(-4, (float) $this->minyak->fresh()->stok_jual);
        $this->assertStokKonsisten();
    }

    public function test_batal_dengan_alasan_dari_tiap_status_berjalan_tanpa_menyentuh_stok(): void
    {
        foreach ([Pesanan::BARU, Pesanan::DIPROSES, Pesanan::SIAP] as $i => $status) {
            $p = $this->pesanan($status, "PSN-BT{$i}");
            $this->actingAs($this->toko['pekerja'])->post(route('pesanan.batal', $p), ['alasan' => $i === 0 ? '  ' : 'Barang habis'])
                ->assertSessionHas('pesanan_kabar', "Pesanan PSN-BT{$i} dibatalkan. Stok tidak berubah.");
            $p->refresh();
            $this->assertSame([Pesanan::DIBATALKAN, $i === 0 ? null : 'Barang habis', $this->toko['pekerja']->id],
                [$p->status, $p->alasan_batal, $p->ditangani_oleh]);
        }

        $this->assertEquals(36, (float) $this->minyak->fresh()->stok_jual);
        $this->assertSame(0, Penjualan::count());
        $this->assertStokKonsisten();

        $this->actingAs($this->toko['pemilik'])->get(route('pesanan.show', $p))
            ->assertSeeText('Pesanan dibatalkan. Stok tidak berubah.')
            ->assertSeeText('Alasan: Barang habis');

        $q = $this->pesanan(Pesanan::BARU, 'PSN-PJG1');
        $this->actingAs($this->toko['pemilik'])->post(route('pesanan.batal', $q), ['alasan' => str_repeat('a', 256)])
            ->assertSessionHasErrors(['alasan' => 'Alasan paling panjang 255 karakter.']);
        $this->assertSame(Pesanan::BARU, $q->fresh()->status);
    }

    public function test_dialog_batal_berisi_alasan_opsional(): void
    {
        $p = $this->pesanan();

        $this->actingAs($this->toko['pemilik'])->get(route('pesanan.show', $p))
            ->assertSee('id="dialog-batal-pesanan"', false)
            ->assertSeeText('Batalkan pesanan PSN-UJI1?')
            ->assertSeeText('(boleh kosong)')
            ->assertSee('action="'.route('pesanan.batal', $p).'"', false);
    }

    // ---------------------------------------------------------------- Akses, lencana, pemeriksaan

    public function test_pesanan_toko_lain_404_dan_tamu_ke_halaman_masuk(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, [], 10);
        $p = $this->buatPesanan($lain, [[$barangLain, 1]], Pesanan::SIAP, 'PSN-LAIN');

        $this->actingAs($this->toko['pemilik'])->get(route('pesanan.show', $p))->assertNotFound();
        foreach (['pesanan.proses', 'pesanan.siap', 'pesanan.selesai', 'pesanan.batal'] as $rute) {
            $this->actingAs($this->toko['pekerja'])->post(route($rute, $p))->assertNotFound();
        }
        $this->assertSame(Pesanan::SIAP, $p->fresh()->status);
        $this->actingAs($this->toko['pemilik'])->get('/pesanan?status=siap')->assertDontSeeText('PSN-LAIN');

        auth()->logout();
        $this->get('/pesanan')->assertRedirect('/masuk');
        $this->get('/pesanan/cek')->assertRedirect('/masuk');
    }

    public function test_lencana_menu_jumlah_pesanan_baru(): void
    {
        $this->pesanan(kode: 'PSN-B1');
        $this->pesanan(kode: 'PSN-B2');
        $this->pesanan(Pesanan::DIPROSES, 'PSN-D1');
        $lain = $this->buatToko();
        $this->buatPesanan($lain, [], Pesanan::BARU, 'PSN-LAIN');

        foreach (['pemilik', 'pekerja'] as $peran) {
            $this->actingAs($this->toko[$peran])->get('/jual')->assertSee('Pesanan online, 2 pesanan baru', false);
        }
    }

    public function test_endpoint_cek_pesanan_baru(): void
    {
        $this->pesanan(kode: 'PSN-B1');
        $terbaru = $this->pesanan(kode: 'PSN-B2');
        $this->pesanan(Pesanan::DIPROSES, 'PSN-D1');
        $lain = $this->buatToko();
        $this->buatPesanan($lain, [], Pesanan::BARU, 'PSN-LAIN');

        $html = $this->actingAs($this->toko['pemilik'])->get('/pesanan')->getContent();
        $this->assertStringContainsString('data-s-pesanan-cek="'.route('pesanan.cek').'" data-s-pesanan-terbaru="'.$terbaru->id.'"', $html);

        $this->actingAs($this->toko['pekerja'])->getJson('/pesanan/cek')
            ->assertOk()
            ->assertExactJson(['baru' => 2, 'terbaru' => $terbaru->id])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    // ---------------------------------------------------------------- Data barang: tampil di toko online

    public function test_data_barang_punya_centang_tampil_di_toko_online_bawaan_tidak_tercentang(): void
    {
        $this->actingAs($this->toko['pemilik'])->get(route('barang.create'))->assertOk()
            ->assertSeeInOrder(['Tampilkan di halaman Catat jual', 'Tampilkan di toko online'])
            ->assertSee('<input type="checkbox" name="tampil_online" value="1" >', false);

        $this->actingAs($this->toko['pemilik'])->get(route('barang.edit', $this->gula))
            ->assertSee('<input type="checkbox" name="tampil_online" value="1" checked>', false);
    }
}
