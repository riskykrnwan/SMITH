<?php

namespace App\Exceptions;

/**
 * Stok tercatat kurang dari jumlah yang dijual (Keputusan 3). Penjualan tetap boleh disimpan
 * setelah pengguna menjawab "Tetap catat?" (parameter $tetapCatat di StokService).
 */
class StokKurangException extends AturanStokException
{
    /**
     * @param  array<int, array{barang_id:int, nama:string, stok:string, diminta:string, teks:string}>  $kekurangan
     */
    public function __construct(public readonly array $kekurangan)
    {
        parent::__construct(implode(' ', array_map(
            fn (array $k) => "{$k['nama']}: stok tercatat {$k['teks']}.",
            $kekurangan,
        )).' Tetap catat?');
    }
}
