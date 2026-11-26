<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Toko yang sedang dilayani permintaan ini. Dipakai global scope toko_id.
 *
 * Urutan: toko yang disetel manual (halaman toko publik, perintah konsol), lalu toko pengguna yang masuk.
 * Auth::hasUser() dipakai (bukan Auth::user()) supaya scope tidak memicu pemuatan pengguna,
 * karena model Pengguna sendiri juga memakai scope ini.
 */
class TokoSaatIni
{
    private ?int $manual = null;

    public function setel(?int $tokoId): void
    {
        $this->manual = $tokoId;
    }

    public function id(): ?int
    {
        if ($this->manual !== null) {
            return $this->manual;
        }

        return Auth::hasUser() ? (int) Auth::user()->toko_id : null;
    }
}
