<?php

namespace App\Policies;

use App\Models\Barang;
use App\Models\Pengguna;
use Illuminate\Auth\Access\Response;

/**
 * Barang (keamanan.md kontrol 2, lapis kedua setelah middleware peran dan global scope toko_id).
 * - Melihat (Riwayat satu barang): pemilik dan pekerja toko yang sama.
 * - Mengelola (ubah, hapus): hanya pemilik toko yang sama.
 * Barang toko lain dijawab 404 supaya keberadaannya tidak bocor.
 */
class BarangPolicy
{
    public function view(Pengguna $pengguna, Barang $barang): Response
    {
        return $this->tokoSama($pengguna, $barang);
    }

    public function kelola(Pengguna $pengguna, Barang $barang): Response
    {
        $toko = $this->tokoSama($pengguna, $barang);
        if ($toko->denied()) {
            return $toko;
        }

        return $pengguna->adalahPemilik() ? Response::allow() : Response::deny('Halaman ini khusus pemilik.');
    }

    private function tokoSama(Pengguna $pengguna, Barang $barang): Response
    {
        return (int) $pengguna->toko_id === (int) $barang->toko_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
