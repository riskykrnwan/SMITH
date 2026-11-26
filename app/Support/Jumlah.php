<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Hitungan jumlah barang (decimal 12,3) memakai bcmath supaya tidak ada galat pembulatan float.
 * Semua nilai berupa string angka dengan titik desimal, mis. "36.000" atau "-2.500".
 */
final class Jumlah
{
    public const SKALA = 3;

    public static function normal(string|int|float $nilai): string
    {
        if (is_float($nilai)) {
            $nilai = number_format($nilai, self::SKALA, '.', '');
        }

        $nilai = trim((string) $nilai);

        if (! preg_match('/^-?\d+(\.\d+)?$/', $nilai)) {
            throw new InvalidArgumentException("Jumlah tidak valid: {$nilai}");
        }

        return bcadd($nilai, '0', self::SKALA);
    }

    public static function tambah(string|int|float $a, string|int|float $b): string
    {
        return bcadd(self::normal($a), self::normal($b), self::SKALA);
    }

    public static function kurang(string|int|float $a, string|int|float $b): string
    {
        return bcsub(self::normal($a), self::normal($b), self::SKALA);
    }

    public static function kali(string|int|float $a, string|int|float $b): string
    {
        return bcmul(self::normal($a), self::normal($b), self::SKALA);
    }

    public static function bagi(string|int|float $a, string|int|float $b): string
    {
        return bcdiv(self::normal($a), self::normal($b), self::SKALA);
    }

    public static function banding(string|int|float $a, string|int|float $b): int
    {
        return bccomp(self::normal($a), self::normal($b), self::SKALA);
    }

    public static function negatif(string|int|float $a): string
    {
        return bcmul(self::normal($a), '-1', self::SKALA);
    }

    /** Bagian bulat ke bawah (untuk nilai >= 0). */
    public static function bulatBawah(string|int|float $a): string
    {
        return bcadd(self::normal($a), '0', 0);
    }

    /** Lebih dari 0 dan paling banyak 3 desimal. */
    public static function positifSah(string|int|float $nilai): bool
    {
        $teks = trim((string) $nilai);

        return (bool) preg_match('/^\d+(\.\d{1,3})?$/', $teks) && bccomp($teks, '0', self::SKALA) === 1;
    }

    /** Rupiah = jumlah x harga, dibulatkan ke rupiah terdekat. */
    public static function rupiah(string|int|float $jumlah, int $harga): int
    {
        $hasil = bcmul(self::normal($jumlah), (string) $harga, self::SKALA);

        return (int) bcadd($hasil, bccomp($hasil, '0', self::SKALA) >= 0 ? '0.5' : '-0.5', 0);
    }

    /** Tampilan Indonesia: "36", "1,5", "-2". */
    public static function tampil(string|int|float $nilai): string
    {
        $teks = rtrim(rtrim(self::normal($nilai), '0'), '.');
        if ($teks === '-0') {
            $teks = '0';
        }

        [$bulat, $pecahan] = array_pad(explode('.', $teks, 2), 2, null);
        $tanda = str_starts_with($bulat, '-') ? '-' : '';
        $bulat = number_format((int) ltrim($bulat, '-'), 0, ',', '.');

        return $tanda.$bulat.($pecahan !== null ? ','.$pecahan : '');
    }
}
