<?php

namespace Tests\Feature;

use App\Exceptions\AturanStokException;
use App\Models\Barang;
use App\Models\Kiriman;
use App\Models\NotaMasuk;
use App\Models\Pemasok;
use App\Models\Pemberitahuan;
use App\Models\Pengguna;
use App\Models\RiwayatStok;
use App\Models\Scopes\TokoScope;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/**
 * Kiriman dari pemasok (layar/kirim-barang.md, layar/kiriman-masuk.md): pemasok mengirim, toko menerima (penuh atau
 * sebagian) atau menolak, stok bertambah lewat StokService sekali saja, dan batas aksesnya di server. Data uji.
 */
class KirimanTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    /** Harga beli yang tidak dipakai di tempat lain, supaya kebocorannya ke pekerja mudah dikenali. */
    private const HARGA = 195_371;

    private array $toko;

    private Pemasok $agen;

    private Pemasok $minuman;

    private Pengguna $akunAgen;

    private Barang $minyak;

    private Barang $beras;

    private Barang $air;

    protected function setUp(): void
    {
        parent::setUp();

        $this->toko = $this->buatToko();
        $this->toko['toko']->update(['nama' => 'Toko Berkah Jaya', 'slug' => 'berkah-jaya']);
        $this->agen = $this->toko['pemasok'];
        $this->agen->update(['nama' => 'Agen Sembako Maju']);
        $this->minuman = Pemasok::create(['toko_id' => $this->toko['toko']->id, 'nama' => 'Distributor Minuman']);
        $this->akunAgen = $this->akunUntuk($this->agen, 'agen');

        $this->minyak = $this->buatBarang($this->toko, ['nama' => 'Minyak goreng'], 72);
        $this->beras = $this->buatBarang($this->toko, ['nama' => 'Beras', 'satuan_beli_id' => $this->toko['satuan']['karung']->id,
            'satuan_jual_id' => $this->toko['satuan']['kg']->id, 'isi_per_satuan_beli' => 25, 'batas_pesan' => 2], 50);
        $this->air = $this->buatBarang($this->toko, ['nama' => 'Air mineral', 'pemasok_id' => $this->minuman->id], 24);
    }

    private function akunUntuk(Pemasok $pemasok, string $pendek): Pengguna
    {
        return Pengguna::factory()->pemasok()->create([
            'toko_id' => $pemasok->toko_id, 'pemasok_id' => $pemasok->id, 'nama' => $pemasok->nama,
            'nama_pengguna' => $pendek.'.'.$pemasok->toko->slug,
        ]);
    }

    /** Isian form Kirim barang. */
    private function isian(array $item, string $nomor = 'SJ-0412', string $tanggal = '01/12/2026'): array
    {
        return ['nomor_surat_jalan' => $nomor, 'tanggal_kirim' => $tanggal, 'catatan' => 'Dikirim pagi', 'item' => $item];
    }

    /** Kiriman 2 karton minyak goreng dan 1 karung beras dari Agen. */
    private function kirim(?Pengguna $akun = null, ?array $item = null): Kiriman
    {
        $item ??= [
            $this->minyak->id => ['jumlah' => '2', 'harga' => (string) self::HARGA],
            $this->beras->id => ['jumlah' => '1', 'harga' => '310000'],
        ];
        $this->actingAs($akun ?? $this->akunAgen)->post(route('pemasok-saya.kirim.simpan'), $this->isian($item))
            ->assertSessionHasNoErrors()->assertRedirect();

        return Kiriman::withoutGlobalScope(TokoScope::class)->latest('id')->firstOrFail();
    }

    private function terima(Kiriman $kiriman, Pengguna $oleh, array $isian = [])
    {
        $kiriman->load('item');
        $isian += ['diterima' => $kiriman->item->mapWithKeys(fn ($i) => [$i->id => $i->jumlah])->all()];

        return $this->actingAs($oleh)->post(route('kiriman-masuk.terima', $kiriman), $isian);
    }

    // ---------------------------------------------------------------- Kirim barang (pemasok)

    public function test_pemasok_mengirim_barangnya_dan_toko_dikabari(): void
    {
        $this->actingAs($this->akunAgen)->get(route('pemasok-saya.kirim'))->assertOk()
            ->assertSeeInOrder(['Kirim barang', 'Surat jalan', 'Barang yang dikirim', 'Beras', 'Minyak goreng'])
            ->assertDontSeeText('Air mineral');

        $kiriman = $this->kirim();

        $this->assertSame([$this->toko['toko']->id, $this->agen->id, $this->akunAgen->id, 'SJ-0412', '2026-12-01', 'Dikirim pagi', Kiriman::DIKIRIM],
            [$kiriman->toko_id, $kiriman->pemasok_id, $kiriman->dikirim_oleh, $kiriman->nomor_surat_jalan, $kiriman->tanggal_kirim->toDateString(), $kiriman->catatan, $kiriman->status]);
        $this->assertSame([[$this->minyak->id, '2.000', self::HARGA], [$this->beras->id, '1.000', 310_000]],
            $kiriman->item->map(fn ($i) => [$i->barang_id, $i->jumlah, $i->harga_pemasok])->all());

        // Stok belum berubah sampai diterima.
        $this->assertSame('72.000', $this->minyak->fresh()->stok_jual);

        // Pemilik dan pekerja dikabari, tanpa harga.
        foreach (['pemilik', 'pekerja'] as $peran) {
            $p = Pemberitahuan::withoutGlobalScope(TokoScope::class)->where('pengguna_id', $this->toko[$peran]->id)->sole();
            $this->assertSame([Pemberitahuan::KIRIMAN_BARU, 'Kiriman baru dari Agen Sembako Maju', 'Surat jalan SJ-0412, 2 barang. Periksa barangnya, lalu terima atau tolak di Kiriman masuk.'],
                [$p->jenis, $p->judul, $p->isi]);
        }

        $this->get(route('pemasok-saya.kirim.show', $kiriman))->assertOk()
            ->assertSeeText('Kiriman dikirim. Toko sudah dikabari')
            ->assertSeeInOrder(['Surat jalan SJ-0412', 'Dikirim', 'Menunggu diperiksa toko', 'Minyak goreng', '2 karton', 'Rp195.371 per karton', 'Beras', '1 karung'])
            ->assertSeeText('Ubah kiriman');
    }

    public function test_isian_kirim_barang_divalidasi(): void
    {
        $kirim = fn (array $isian) => $this->actingAs($this->akunAgen)->post(route('pemasok-saya.kirim.simpan'), $isian);

        $kirim($this->isian([$this->minyak->id => ['jumlah' => '', 'harga' => '']], '', now()->addDay()->format('d/m/Y')))
            ->assertSessionHasErrors(['nomor_surat_jalan' => 'Isi nomor surat jalan atau nota.',
                'tanggal_kirim' => 'Tanggal kirim tidak boleh setelah hari ini.', 'item' => 'Isi jumlah paling sedikit satu barang.']);
        $kirim($this->isian([$this->minyak->id => ['jumlah' => '1,2345', 'harga' => 'Rp195.000']]))
            ->assertSessionHasErrors(['item.'.$this->minyak->id.'.jumlah']);
        $kirim($this->isian([$this->minyak->id => ['jumlah' => '2', 'harga' => '']]))
            ->assertSessionHasErrors(['item.'.$this->minyak->id.'.harga' => 'Isi harga per satuan. Tulis 0 bila gratis.']);

        // "1,5" dan "Rp195.000" dirapikan.
        $kirim($this->isian([$this->minyak->id => ['jumlah' => '1,5', 'harga' => 'Rp195.000'], $this->beras->id => ['jumlah' => '', 'harga' => '1']]))
            ->assertSessionHasNoErrors();
        $k = Kiriman::withoutGlobalScope(TokoScope::class)->sole();
        $this->assertSame([['1.500', 195_000]], $k->item->map(fn ($i) => [$i->jumlah, $i->harga_pemasok])->all());
        $this->assertSame(0, Kiriman::where('id', '!=', $k->id)->count());
    }

    public function test_pemasok_hanya_bisa_mengirim_barang_miliknya_ke_tokonya_sendiri(): void
    {
        $lain = $this->buatToko();
        $barangLain = $this->buatBarang($lain, ['nama' => 'Barang toko lain'], 10);
        $kirim = fn (array $item, array $tambah = []) => $this->actingAs($this->akunAgen)
            ->post(route('pemasok-saya.kirim.simpan'), $this->isian($item) + $tambah);

        // Barang pemasok lain di toko yang sama.
        $kirim([$this->air->id => ['jumlah' => '1', 'harga' => '35000']])
            ->assertSessionHasErrors(['item' => 'Ada barang yang bukan barang yang Anda pasok ke toko ini. Muat ulang halaman, lalu isi lagi.']);
        // Barang toko lain, dan campuran dengan barang sendiri.
        $kirim([$barangLain->id => ['jumlah' => '1', 'harga' => '1000']])->assertSessionHasErrors('item');
        $kirim([$this->minyak->id => ['jumlah' => '1', 'harga' => '1000'], $barangLain->id => ['jumlah' => '1', 'harga' => '1000']])->assertSessionHasErrors('item');
        $this->assertSame(0, Kiriman::withoutGlobalScope(TokoScope::class)->count());

        // toko_id, pemasok_id, dan status dari isian diabaikan.
        $kirim([$this->minyak->id => ['jumlah' => '1', 'harga' => '1000']],
            ['toko_id' => $lain['toko']->id, 'pemasok_id' => $this->minuman->id, 'status' => Kiriman::DITERIMA])->assertSessionHasNoErrors();
        $k = Kiriman::withoutGlobalScope(TokoScope::class)->sole();
        $this->assertSame([$this->toko['toko']->id, $this->agen->id, Kiriman::DIKIRIM], [$k->toko_id, $k->pemasok_id, $k->status]);
        $this->assertSame(0, Pemberitahuan::withoutGlobalScope(TokoScope::class)->where('pengguna_id', $lain['pemilik']->id)->count());
    }

    public function test_pemasok_nonaktif_tidak_bisa_mengirim(): void
    {
        $this->akunAgen->update(['status' => 'nonaktif']);

        $this->actingAs($this->akunAgen)->post(route('pemasok-saya.kirim.simpan'), $this->isian([$this->minyak->id => ['jumlah' => '1', 'harga' => '1000']]))
            ->assertRedirect('/masuk');
        $this->assertSame(0, Kiriman::withoutGlobalScope(TokoScope::class)->count());
    }

    public function test_pemilik_dan_pekerja_tidak_bisa_membuat_kiriman_dan_pemasok_tidak_bisa_memproses(): void
    {
        foreach (['pemilik', 'pekerja'] as $peran) {
            $this->actingAs($this->toko[$peran])->post(route('pemasok-saya.kirim.simpan'), $this->isian([$this->minyak->id => ['jumlah' => '1', 'harga' => '1']]))
                ->assertForbidden();
        }

        $kiriman = $this->kirim();
        $this->actingAs($this->akunAgen)->get(route('kiriman-masuk.index'))->assertForbidden();
        $this->get(route('kiriman-masuk.show', $kiriman))->assertForbidden();
        $this->post(route('kiriman-masuk.terima', $kiriman), ['diterima' => [$kiriman->item[0]->id => '2']])->assertForbidden();
        $this->post(route('kiriman-masuk.tolak', $kiriman), ['alasan' => 'Coba'])->assertForbidden();

        $this->assertSame(Kiriman::DIKIRIM, $kiriman->fresh()->status);
        $this->assertSame('72.000', $this->minyak->fresh()->stok_jual);
        $this->expectException(AturanStokException::class);
        app(StokService::class)->terimaKiriman($kiriman, $this->akunAgen, []);
    }

    // ---------------------------------------------------------------- Terima dan tolak

    public function test_terima_penuh_menambah_stok_sesuai_konversi_dan_membuat_nota(): void
    {
        $kiriman = $this->kirim();

        $this->terima($kiriman, $this->toko['pekerja'])->assertRedirect(route('kiriman-masuk.show', $kiriman))
            ->assertSessionHas('kiriman_kabar', 'Kiriman diterima. Stok sudah bertambah.');

        $kiriman->refresh();
        $this->assertSame([Kiriman::DITERIMA, $this->toko['pekerja']->id], [$kiriman->status, $kiriman->diproses_oleh]);
        // 2 karton isi 12 = 24 botol; 1 karung isi 25 = 25 kg.
        $this->assertSame(['96.000', '75.000'], [$this->minyak->fresh()->stok_jual, $this->beras->fresh()->stok_jual]);

        $nota = NotaMasuk::withoutGlobalScope(TokoScope::class)->sole();
        $this->assertSame([$nota->id, 'SJ-0412', $this->agen->id, $this->toko['pekerja']->id, now()->toDateString(), 2 * self::HARGA + 310_000],
            [$kiriman->nota_masuk_id, $nota->nomor_nota, $nota->pemasok_id, $nota->dicatat_oleh, $nota->tanggal->toDateString(), $nota->total]);
        $this->assertSame([[$this->minyak->id, $this->toko['satuan']['karton']->id, '2.000', '24.000', self::HARGA]],
            $nota->item->where('barang_id', $this->minyak->id)->map(fn ($i) => [$i->barang_id, $i->satuan_id, $i->jumlah, $i->jumlah_jual, $i->harga_satuan])->values()->all());

        // Riwayat barang mencatat siapa yang menerima.
        $riwayat = RiwayatStok::withoutGlobalScope(TokoScope::class)->where('barang_id', $this->minyak->id)->latest('id')->first();
        $this->assertSame(['masuk', '24.000', $this->toko['pekerja']->id], [$riwayat->jenis, $riwayat->perubahan, $riwayat->pengguna_id]);
        $this->assertSame('Kiriman SJ-0412 dari Agen Sembako Maju, diterima oleh '.$this->toko['pekerja']->namaPendek(), $riwayat->keterangan);
        $this->assertStokKonsisten($this->toko['toko']->id);

        // Pemasok dikabari.
        $p = Pemberitahuan::withoutGlobalScope(TokoScope::class)->where('pengguna_id', $this->akunAgen->id)->sole();
        $this->assertSame([Pemberitahuan::KIRIMAN_DITERIMA, 'Toko Berkah Jaya', 'Surat jalan SJ-0412 diterima. Stok toko sudah bertambah.'], [$p->jenis, $p->judul, $p->isi]);
        $this->actingAs($this->akunAgen)->post(route('pemberitahuan.buka', $p->id))->assertRedirect(route('pemasok-saya.kirim.show', $kiriman));
    }

    public function test_terima_sebagian_menambah_stok_sesuai_jumlah_diterima(): void
    {
        $kiriman = $this->kirim();
        [$iMinyak, $iBeras] = $kiriman->item->all();

        $this->terima($kiriman, $this->toko['pemilik'], ['diterima' => [$iMinyak->id => '1', $iBeras->id => '1']])
            ->assertSessionHas('kiriman_kabar', 'Kiriman diterima sebagian. Stok sudah bertambah sesuai jumlah yang diterima.');

        $this->assertSame(Kiriman::SEBAGIAN, $kiriman->fresh()->status);
        $this->assertSame(['84.000', '75.000'], [$this->minyak->fresh()->stok_jual, $this->beras->fresh()->stok_jual]);
        $this->assertSame(self::HARGA + 310_000, NotaMasuk::withoutGlobalScope(TokoScope::class)->sole()->total);

        $p = Pemberitahuan::withoutGlobalScope(TokoScope::class)->where('pengguna_id', $this->akunAgen->id)->sole();
        $this->assertSame('Surat jalan SJ-0412 diterima sebagian: Minyak goreng 1 dari 2 karton.', $p->isi);

        // Pemasok melihat "1 dari 2 karton" di Riwayat kiriman dan detailnya.
        $this->actingAs($this->akunAgen)->get(route('pemasok-saya.kiriman'))->assertOk()
            ->assertSeeInOrder(['Surat jalan SJ-0412', 'Diterima sebagian', 'Minyak goreng', '1 dari 2 karton', 'Beras', '1 karung']);
        $this->get(route('pemasok-saya.kirim.show', $kiriman))->assertSeeText('1 dari 2 karton')->assertDontSeeText('Ubah kiriman');
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_jumlah_diterima_harus_0_sampai_jumlah_dikirim(): void
    {
        $kiriman = $this->kirim();
        [$iMinyak, $iBeras] = $kiriman->item->all();

        $this->terima($kiriman, $this->toko['pemilik'], ['diterima' => [$iMinyak->id => '3', $iBeras->id => '1']])
            ->assertSessionHas('kiriman_galat', 'Jumlah diterima harus 0 sampai jumlah yang dikirim, paling banyak 3 angka desimal.');
        $this->terima($kiriman, $this->toko['pemilik'], ['diterima' => [$iMinyak->id => '-1', $iBeras->id => '1']])
            ->assertSessionHasErrors('diterima.'.$iMinyak->id);

        $this->assertSame([Kiriman::DIKIRIM, '72.000'], [$kiriman->fresh()->status, $this->minyak->fresh()->stok_jual]);
        $this->assertSame(0, NotaMasuk::withoutGlobalScope(TokoScope::class)->count());
    }

    public function test_semua_diterima_0_sama_dengan_ditolak(): void
    {
        $kiriman = $this->kirim();
        [$iMinyak, $iBeras] = $kiriman->item->all();

        $this->terima($kiriman, $this->toko['pemilik'], ['diterima' => [$iMinyak->id => '0', $iBeras->id => '0']])
            ->assertSessionHas('kiriman_kabar', 'Semua jumlah diterima 0, jadi kiriman dicatat ditolak. Stok tidak berubah.');

        $this->assertSame([Kiriman::DITOLAK, 'Semua jumlah diterima 0.', null], [$kiriman->fresh()->status, $kiriman->fresh()->alasan_tolak, $kiriman->fresh()->nota_masuk_id]);
        $this->assertSame('72.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame(0, NotaMasuk::withoutGlobalScope(TokoScope::class)->count());
    }

    public function test_tolak_wajib_alasan_dan_stok_tidak_berubah(): void
    {
        $kiriman = $this->kirim();
        $stokSebelum = RiwayatStok::withoutGlobalScope(TokoScope::class)->count();

        $this->actingAs($this->toko['pekerja'])->post(route('kiriman-masuk.tolak', $kiriman), ['alasan' => '   '])
            ->assertSessionHasErrors(['alasan' => 'Tulis alasan menolak kiriman ini.']);
        $this->assertSame(Kiriman::DIKIRIM, $kiriman->fresh()->status);

        $this->post(route('kiriman-masuk.tolak', $kiriman), ['alasan' => 'Karton penyok dan basah'])
            ->assertSessionHas('kiriman_kabar', 'Kiriman ditolak. Stok tidak berubah.');

        $this->assertSame([Kiriman::DITOLAK, 'Karton penyok dan basah', $this->toko['pekerja']->id],
            [$kiriman->fresh()->status, $kiriman->fresh()->alasan_tolak, $kiriman->fresh()->diproses_oleh]);
        $this->assertSame('72.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame($stokSebelum, RiwayatStok::withoutGlobalScope(TokoScope::class)->count());
        $this->assertSame(0, NotaMasuk::withoutGlobalScope(TokoScope::class)->count());

        $p = Pemberitahuan::withoutGlobalScope(TokoScope::class)->where('pengguna_id', $this->akunAgen->id)->sole();
        $this->assertSame('Surat jalan SJ-0412 ditolak. Alasan: Karton penyok dan basah', $p->isi);
        $this->actingAs($this->akunAgen)->get(route('pemasok-saya.kiriman'))
            ->assertSeeInOrder(['Surat jalan SJ-0412', 'Ditolak', 'Alasan ditolak: Karton penyok dan basah']);

        // Setelah ditolak tidak bisa diterima.
        $this->terima($kiriman, $this->toko['pemilik'])->assertSessionHas('kiriman_galat', 'Kiriman ini sudah ditolak. Tidak bisa diproses lagi.');
        $this->assertSame('72.000', $this->minyak->fresh()->stok_jual);
    }

    public function test_kiriman_tidak_bisa_diterima_dua_kali(): void
    {
        $kiriman = $this->kirim();

        // Klik ganda: permintaan kedua ditolak, stok hanya bertambah sekali.
        $this->terima($kiriman, $this->toko['pekerja'])->assertSessionHas('kiriman_kabar');
        $this->terima($kiriman, $this->toko['pemilik'])->assertSessionHas('kiriman_galat', 'Kiriman ini sudah diterima. Tidak bisa diproses lagi.');
        $this->actingAs($this->toko['pemilik'])->post(route('kiriman-masuk.tolak', $kiriman), ['alasan' => 'Telat'])
            ->assertSessionHas('kiriman_galat');

        $this->assertSame('96.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame(1, NotaMasuk::withoutGlobalScope(TokoScope::class)->count());
        $this->assertSame(Kiriman::DITERIMA, $kiriman->fresh()->status);
        $this->assertStokKonsisten($this->toko['toko']->id);
    }

    public function test_dua_permintaan_bersamaan_memakai_kunci_baris_dan_status_dibaca_ulang(): void
    {
        $kiriman = $this->kirim();
        // Dua permintaan yang sama-sama memuat kiriman saat masih berstatus Dikirim (model basi).
        $pertama = Kiriman::find($kiriman->id);
        $kedua = Kiriman::find($kiriman->id);

        $kueri = [];
        DB::listen(function ($q) use (&$kueri) {
            $kueri[] = $q->sql;
        });

        app(StokService::class)->terimaKiriman($pertama, $this->toko['pemilik'], []);
        try {
            app(StokService::class)->terimaKiriman($kedua, $this->toko['pekerja'], []);
            $this->fail('Kiriman diterima dua kali.');
        } catch (AturanStokException $e) {
            $this->assertSame('Kiriman ini sudah diterima. Tidak bisa diproses lagi.', $e->getMessage());
        }

        // Status dibaca ulang dengan SELECT ... FOR UPDATE pada baris kiriman di dalam transaksi.
        $this->assertNotEmpty(array_filter($kueri, fn ($sql) => str_contains($sql, 'from `kiriman`') && str_contains($sql, 'for update')));
        $this->assertSame(Kiriman::DIKIRIM, $kedua->status);
        $this->assertSame('96.000', $this->minyak->fresh()->stok_jual);
        $this->assertSame(1, NotaMasuk::withoutGlobalScope(TokoScope::class)->count());
    }

    // ---------------------------------------------------------------- Harga: pemilik dan pekerja

    public function test_pekerja_tidak_menerima_harga_beli(): void
    {
        $kiriman = $this->kirim();
        $harga = [(string) self::HARGA, '195.371', '310.000', '310000'];

        foreach ([route('kiriman-masuk.index'), route('kiriman-masuk.show', $kiriman)] as $url) {
            $respons = $this->actingAs($this->toko['pekerja'])->get($url)->assertOk()->assertSeeText('Minyak goreng');
            $this->assertTanpaRupiah($respons);
            foreach ($harga as $h) {
                $this->assertStringNotContainsString($h, $respons->getContent(), $url);
            }
            $this->assertStringNotContainsString('name="harga[', $respons->getContent());
        }

        $this->terima($kiriman, $this->toko['pekerja']);
        $respons = $this->get(route('kiriman-masuk.show', $kiriman))->assertOk()->assertSeeText('Diterima');
        $this->assertTanpaRupiah($respons);
        $this->assertStringNotContainsString('195.371', $respons->getContent());
        $this->assertStringNotContainsString(route('barang-masuk.show', $kiriman->fresh()->nota_masuk_id), $respons->getContent());
        $this->assertTanpaRupiah($this->get(route('kiriman-masuk.index', ['status' => 'selesai']))->assertOk());
    }

    public function test_pekerja_tidak_bisa_mengoreksi_harga(): void
    {
        $kiriman = $this->kirim();
        [$iMinyak] = $kiriman->item->all();

        $this->terima($kiriman, $this->toko['pekerja'], ['harga' => [$iMinyak->id => '1000']])
            ->assertSessionHasErrors(['harga' => 'Hanya pemilik yang boleh mengoreksi harga.']);
        $this->assertSame(Kiriman::DIKIRIM, $kiriman->fresh()->status);

        $this->expectException(AturanStokException::class);
        app(StokService::class)->terimaKiriman($kiriman, $this->toko['pekerja'], [], [$iMinyak->id => 1000]);
    }

    public function test_pemilik_mengoreksi_harga_dan_koreksinya_tercatat(): void
    {
        $kiriman = $this->kirim();
        [$iMinyak, $iBeras] = $kiriman->item->all();

        $this->actingAs($this->toko['pemilik'])->get(route('kiriman-masuk.show', $kiriman))->assertOk()
            ->assertSee('name="harga['.$iMinyak->id.']"', false)
            ->assertSeeText('Harga dari pemasok Rp195.371 per karton')
            ->assertSeeInOrder(['Total', 'Rp700.742']);

        $this->terima($kiriman, $this->toko['pemilik'], ['harga' => [$iMinyak->id => 'Rp190.000', $iBeras->id => '310000']])
            ->assertSessionHasNoErrors();

        $iMinyak->refresh();
        $this->assertSame([self::HARGA, 190_000, true], [$iMinyak->harga_pemasok, $iMinyak->harga_dipakai, $iMinyak->hargaDikoreksi()]);
        $this->assertSame(380_000 + 310_000, NotaMasuk::withoutGlobalScope(TokoScope::class)->sole()->total);

        $this->get(route('kiriman-masuk.show', $kiriman))->assertSeeInOrder(['Minyak goreng', 'Rp190.000 per karton', 'Dari pemasok Rp195.371']);
        $p = Pemberitahuan::withoutGlobalScope(TokoScope::class)->where('pengguna_id', $this->akunAgen->id)->sole();
        $this->assertSame('Surat jalan SJ-0412 diterima. Stok toko sudah bertambah. Harga 1 barang dikoreksi toko.', $p->isi);
        $this->actingAs($this->akunAgen)->get(route('pemasok-saya.kiriman'))
            ->assertSeeInOrder(['Minyak goreng', '2 karton', 'Rp190.000 per karton', 'Dikoreksi toko, dari Anda Rp195.371']);
    }

    // ---------------------------------------------------------------- Ubah dan batalkan (pemasok)

    public function test_pemasok_mengubah_dan_membatalkan_selama_masih_dikirim(): void
    {
        $kiriman = $this->kirim();

        $this->get(route('pemasok-saya.kirim.ubah', $kiriman))->assertOk()->assertSee('value="SJ-0412"', false);
        $this->put(route('pemasok-saya.kirim.perbarui', $kiriman), $this->isian([$this->minyak->id => ['jumlah' => '3', 'harga' => '190000']], 'SJ-0413'))
            ->assertRedirect(route('pemasok-saya.kirim.show', $kiriman))->assertSessionHas('kiriman_kabar', 'Perubahan kiriman disimpan.');
        $kiriman->refresh();
        $this->assertSame(['SJ-0413', [[$this->minyak->id, '3.000', 190_000]]],
            [$kiriman->nomor_surat_jalan, $kiriman->item->map(fn ($i) => [$i->barang_id, $i->jumlah, $i->harga_pemasok])->all()]);

        $this->post(route('pemasok-saya.kirim.batal', $kiriman))->assertSessionHas('kiriman_kabar', 'Kiriman dibatalkan.');
        $this->assertSame(Kiriman::DIBATALKAN, $kiriman->fresh()->status);

        // Toko tidak bisa menerima kiriman yang dibatalkan.
        $this->terima($kiriman, $this->toko['pemilik'])->assertSessionHas('kiriman_galat', 'Kiriman ini sudah dibatalkan. Tidak bisa diproses lagi.');
        $this->assertSame('72.000', $this->minyak->fresh()->stok_jual);
    }

    public function test_pemasok_tidak_bisa_mengubah_kiriman_yang_sudah_diterima(): void
    {
        $kiriman = $this->kirim();
        $this->terima($kiriman, $this->toko['pemilik']);

        $this->actingAs($this->akunAgen)->get(route('pemasok-saya.kirim.ubah', $kiriman))
            ->assertRedirect(route('pemasok-saya.kirim.show', $kiriman))
            ->assertSessionHas('kiriman_galat', 'Kiriman ini sudah diterima, jadi tidak bisa diubah lagi.');
        $this->put(route('pemasok-saya.kirim.perbarui', $kiriman), $this->isian([$this->minyak->id => ['jumlah' => '9', 'harga' => '1']], 'DIUBAH'))
            ->assertSessionHas('kiriman_galat', 'Kiriman ini sudah diterima, jadi tidak bisa diubah lagi.');
        $this->post(route('pemasok-saya.kirim.batal', $kiriman))->assertSessionHas('kiriman_galat');

        $kiriman->refresh();
        $this->assertSame(['SJ-0412', Kiriman::DITERIMA, ['2.000', '1.000']], [$kiriman->nomor_surat_jalan, $kiriman->status, $kiriman->item->pluck('jumlah')->all()]);
        $this->assertSame('96.000', $this->minyak->fresh()->stok_jual);
    }

    // ---------------------------------------------------------------- Toko lain dan pemasok lain

    public function test_toko_lain_dan_pemasok_lain_mendapat_404(): void
    {
        $kiriman = $this->kirim();
        $lain = $this->buatToko();
        $akunLain = $this->akunUntuk($lain['pemasok'], 'agen-lain');
        $akunMinuman = $this->akunUntuk($this->minuman, 'minuman');

        foreach (['pemilik', 'pekerja'] as $peran) {
            $this->actingAs($lain[$peran])->get(route('kiriman-masuk.show', $kiriman))->assertNotFound();
            $this->post(route('kiriman-masuk.terima', $kiriman), ['diterima' => [$kiriman->item[0]->id => '2']])->assertNotFound();
            $this->post(route('kiriman-masuk.tolak', $kiriman), ['alasan' => 'Coba'])->assertNotFound();
            $this->get(route('kiriman-masuk.index'))->assertOk()->assertDontSeeText('SJ-0412');
        }

        foreach ([$akunLain, $akunMinuman] as $akun) {
            $this->actingAs($akun)->get(route('pemasok-saya.kirim.show', $kiriman))->assertNotFound();
            $this->get(route('pemasok-saya.kirim.ubah', $kiriman))->assertNotFound();
            $this->put(route('pemasok-saya.kirim.perbarui', $kiriman), $this->isian([$this->minyak->id => ['jumlah' => '1', 'harga' => '1']]))->assertNotFound();
            $this->post(route('pemasok-saya.kirim.batal', $kiriman))->assertNotFound();
            $this->get(route('pemasok-saya.kiriman'))->assertOk()->assertDontSeeText('SJ-0412');
        }

        $this->assertSame([Kiriman::DIKIRIM, 'SJ-0412'], [$kiriman->fresh()->status, $kiriman->fresh()->nomor_surat_jalan]);
        $this->assertSame('72.000', $this->minyak->fresh()->stok_jual);
    }

    // ---------------------------------------------------------------- Daftar, menu, rekap

    public function test_menu_lencana_dan_lonceng_kiriman_menunggu(): void
    {
        $kiriman = $this->kirim();

        $this->actingAs($this->toko['pemilik'])->get(route('kiriman-masuk.index'))->assertOk()
            ->assertSeeInOrder(['Sisa stok', 'Kiriman masuk', 'Barang masuk'])
            ->assertSee('aria-label="Kiriman masuk, 1 menunggu diterima"', false)
            ->assertSeeText('1 kiriman menunggu diterima')
            ->assertSeeInOrder(['Agen Sembako Maju', 'Dikirim', 'Surat jalan SJ-0412', 'Dikirim 1 Des 2026', 'Minyak goreng 2 karton, beras 1 karung', 'Rp700.742']);

        $this->actingAs($this->toko['pekerja'])->get(route('jual'))->assertOk()
            ->assertSeeInOrder(['Catat jual', 'Pesanan online', 'Sisa stok', 'Kiriman masuk', 'Catatan toko'])
            ->assertSee('aria-label="Kiriman masuk, 1 menunggu diterima"', false);

        $this->actingAs($this->akunAgen)->get(route('pemasok-saya.stok'))->assertOk()
            ->assertSeeInOrder(['Sisa stok', 'Kirim barang', 'Riwayat kiriman', 'Profil pemasok'])
            ->assertDontSeeText('Kiriman masuk');

        $this->terima($kiriman, $this->toko['pemilik']);
        $this->get(route('kiriman-masuk.index'))->assertSeeText('Tidak ada kiriman yang menunggu')->assertDontSee('menunggu diterima"', false);
        $this->get(route('kiriman-masuk.index', ['status' => 'selesai']))->assertSeeInOrder(['Agen Sembako Maju', 'Diterima', 'Surat jalan SJ-0412']);
    }

    public function test_riwayat_kiriman_gabungan_tanpa_nota_ganda(): void
    {
        $manual = app(StokService::class)->simpanBarangMasuk($this->toko['pemilik'], $this->agen->id, '2026-11-20', 'MANUAL-1', [
            ['barang_id' => $this->minyak->id, 'satuan_id' => $this->toko['satuan']['karton']->id, 'jumlah' => 1, 'harga_satuan' => 190_000],
        ]);
        $diterima = $this->kirim();
        $this->terima($diterima, $this->toko['pemilik']);
        $menunggu = $this->kirim(item: [$this->beras->id => ['jumlah' => '2', 'harga' => '300000']]);

        $respons = $this->actingAs($this->akunAgen)->get(route('pemasok-saya.kiriman'))->assertOk()
            ->assertSeeInOrder(['Surat jalan SJ-0412', 'Dikirim', 'Surat jalan SJ-0412', 'Diterima', 'Nota MANUAL-1', 'Dicatat toko'])
            ->assertSee('href="'.route('pemasok-saya.kirim.show', $menunggu).'"', false)
            ->assertSee('href="'.route('pemasok-saya.nota', $manual).'"', false);

        // Nota dari kiriman yang diterima tidak tampil lagi sebagai nota sendiri.
        $this->assertStringNotContainsString('Nota SJ-0412', $respons->getContent());
        $this->assertSame(1, substr_count($respons->getContent(), 'class="s-kartu s-kiriman__nota"'));
        $this->assertSame(2, substr_count($respons->getContent(), 'class="s-kartu s-kiriman__kiriman"'));
    }

    public function test_harga_terakhir_terisi_di_form_kirim(): void
    {
        app(StokService::class)->simpanBarangMasuk($this->toko['pemilik'], $this->agen->id, '2026-11-20', 'MANUAL-1', [
            ['barang_id' => $this->minyak->id, 'satuan_id' => $this->toko['satuan']['karton']->id, 'jumlah' => 1, 'harga_satuan' => 190_000],
        ]);
        $this->actingAs($this->akunAgen)->get(route('pemasok-saya.kirim'))->assertSee('value="190000" id="isian-item-'.$this->minyak->id.'-harga"', false);

        $this->kirim();
        $this->get(route('pemasok-saya.kirim'))->assertSee('value="'.self::HARGA.'" id="isian-item-'.$this->minyak->id.'-harga"', false)
            ->assertSee('value="" id="isian-item-'.$this->minyak->id.'-jumlah"', false);
    }

    public function test_nota_dari_kiriman_ikut_terhitung_di_rekap(): void
    {
        $kiriman = $this->kirim();
        $this->terima($kiriman, $this->toko['pekerja']);

        $this->actingAs($this->toko['pemilik'])->get(route('rekap'))->assertOk()
            ->assertSeeInOrder(['Barang masuk', 'Rp700.742', '1 nota pemasok']);
        $this->get(route('beranda'))->assertOk()->assertSeeText('Rp700.742');
    }
}
