<?php

namespace App\Support;

use App\Models\Pesanan;
use App\Models\Toko;
use Illuminate\Support\Carbon;

/**
 * Teks tampilan pesanan online yang dipakai layar Pesanan online (staf) dan halaman toko publik (pelanggan).
 */
final class TampilanPesanan
{
    /** Urutan langkah yang maju (Dibatalkan bukan langkah). */
    public const LANGKAH = [Pesanan::BARU, Pesanan::DIPROSES, Pesanan::SIAP, Pesanan::SELESAI];

    public const LABEL = [
        Pesanan::BARU => 'Baru',
        Pesanan::DIPROSES => 'Diproses',
        Pesanan::SIAP => 'Siap',
        Pesanan::SELESAI => 'Selesai',
        Pesanan::DIBATALKAN => 'Dibatalkan',
    ];

    /** Varian x-badge per status. */
    public const VARIAN = [
        Pesanan::BARU => 'warn',
        Pesanan::DIPROSES => 'netral',
        Pesanan::SIAP => 'ok',
        Pesanan::SELESAI => 'ok',
        Pesanan::DIBATALKAN => 'netral',
    ];

    /** Keterangan langkah di halaman status pelanggan (TokoStatusHP.png). */
    public const KETERANGAN_LANGKAH = [
        Pesanan::BARU => 'Pesanan diterima toko',
        Pesanan::DIPROSES => 'Toko menyiapkan barang',
        Pesanan::SIAP => 'Siap diambil atau diantar',
        Pesanan::SELESAI => 'Barang diterima dan dibayar',
    ];

    public static function label(string $status): string
    {
        return self::LABEL[$status] ?? $status;
    }

    public static function varian(string $status): string
    {
        return self::VARIAN[$status] ?? 'netral';
    }

    /** Indeks langkah (0 sampai 3), -1 untuk Dibatalkan. */
    public static function langkah(string $status): int
    {
        $i = array_search($status, self::LANGKAH, true);

        return $i === false ? -1 : (int) $i;
    }

    /** "10.48" bila hari ini, "28 Nov 10.48" bila bukan. */
    public static function jam(Carbon $waktu): string
    {
        return $waktu->isToday() ? $waktu->format('H.i') : $waktu->copy()->locale('id')->translatedFormat('j M').' '.$waktu->format('H.i');
    }

    /** "hari ini 10.48" atau "28 Nov 2026, 10.48". */
    public static function waktu(Carbon $waktu): string
    {
        return $waktu->isToday()
            ? 'hari ini '.$waktu->format('H.i')
            : $waktu->copy()->locale('id')->translatedFormat('j M Y').', '.$waktu->format('H.i');
    }

    public static function caraTerima(string $cara): string
    {
        return $cara === 'antar' ? 'Antar' : 'Ambil di toko';
    }

    /** "08xx xxxx 4410" tetap, "081234567890" jadi "0812 3456 7890". */
    public static function nomor(string $noHp): string
    {
        return preg_match('/^\d{10,15}$/', $noHp) ? trim(chunk_split($noHp, 4, ' ')) : $noHp;
    }

    /**
     * Nomor untuk wa.me: angka dengan awalan 62. Null bila nomor tidak lengkap (mis. nomor contoh "08xx xxxx 4410").
     */
    public static function nomorWa(?string $noHp): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $noHp);
        if (! preg_match('/^(0|62)8\d{7,12}$/', $angka)) {
            return null;
        }

        return str_starts_with($angka, '0') ? '62'.substr($angka, 1) : $angka;
    }

    /** Tautan "Hubungi" ke pelanggan dengan pesan terisi sesuai status (layar/pesanan-online.md). */
    public static function tautanWa(Pesanan $pesanan, Toko $toko): ?string
    {
        $nomor = self::nomorWa($pesanan->no_hp);
        if ($nomor === null) {
            return null;
        }

        $halo = "Halo {$pesanan->nama_pelanggan}, pesanan {$pesanan->kode} di {$toko->nama}";
        $pesan = match ($pesanan->status) {
            Pesanan::SIAP => $pesanan->cara_terima === 'antar' ? "{$halo} sudah siap dan segera kami antar." : "{$halo} sudah siap diambil.",
            Pesanan::SELESAI => "{$halo} sudah selesai. Terima kasih.",
            Pesanan::DIBATALKAN => "{$halo} kami batalkan.",
            default => "{$halo} sedang kami siapkan.",
        };

        return 'https://wa.me/'.$nomor.'?text='.rawurlencode($pesan);
    }

    /** Alamat halaman toko tanpa "https://", untuk ditampilkan (tidak boleh patah baris). */
    public static function alamatToko(Toko $toko): string
    {
        return (string) preg_replace('#^https?://#', '', route('toko.katalog', $toko));
    }
}
