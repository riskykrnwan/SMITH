<?php

namespace App\Http\Controllers;

use App\Models\Pemberitahuan;
use App\Services\PemberitahuanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Daftar pemberitahuan (docs/desain/layar/pemberitahuan.md). Semua peran yang masuk. Hanya pemberitahuan milik
 * pengguna ini di tokonya (Pemberitahuan::untuk, di atas global scope toko); milik orang lain menjawab 404.
 */
class PemberitahuanController extends Controller
{
    public const PER_HALAMAN = 20;

    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $daftar = Pemberitahuan::untuk($pengguna)->latest()->orderByDesc('id')->paginate(self::PER_HALAMAN);

        return view('pemberitahuan.index', [
            'daftar' => $daftar,
            'belum' => Pemberitahuan::untuk($pengguna)->belumDibaca()->count(),
        ]);
    }

    /** Tandai sudah dibaca, lalu buka tujuannya (atau kembali ke daftar bila tujuannya tidak ada lagi). */
    public function buka(Request $request, int $pemberitahuan): RedirectResponse
    {
        $p = Pemberitahuan::untuk($request->user())->findOrFail($pemberitahuan);

        if (! $p->sudahDibaca()) {
            $p->forceFill(['dibaca_pada' => Carbon::now()])->save();
        }

        return redirect($p->tujuan($request->user()) ?? route('pemberitahuan'));
    }

    public function bacaSemua(Request $request, PemberitahuanService $layanan): RedirectResponse
    {
        $layanan->bacaSemua($request->user());

        return redirect()->back(fallback: route('pemberitahuan'));
    }
}
