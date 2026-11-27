<?php

namespace Tests\Feature;

use App\Exceptions\AturanStokException;
use App\Models\Barang;
use App\Models\ItemNotaMasuk;
use App\Models\NotaMasuk;
use App\Models\Pemasok;
use App\Models\RiwayatStok;
use App\Models\Satuan;
use App\Models\Scopes\TokoScope;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Layar Barang masuk (layar/barang-masuk.md, database.md "Simpan barang masuk"). */
class BarangMasukTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    private array $toko;

    private Barang $minyak;

    private Barang $air;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:00'));

        $this->toko = $this->buatToko();
        // Seperti data-contoh.md: minyak goreng isi 12 botol per karton, air mineral 24 botol per dus.
        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 36);
        $this->air = $this->buatBarang($this->toko, [
            'nama' => 'Air mineral', 'satuan_beli_id' => $this->toko['satuan']['dus']->id,
            'isi_per_satuan_beli' => 24, 'harga_jual' => 4_000, 'batas_pesan' => 3,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Isian seperti nota contoh: 5 karton minyak goreng @Rp195.000, 5 dus air mineral @Rp35.000. */
    private function notaContoh(array $ubah = []): array
    {
        return array_replace_recursive([
            'pemasok' => (string) $this->toko['pemasok']->id,
            'nomor_nota' => '',
            'tanggal' => '07/12/2026',
            'item' => [
                ['barang_id' => $this->minyak->id, 'jumlah' => '5', 'satuan' => (string) $this->toko['satuan']['karton']->id, 'harga' => 'Rp195.000'],
                ['barang_id' => $this->air->id, 'jumlah' => '5', 'satuan' => (string) $this->toko['satuan']['dus']->id, 'harga' => 'Rp35.000'],
            ],
        ], $ubah);
    }

    private function simpan(array $data)
    {
        return $this->actingAs($this->toko['pemilik'])->from(route('barang-masuk'))->post(route('barang-masuk.simpan'), $data);
    }

    private function assertTidakAdaYangTersimpan(): void
    {
        $this->assertSame(0, NotaMasuk::withoutGlobalScope(TokoScope::class)->count());
        $this->assertSame(0, ItemNotaMasuk::count());
        $this->assertSame('36.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame('0.000', $this->air->fresh()->stok_jual);
        $this->assertSame(0, RiwayatStok::where('jenis', 'masuk')->count());
    }

    // ---------------------------------------------------------------- Peran

    public function test_pemilik_melihat_layar_barang_masuk(): void
    {
        $this->actingAs($this->toko['pemilik'])->get(route('barang-masuk'))
            ->assertOk()
            ->assertSeeText('Salin isi nota pemasok. Satuan beli diubah ke satuan jual otomatis.')
            ->assertSeeText('Nota pemasok')
            ->assertSeeText('Barang di nota')
            ->assertSeeText('Tambah baris')
            ->assertSeeText('Ringkasan')
            ->assertSeeText('Simpan barang masuk')
            ->assertSee('placeholder="Boleh dikosongkan"', false)
            ->assertSee('value="07/12/2026"', false) // tanggal bawaan hari ini
            ->assertSee('Pemasok uji')
            ->assertSee('Minyak goreng')
            ->assertSee('data-s-masuk-hapus', false);
    }

    public function test_pekerja_ditolak_403_untuk_melihat_dan_menyimpan(): void
    {
        $this->actingAs($this->toko['pekerja'])->get(route('barang-masuk'))->assertForbidden();
        $this->actingAs($this->toko['pekerja'])->post(route('barang-masuk.simpan'), $this->notaContoh())->assertForbidden();

        $this->assertTidakAdaYangTersimpan();
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->post(route('barang-masuk.simpan'), $this->notaContoh())->assertRedirect(route('masuk'));
        $this->assertTidakAdaYangTersimpan();
    }

    // ---------------------------------------------------------------- Simpan dan stok

    public function test_simpan_nota_contoh_mengubah_satuan_beli_ke_satuan_jual_dan_menambah_stok(): void
    {
        $this->simpan($this->notaContoh())
            ->assertRedirect(route('barang-masuk'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('masuk_disimpan', [
                'pemasok' => 'Pemasok uji', 'pemasok_baru' => false, 'total' => 'Rp1.150.000', 'barang' => 2,
            ]);

        $nota = NotaMasuk::sole();
        $this->assertSame($this->toko['toko']->id, $nota->toko_id);
        $this->assertSame($this->toko['pemasok']->id, $nota->pemasok_id);
        $this->assertSame($this->toko['pemilik']->id, $nota->dicatat_oleh);
        $this->assertNull($nota->nomor_nota);
        $this->assertSame('2026-12-07', $nota->tanggal->toDateString());
        $this->assertSame(1_150_000, (int) $nota->total);

        $item = $nota->item()->orderBy('id')->get();
        $this->assertSame(['5.000', '5.000'], $item->pluck('jumlah')->all());
        $this->assertSame(['60.000', '120.000'], $item->pluck('jumlah_jual')->all());
        $this->assertSame([195_000, 35_000], $item->pluck('harga_satuan')->map(fn ($h) => (int) $h)->all());
        $this->assertSame([975_000, 175_000], $item->pluck('subtotal')->map(fn ($h) => (int) $h)->all());

        // 36 + 60 botol; 0 + 120 botol.
        $this->assertSame('96.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame('120.000', $this->air->fresh()->stok_jual);

        $riwayat = RiwayatStok::where('jenis', 'masuk')->orderBy('id')->get();
        $this->assertCount(2, $riwayat);
        $this->assertSame(['Masuk dari Pemasok uji', 'Masuk dari Pemasok uji'], $riwayat->pluck('keterangan')->all());
        $this->assertSame(['60.000', '120.000'], $riwayat->pluck('perubahan')->all());
        $this->assertSame(['96.000', '120.000'], $riwayat->pluck('sisa_setelah')->all());
        $this->assertSame(['item_nota_masuk'], $riwayat->pluck('sumber_tipe')->unique()->values()->all());
        $this->assertSame($item->pluck('id')->all(), $riwayat->pluck('sumber_id')->all());
        $this->assertSame([$this->toko['pemilik']->id], $riwayat->pluck('pengguna_id')->unique()->values()->all());

        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_pesan_berhasil_tampil_setelah_simpan(): void
    {
        $this->simpan($this->notaContoh(['nomor_nota' => 'INV-0042']));
        $this->assertSame('INV-0042', NotaMasuk::sole()->nomor_nota);

        $this->actingAs($this->toko['pemilik'])->get(route('barang-masuk'))
            ->assertSeeText('Barang masuk dari Pemasok uji disimpan, total Rp1.150.000.')
            ->assertSeeText('Stok 2 barang sudah bertambah.')
            ->assertDontSeeText('Nomor WhatsApp pemasok baru');
    }

    public function test_jumlah_dalam_satuan_jual_dipakai_apa_adanya(): void
    {
        $this->simpan($this->notaContoh(['item' => [
            ['satuan' => (string) $this->toko['satuan']['botol']->id, 'jumlah' => '7', 'harga' => '16000'],
            ['satuan' => (string) $this->toko['satuan']['botol']->id, 'jumlah' => '24', 'harga' => '1500'],
        ]]))->assertSessionHasNoErrors();

        $this->assertSame('43.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame('24.000', $this->air->fresh()->stok_jual);
        $this->assertSame(16_000 * 7 + 1_500 * 24, (int) NotaMasuk::sole()->total);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_isian_gaya_hp_dirapikan_nama_satuan_koma_dan_rupiah(): void
    {
        // Satuan dikirim sebagai nama (teks combobox), jumlah "1,5", harga "Rp 195.000".
        $this->simpan($this->notaContoh(['item' => [
            ['satuan' => 'Karton', 'jumlah' => '1,5', 'harga' => 'Rp 195.000'],
            ['satuan' => 'dus', 'jumlah' => ' 2 ', 'harga' => '0'],
        ]]))->assertSessionHasNoErrors();

        $item = ItemNotaMasuk::orderBy('id')->get();
        $this->assertSame(['1.500', '2.000'], $item->pluck('jumlah')->all());
        $this->assertSame(['18.000', '48.000'], $item->pluck('jumlah_jual')->all());
        $this->assertSame([292_500, 0], $item->pluck('subtotal')->map(fn ($h) => (int) $h)->all());
        $this->assertSame($this->toko['satuan']['karton']->id, $item[0]->satuan_id);
        $this->assertSame('54.000', $this->minyak->fresh()->stok_jual);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_barang_yang_sama_dua_baris_dijumlahkan(): void
    {
        $this->simpan($this->notaContoh(['item' => [
            1 => ['barang_id' => $this->minyak->id, 'satuan' => (string) $this->toko['satuan']['botol']->id, 'jumlah' => '4', 'harga' => '16000'],
        ]]))->assertSessionHasNoErrors();

        $this->assertSame('100.000', $this->minyak->fresh()->stok_jual); // 36 + 60 + 4
        $this->assertSame(2, RiwayatStok::where('barang_id', $this->minyak->id)->where('jenis', 'masuk')->count());
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_baris_yang_dihapus_di_peramban_tidak_berurutan_tetap_tersimpan(): void
    {
        // Baris 0 dihapus di peramban, yang tersisa berindeks 1 dan 3.
        $data = $this->notaContoh();
        $data['item'] = [1 => $data['item'][0], 3 => $data['item'][1]];

        $this->simpan($data)->assertSessionHasNoErrors();
        $this->assertSame(2, ItemNotaMasuk::count());
    }

    // ---------------------------------------------------------------- Pemasok baru

    public function test_pemasok_baru_toko_sinar_dibuat_di_toko_ini(): void
    {
        $this->simpan($this->notaContoh(['pemasok' => 'Toko Sinar']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('masuk_disimpan.pemasok_baru', true);

        $sinar = Pemasok::withoutGlobalScope(TokoScope::class)->where('nama', 'Toko Sinar')->sole();
        $this->assertSame($this->toko['toko']->id, $sinar->toko_id);
        $this->assertNull($sinar->no_whatsapp);
        $this->assertSame($sinar->id, NotaMasuk::sole()->pemasok_id);
        $this->assertSame(['Masuk dari Toko Sinar'], RiwayatStok::where('jenis', 'masuk')->pluck('keterangan')->unique()->values()->all());

        $this->actingAs($this->toko['pemilik'])->get(route('barang-masuk'))
            ->assertSeeText('Nomor WhatsApp pemasok baru bisa dilengkapi di halaman Pemasok.')
            ->assertSee('Toko Sinar'); // langsung ada di daftar pemasok
    }

    public function test_nama_pemasok_yang_sudah_ada_dipakai_ulang_tanpa_duplikat(): void
    {
        $this->simpan($this->notaContoh(['pemasok' => '  pemasok   UJI ']))->assertSessionHasNoErrors();

        $this->assertSame(1, Pemasok::count());
        $this->assertSame($this->toko['pemasok']->id, NotaMasuk::sole()->pemasok_id);
    }

    public function test_pemasok_baru_tidak_dibuat_bila_simpan_gagal(): void
    {
        // Transaksi yang sama: gagal di tengah, pemasok baru ikut dibatalkan.
        try {
            app(StokService::class)->simpanBarangMasuk($this->toko['pemilik'], 'Toko Sinar', now(), null, [
                ['barang_id' => $this->minyak->id, 'satuan_id' => $this->toko['satuan']['karton']->id, 'jumlah' => 5, 'harga_satuan' => 0],
                ['barang_id' => $this->air->id, 'satuan_id' => $this->toko['satuan']['karung']->id, 'jumlah' => 1, 'harga_satuan' => 0],
            ]);
            $this->fail('Satuan karung untuk air mineral seharusnya ditolak.');
        } catch (AturanStokException) {
        }

        $this->assertSame(0, Pemasok::where('nama', 'Toko Sinar')->count());
        $this->assertTidakAdaYangTersimpan();
    }

    // ---------------------------------------------------------------- Validasi

    public function test_minimal_satu_baris(): void
    {
        $data = $this->notaContoh();
        unset($data['item']);
        $this->simpan($data)->assertSessionHasErrors(['item' => 'Isi paling sedikit satu barang.']);

        $data['item'] = [];
        $this->simpan($data)->assertSessionHasErrors(['item' => 'Isi paling sedikit satu barang.']);

        $this->assertTidakAdaYangTersimpan();
    }

    public function test_jumlah_harus_lebih_dari_nol(): void
    {
        foreach (['0', '-1', '', 'lima', '1.2345'] as $jumlah) {
            $this->simpan($this->notaContoh(['item' => [['jumlah' => $jumlah]]]))
                ->assertSessionHasErrors(['item.0.jumlah' => 'Jumlah harus lebih dari 0, paling banyak 3 angka desimal.']);
        }

        $this->assertTidakAdaYangTersimpan();
    }

    public function test_harga_harus_nol_atau_lebih(): void
    {
        foreach (['-5', 'Rp-5.000', '12,5', 'gratis'] as $harga) {
            $this->simpan($this->notaContoh(['item' => [['harga' => $harga]]]))
                ->assertSessionHasErrors('item.0.harga');
        }
        $this->simpan($this->notaContoh(['item' => [['harga' => '']]]))
            ->assertSessionHasErrors(['item.0.harga' => 'Isi harga. Tulis 0 bila barang ini gratis.']);

        $this->assertTidakAdaYangTersimpan();

        $this->simpan($this->notaContoh(['item' => [['harga' => '0']]]))->assertSessionHasNoErrors();
        $this->assertSame(175_000, (int) NotaMasuk::sole()->total);
    }

    public function test_pemasok_dan_tanggal_wajib_dan_tanggal_berformat_hari_bulan_tahun(): void
    {
        $this->simpan($this->notaContoh(['pemasok' => '']))->assertSessionHasErrors('pemasok');
        $this->simpan($this->notaContoh(['tanggal' => '']))->assertSessionHasErrors('tanggal');
        $this->simpan($this->notaContoh(['tanggal' => '2026-12-07']))
            ->assertSessionHasErrors(['tanggal' => 'Tulis tanggal sebagai hari/bulan/tahun, contoh 07/12/2026.']);
        $this->simpan($this->notaContoh(['tanggal' => '31/02/2026']))->assertSessionHasErrors('tanggal');
        $this->simpan($this->notaContoh(['tanggal' => '08/12/2026']))
            ->assertSessionHasErrors(['tanggal' => 'Tanggal nota tidak boleh setelah hari ini.']);
        $this->simpan($this->notaContoh(['nomor_nota' => str_repeat('9', 61)]))->assertSessionHasErrors('nomor_nota');

        $this->assertTidakAdaYangTersimpan();
    }

    public function test_satuan_yang_tidak_bisa_diubah_ditolak(): void
    {
        // dus adalah satuan toko ini, tetapi bukan satuan beli atau jual minyak goreng.
        $this->simpan($this->notaContoh(['item' => [['satuan' => (string) $this->toko['satuan']['dus']->id]]]))
            ->assertSessionHasErrors(['item.0.satuan' => 'Satuan dus tidak bisa diubah ke botol. Pilih karton atau botol.']);

        // Satuan baru dari "Tambah satuan" tidak punya isi per satuan: ditolak dan tidak dibuat.
        $this->simpan($this->notaContoh(['item' => [['satuan' => 'Lusin']]]))
            ->assertSessionHasErrors(['item.0.satuan' => 'Satuan "lusin" tidak bisa diubah ke botol. Pilih karton atau botol.']);
        $this->assertSame(0, Satuan::where('nama', 'lusin')->count());

        $this->simpan($this->notaContoh(['item' => [['satuan' => '']]]))->assertSessionHasErrors(['item.0.satuan' => 'Pilih satuan.']);

        $this->assertTidakAdaYangTersimpan();
    }

    public function test_barang_pemasok_dan_satuan_toko_lain_ditolak(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, ['nama' => 'Barang toko lain'], 10);

        $this->simpan($this->notaContoh(['item' => [['barang_id' => $barangLain->id]]]))
            ->assertSessionHasErrors(['item.0.barang_id' => 'Barang ini tidak ada di toko Anda. Pilih dari daftar.']);

        $this->simpan($this->notaContoh(['pemasok' => (string) $lain['pemasok']->id]))
            ->assertSessionHasErrors(['pemasok' => 'Pemasok ini tidak ada di toko Anda. Pilih dari daftar atau ketik nama baru.']);

        $this->simpan($this->notaContoh(['item' => [['satuan' => (string) $lain['satuan']['karton']->id]]]))
            ->assertSessionHasErrors('item.0.satuan');

        $this->assertTidakAdaYangTersimpan();
        $this->assertSame('10.000', $barangLain->fresh()->stok_jual);
        $this->assertSame(0, Pemasok::withoutGlobalScope(TokoScope::class)->where('toko_id', $this->toko['toko']->id)->where('nama', (string) $lain['pemasok']->id)->count());
        $this->assertStokKonsisten();
    }

    public function test_barang_yang_dihapus_ditolak(): void
    {
        $this->air->delete();

        $this->simpan($this->notaContoh())->assertSessionHasErrors('item.1.barang_id');
        $this->assertTidakAdaYangTersimpan();
    }

    public function test_isian_lama_tampil_kembali_setelah_gagal_validasi(): void
    {
        // Tanpa assertSessionHasErrors di sini: pemeriksaan sesi di TestResponse mengosongkan galat
        // untuk permintaan berikutnya. Galatnya diperiksa lewat halaman yang tampil.
        $this->simpan($this->notaContoh(['pemasok' => 'Toko Sinar', 'item' => [1 => ['jumlah' => '0']]]))
            ->assertRedirect(route('barang-masuk'));

        $this->actingAs($this->toko['pemilik'])->get(route('barang-masuk'))
            ->assertOk()
            ->assertSee('value="Toko Sinar"', false) // pemasok baru yang belum tersimpan tetap terpilih
            ->assertSee('name="item[1][jumlah]"', false)
            ->assertSee('value="Rp35.000"', false)
            ->assertSeeText('Jumlah harus lebih dari 0, paling banyak 3 angka desimal.');
        $this->assertSame(0, Pemasok::where('nama', 'Toko Sinar')->count());
    }

    public function test_pilihan_satuan_hanya_satuan_beli_dan_jual_barang_di_baris_itu(): void
    {
        // Baris dengan barang (isian lama setelah gagal validasi): satuan beli dulu, lalu satuan jual.
        $this->simpan($this->notaContoh(['item' => [1 => ['jumlah' => '0']]]))->assertRedirect(route('barang-masuk'));

        $html = $this->actingAs($this->toko['pemilik'])->get(route('barang-masuk'))->assertOk()->getContent();

        $this->assertSame(['karton', 'botol'], $this->pilihanCombobox($html, 'combo-item-0-satuan'));
        $this->assertSame(['dus', 'botol'], $this->pilihanCombobox($html, 'combo-item-1-satuan'));
        // Baris baru dari "Tambah baris" belum punya barang, jadi belum ada pilihan satuan.
        $this->assertSame([], $this->pilihanCombobox($html, 'combo-item-__i__-satuan'));
        $this->assertStringContainsString('data-kosong-tanpa-opsi="Pilih barang dulu."', $html);
        // Tidak ada "Tambah satuan" dan tidak ada "Barang baru" di layar ini; "Tambah pemasok" tetap ada.
        $this->assertStringNotContainsString('Tambah satuan', $html);
        $this->assertStringNotContainsString('data-tambah="satuan"', $html);
        $this->assertStringNotContainsString('Barang baru', $html);
        $this->assertStringContainsString('data-label-tambah="Tambah pemasok"', $html);
    }

    /** Teks pilihan di daftar combobox dengan id tertentu. */
    private function pilihanCombobox(string $html, string $id): array
    {
        $this->assertSame(1, preg_match('/<ul id="'.preg_quote($id, '/').'-daftar".*?<\/ul>/s', $html, $m), "Daftar {$id} tidak ditemukan.");
        preg_match_all('/<li [^>]*role="option"(?![^>]*data-s-combobox-tambah)[^>]*>\s*<span class="s-combo__opsi-teks">([^<]*)<\/span>/', $m[0], $opsi);

        return $opsi[1];
    }

    // ---------------------------------------------------------------- Riwayat

    public function test_kejadian_baru_muncul_di_riwayat_barang(): void
    {
        $this->simpan($this->notaContoh(['pemasok' => 'Toko Sinar']))->assertSessionHasNoErrors();

        $this->actingAs($this->toko['pemilik'])->get(route('stok.riwayat', $this->minyak))
            ->assertOk()
            ->assertSeeText('Masuk dari Toko Sinar')
            ->assertSeeText('+5 karton')
            ->assertSeeInOrder(['Masuk dari Toko Sinar', 'Hitung ulang, stok awal uji']); // terbaru di atas

        // Pekerja juga melihat kejadiannya (tanpa harga beli).
        $respons = $this->actingAs($this->toko['pekerja'])->get(route('stok.riwayat', $this->air))
            ->assertOk()
            ->assertSeeText('Masuk dari Toko Sinar')
            ->assertSeeText('+5 dus');
        $this->assertTanpaRupiah($respons);
    }
}
