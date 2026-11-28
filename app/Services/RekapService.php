<?php

namespace App\Services;

use App\Models\Barang;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Angka Rekap harian (layar/rekap.md, database.md "Perhitungan untuk layar"). Hanya membaca.
 *
 * Semua hitungan dipinjam dari BerandaService dengan "hari ini" = tanggal terpilih, supaya rumusnya tidak
 * ditulis dua kali. Rekap memakai tanggal kalender WIB 00.00 sampai 23.59 (rekap.md keputusan 1) dan hanya
 * penjualan berstatus tersimpan.
 */
class RekapService
{
    /** Jumlah baris "Paling sering dibeli" (desain: tiga barang). */
    public const JUMLAH_LAKU = 3;

    private readonly BerandaService $dasar;

    private readonly Carbon $tanggal;

    public function __construct(int $tokoId, Carbon $tanggal)
    {
        $this->tanggal = $tanggal->copy()->startOfDay();
        $this->dasar = new BerandaService($tokoId, $this->tanggal);
    }

    public function tanggal(): Carbon
    {
        return $this->tanggal->copy();
    }

    public function hariIni(): bool
    {
        return $this->tanggal->isSameDay(Carbon::today());
    }

    /**
     * Tiga angka di kepala rekap. Selisih = penjualan dikurangi barang masuk; bukan laba (boleh negatif).
     *
     * @return array{penjualan: int, transaksi: int, masuk: int, nota: int, selisih: int}
     */
    public function ringkasan(): array
    {
        $penjualan = $this->dasar->penjualanHari();
        $masuk = $this->dasar->barangMasukHariIni();

        return [
            'penjualan' => $penjualan['total'],
            'transaksi' => $penjualan['transaksi'],
            'masuk' => $masuk['total'],
            'nota' => $masuk['nota'],
            'selisih' => $penjualan['total'] - $masuk['total'],
        ];
    }

    /**
     * Rincian penjualan tanggal itu per metode bayar (sama dengan Beranda, BerandaService::penjualanPerMetode).
     *
     * @return array<int, array{kunci: string, label: string, total: int, transaksi: int}>
     */
    public function perMetode(): array
    {
        return $this->dasar->penjualanPerMetode();
    }

    /**
     * Barang yang paling sering dibeli pada tanggal itu. persen = panjang bilah, terbesar = 100.
     *
     * @return Collection<int, array{barang: Barang, transaksi: int, persen: int}>
     */
    public function palingSeringDibeli(): Collection
    {
        $laku = $this->dasar->palingSeringDibeli(self::JUMLAH_LAKU, 1);
        $puncak = max(1, (int) $laku->max('transaksi'));

        return $laku->map(fn (array $r) => $r + ['persen' => (int) round($r['transaksi'] / $puncak * 100)]);
    }

    /**
     * Barang perlu dipesan, paling mendesak dulu. Selalu keadaan stok saat ini (rekap.md catatan penerapan).
     *
     * @return Collection<int, Barang>
     */
    public function perluDipesan(): Collection
    {
        return $this->dasar->barangPerluDipesan();
    }
}
