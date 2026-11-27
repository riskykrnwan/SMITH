<?php

namespace App\Support;

use App\Models\Barang;
use Illuminate\Support\Str;

/**
 * Gambar barang di kartu dan daftar. database.md: foto_path kosong = ikon otomatis.
 *
 * Urutan: foto barang, lalu ikon yang cocok dengan nama barang (aset/barang-*.svg), lalu ikon dari kategori.
 * Pencocokan nama dibutuhkan karena desain memberi ikon berbeda untuk barang sekategori
 * (beras, minyak goreng, dan gula pasir sama-sama Sembako). Null = tidak ada ikon yang cocok;
 * tampilan memakai ikon Phosphor "package".
 */
final class GambarBarang
{
    /** Kata di nama barang => berkas ikon. */
    private const NAMA = [
        'beras' => 'barang-beras.svg',
        'minyak' => 'barang-minyak.svg',
        'gula' => 'barang-gula.svg',
        'mi' => 'barang-mi.svg',
        'mie' => 'barang-mi.svg',
        'air' => 'barang-air.svg',
    ];

    /** Nama kategori (huruf kecil) => berkas ikon. */
    private const KATEGORI = [
        'sembako' => 'barang-beras.svg',
        'makanan' => 'barang-mi.svg',
        'minuman' => 'barang-air.svg',
    ];

    /**
     * Aturan yang sama untuk pratinjau di peramban (form Tambah barang): kata nama => URL, kategori => URL.
     *
     * @return array{nama: array<string, string>, kategori: array<string, string>}
     */
    public static function peta(): array
    {
        return [
            'nama' => array_map(fn ($f) => asset('aset/'.$f), self::NAMA),
            'kategori' => array_map(fn ($f) => asset('aset/'.$f), self::KATEGORI),
        ];
    }

    public static function url(Barang $barang): ?string
    {
        if ($barang->foto_path) {
            return asset('storage/'.$barang->foto_path);
        }

        $kata = preg_split('/[^a-z0-9]+/', Str::lower($barang->nama), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($kata as $k) {
            if (isset(self::NAMA[$k])) {
                return asset('aset/'.self::NAMA[$k]);
            }
        }

        $kategori = Str::lower((string) $barang->kategori?->nama);

        return isset(self::KATEGORI[$kategori]) ? asset('aset/'.self::KATEGORI[$kategori]) : null;
    }
}
