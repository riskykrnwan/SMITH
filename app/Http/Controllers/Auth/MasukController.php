<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasukRequest;
use App\Support\PenandaSesi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Masuk dan keluar (keamanan.md kontrol 1 dan 4, layar/masuk-daftar.md, layar/keamanan.md).
 */
class MasukController extends Controller
{
    public function create(): View
    {
        return view('auth.masuk', ['tab' => 'masuk']);
    }

    public function store(MasukRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Cegah session fixation: ID sesi diganti setelah masuk.
        $request->session()->regenerate();
        PenandaSesi::pasang();

        $pengguna = $request->user();
        Log::info('Masuk berhasil', [
            'pengguna_id' => $pengguna->id,
            'toko_id' => $pengguna->toko_id,
            'tetap_masuk' => $request->boolean('tetap_masuk'),
            'ip' => $request->ip(),
        ]);

        return redirect()->intended($pengguna->halamanAwal());
    }

    public function destroy(Request $request): RedirectResponse
    {
        $pengguna = $request->user();

        Auth::guard('web')->logout();

        // Sesi dihapus, ID sesi dan token CSRF diganti.
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        PenandaSesi::hapus();

        if ($pengguna) {
            Log::info('Keluar', ['pengguna_id' => $pengguna->id, 'ip' => $request->ip()]);
        }

        return redirect()->route('masuk')->with('status', 'Anda sudah keluar.');
    }
}
