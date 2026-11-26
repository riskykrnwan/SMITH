<?php

use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Middleware\PastikanPeran;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'peran' => PastikanPeran::class,
            'aktif' => PastikanAkunAktif::class,
        ]);

        // Tamu diarahkan ke /masuk; pengguna yang sudah masuk diarahkan ke halaman awal perannya.
        $middleware->redirectGuestsTo(fn () => route('masuk'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->halamanAwal());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Penolakan dari Policy (403) dicatat seperti penolakan peran (keamanan.md: "Percobaan ini tercatat.").
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            Log::warning('Akses ditolak', [
                'pengguna_id' => $request->user()?->id,
                'rute' => $request->route()?->getName(),
                'alasan' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
