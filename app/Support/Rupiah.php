<?php

namespace App\Support;

/** Tampilan rupiah tanpa spasi dan tanpa desimal: "Rp46.000". */
final class Rupiah
{
    public static function tampil(int $nilai): string
    {
        return ($nilai < 0 ? '-' : '').'Rp'.number_format(abs($nilai), 0, ',', '.');
    }
}
