<?php

namespace App\Rules;

use App\Http\Requests\MasukRequest;
use App\Models\Pengguna;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Kata sandi akun yang sedang masuk, dengan batas percobaan yang sama seperti layar Masuk (keamanan.md "Pembatasan
 * percobaan"): setelah 5 kali salah dalam semenit, percobaan berikutnya ditolak tanpa memeriksa kata sandinya.
 *
 * - Dipakai form Ubah akun dan Ganti kata sandi dengan satu hitungan, supaya jatahnya tidak menjadi dua kali lipat.
 * - Dihitung per akun, bukan per IP atau sesi: ganti jaringan atau masuk ulang tidak mengulang hitungan.
 * - Kata sandi yang benar menghapus hitungan. Pasang setelah "bail" dan "required", supaya isian kosong tidak dihitung.
 */
class KataSandiSaatIni implements ValidationRule
{
    public function __construct(private readonly Pengguna $pengguna, private readonly string $pesanSalah) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $kunci = 'kata-sandi-saat-ini|'.$this->pengguna->id;

        // Dihitung sebelum kata sandi diperiksa, supaya permintaan yang dikirim bersamaan tidak melewati batas.
        if (RateLimiter::tooManyAttempts($kunci, MasukRequest::BATAS_PERCOBAAN)
            || RateLimiter::hit($kunci, MasukRequest::DETIK_TUNGGU) > MasukRequest::BATAS_PERCOBAAN) {
            $detik = max(1, RateLimiter::availableIn($kunci));
            $this->catat('Kata sandi saat ini terkunci', ['detik' => $detik]);
            $fail("Terlalu banyak percobaan kata sandi. Coba lagi dalam {$detik} detik.");

            return;
        }

        if (! Hash::check((string) $value, $this->pengguna->kata_sandi)) {
            $this->catat('Kata sandi saat ini salah');
            $fail($this->pesanSalah);

            return;
        }

        RateLimiter::clear($kunci);
    }

    /** Jejak tanpa kata sandi (keamanan.md). */
    private function catat(string $pesan, array $tambahan = []): void
    {
        Log::warning($pesan, [
            'toko_id' => $this->pengguna->toko_id,
            'pengguna_id' => $this->pengguna->id,
            'rute' => request()->route()?->getName(),
            'ip' => request()->ip(),
        ] + $tambahan);
    }
}
