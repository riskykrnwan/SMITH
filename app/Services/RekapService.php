<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\NotaMasuk;
use App\Models\Penjualan;
use App\Models\Pesanan;
use App\Support\Jumlah;
use App\Support\PeriodeRekap;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Angka Rekap per periode (layar/rekap.md, database.md "Perhitungan untuk layar"). Hanya membaca.
 *
 * - Semua angka dihitung di database dengan SUM, COUNT, dan GROUP BY; tidak ada transaksi yang diambil satu per
 *   satu ke PHP, supaya periode tahunan tetap cepat.
 * - Hanya penjualan berstatus tersimpan. Waktu dalam zona aplikasi (Asia/Jakarta): waktu >= mulai dan < selesai.
 * - Setiap query dibatasi toko_id secara eksplisit, selain global scope.
 * - Laba kotor tidak dihitung: harga beli tidak tersimpan per penjualan (database.md Keputusan 8).
 */
class RekapService
{
    /** Jumlah baris "Paling laris". */
    public const JUMLAH_LAKU = 5;

    public function __construct(private readonly int $tokoId, private readonly PeriodeRekap $periode) {}

    public function periode(): PeriodeRekap
    {
        return $this->periode;
    }

    /**
     * Angka kepala rekap dan perbandingan dengan rentang pembanding (PeriodeRekap::rentangPembanding: periode
     * sebelumnya yang penuh, atau rentang yang sama panjangnya bila periode berjalan). Selisih = penjualan - barang
     * masuk, bukan laba.
     *
     * @return array{penjualan: int, transaksi: int, masuk: int, nota: int, selisih: int,
     *     penjualan_sebelumnya: int, transaksi_sebelumnya: int, pembanding: string}
     */
    public function ringkasan(): array
    {
        $rentang = $this->periode->rentangPembanding();
        $kini = $this->penjualanAntara($this->periode->mulai(), $this->periode->selesai());
        $lalu = $this->penjualanAntara($rentang['mulai'], $rentang['selesai']);

        $masuk = NotaMasuk::query()
            ->where('nota_masuk.toko_id', $this->tokoId)
            ->where('tanggal', '>=', $this->periode->mulai()->toDateString())
            ->where('tanggal', '<', $this->periode->selesai()->toDateString())
            ->selectRaw('COALESCE(SUM(total), 0) as jumlah, COUNT(*) as nota')
            ->first();

        return [
            'penjualan' => $kini['total'],
            'transaksi' => $kini['transaksi'],
            'masuk' => (int) $masuk->jumlah,
            'nota' => (int) $masuk->nota,
            'selisih' => $kini['total'] - (int) $masuk->jumlah,
            'penjualan_sebelumnya' => $lalu['total'],
            'transaksi_sebelumnya' => $lalu['transaksi'],
            'pembanding' => $rentang['teks'],
        ];
    }

    /**
     * Penjualan per metode bayar dalam periode (rumus sama dengan Beranda).
     *
     * @return array<int, array{kunci: string, label: string, total: int, transaksi: int}>
     */
    public function perMetode(): array
    {
        return BerandaService::penjualanPerMetodeAntara($this->tokoId, $this->periode->mulai(), $this->periode->selesai());
    }

    /**
     * Penjualan per jam (harian), per hari (mingguan), per tanggal (bulanan), atau per bulan (tahunan). Setiap
     * kelompok selalu ada, yang kosong bernilai 0.
     *
     * @return array<int, array{kunci: string, tanggal: Carbon, total: int, transaksi: int}>
     */
    public function grafik(): array
    {
        $kelompok = match ($this->periode->jenis) {
            'harian' => 'HOUR(waktu)',
            'tahunan' => 'MONTH(waktu)',
            default => 'DATE(waktu)',
        };

        $per = $this->penjualan($this->periode->mulai(), $this->periode->selesai())
            ->selectRaw("{$kelompok} as kunci, SUM(total) as jumlah, COUNT(*) as transaksi")
            ->groupBy('kunci')
            ->get()
            ->keyBy(fn ($b) => (string) $b->kunci);

        $mulai = $this->periode->mulai();
        $langkah = match ($this->periode->jenis) {
            'harian' => array_map(fn (int $j) => [(string) $j, $mulai->copy()->setHour($j)], range(0, 23)),
            'tahunan' => array_map(fn (int $b) => [(string) $b, $mulai->copy()->setMonth($b)], range(1, 12)),
            default => array_map(
                fn (int $h) => [$mulai->copy()->addDays($h)->toDateString(), $mulai->copy()->addDays($h)],
                range(0, (int) $mulai->diffInDays($this->periode->selesai()) - 1),
            ),
        };

        return array_map(fn (array $l) => [
            'kunci' => $l[0],
            'tanggal' => $l[1],
            'total' => (int) ($per->get($l[0])->jumlah ?? 0),
            'transaksi' => (int) ($per->get($l[0])->transaksi ?? 0),
        ], $langkah);
    }

