<?php

namespace App\Policies;

use App\Models\Pemasok;
use App\Models\Pengguna;
use Illuminate\Auth\Access\Response;

/**
 * Pemasok (keamanan.md kontrol 2, lapis kedua setelah middleware peran dan global scope toko_id).
 * Hanya pemilik toko yang sama yang boleh mengubah dan menghapus. Pemasok toko lain dijawab 404.
 */
class PemasokPolicy
{
    public function kelola(Pengguna $pengguna, Pemasok $pemasok): Response
    {
        if ((int) $pengguna->toko_id !== (int) $pemasok->toko_id) {
            return Response::denyAsNotFound();
        }

        return $pengguna->adalahPemilik() ? Response::allow() : Response::deny('Halaman ini khusus pemilik.');
    }
}
