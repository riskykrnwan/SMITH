<?php

namespace Tests\Concerns;

use App\Models\Barang;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Models\Penyesuaian;
use App\Models\Pesanan;
use App\Models\Satuan;
use App\Models\Scopes\TokoScope;
use App\Models\Toko;
use App\Services\StokService;
use App\Support\Jumlah;

/**
 * Toko uji lengkap: pemilik, pekerja, satuan, kategori, pemasok, dan barang.
 * Stok awal selalu ditulis lewat StokService (hitung ulang), sama seperti seeder.
 */
trait MenyiapkanToko
{
    /**
     * @return array{toko: Toko, pemilik: Pengguna, pekerja: Pengguna, pemasok: Pemasok, satuan: array<string, Satuan>, kategori: Kategori}
     */
    protected function buatToko(): array
    {
        $toko = Toko::factory()->create();
        $pemilik = Pengguna::factory()->pemilik()->create(['toko_id' => $toko->id]);
        $pekerja = Pengguna::factory()->pekerja()->create(['toko_id' => $toko->id]);

        $satuan = [];
        foreach (['karton' => 'beli', 'dus' => 'beli', 'karung' => 'beli', 'botol' => 'jual', 'kg' => 'jual'] as $nama => $jenis) {
            $satuan[$nama] = Satuan::create(['toko_id' => $toko->id, 'nama' => $nama, 'jenis' => $jenis]);
        }

        return [
            'toko' => $toko,
            'pemilik' => $pemilik,
            'pekerja' => $pekerja,
            'pemasok' => Pemasok::create(['toko_id' => $toko->id, 'nama' => 'Pemasok uji']),
            'satuan' => $satuan,
            'kategori' => Kategori::create(['toko_id' => $toko->id, 'nama' => 'Sembako']),
        ];
    }

    /**
     * Barang seperti minyak goreng contoh: dibeli per karton isi 12, dijual per botol, batas pesan 5 karton.
     */
    protected function buatBarang(array $toko, array $atribut = [], string|int $stokAwal = 0): Barang
    {
        $barang = Barang::create(array_merge([
            'toko_id' => $toko['toko']->id,
            'kategori_id' => $toko['kategori']->id,
            'pemasok_id' => $toko['pemasok']->id,
            'satuan_beli_id' => $toko['satuan']['karton']->id,
            'satuan_jual_id' => $toko['satuan']['botol']->id,
            'nama' => 'Minyak goreng uji',
            'isi_per_satuan_beli' => 12,
            'harga_jual' => 18_000,
            'batas_pesan' => 5,
        ], $atribut));

        if (Jumlah::banding($stokAwal, 0) !== 0) {
            app(StokService::class)->simpanPenyesuaian($toko['pemilik'], $barang->id, Penyesuaian::HITUNG_ULANG, $stokAwal, 'Stok awal uji');
        }

        return $barang->fresh();
    }

    /** @param  array<int, array{0: Barang, 1: int|string}>  $isi */
    protected function buatPesanan(array $toko, array $isi, string $status = Pesanan::BARU, string $kode = 'PSN-UJI1'): Pesanan
    {
        $total = 0;
        foreach ($isi as [$barang, $jumlah]) {
            $total += Jumlah::rupiah($jumlah, $barang->harga_jual);
        }

        $pesanan = Pesanan::create([
            'toko_id' => $toko['toko']->id,
            'kode' => $kode,
            'nama_pelanggan' => 'Pelanggan uji',
            'no_hp' => '080000000000',
            'cara_terima' => 'ambil',
            'status' => $status,
            'total' => $total,
        ]);

        foreach ($isi as [$barang, $jumlah]) {
            ItemPesanan::create([
                'pesanan_id' => $pesanan->id,
                'barang_id' => $barang->id,
                'jumlah' => $jumlah,
                'harga_satuan' => $barang->harga_jual,
                'subtotal' => Jumlah::rupiah($jumlah, $barang->harga_jual),
            ]);
        }

        return $pesanan;
    }

    /**
     * Tidak ada angka rupiah di isi halaman (pekerja tidak melihat uang). Hanya isi <main> yang diperiksa,
     * dan polanya "Rp" diikuti angka, supaya token CSRF acak yang kebetulan memuat "Rp" tidak membuat uji gagal.
     */
    protected function assertTanpaRupiah(\Illuminate\Testing\TestResponse $respons): void
    {
        $this->assertSame(1, preg_match('/<main\b.*<\/main>/s', $respons->getContent(), $main), 'Halaman tidak punya <main>.');
        $this->assertDoesNotMatchRegularExpression('/Rp\s?-?\d/', $main[0], 'Ada angka rupiah di isi halaman.');
    }

    /**
     * Aturan database.md: stok_jual = sisa_setelah riwayat terbaru = jumlah semua perubahan.
     */
    protected function assertStokKonsisten(?int $tokoId = null): void
    {
        $barang = Barang::withoutGlobalScope(TokoScope::class)->withTrashed()
            ->when($tokoId, fn ($q) => $q->where('toko_id', $tokoId))
            ->get();

        $this->assertNotEmpty($barang, 'Tidak ada barang untuk diperiksa.');

        foreach ($barang as $b) {
            $riwayat = $b->riwayatStok()->withoutGlobalScope(TokoScope::class)->orderBy('id')->get();
            $terbaru = $riwayat->last()?->sisa_setelah ?? '0.000';
            $jumlah = $riwayat->reduce(fn ($total, $r) => Jumlah::tambah($total, $r->perubahan), '0');

            $this->assertSame(0, Jumlah::banding($b->stok_jual, $terbaru), "{$b->nama}: stok_jual {$b->stok_jual} tidak sama dengan riwayat terbaru {$terbaru}.");
            $this->assertSame(0, Jumlah::banding($b->stok_jual, $jumlah), "{$b->nama}: stok_jual {$b->stok_jual} tidak sama dengan jumlah perubahan {$jumlah}.");

            // Setiap baris: sisa_setelah = sisa sebelumnya + perubahan.
            $sisa = '0';
            foreach ($riwayat as $r) {
                $sisa = Jumlah::tambah($sisa, $r->perubahan);
                $this->assertSame(0, Jumlah::banding($sisa, $r->sisa_setelah), "{$b->nama}: riwayat #{$r->id} tidak berurutan.");
            }
        }
    }
}