    /**
     * "Paling laris": lima barang dengan nilai penjualan (Rp, jumlah subtotal) terbesar dalam periode, lalu jumlah
     * transaksi, lalu nama. Nilai rupiah dipakai karena satuan tiap barang berbeda (kg, botol, bungkus). Barang yang
     * sudah dihapus tidak tampil (uangnya tetap ikut di penjualan). persen = panjang bilah, terbesar = 100.
     *
     * @return Collection<int, array{barang: Barang, nilai: int, jumlah: string, transaksi: int, persen: int}>
     */
    public function palingLaris(): Collection
    {
        $baris = $this->penjualan($this->periode->mulai(), $this->periode->selesai())
            ->join('item_penjualan as i', 'i.penjualan_id', '=', 'penjualan.id')
            ->join('barang as b', 'b.id', '=', 'i.barang_id')
            ->where('b.toko_id', $this->tokoId)
            ->whereNull('b.deleted_at')
            ->selectRaw('i.barang_id, b.nama, SUM(i.subtotal) as nilai, SUM(i.jumlah) as jumlah, COUNT(DISTINCT penjualan.id) as transaksi')
            ->groupBy('i.barang_id', 'b.nama')
            ->orderByDesc('nilai')
            ->orderByDesc('transaksi')
            ->orderBy('b.nama')
            ->limit(self::JUMLAH_LAKU)
            ->get();

        $barang = Barang::with(['kategori', 'satuanJual'])
            ->where('barang.toko_id', $this->tokoId)
            ->whereIn('id', $baris->pluck('barang_id'))
            ->get()
            ->keyBy('id');
        $puncak = max(1, (int) $baris->max('nilai'));

        return $baris
            ->filter(fn ($b) => $barang->has($b->barang_id))
            ->map(fn ($b) => [
                'barang' => $barang->get($b->barang_id),
                'nilai' => (int) $b->nilai,
                'jumlah' => (string) $b->jumlah,
                'transaksi' => (int) $b->transaksi,
                'persen' => (int) round((int) $b->nilai / $puncak * 100),
            ])
            ->values();
    }

    /**
     * Pesanan online yang selesai (menurut waktu penjualannya) dan yang dibatalkan (menurut waktu terakhir diubah,
     * yaitu saat dibatalkan; pesanan dibatalkan tidak diubah lagi) dalam periode.
     *
     * @return array{selesai: int, dibatalkan: int}
     */
    public function pesananOnline(): array
    {
        $selesai = Pesanan::query()
            ->join('penjualan as p', 'p.id', '=', 'pesanan.penjualan_id')
            ->where('pesanan.toko_id', $this->tokoId)
            ->where('pesanan.status', Pesanan::SELESAI)
            ->where('p.waktu', '>=', $this->periode->mulai())
            ->where('p.waktu', '<', $this->periode->selesai())
            ->count();

        $dibatalkan = Pesanan::query()
            ->where('pesanan.toko_id', $this->tokoId)
            ->where('status', Pesanan::DIBATALKAN)
            ->where('updated_at', '>=', $this->periode->mulai())
            ->where('updated_at', '<', $this->periode->selesai())
            ->count();

        return ['selesai' => $selesai, 'dibatalkan' => $dibatalkan];
    }

    /**
     * Barang perlu dipesan menurut sisa stok saat ini (hanya ditampilkan di tab Harian), paling mendesak dulu.
     *
     * @return Collection<int, Barang>
     */
    public function perluDipesan(): Collection
    {
        return (new BerandaService($this->tokoId))->barangPerluDipesan();
    }

    /**
     * Persen perubahan untuk tampilan: null bila periode sebelumnya nol ("belum ada pembanding").
     *
     * @return array{arah: string, teks: string}|null arah: naik, turun, atau sama
     */
    public static function perbandingan(int $kini, int $lalu): ?array
    {
        if ($lalu <= 0) {
            return null;
        }
        if ($kini === $lalu) {
            return ['arah' => 'sama', 'teks' => 'Sama'];
        }

        $persen = intdiv(abs($kini - $lalu) * 100, $lalu);
        $angka = $persen < 1 ? '<1%' : $persen.'%';

        return $kini > $lalu ? ['arah' => 'naik', 'teks' => 'Naik '.$angka] : ['arah' => 'turun', 'teks' => 'Turun '.$angka];
    }

    // ---------------------------------------------------------------- Bantuan

    /** @return array{total: int, transaksi: int} */
    private function penjualanAntara(Carbon $mulai, Carbon $selesai): array
    {
        $b = $this->penjualan($mulai, $selesai)->selectRaw('COALESCE(SUM(total), 0) as jumlah, COUNT(*) as transaksi')->first();

        return ['total' => (int) $b->jumlah, 'transaksi' => (int) $b->transaksi];
    }

    /** Penjualan tersimpan milik toko ini antara $mulai (ikut) dan $selesai (tidak ikut). */
    private function penjualan(Carbon $mulai, Carbon $selesai)
    {
        return Penjualan::query()
            ->where('penjualan.toko_id', $this->tokoId)
            ->where('penjualan.status', Penjualan::TERSIMPAN)
            ->where('penjualan.waktu', '>=', $mulai)
            ->where('penjualan.waktu', '<', $selesai);
    }

    /** "36 botol" untuk baris Paling laris. */
    public static function teksJumlah(string $jumlah, ?string $satuan): string
    {
        return Str::of(Jumlah::tampil($jumlah).' '.($satuan ?? ''))->trim()->toString();
    }
}
