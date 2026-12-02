<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanAkunPemasokRequest;
use App\Http\Requests\StatusPekerjaRequest;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Services\AkunService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Akun masuk pemasok, dikelola pemilik dari halaman Pemasok (layar/pemasok-masuk.md "Akun pemasok").
 * Khusus pemilik (grup peran:pemilik); pemasok toko lain 404 lewat global scope dan PemasokPolicy.
 * Ubah kata sandi dan nonaktifkan bekerja sama seperti akun pekerja: akun itu keluar dari semua perangkat.
 */
class AkunPemasokController extends Controller
{
    public function edit(Request $request, Pemasok $pemasok): View
    {
        Gate::authorize('kelola', $pemasok);

        return view('pemasok.akun', [
            'pemasok' => $pemasok,
            'akun' => $pemasok->akun,
            'slug' => $request->user()->toko->slug,
        ]);
    }

    public function store(SimpanAkunPemasokRequest $request, Pemasok $pemasok, AkunService $layanan): RedirectResponse
    {
        if ($pemasok->akun) {
            return redirect()->route('pemasok.akun', $pemasok);
        }

        $akun = $layanan->buatPemasok($pemasok, $request);

        return redirect()->route('pemasok')->with('pemasok_kabar',
            "Akun masuk untuk {$pemasok->nama} dibuat. Nama pengguna: {$akun->nama_pengguna}. Berikan nama pengguna ini dan kata sandinya kepada pemasok.");
    }

    public function update(SimpanAkunPemasokRequest $request, Pemasok $pemasok, AkunService $layanan): RedirectResponse
    {
        $akun = $this->akun($pemasok);

        $akun->fill($request->dataMasukBaru());
        $gantiSandi = filled($request->validated('kata_sandi'));
        if ($gantiSandi) {
            $akun->kata_sandi = $request->validated('kata_sandi');
        }
        $gantiNama = $akun->isDirty('nama_pengguna');
        $layanan->simpan($akun);

        if ($gantiSandi) {
            $layanan->keluarkanDariSemuaPerangkat($akun);
        }

        Log::info('Akun pemasok diubah', [
            'toko_id' => $akun->toko_id, 'pengguna_id' => $akun->id, 'oleh' => $request->user()->id,
            'nama_pengguna_diganti' => $gantiNama, 'kata_sandi_diganti' => $gantiSandi,
        ]);

        $kabar = 'Akun diperbarui.'
            .($gantiNama ? " Nama pengguna untuk masuk sekarang {$akun->nama_pengguna}." : '')
            .($gantiSandi ? ' Kata sandi baru berlaku dan akun ini keluar dari semua perangkat.' : '');

        return redirect()->route('pemasok')->with('pemasok_kabar', $kabar);
    }

    public function status(StatusPekerjaRequest $request, Pemasok $pemasok, AkunService $layanan): RedirectResponse
    {
        $akun = $this->akun($pemasok);
        $aktif = $request->boolean('aktif');

        $akun->update(['status' => $aktif ? 'aktif' : 'nonaktif']);
        if (! $aktif) {
            $layanan->keluarkanDariSemuaPerangkat($akun);
        }

        Log::info($aktif ? 'Akun pemasok diaktifkan' : 'Akun pemasok dinonaktifkan', [
            'toko_id' => $akun->toko_id, 'pengguna_id' => $akun->id, 'oleh' => $request->user()->id,
        ]);

        return redirect()->route('pemasok')->with('pemasok_kabar', $aktif
            ? "Akun masuk {$pemasok->nama} aktif lagi."
            : "Akun masuk {$pemasok->nama} dinonaktifkan dan keluar dari semua perangkat.");
    }

    /** Akun pemasok ini; 404 bila belum ada. */
    private function akun(Pemasok $pemasok): Pengguna
    {
        Gate::authorize('kelola', $pemasok);

        return $pemasok->akun ?? abort(404);
    }
}
