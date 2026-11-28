<?php

namespace App\Http\Middleware;

use App\Support\PenandaSesi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang dinonaktifkan pemilik dikeluarkan pada permintaan berikutnya (keamanan.md kontrol 2 dan 4).
 */
class PastikanAkunAktif
{
    public const PESAN = 'Akun Anda sudah dinonaktifkan. Hubungi pemilik toko.';

    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        if ($pengguna !== null && ! $pengguna->aktif()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            PenandaSesi::hapus();

            return redirect()->route('masuk')
                ->withErrors(['nama_pengguna' => self::PESAN]);
        }

        return $next($request);
    }
}
