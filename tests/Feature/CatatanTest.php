<?php

namespace Tests\Feature;

use App\Models\Pengetahuan;
use App\Models\Scopes\TokoScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Catatan toko: SOP dan tanya jawab (layar/catatan-toko.md, tugas MIS 11, database.md tabel pengetahuan).
 * Judul dan isi di sini adalah data uji yang meniru data-contoh.md.
 */
class CatatanTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private Pengetahuan $menerima;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00'));
        $this->toko = $this->buatToko();
        $this->toko['pemilik']->update(['nama' => 'Pemilik toko']);

        $this->menerima = $this->catatan('sop', 'Stok', 'Menerima barang dari pemasok', 'barang-masuk', '2026-12-03', implode("\n", [
            'Dipakai setiap kali barang datang dari pemasok, supaya sisa stok di WarungKita sama dengan barang di rak.',
            '1. Cocokkan nama pemasok dan barang di nota dengan barang yang datang.',
            '2. Hitung jumlah per satuan beli (karton, dus, karung).',
            '3. Buka Barang masuk, salin isi nota.',
            '4. Barang rusak jangan ikut dicatat masuk. Catat di Retur dan penyesuaian, lalu kabari pemasok.',
            '5. Simpan nota kertas di map nota bulan berjalan.',
        ]));
        $this->catatan('sop', 'Stok', 'Hitung ulang stok mingguan', 'penyesuaian', '2026-11-30', 'Isi uji hitung ulang.');
        $this->catatan('sop', 'Pemasok', 'Retur barang rusak ke pemasok', 'penyesuaian', '2026-11-28', 'Isi uji retur ke pemasok.');
        $this->catatan('sop', 'Pesanan online', 'Memproses pesanan online', 'pesanan', '2026-12-05', 'Isi uji pesanan online.');
        $this->catatan('faq', 'Kasir', 'Pembeli minta barang yang tercatat habis', 'jual', '2026-12-02', 'Cek rak dulu.');
        $this->catatan('faq', 'Kasir', 'Salah mencatat penjualan', 'jual', '2026-12-01', 'Batalkan penjualan itu.');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function catatan(string $jenis, string $kategori, string $judul, ?string $layar, string $tanggal, string $isi, ?array $toko = null): Pengetahuan
    {
        $toko ??= $this->toko;
        Carbon::setTestNow(Carbon::parse($tanggal.' 16:00'));
        $c = Pengetahuan::withoutGlobalScope(TokoScope::class)->create([
            'toko_id' => $toko['toko']->id, 'jenis' => $jenis, 'kategori' => $kategori, 'judul' => $judul,
            'isi' => $isi, 'terkait_layar' => $layar, 'dibuat_oleh' => $toko['pemilik']->id,
        ]);
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00'));

        return $c;
    }

    private function isian(array $ganti = []): array
    {
        return array_merge([
            'jenis' => 'sop',
            'kategori' => 'Stok',
            'terkait_layar' => 'barang-masuk',
            'judul' => 'Menutup toko',
            'isi' => "Dipakai setiap malam.\n1. Hitung uang di laci.\n2. Kunci pintu.",
        ], $ganti);
    }

    // ---------------------------------------------------------------- Daftar dan baca

    public function test_pemilik_melihat_daftar_penyaring_dan_panel_baca(): void
    {
        $this->actingAs($this->toko['pemilik'])->get('/catatan')->assertOk()
            ->assertSeeText('Catatan toko')
            ->assertSeeText('SOP dan tanya jawab toko. Pemilik menulis, pekerja bisa membaca dan mencari.')
            ->assertSeeText('Tulis catatan')
            ->assertSee('placeholder="Cari catatan, mis. retur"', false)
            ->assertSeeInOrder(['Semua', '<em class="s-segmen__angka">6</em>', 'SOP', '<em class="s-segmen__angka">4</em>',
                'Tanya jawab', '<em class="s-segmen__angka">2</em>'], false)
            // Chip kategori dari data, urutan kemunculan pertama.
            ->assertSeeInOrder(['Semua kategori', 'Stok', 'Pemasok', 'Pesanan online', 'Kasir'])
            // Daftar: ikon mengikuti layar terkait; tanya jawab memakai "question".
            ->assertSeeInOrder(['ph-tray-arrow-down', 'Menerima barang dari pemasok', 'SOP', 'Stok', 'Diubah 3 Des',
                'ph-arrow-counter-clockwise', 'Hitung ulang stok mingguan', 'Diubah 30 Nov',
                'ph-question', 'Pembeli minta barang yang tercatat habis', 'Tanya jawab', 'Kasir', 'Diubah 2 Des'], false)
            // Panel baca catatan pertama.
            ->assertSeeText('Ditulis Pemilik toko. Diubah 3 Des 2026.')
            ->assertSeeText('Dipakai setiap kali barang datang dari pemasok, supaya sisa stok di WarungKita sama dengan barang di rak.')
            ->assertSeeInOrder(['<li value="1">', 'Cocokkan nama pemasok', '<li value="2">', '<li value="5">', 'Simpan nota kertas'], false)
            ->assertSee('<span>Buka </span><b>Barang masuk</b><span>, salin isi nota.</span>', false)
            ->assertSee('<b>Retur dan penyesuaian</b>', false)
            ->assertSeeText('Terkait layar:')
            ->assertSee('href="'.route('barang-masuk').'" class="s-catatan-baca__layar"', false)
            ->assertSee('href="'.route('catatan.edit', $this->menerima).'"', false);
    }

    public function test_pekerja_hanya_membaca_dan_mencari(): void
    {
        $this->actingAs($this->toko['pekerja'])->get('/catatan')->assertOk()
            ->assertSeeText('SOP dan tanya jawab dari pemilik toko.')
            ->assertDontSeeText('Tulis catatan')
            ->assertDontSee(route('catatan.edit', $this->menerima), false)
            // Barang masuk khusus pemilik: nama tanpa tautan.
            ->assertSeeText('Barang masuk (khusus pemilik).')
            ->assertDontSee('href="'.route('barang-masuk').'" class="s-catatan-baca__layar"', false);

        $faq = Pengetahuan::where('judul', 'Salah mencatat penjualan')->first();
        $this->actingAs($this->toko['pekerja'])->get(route('catatan.show', $faq))->assertOk()
            ->assertSee('href="'.route('jual').'" class="s-catatan-baca__layar"', false);

        $this->actingAs($this->toko['pekerja'])->get('/catatan?q=retur')->assertOk()->assertSeeText('Retur barang rusak ke pemasok');
    }

    public function test_halaman_baca_untuk_hp_dan_saringan_ikut_di_tautan(): void
    {
        $faq = Pengetahuan::where('judul', 'Salah mencatat penjualan')->first();

        $this->actingAs($this->toko['pemilik'])->get(route('catatan.show', ['pengetahuan' => $faq, 'jenis' => 'faq']))->assertOk()
            ->assertSee('s-catatan--baca', false)
            ->assertSeeText('Catatan')
            ->assertSee('href="'.route('catatan.index', ['jenis' => 'faq']).'"', false)
            ->assertSee('class="s-catatan-item is-terpilih"', false)
            ->assertSeeText('Batalkan penjualan itu.')
            ->assertDontSeeText('Menerima barang dari pemasok'); // daftar tersaring Tanya jawab
    }

    public function test_saring_jenis_dan_kategori_dengan_angka_mengikuti_saringan(): void
    {
        $this->actingAs($this->toko['pemilik'])->get('/catatan?jenis=faq')->assertOk()
            ->assertSeeText('Pembeli minta barang yang tercatat habis')
            ->assertSeeText('Salah mencatat penjualan')
            ->assertDontSeeText('Hitung ulang stok mingguan');

        $respons = $this->actingAs($this->toko['pemilik'])->get('/catatan?kategori=Stok')->assertOk();
        $this->assertSame(['Menerima barang dari pemasok', 'Hitung ulang stok mingguan'], $respons->viewData('daftar')->pluck('judul')->all());
        $this->assertSame(['semua' => 2, 'sop' => 2, 'faq' => 0], $respons->viewData('angka'));

        $this->assertSame([], $this->actingAs($this->toko['pemilik'])->get('/catatan?kategori=Stok&jenis=faq')->viewData('daftar')->all());

        // Jenis tidak dikenal diabaikan.
        $this->assertCount(6, $this->actingAs($this->toko['pemilik'])->get('/catatan?jenis=lain')->viewData('daftar'));
    }

    // ---------------------------------------------------------------- Cari

    public function test_cari_di_judul_dan_isi(): void
    {
        $judul = fn (string $q) => $this->actingAs($this->toko['pekerja'])->get('/catatan?q='.urlencode($q))->viewData('daftar')->pluck('judul')->all();

        $this->assertSame(['Retur barang rusak ke pemasok'], $judul('retur barang'));
        $this->assertSame(['Menerima barang dari pemasok'], $judul('map nota'));       // di isi
        $this->assertSame(['Pembeli minta barang yang tercatat habis'], $judul('CEK RAK')); // tidak peka huruf besar
    }

    public function test_cari_membaca_persen_garis_bawah_dan_garis_miring_sebagai_huruf_biasa(): void
    {
        $this->catatan('faq', 'Kasir', 'Diskon 10% untuk pelanggan tetap', null, '2026-12-06', 'Isi uji.');
        $this->catatan('faq', 'Kasir', 'Kode rak_A', null, '2026-12-06', 'Isi uji.');
        $this->catatan('faq', 'Kasir', 'Jalur C:\\gudang', null, '2026-12-06', 'Isi uji.');

        $judul = fn (string $q) => $this->actingAs($this->toko['pemilik'])->get('/catatan?q='.urlencode($q))->viewData('daftar')->pluck('judul')->all();

        $this->assertSame(['Diskon 10% untuk pelanggan tetap'], $judul('%'));
        $this->assertSame(['Diskon 10% untuk pelanggan tetap'], $judul('10%'));
        $this->assertSame(['Kode rak_A'], $judul('_'));
        $this->assertSame(['Jalur C:\\gudang'], $judul('\\'));
        $this->assertSame([], $judul('%_%'));
    }

    public function test_hasil_kosong_memakai_kalimat_desain_dan_kata_di_escape(): void
    {
        $this->actingAs($this->toko['pemilik'])->get('/catatan?q='.urlencode('<b>tidak ada</b>'))->assertOk()
            ->assertSeeText('Tidak ada catatan yang cocok dengan "<b>tidak ada</b>". Coba kata lain atau lihat semua catatan.')
            ->assertDontSee('<b>tidak ada</b>', false)
            ->assertSee('value="&lt;b&gt;tidak ada&lt;/b&gt;"', false)
            ->assertSee('href="'.route('catatan.index').'">lihat semua catatan</a>', false);
    }

    public function test_keadaan_kosong_pemilik_dan_pekerja(): void
    {
        Pengetahuan::query()->delete();

        $this->actingAs($this->toko['pemilik'])->get('/catatan')
            ->assertSeeText('Belum ada catatan')
            ->assertSeeText('Tulis langkah kerja yang sering ditanyakan pekerja, mis. cara menerima barang dari pemasok.');
        $this->actingAs($this->toko['pekerja'])->get('/catatan')->assertSeeText('Pemilik toko belum menulis catatan.');
    }

    // ---------------------------------------------------------------- Tulis, ubah, hapus

    public function test_pemilik_menulis_catatan(): void
    {
        $this->actingAs($this->toko['pemilik'])->get(route('catatan.create'))->assertOk()
            ->assertSeeText('Tulis catatan')
            ->assertSeeText('Catatan langsung bisa dibaca semua pekerja toko ini.')
            ->assertSeeInOrder(['Jenis', 'SOP (langkah kerja)', 'Tanya jawab', 'Kategori', 'Pilih atau ketik kategori baru.',
                'Terkait layar', '(boleh kosong)', 'Judul', 'Isi', 'Tulis satu langkah per baris. Pekerja membaca catatan ini dari HP.',
                'Batal', 'Simpan catatan'])
            ->assertSee('data-format="kalimat"', false);

        $this->actingAs($this->toko['pemilik'])->post(route('catatan.store'), $this->isian())
            ->assertSessionHas('catatan_kabar', 'Catatan disimpan. Pekerja sudah bisa membacanya.');

        $c = Pengetahuan::where('judul', 'Menutup toko')->sole();
        $this->assertSame([$this->toko['toko']->id, 'sop', 'Stok', 'barang-masuk', $this->toko['pemilik']->id, null],
            [$c->toko_id, $c->jenis, $c->kategori, $c->terkait_layar, $c->dibuat_oleh, $c->diubah_oleh]);
        $this->assertSame("Dipakai setiap malam.\n1. Hitung uang di laci.\n2. Kunci pintu.", $c->isi);
    }

    public function test_kategori_baru_dibuat_di_toko_ini_dan_yang_lama_dipakai_ulang(): void
    {
        $lain = $this->buatToko();
        $this->catatan('sop', 'Gudang lain', 'Catatan toko lain', null, '2026-12-06', 'Isi.', $lain);

        $this->actingAs($this->toko['pemilik'])->post(route('catatan.store'), $this->isian(['kategori' => '  barang   rusak ', 'judul' => 'A']));
        $this->actingAs($this->toko['pemilik'])->post(route('catatan.store'), $this->isian(['kategori' => 'kasir', 'judul' => 'B']));
        $this->actingAs($this->toko['pemilik'])->post(route('catatan.store'), $this->isian(['kategori' => 'gudang lain', 'judul' => 'C']));

        $this->assertSame(['A' => 'Barang rusak', 'B' => 'Kasir', 'C' => 'Gudang lain'],
            Pengetahuan::whereIn('judul', ['A', 'B', 'C'])->orderBy('judul')->pluck('kategori', 'judul')->all());
        $this->assertSame($this->toko['toko']->id, Pengetahuan::where('judul', 'C')->value('toko_id'));

        $this->actingAs($this->toko['pemilik'])->get('/catatan')
            ->assertSeeInOrder(['Semua kategori', 'Stok', 'Pemasok', 'Pesanan online', 'Kasir', 'Barang rusak', 'Gudang lain']);
        $this->actingAs($this->toko['pemilik'])->get(route('catatan.create'))->assertSee('data-nilai="Barang rusak"', false);
    }

    public function test_validasi_tidak_menyimpan_apa_pun(): void
    {
        $kasus = [
            [['jenis' => 'lain'], 'jenis', 'Pilih SOP atau Tanya jawab.'],
            [['kategori' => ''], 'kategori', 'Pilih atau ketik kategori.'],
            [['kategori' => str_repeat('a', 41)], 'kategori', 'Kategori paling panjang 40 karakter.'],
            [['terkait_layar' => 'catatan'], 'terkait_layar', 'Pilih layar dari daftar.'],
            [['judul' => '  '], 'judul', 'Isi judul catatan.'],
            [['judul' => str_repeat('a', 161)], 'judul', 'Judul paling panjang 160 karakter.'],
            [['isi' => ''], 'isi', 'Isi catatan belum ditulis.'],
            [['isi' => str_repeat('a', 10001)], 'isi', 'Isi catatan paling panjang 10.000 karakter.'],
        ];

        foreach ($kasus as [$ganti, $kolom, $pesan]) {
            $this->actingAs($this->toko['pemilik'])->from(route('catatan.create'))->post(route('catatan.store'), $this->isian($ganti))
                ->assertRedirect(route('catatan.create'))
                ->assertSessionHasErrors([$kolom => $pesan]);
        }

        $this->assertSame(6, Pengetahuan::count());
    }

    public function test_pemilik_mengubah_dan_pengubah_tercatat(): void
    {
        $this->toko['pekerja']->update(['peran' => 'pemilik', 'nama' => 'Pemilik kedua']);

        $this->actingAs($this->toko['pemilik'])->get(route('catatan.edit', $this->menerima))->assertOk()
            ->assertSeeText('Ubah catatan')
            ->assertSee('value="Menerima barang dari pemasok"', false)
            ->assertSeeText('Hapus catatan');

        $this->actingAs($this->toko['pekerja']->fresh())->put(route('catatan.update', $this->menerima), $this->isian(['judul' => 'Menerima barang (baru)', 'terkait_layar' => '']))
            ->assertRedirect(route('catatan.show', $this->menerima))
            ->assertSessionHas('catatan_kabar', 'Perubahan catatan disimpan.');

        $c = $this->menerima->fresh();
        $this->assertSame(['Menerima barang (baru)', null, $this->toko['pemilik']->id, $this->toko['pekerja']->id],
            [$c->judul, $c->terkait_layar, $c->dibuat_oleh, $c->diubah_oleh]);

        $this->actingAs($this->toko['pemilik'])->get(route('catatan.show', $c))
            ->assertSeeText('Ditulis Pemilik toko. Diubah Pemilik kedua, 7 Des 2026.')
            ->assertDontSeeText('Terkait layar:');
    }

    public function test_pemilik_menghapus_dengan_konfirmasi(): void
    {
        $this->actingAs($this->toko['pemilik'])->get(route('catatan.edit', $this->menerima))
            ->assertSee('id="dialog-hapus-catatan"', false)
            ->assertSeeText('Hapus catatan ini?')
            ->assertSee('action="'.route('catatan.destroy', $this->menerima).'"', false);

        $this->actingAs($this->toko['pemilik'])->delete(route('catatan.destroy', $this->menerima))
            ->assertRedirect(route('catatan.index'))
            ->assertSessionHas('catatan_kabar', 'Catatan "Menerima barang dari pemasok" dihapus.');
        $this->assertNull(Pengetahuan::find($this->menerima->id));
        $this->assertSame(5, Pengetahuan::count());
    }

    public function test_pekerja_ditolak_403_untuk_tulis_ubah_hapus(): void
    {
        $pekerja = $this->toko['pekerja'];

        $this->actingAs($pekerja)->get(route('catatan.create'))->assertForbidden();
        $this->actingAs($pekerja)->post(route('catatan.store'), $this->isian())->assertForbidden();
        $this->actingAs($pekerja)->get(route('catatan.edit', $this->menerima))->assertForbidden();
        $this->actingAs($pekerja)->put(route('catatan.update', $this->menerima), $this->isian(['judul' => 'Diubah pekerja']))->assertForbidden();
        $this->actingAs($pekerja)->delete(route('catatan.destroy', $this->menerima))->assertForbidden();

        $this->assertSame(6, Pengetahuan::count());
        $this->assertSame('Menerima barang dari pemasok', $this->menerima->fresh()->judul);
    }

    // ---------------------------------------------------------------- Keamanan

    public function test_isi_berisi_tag_html_tampil_sebagai_teks(): void
    {
        $c = $this->catatan('faq', 'Kasir', '<img src=x onerror=alert(1)>', null, '2026-12-06',
            "<script>alert('isi')</script>\n1. <b>tebal</b> di Barang masuk");

        $html = $this->actingAs($this->toko['pekerja'])->get(route('catatan.show', $c))->assertOk()->getContent();

        $this->assertStringNotContainsString("<script>alert('isi')</script>", $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringNotContainsString('<b>tebal</b>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&#039;isi&#039;)&lt;/script&gt;', $html);
        $this->assertStringContainsString('<span>&lt;b&gt;tebal&lt;/b&gt; di </span><b>Barang masuk</b>', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);

        // Tersimpan apa adanya (teks biasa), tidak dibersihkan atau diubah.
        $this->assertStringStartsWith('<script>', $c->fresh()->isi);
    }

    public function test_catatan_toko_lain_404(): void
    {
        $lain = $this->buatToko();
        $asing = $this->catatan('sop', 'Rahasia', 'Catatan toko lain', null, '2026-12-06', 'Isi toko lain.', $lain);

        $this->actingAs($this->toko['pekerja'])->get(route('catatan.show', $asing))->assertNotFound();
        $this->actingAs($this->toko['pemilik'])->get(route('catatan.edit', $asing))->assertNotFound();
        $this->actingAs($this->toko['pemilik'])->put(route('catatan.update', $asing), $this->isian())->assertNotFound();
        $this->actingAs($this->toko['pemilik'])->delete(route('catatan.destroy', $asing))->assertNotFound();

        $this->actingAs($this->toko['pemilik'])->get('/catatan?q=toko+lain')->assertDontSeeText('Catatan toko lain');
        $this->actingAs($this->toko['pemilik'])->get('/catatan')->assertDontSeeText('Rahasia');
        $this->assertSame('Catatan toko lain', $asing->fresh()->judul);
    }

    public function test_tombol_bantuan_di_top_bar_menuju_catatan_toko(): void
    {
        foreach (['pemilik', 'pekerja'] as $peran) {
            $this->actingAs($this->toko[$peran])->get('/stok')
                ->assertSee('href="'.route('catatan.index').'" class="s-btn s-btn--icon s-btn--bulat d-none d-md-inline-flex" aria-label="Bantuan: catatan toko"', false);
        }
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/catatan')->assertRedirect('/masuk');
        $this->get(route('catatan.show', $this->menerima))->assertRedirect('/masuk');
    }
}
