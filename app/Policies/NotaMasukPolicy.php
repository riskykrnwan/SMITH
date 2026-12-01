<?php

namespace App\Policies;

use App\Models\NotaMasuk;
use App\Models\Pengguna;
use Illuminate\Auth\Access\Response;

/**
 * Nota barang masuk memuat harga beli: hanya pemilik toko yang sama (lapis kedua setelah middleware peran dan
 * global scope toko_id). Nota toko lain dijawab 404.
 */
class NotaMasukPolicy
{
    public function view(Pengguna $pengguna, NotaMasuk $nota): Response
    {
        if ((int) $pengguna->toko_id !== (int) $nota->toko_id) {
            return Response::denyAsNotFound();
        }

        return $pengguna->adalahPemilik() ? Response::allow() : Response::deny('Halaman ini khusus pemilik.');
    }
}
