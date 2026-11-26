<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\Pesanan;
use Illuminate\Auth\Access\Response;

/** Keputusan 11: pemilik dan pekerja boleh melihat dan memproses pesanan toko mereka. */
class PesananPolicy
{
    public function view(Pengguna $pengguna, Pesanan $pesanan): Response
    {
        return $this->tokoSama($pengguna, $pesanan);
    }

    public function ubahStatus(Pengguna $pengguna, Pesanan $pesanan): Response
    {
        return $this->tokoSama($pengguna, $pesanan);
    }

    private function tokoSama(Pengguna $pengguna, Pesanan $pesanan): Response
    {
        return (int) $pengguna->toko_id === (int) $pesanan->toko_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
