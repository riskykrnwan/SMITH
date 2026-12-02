<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian: ->middleware('peran:pemilik') atau ->middleware('peran:pemilik,pekerja'). Rute ditolak di server (403),
 * bukan hanya disembunyikan dari menu.
 */
class PastikanPeran
{
    /** Pesan 403 untuk rute yang bukan untuk peran pengguna (mis. pemasok di Catat jual). */
    public const PESAN_PERAN = 'Halaman ini tidak tersedia untuk akun Anda.';

    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $pengguna = $request->user();

        if ($pengguna === null || ! in_array($pengguna->peran, $peran, true)) {
            // Jejak penolakan (keamanan.md: "Percobaan ini tercatat.").
            Log::warning('Akses ditolak', [
                'pengguna_id' => $pengguna?->id,
                'peran' => $pengguna?->peran,
                'rute' => $request->route()?->getName(),
                'ip' => $request->ip(),
            ]);

            abort(403, $peran === [Pengguna::PEMILIK] ? 'Halaman ini khusus pemilik.' : self::PESAN_PERAN);
        }

        return $next($request);
    }
}
