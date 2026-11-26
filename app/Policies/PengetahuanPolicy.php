<?php

namespace App\Policies;

use App\Models\Pengetahuan;
use App\Models\Pengguna;
use Illuminate\Auth\Access\Response;

/** Catatan toko: pemilik menulis, mengubah, dan menghapus; pekerja hanya membaca. */
class PengetahuanPolicy
{
    public function viewAny(Pengguna $pengguna): bool
    {
        return true;
    }

    public function view(Pengguna $pengguna, Pengetahuan $pengetahuan): Response
    {
        return (int) $pengguna->toko_id === (int) $pengetahuan->toko_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(Pengguna $pengguna): Response
    {
        return $this->hanyaPemilik($pengguna);
    }

    public function update(Pengguna $pengguna, Pengetahuan $pengetahuan): Response
    {
        return $this->view($pengguna, $pengetahuan)->allowed() ? $this->hanyaPemilik($pengguna) : Response::denyAsNotFound();
    }

    public function delete(Pengguna $pengguna, Pengetahuan $pengetahuan): Response
    {
        return $this->update($pengguna, $pengetahuan);
    }

    private function hanyaPemilik(Pengguna $pengguna): Response
    {
        return $pengguna->adalahPemilik() ? Response::allow() : Response::deny('Halaman ini khusus pemilik.');
    }
}
