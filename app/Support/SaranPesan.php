<?php

namespace App\Support;

/**
 * Aturan saran di tabel "Analisis stok dan penjualan, 7 hari" Beranda (layar/beranda.md, database.md Keputusan 14).
 * Ambang tetap untuk semua toko dan hanya ditulis di sini.
 *
 * Urutan aturan:
 * 1. Stok 0 atau kurang: "Pesan sekarang" (juga bila tidak terjual 7 hari, karena penjualan 0 bisa terjadi
 *    justru karena barangnya habis).
 * 2. Tidak terjual sama sekali 7 hari (rata-rata 0): "Tidak laku 7 hari", tanpa angka "cukup untuk".
 * 3. Cukup untuk kurang dari AMBANG_SEKARANG hari: "Pesan sekarang".
 * 4. Cukup untuk kurang dari AMBANG_MINGGU_INI hari: "Pesan minggu ini".
 * 5. Selebihnya: "Aman".
 */
final class SaranPesan
{
    /** Panjang jendela analisis, termasuk hari ini. */
    public const HARI = 7;

    /** Cukup untuk kurang dari ini (hari): pesan sekarang. */
    public const AMBANG_SEKARANG = 3;

    /** Cukup untuk kurang dari ini (hari): pesan minggu ini. */
    public const AMBANG_MINGGU_INI = 7;

    public const SEKARANG = 'sekarang';

    public const MINGGU_INI = 'minggu_ini';

    public const AMAN = 'aman';

    public const TIDAK_LAKU = 'tidak_laku';

    /**
     * rata = terjual ÷ HARI (3 desimal, tidak dibulatkan); cukup = hari utuh dibulatkan ke bawah, null bila tidak laku.
     *
     * @param  string  $stokJual  stok dalam satuan jual
     * @param  string  $terjual  jumlah terjual HARI hari terakhir, satuan jual
     * @return array{rata: string, cukup: int|null, saran: string}
     */
    public static function hitung(string $stokJual, string $terjual): array
    {
        $rata = Jumlah::bagi($terjual, self::HARI);
        $habis = Jumlah::banding($stokJual, '0') <= 0;
        $tidakLaku = Jumlah::banding($rata, '0') <= 0;

        if ($habis) {
            return ['rata' => $rata, 'cukup' => 0, 'saran' => self::SEKARANG];
        }

        if ($tidakLaku) {
            return ['rata' => $rata, 'cukup' => null, 'saran' => self::TIDAK_LAKU];
        }

        // Pembagian dengan rata-rata yang tidak dibulatkan; hasil dibulatkan ke bawah ke hari utuh.
        $cukup = (int) bcdiv(Jumlah::normal($stokJual), $rata, 0);

        $saran = match (true) {
            $cukup < self::AMBANG_SEKARANG => self::SEKARANG,
            $cukup < self::AMBANG_MINGGU_INI => self::MINGGU_INI,
            default => self::AMAN,
        };

        return ['rata' => $rata, 'cukup' => $cukup, 'saran' => $saran];
    }

    public static function label(string $saran): string
    {
        return match ($saran) {
            self::SEKARANG => 'Pesan sekarang',
            self::MINGGU_INI => 'Pesan minggu ini',
            self::TIDAK_LAKU => 'Tidak laku 7 hari',
            default => 'Aman',
        };
    }

    /** Varian x-badge. */
    public static function varian(string $saran): string
    {
        return match ($saran) {
            self::SEKARANG => 'bad',
            self::MINGGU_INI => 'warn',
            self::TIDAK_LAKU => 'netral',
            default => 'ok',
        };
    }

    /** Kalimat rumus di bawah tabel; angka ambang diambil dari konstanta. */
    public static function penjelasan(bool $lengkap = true): string
    {
        $dasar = 'Cukup untuk = sisa dibagi rata-rata terjual per hari. Urut dari yang paling cepat habis.';

        return $lengkap
            ? $dasar.' Saran: kurang dari '.self::AMBANG_SEKARANG.' hari, pesan sekarang; kurang dari '
                .self::AMBANG_MINGGU_INI.' hari, pesan minggu ini.'
            : $dasar;
    }
}
