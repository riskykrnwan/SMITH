<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\Penjualan;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Carbon;

class PenjualanPolicy
{
    /**
     * Struk (tahap 6): pemilik dan pekerja boleh melihat dan mencetak struk penjualan toko mereka, termasuk yang
     * dibatalkan (bertanda DIBATALKAN). Penjualan toko lain 404 supaya keberadaannya tidak bocor.
     */
    public function lihat(Pengguna $pengguna, Penjualan $penjualan): Response
    {
        return (int) $pengguna->toko_id === (int) $penjualan->toko_id ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Keputusan 5: pemilik boleh membatalkan penjualan mana pun kapan saja. Pekerja hanya
     * penjualan yang ia catat sendiri, dan hanya pada hari yang sama (WIB, Keputusan 16).
     */
    public function batalkan(Pengguna $pengguna, Penjualan $penjualan): Response
    {
        if ((int) $pengguna->toko_id !== (int) $penjualan->toko_id) {
            return Response::denyAsNotFound();
        }

        if ($pengguna->adalahPemilik()) {
            return Response::allow();
        }

        $milikSendiri = (int) $penjualan->dicatat_oleh === (int) $pengguna->id;
        $hariIni = $penjualan->waktu->isSameDay(Carbon::now());

        return $milikSendiri && $hariIni
            ? Response::allow()
            : Response::deny('Pekerja hanya bisa membatalkan penjualan yang ia catat sendiri pada hari yang sama.');
    }
}
