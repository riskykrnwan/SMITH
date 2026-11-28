<?php

namespace App\Rules;

use App\Models\Pengguna;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nomor HP atau WhatsApp Indonesia: hanya angka (spasi, +, -, titik, kurung boleh sebagai pemisah),
 * awalan 08 atau 62, 10 sampai 15 angka setelah dinormalkan ke awalan 0 (Pengguna::normalkanNoHp).
 */
class NomorHp implements ValidationRule
{
    public const PESAN = 'Nomor HP harus 10 sampai 15 angka, diawali 08 atau 62.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[\d\s+\-().]+$/', $value)) {
            $fail('Nomor HP hanya berisi angka, mis. 0812 3456 7890.');

            return;
        }

        $angka = preg_replace('/\D+/', '', $value);
        if (! preg_match('/^(08|628)\d+$/', $angka) || ! preg_match('/^0\d{9,14}$/', (string) Pengguna::normalkanNoHp($value))) {
            $fail(self::PESAN);
        }
    }
}
