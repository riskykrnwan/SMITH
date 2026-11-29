<?php

namespace App\Support;

use App\Models\Barang;
use Illuminate\Support\Str;

/**
 * Gambar barang di kartu dan daftar. database.md: foto_path kosong = ikon otomatis.
 *
 * Urutan (tahap 9): foto barang, lalu kata di nama barang yang punya ikon sendiri (beras, minyak, gula, mi, air),
 * lalu nama kategori (18 kategori, PilihanAwal::KATEGORI), lalu kata kunci sinonim di nama barang atau nama
 * kategori ("kecap" = Bumbu dan saus, "galon" = Gas dan galon), lalu null = ikon Phosphor "package" di tampilan.
 * Semua pencocokan tanpa beda huruf besar-kecil. Ikon kategori baru: aset/kategori-*.svg (40 x 40, garis
 * #23472F 2px, isian dari palet ikon barang yang sudah ada).
 */
final class GambarBarang
{
    /** Kata di nama barang => berkas ikon (desain memberi ikon berbeda untuk barang sekategori). */
    private const NAMA = [
        'beras' => 'barang-beras.svg',
        'minyak' => 'barang-minyak.svg',
        'gula' => 'barang-gula.svg',
        'mi' => 'barang-mi.svg',
        'mie' => 'barang-mi.svg',
        'air' => 'barang-air.svg',
    ];

    /** Nama kategori (huruf kecil) => berkas ikon. Urutan sama dengan PilihanAwal::KATEGORI. */
    private const KATEGORI = [
        'sembako' => 'barang-beras.svg',
        'telur dan bahan segar' => 'kategori-telur.svg',
        'makanan' => 'barang-mi.svg',
        'makanan ringan' => 'kategori-keripik.svg',
        'permen dan cokelat' => 'kategori-permen.svg',
        'roti dan kue' => 'kategori-roti.svg',
        'makanan beku' => 'kategori-beku.svg',
        'minuman' => 'barang-air.svg',
        'kopi dan teh' => 'kategori-kopi.svg',
        'susu' => 'kategori-susu.svg',
        'bumbu dan saus' => 'kategori-saus.svg',
        'sabun dan kebersihan' => 'kategori-sabun.svg',
        'kebersihan rumah' => 'kategori-pembersih.svg',
        'bayi dan kewanitaan' => 'kategori-bayi.svg',
        'obat dan kesehatan' => 'kategori-obat.svg',
        'rumah tangga' => 'kategori-rumah-tangga.svg',
        'gas dan galon' => 'kategori-gas.svg',
        'kemasan' => 'kategori-kemasan.svg',
    ];

    /** Kata kunci sinonim => nama kategori. Dicari di kata nama barang, lalu di kata nama kategori. */
    private const SINONIM = [
        'telur dan bahan segar' => ['telur', 'ayam', 'daging', 'ikan', 'sayur', 'sayuran', 'tahu', 'tempe', 'bawang', 'cabai', 'cabe', 'tomat', 'buah', 'segar'],
        'makanan ringan' => ['keripik', 'kripik', 'kerupuk', 'krupuk', 'snack', 'camilan', 'cemilan', 'kacang', 'biskuit'],
        'permen dan cokelat' => ['permen', 'cokelat', 'coklat', 'wafer', 'jeli', 'jelly', 'lolipop', 'manisan'],
        'roti dan kue' => ['roti', 'kue', 'bolu', 'donat'],
        'makanan beku' => ['nugget', 'sosis', 'beku', 'frozen', 'bakso'],
        'kopi dan teh' => ['kopi', 'teh'],
        'susu' => ['susu', 'yogurt', 'yoghurt', 'keju', 'mentega'],
        'bumbu dan saus' => ['kecap', 'saos', 'saus', 'sambal', 'bumbu', 'garam', 'merica', 'lada', 'micin', 'penyedap', 'terasi', 'santan', 'cuka'],
        'sabun dan kebersihan' => ['sabun', 'deterjen', 'detergen', 'sampo', 'shampo', 'shampoo', 'odol', 'gigi', 'sikat', 'kebersihan'],
        'kebersihan rumah' => ['pembersih', 'pel', 'karbol', 'pewangi', 'pengharum', 'pemutih', 'nyamuk'],
        'bayi dan kewanitaan' => ['popok', 'pampers', 'diapers', 'pembalut', 'bayi', 'kewanitaan'],
        'obat dan kesehatan' => ['obat', 'vitamin', 'masker', 'plester', 'kesehatan', 'jamu'],
        'rumah tangga' => ['korek', 'lilin', 'baterai', 'lampu', 'tisu', 'tissue', 'ember', 'sapu'],
        'gas dan galon' => ['galon', 'elpiji', 'lpg', 'gas', 'tabung'],
        'kemasan' => ['kemasan', 'plastik', 'kantong', 'kresek', 'kardus', 'sedotan', 'styrofoam'],
        'minuman' => ['minuman', 'sirup', 'soda', 'jus'],
        'sembako' => ['sembako', 'tepung', 'terigu'],
        'makanan' => ['makanan', 'sarden', 'kornet'],
    ];

    /**
     * Aturan yang sama untuk pratinjau di peramban (form Tambah barang, resources/js/barang.js):
     * kata nama => URL, kategori => URL, kata sinonim => URL.
     *
     * @return array{nama: array<string, string>, kategori: array<string, string>, sinonim: array<string, string>}
     */
    public static function peta(): array
    {
        $url = fn (string $berkas) => asset('aset/'.$berkas);

        $sinonim = [];
        foreach (self::SINONIM as $kategori => $kata) {
            foreach ($kata as $k) {
                $sinonim[$k] ??= $url(self::KATEGORI[$kategori]);
            }
        }

        return [
            'nama' => array_map($url, self::NAMA),
            'kategori' => array_map($url, self::KATEGORI),
            'sinonim' => $sinonim,
        ];
    }

    public static function url(Barang $barang): ?string
    {
        if ($barang->foto_path) {
            return asset('storage/'.$barang->foto_path);
        }

        $berkas = self::berkas($barang->nama, $barang->kategori?->nama);

        return $berkas ? asset('aset/'.$berkas) : null;
    }

    /** Nama berkas ikon untuk nama barang dan nama kategori, atau null (ikon paket). */
    public static function berkas(string $nama, ?string $kategori): ?string
    {
        $kataNama = self::kata($nama);

        foreach ($kataNama as $k) {
            if (isset(self::NAMA[$k])) {
                return self::NAMA[$k];
            }
        }

        $kategori = trim(preg_replace('/\s+/u', ' ', Str::lower((string) $kategori)));
        if (isset(self::KATEGORI[$kategori])) {
            return self::KATEGORI[$kategori];
        }

        foreach ([...$kataNama, ...self::kata($kategori)] as $k) {
            foreach (self::SINONIM as $namaKategori => $daftar) {
                if (in_array($k, $daftar, true)) {
                    return self::KATEGORI[$namaKategori];
                }
            }
        }

        return null;
    }

    /** @return array<int, string> kata huruf kecil */
    private static function kata(string $teks): array
    {
        return preg_split('/[^a-z0-9]+/', Str::lower($teks), -1, PREG_SPLIT_NO_EMPTY);
    }
}
