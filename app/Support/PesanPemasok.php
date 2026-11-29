<?php

namespace App\Support;

use App\Models\Pengguna;
use Illuminate\Support\Str;

/**
 * Teks dan tautan untuk Pemasok dan Pesan ke pemasok (layar/pesan-pemasok.md).
 * Isi pesan yang sama disusun ulang di peramban (resources/js/pesan-pemasok.js) saat jumlah diubah;
 * kedua tempat harus menghasilkan teks yang sama.
 */
final class PesanPemasok
{
    /**
     * "Halo {pemasok}, pesanan {toko}:" lalu "- {barang} {jumlah} {satuan}" per barang, lalu "Terima kasih.".
     * Baris dengan jumlah 0 tidak ditulis.
     *
     * @param  array<int, array{nama: string, jumlah: string|int|float, satuan: string}>  $baris
     */
    public static function isi(string $pemasok, string $toko, array $baris): string
    {
        $teks = ["Halo {$pemasok}, pesanan {$toko}:"];
        foreach ($baris as $b) {
            if (Jumlah::banding($b['jumlah'], '0') > 0) {
                $teks[] = "- {$b['nama']} ".Jumlah::tampil($b['jumlah'])." {$b['satuan']}";
            }
        }
        $teks[] = 'Terima kasih.';

        return implode("\n", $teks);
    }

    /**
     * Nomor untuk wa.me: hanya angka, awalan 0 diganti 62. Null bila nomor kosong atau bukan nomor HP yang sah
     * (mis. "08xx xxxx xxxx" di data contoh), supaya tidak terbentuk tautan WhatsApp yang salah.
     */
    public static function nomorInternasional(?string $nomor): ?string
    {
        if (! is_string($nomor) || ! preg_match('/^[\d\s+\-().]+$/', $nomor)) {
            return null;
        }

        $lokal = Pengguna::normalkanNoHp($nomor);
        if (! $lokal || ! preg_match('/^08\d{8,13}$/', $lokal)) {
            return null;
        }

        return '62'.substr($lokal, 1);
    }

    /** https://wa.me/62...?text=... (pesan di-URL-encode). Null bila pemasok belum punya nomor. */
    public static function urlWhatsApp(?string $nomor, string $pesan): ?string
    {
        $internasional = self::nomorInternasional($nomor);

        return $internasional ? 'https://wa.me/'.$internasional.'?text='.rawurlencode($pesan) : null;
    }

    /** "081234567890" jadi "0812 3456 7890". Nilai yang bukan angka saja ditampilkan apa adanya. */
    public static function tampilNomor(?string $nomor): ?string
    {
        if ($nomor === null || trim($nomor) === '') {
            return null;
        }

        return preg_match('/^\d+$/', $nomor) ? implode(' ', str_split($nomor, 4)) : $nomor;
    }

    /** Huruf awal nama untuk avatar. */
    public static function inisial(string $nama): string
    {
        return Str::upper(mb_substr(trim($nama), 0, 1)) ?: '?';
    }
}
