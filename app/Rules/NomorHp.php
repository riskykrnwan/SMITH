<?php

namespace App\Rules;

use App\Models\Pengguna;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nomor HP atau WhatsApp Indonesia: hanya angka (spasi, +, -, titik, kurung boleh sebagai pemisah),
 * awalan 08 atau 62, 10 sampai 15 angka setelah dinormalkan ke awalan 0 (Pengguna::normalkanNoHp).
 * $label mengganti kata "Nomor HP" di pesan galat, mis. "Nomor WhatsApp" di form Pemasok.
 */
class NomorHp implements ValidationRule
{
    public const PESAN = 'Nomor HP harus 10 sampai 15 angka, diawali 08 atau 62.';

    public function __construct(private string $label = 'Nomor HP') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[\d\s+\-().]+$/', $value)) {
            $fail("{$this->label} hanya berisi angka, mis. 0812 3456 7890.");

            return;
        }

        $angka = preg_replace('/\D+/', '', $value);
        if (! preg_match('/^(08|628)\d+$/', $angka) || ! preg_match('/^0\d{9,14}$/', (string) Pengguna::normalkanNoHp($value))) {
            $fail(str_replace('Nomor HP', $this->label, self::PESAN));
        }
    }
}
