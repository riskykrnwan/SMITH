<?php

namespace App\Services;

use App\Exceptions\AturanStokException;
use App\Models\Barang;
use App\Models\ItemPesanan;
use App\Models\Pengguna;
use App\Models\Penjualan;
use App\Models\Pesanan;
use App\Models\Scopes\TokoScope;
use App\Models\Toko;
use App\Support\Jumlah;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Pesanan online dari halaman toko publik (database.md "Kirim pesanan online") dan perubahan statusnya.
 *
 * Perubahan status: baru -> diproses -> siap -> selesai.
 * Dibatalkan boleh dari baru, diproses, atau siap, dan tidak menyentuh stok.
 * Selesai diteruskan ke StokService (pesanan menjadi penjualan).
 */
class PesananService
{
    /** Huruf kode pesanan: tanpa 0, O, 1, I, dan L supaya tidak tertukar saat dibacakan atau diketik. */
    public const HURUF_KODE = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const PANJANG_KODE = 6;

    public function __construct(private readonly StokService $stok) {}

    /**
     * Barang yang tampil di halaman toko publik: tampil_online, stok > 0, belum dihapus, milik toko itu.
     *
     * @return Collection<int, Barang>
     */
    public static function barangTampil(Toko $toko): Collection
    {
        return Barang::withoutGlobalScope(TokoScope::class)
            ->with(['kategori', 'satuanJual'])
            ->where('barang.toko_id', $toko->id)
            ->where('tampil_online', true)
            ->where('stok_jual', '>', 0)
            ->orderBy('id') // urutan seperti Catat jual (urutan barang dibuat)
            ->get();
    }

    /**
     * Pesanan baru dari pelanggan. Harga diambil dari database saat ini (snapshot), bukan dari peramban.
     * Stok tidak berubah (Keputusan 12). Barang dan jumlah sudah divalidasi KirimPesananRequest; di sini
     * diperiksa sekali lagi di dalam transaksi supaya barang yang baru saja disembunyikan atau habis tidak lolos.
     *
     * @param  array{nama_pelanggan: string, no_hp: string, cara_terima: string, alamat_antar: ?string, catatan: ?string}  $pemesan
     * @param  array<int, string>  $baris  barang_id => jumlah (satuan jual)
     *
     * @throws AturanStokException bila barang tidak lagi tampil atau stoknya tidak cukup
     */
    public function buat(Toko $toko, array $pemesan, array $baris): Pesanan
    {
        for ($coba = 1; ; $coba++) {
            try {
                return DB::transaction(function () use ($toko, $pemesan, $baris) {
                    $barang = self::barangTampil($toko)->keyBy('id');

                    $isi = [];
                    $total = 0;
                    foreach ($baris as $barangId => $jumlah) {
                        $b = $barang->get((int) $barangId);
                        if ($b === null) {
                            throw new AturanStokException('Ada barang yang sudah tidak dijual online. Pilih lagi barangnya.');
                        }
                        if (Jumlah::banding($jumlah, $b->stok_jual) > 0) {
                            throw new AturanStokException(self::pesanSisa($b));
                        }
                        $subtotal = Jumlah::rupiah($jumlah, $b->harga_jual);
                        $isi[] = ['barang_id' => $b->id, 'jumlah' => Jumlah::normal($jumlah), 'harga_satuan' => $b->harga_jual, 'subtotal' => $subtotal];
                        $total += $subtotal;
                    }

                    if ($isi === []) {
                        throw new AturanStokException('Pilih paling sedikit satu barang.');
                    }

                    $pesanan = Pesanan::withoutGlobalScope(TokoScope::class)->create([
                        'toko_id' => $toko->id,
                        'kode' => self::kodeBaru($toko),
                        'nama_pelanggan' => $pemesan['nama_pelanggan'],
                        'no_hp' => $pemesan['no_hp'],
                        'cara_terima' => $pemesan['cara_terima'],
                        'alamat_antar' => $pemesan['cara_terima'] === 'antar' ? $pemesan['alamat_antar'] : null,
                        'catatan' => $pemesan['catatan'],
                        'status' => Pesanan::BARU,
                        'total' => $total,
                    ]);

                    foreach ($isi as $item) {
                        ItemPesanan::create($item + ['pesanan_id' => $pesanan->id]);
                    }

                    return $pesanan;
                });
            } catch (UniqueConstraintViolationException $e) {
                // Kode kembar dengan pesanan yang dibuat bersamaan: coba kode lain.
                if ($coba >= 5) {
                    throw $e;
                }
            }
        }
    }

    /** "Sisa beras tinggal 25 kg." (toko-online.md). */
    public static function pesanSisa(Barang $b): string
    {
        return 'Sisa '.mb_strtolower($b->nama).' tinggal '.Jumlah::tampil($b->stok_jual).' '.$b->satuanJual->nama.'.';
    }

    /** "PSN-" + 6 huruf acak (random_int, CSPRNG), unik per toko. */
    public static function kodeBaru(Toko $toko): string
    {
        do {
            $acak = '';
            for ($i = 0; $i < self::PANJANG_KODE; $i++) {
                $acak .= self::HURUF_KODE[random_int(0, strlen(self::HURUF_KODE) - 1)];
            }
            $kode = 'PSN-'.$acak;
        } while (Pesanan::withoutGlobalScope(TokoScope::class)->where('toko_id', $toko->id)->where('kode', $kode)->exists());

        return $kode;
    }

    public function proses(Pesanan $pesanan, Pengguna $oleh): Pesanan
    {
        return $this->ubahStatus($pesanan, $oleh, [Pesanan::BARU], Pesanan::DIPROSES);
    }

    public function tandaiSiap(Pesanan $pesanan, Pengguna $oleh): Pesanan
    {
        return $this->ubahStatus($pesanan, $oleh, [Pesanan::DIPROSES], Pesanan::SIAP);
    }

    public function batalkan(Pesanan $pesanan, Pengguna $oleh, ?string $alasan = null): Pesanan
    {
        $alasan = $alasan !== null ? trim($alasan) : null;

        return $this->ubahStatus(
            $pesanan,
            $oleh,
            [Pesanan::BARU, Pesanan::DIPROSES, Pesanan::SIAP],
            Pesanan::DIBATALKAN,
            ['alasan_batal' => $alasan === null || $alasan === '' ? null : mb_substr($alasan, 0, 255)],
        );
    }

    public function selesaikan(Pesanan $pesanan, Pengguna $oleh, bool $tetapCatat = false, ?string $metode = null, ?int $uangDiterima = null): Penjualan
    {
        return $this->stok->selesaikanPesanan($pesanan, $oleh, $tetapCatat, $metode, $uangDiterima);
    }

    /**
     * @param  array<int, string>  $dari
     * @param  array<string, mixed>  $tambahan
     */
    private function ubahStatus(Pesanan $pesanan, Pengguna $oleh, array $dari, string $ke, array $tambahan = []): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $oleh, $dari, $ke, $tambahan) {
            $terkunci = Pesanan::withoutGlobalScope(TokoScope::class)
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $terkunci->toko_id !== (int) $oleh->toko_id) {
                throw new AturanStokException('Pesanan tidak ditemukan.');
            }

            if (! in_array($terkunci->status, $dari, true)) {
                throw new AturanStokException('Status pesanan sudah berubah. Muat ulang halaman ini.');
            }

            $terkunci->forceFill(['status' => $ke, 'ditangani_oleh' => $oleh->id] + $tambahan)->save();

            return $terkunci;
        });
    }
}
