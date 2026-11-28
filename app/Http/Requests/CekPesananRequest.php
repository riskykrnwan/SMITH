<?php

namespace App\Http\Requests;

use App\Models\Pengguna;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Validator;

/**
 * Cek status pesanan di halaman toko publik: kode + nomor HP harus cocok (layar/toko-online.md).
 * Galat tidak menyebut mana yang salah. Kegagalan dibatasi per alamat IP per toko.
 */
class CekPesananRequest extends FormRequest
{
    public const BATAS_GAGAL = 5;

    public const DETIK_TUNGGU = 600;

    public const PESAN_TIDAK_COCOK = 'Kode pesanan atau nomor HP tidak cocok.';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode' => is_string($this->input('kode')) ? strtoupper(preg_replace('/\s+/', '', $this->input('kode'))) : $this->input('kode'),
        ]);
    }

    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:20'],
            'no_hp' => ['required', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Isi kode pesanan.',
            'kode.max' => self::PESAN_TIDAK_COCOK,
            'no_hp.required' => 'Isi nomor HP yang dipakai saat memesan.',
            'no_hp.max' => self::PESAN_TIDAK_COCOK,
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (RateLimiter::tooManyAttempts($this->kunciBatas(), self::BATAS_GAGAL)) {
                    $menit = max(1, (int) ceil(RateLimiter::availableIn($this->kunciBatas()) / 60));
                    $validator->errors()->add('cek', "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit.");
                }
            },
        ];
    }

    /** Kode yang diketik dengan atau tanpa awalan "PSN-". */
    public function kode(): string
    {
        $kode = (string) $this->validated('kode');

        return 'PSN-'.ltrim((string) preg_replace('/^PSN/', '', $kode), '-');
    }

    public function noHp(): ?string
    {
        return Pengguna::normalkanNoHp((string) $this->validated('no_hp'));
    }

    public function kunciBatas(): string
    {
        return 'cek-pesanan|'.$this->route('toko')->id.'|'.$this->ip();
    }

    public function catatGagal(): void
    {
        RateLimiter::hit($this->kunciBatas(), self::DETIK_TUNGGU);
    }
}
