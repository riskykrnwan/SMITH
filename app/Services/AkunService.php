<?php

namespace App\Services;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mengeluarkan akun dari perangkat lain (keamanan.md kontrol 4, kebijakan 2 dan 3).
 *
 * Lapisan yang dipakai:
 * - middleware auth.session (AuthenticateSession): sesi dan cookie "tetap masuk" yang menyimpan hash kata sandi
 *   lama ditolak pada permintaan berikutnya setelah kata sandi diganti;
 * - PastikanAkunAktif: akun nonaktif dikeluarkan pada permintaan berikutnya;
 * - di sini: remember token diganti (cookie "tetap masuk" lama tidak berlaku) dan baris sesi di tabel sessions
 *   dihapus (driver database), supaya akun benar-benar keluar dari semua perangkat.
 */
class AkunService
{
    /** @param  string|null  $kecualiSesi  id sesi yang dibiarkan (perangkat yang sedang dipakai pemilik akun) */
    public function keluarkanDariSemuaPerangkat(Pengguna $pengguna, ?string $kecualiSesi = null): void
    {
        $pengguna->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $pengguna->id)
                ->when($kecualiSesi, fn ($q, $id) => $q->where('id', '!=', $id))
                ->delete();
        }
    }
}
