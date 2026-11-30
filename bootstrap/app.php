<?php

use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Middleware\PastikanPeran;
use App\Support\PenandaSesi;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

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

        // Kata sandi tidak pernah diubah (tahap 10): TrimStrings bawaan hanya mengecualikan "password", jadi spasi di
        // awal atau akhir kata_sandi dulu ikut dipotong. Spasi adalah bagian dari kata sandi.
        $middleware->trimStrings(except: ['kata_sandi', 'kata_sandi_lama', 'kata_sandi_baru', 'kata_sandi_confirmation']);

        // Dibuka lewat Cloudflare Tunnel (HTTPS di depan, HTTP ke server lokal): percayai header X-Forwarded-*
        // supaya URL aset, aksi form, dan redirect memakai https dan host publik. Hanya dari localhost, karena
        // cloudflared jalan di laptop yang sama (di Windows localhost bisa lewat IPv4 atau IPv6). Permintaan dari
        // alamat lain (mis. LAN) tidak dipercaya, jadi X-Forwarded-For palsu tidak bisa melewati rate limit per IP.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        // Header keamanan di semua jawaban (keamanan.md, HeaderKeamanan).
        $middleware->append(HeaderKeamanan::class);

        // Tamu diarahkan ke /masuk; pengguna yang sudah masuk diarahkan ke halaman awal perannya.
        // Tamu yang dulu masuk di perangkat ini dan tidak menekan Keluar berarti sesinya berakhir:
        // halaman Masuk menampilkan lembar "Sesi berakhir" (layar/keamanan.md).
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->hasSession() && PenandaSesi::sesiBerakhir($request)) {
                $request->session()->flash('sesi_berakhir', true);
                PenandaSesi::hapus();
            }

            return route('masuk');
        });
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->halamanAwal());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kata sandi tidak pernah ikut disimpan sebagai isian lama di sesi saat validasi gagal.
        $exceptions->dontFlash(['kata_sandi', 'kata_sandi_lama', 'kata_sandi_baru', 'kata_sandi_confirmation', 'password', 'password_confirmation', 'current_password']);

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

        // 419 (token CSRF tidak cocok). Form tidak pernah diproses, jadi tidak ada yang tersimpan.
        // - Form Masuk atau Daftar yang terlalu lama terbuka: kembali ke form dengan pesan, isian (tanpa kata sandi) tetap.
        // - Sesi sudah berakhir: halaman Masuk dengan lembar "Sesi berakhir"; setelah masuk kembali ke halaman tadi.
        // - Pengguna masih masuk (mis. token berganti di tab lain): halaman 419 di dalam kerangka (errors/419).
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson() || ! $request->hasSession()) {
                return null;
            }

            $rute = $request->route()?->getName();
            if (in_array($rute, ['masuk.kirim', 'daftar.kirim'], true)) {
                return redirect()->route($rute === 'masuk.kirim' ? 'masuk' : 'daftar')
                    ->withInput($request->except(['kata_sandi', '_token']))
                    ->withErrors(['umum' => 'Halaman sudah terlalu lama terbuka. Silakan coba lagi.']);
            }

            // Halaman toko publik: pelanggan kembali ke katalog toko itu dengan pesan (keranjang ikut sesi yang habis).
            if (Str::startsWith((string) $rute, 'toko.') && $request->route('toko')) {
                return redirect()->route('toko.katalog', $request->route('toko'))
                    ->with('toko_kabar', 'Halaman sudah terlalu lama terbuka. Silakan pilih barang lagi.');
            }

            // Masih masuk, atau tamu yang memang belum pernah masuk di perangkat ini: halaman 419 biasa.
            if (! PenandaSesi::sesiBerakhir($request)) {
                return null;
            }

            $sebelum = url()->previous();
            if (Str::startsWith($sebelum, url('/').'/') && ! Str::startsWith($sebelum, route('masuk'))) {
                $request->session()->put('url.intended', $sebelum);
            }
            PenandaSesi::hapus();

            return redirect()->route('masuk')->with('sesi_berakhir', true);
        });
    })->create();
