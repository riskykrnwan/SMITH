<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian: ->middleware('peran:pemilik'). Rute ditolak di server (403), bukan hanya disembunyikan dari menu.
 */
class PastikanPeran
{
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

            abort(403, 'Halaman ini khusus pemilik.');
        }

        return $next($request);
    }
}
