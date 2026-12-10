<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua jawaban, termasuk halaman galat dan unduhan (keamanan.md "Kontrol tambahan").
 * - Tidak boleh dibingkai situs lain (clickjacking): X-Frame-Options dan CSP frame-ancestors.
 * - Peramban tidak menebak jenis berkas (nosniff).
 * - Alamat lengkap tidak dikirim ke situs lain (Referrer-Policy).
 * - Kamera hanya untuk WarungKita sendiri (pemindai barcode nanti); mikrofon, lokasi, dan pembayaran dimatikan.
 * - HSTS hanya bila permintaan lewat HTTPS.
 */
class HeaderKeamanan
{
    public const HEADER = [
        'X-Frame-Options' => 'DENY',
        'Content-Security-Policy' => "frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADER as $nama => $nilai) {
            if (! $response->headers->has($nama)) {
                $response->headers->set($nama, $nilai);
            }
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
