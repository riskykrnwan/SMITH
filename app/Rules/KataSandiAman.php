<?php

namespace App\Rules;

use App\Models\Pengguna;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Kebijakan kata sandi (keamanan.md kebijakan 2): tidak sama dengan nama pengguna (lengkap atau nama pendek)
 * dan tidak sama dengan nomor HP (dalam format apa pun). Panjang minimal diperiksa aturan Password::defaults().
 */
class KataSandiAman implements ValidationRule
{
    /** @param  array<int, string|null>  $namaPengguna  mis. ['kasir2.berkah-jaya', 'kasir2'] */
    public function __construct(private readonly array $namaPengguna, private readonly ?string $noHp) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $sandi = (string) $value;
        $kecil = mb_strtolower(trim($sandi));

        foreach ($this->namaPengguna as $nama) {
            if ($nama !== null && $nama !== '' && $kecil === mb_strtolower($nama)) {
                $fail('Kata sandi tidak boleh sama dengan nama pengguna.');

                return;
            }
        }

        $noHp = Pengguna::normalkanNoHp($this->noHp);
        if ($noHp !== null && preg_match('/^[\d\s+\-().]+$/', $sandi) && Pengguna::normalkanNoHp($sandi) === $noHp) {
            $fail('Kata sandi tidak boleh sama dengan nomor HP.');
        }
    }
}
