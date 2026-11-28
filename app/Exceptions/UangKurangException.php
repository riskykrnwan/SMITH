<?php

namespace App\Exceptions;

use App\Support\Rupiah;

/**
 * Bayar tunai dengan uang diterima kurang dari total penjualan yang dihitung server (tahap 6, jual.md).
 * Penjualan tidak disimpan dan stok tidak berubah.
 */
class UangKurangException extends AturanStokException
{
    public function __construct(public readonly int $total, public readonly int $uangDiterima)
    {
        parent::__construct('Uang kurang '.Rupiah::tampil($total - $uangDiterima).'. Total '.Rupiah::tampil($total).'.');
    }
}
