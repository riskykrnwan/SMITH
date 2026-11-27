<?php

namespace App\Support;

/**
 * Sumbu y grafik batang (x-bar-chart): langkah "rapi" (1, 2, 2,5, 5 x 10^n) dengan paling banyak 4 garis
 * di atas nol. Contoh: puncak Rp2.450.000 memberi garis 0, 1 jt, 2 jt, 3 jt seperti desain.
 */
final class SkalaGrafik
{
    public const GARIS_MAKS = 4;

    /** @return array{maks: int, garis: array<int, array{nilai: int, label: string}>} */
    public static function untuk(int $puncak): array
    {
        $langkah = self::langkah(max($puncak, 0));
        $jumlah = max(1, (int) ceil(max($puncak, 0) / $langkah));

        $garis = [];
        for ($k = 0; $k <= $jumlah; $k++) {
            $nilai = (int) round($k * $langkah);
            $garis[] = ['nilai' => $nilai, 'label' => self::label($nilai)];
        }

        return ['maks' => (int) round($jumlah * $langkah), 'garis' => $garis];
    }

    private static function langkah(int $puncak): float
    {
        if ($puncak <= 0) {
            return 100_000;
        }

        $pangkat = 10 ** floor(log10($puncak / self::GARIS_MAKS));
        foreach ([1, 2, 2.5, 5, 10] as $kali) {
            $langkah = $kali * $pangkat;
            if (ceil($puncak / $langkah) <= self::GARIS_MAKS) {
                return max($langkah, 1);
            }
        }

        return 10 * $pangkat;
    }

    /** "3 jt", "1,5 jt", "500 rb", "0". */
    public static function label(int $nilai): string
    {
        return match (true) {
            $nilai >= 1_000_000 => Jumlah::tampil(Jumlah::bagi($nilai, 1_000_000)).' jt',
            $nilai >= 1_000 => Jumlah::tampil(Jumlah::bagi($nilai, 1_000)).' rb',
            default => Jumlah::tampil($nilai),
        };
    }
}
