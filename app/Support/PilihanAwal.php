<?php

namespace App\Support;

use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\Toko;

/**
 * Isi awal kategori dan satuan setiap toko (docs/desain/data-contoh.md "Daftar pilihan awal").
 * Dipakai saat toko baru didaftarkan dan oleh seeder data contoh. Pengguna menambah sendiri lewat combobox.
 */
final class PilihanAwal
{
    /** 18 kategori awal (tahap 9), masing-masing punya ikon di GambarBarang. Toko lama tidak diubah. */
    public const KATEGORI = [
        'Sembako', 'Telur dan bahan segar', 'Makanan', 'Makanan ringan', 'Permen dan cokelat', 'Roti dan kue',
        'Makanan beku', 'Minuman', 'Kopi dan teh', 'Susu', 'Bumbu dan saus', 'Sabun dan kebersihan',
        'Kebersihan rumah', 'Bayi dan kewanitaan', 'Obat dan kesehatan', 'Rumah tangga', 'Gas dan galon', 'Kemasan',
    ];

    public const SATUAN_BELI = ['karton', 'dus', 'bal', 'karung', 'sak', 'papan', 'renteng', 'pak', 'lusin', 'kodi', 'slop', 'ikat'];

    public const SATUAN_JUAL = ['botol', 'bungkus', 'sachet', 'butir', 'pcs', 'kg', 'gram', 'liter', 'papan', 'renteng', 'pak'];

    /**
     * Tulis kategori dan satuan awal untuk toko itu. Satuan yang ada di kedua daftar berjenis "keduanya".
     *
     * @return array{kategori: array<string, Kategori>, satuan: array<string, Satuan>}
     */
    public static function isi(Toko $toko): array
    {
        $kategori = [];
        foreach (self::KATEGORI as $nama) {
            $kategori[$nama] = Kategori::create(['toko_id' => $toko->id, 'nama' => $nama]);
        }

        $satuan = [];
        foreach (array_unique([...self::SATUAN_BELI, ...self::SATUAN_JUAL]) as $nama) {
            $beli = in_array($nama, self::SATUAN_BELI, true);
            $jual = in_array($nama, self::SATUAN_JUAL, true);
            $satuan[$nama] = Satuan::create([
                'toko_id' => $toko->id,
                'nama' => $nama,
                'jenis' => $beli && $jual ? 'keduanya' : ($beli ? 'beli' : 'jual'),
            ]);
        }

        return ['kategori' => $kategori, 'satuan' => $satuan];
    }
}
