<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Penanda "perangkat ini pernah masuk" (layar/keamanan.md "Sesi berakhir").
 *
 * Saat sesi habis (120 menit tanpa aktivitas) data sesi hilang, jadi server tidak bisa membedakan tamu baru dari
 * pengguna yang sesinya berakhir. Cookie kecil ini dipasang saat masuk dan dihapus saat keluar. Bila tamu tanpa
 * sesi tetapi dengan penanda ini membuka halaman aplikasi, halaman Masuk menampilkan lembar "Sesi berakhir".
 * Isinya hanya "1": bukan kunci masuk dan tidak memberi akses apa pun.
 */
final class PenandaSesi
{
    public const COOKIE = 'warungkita_pernah_masuk';

    /** 30 hari. Lebih lama dari itu cukup tampil sebagai halaman Masuk biasa. */
    public const MENIT = 60 * 24 * 30;

    public static function pasang(): void
    {
        Cookie::queue(Cookie::make(self::COOKIE, '1', self::MENIT, null, null, null, true, false, 'lax'));
    }

    public static function hapus(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    /** Tamu yang dulu masuk di perangkat ini dan tidak menekan Keluar: sesinya berakhir. */
    public static function sesiBerakhir(Request $request): bool
    {
        return $request->user() === null && $request->cookies->has(self::COOKIE);
    }
}
