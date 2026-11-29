<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\DaftarRequest;
use App\Services\PendaftaranService;
use App\Support\PenandaSesi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Daftar toko baru (layar/masuk-daftar.md). Hanya pemilik yang mendaftar; akun pekerja dibuat pemilik.
 * Setelah mendaftar pemilik langsung masuk dan diarahkan ke Panduan awal (layar/panduan-awal.md).
 */
class DaftarController extends Controller
{
    public function create(): View
    {
        return view('auth.masuk', ['tab' => 'daftar']);
    }

    public function store(DaftarRequest $request, PendaftaranService $pendaftaran): RedirectResponse
    {
        $pemilik = $pendaftaran->daftar($request->dataPendaftaran());
        $request->catatBerhasil();

        Auth::login($pemilik);
        $request->session()->regenerate();
        PenandaSesi::pasang();

        // Jejak tanpa kata sandi dan tanpa nomor HP (keamanan.md risiko 5).
        Log::info('Toko didaftarkan', ['toko_id' => $pemilik->toko_id, 'pengguna_id' => $pemilik->id, 'ip' => $request->ip()]);

        return redirect()->route('panduan.langkah', 'toko');
    }
}
