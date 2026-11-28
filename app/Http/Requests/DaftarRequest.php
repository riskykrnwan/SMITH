<?php

namespace App\Http\Requests;

use App\Models\Pengguna;
use App\Services\PendaftaranService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Daftar toko baru (layar/masuk-daftar.md, keamanan.md kontrol 3 dan 5, kebijakan 2).
 * Nomor WhatsApp disimpan sebagai angka saja (awalan 62 jadi 0) dan harus unik.
 * Pendaftaran yang berhasil dibatasi per alamat IP (BATAS_PER_JAM).
 */
class DaftarRequest extends FormRequest
{
    /** Pendaftaran berhasil per IP per jam (masuk-daftar.md catatan penerapan). */
    public const BATAS_PER_JAM = 3;

    public const PESAN_DIBATASI = 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi dalam :menit menit.';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => is_string($this->input('nama')) ? trim(preg_replace('/\s+/', ' ', $this->input('nama'))) : $this->input('nama'),
            'nama_toko' => is_string($this->input('nama_toko')) ? trim(preg_replace('/\s+/', ' ', $this->input('nama_toko'))) : $this->input('nama_toko'),
            'no_whatsapp' => is_string($this->input('no_whatsapp')) ? trim($this->input('no_whatsapp')) : $this->input('no_whatsapp'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'no_whatsapp' => ['required', 'string', 'max:20', 'regex:/^[\d\s+\-().]+$/'],
            'nama_toko' => ['required', 'string', 'max:120'],
            'kata_sandi' => ['required', 'string', 'max:255', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Isi nama Anda.',
            'nama.max' => 'Nama paling panjang 120 karakter.',
            'no_whatsapp.required' => 'Isi nomor WhatsApp.',
            'no_whatsapp.max' => 'Nomor WhatsApp harus berisi 10 sampai 15 angka.',
            'no_whatsapp.regex' => 'Nomor WhatsApp hanya berisi angka, mis. 0812 3456 7890.',
            'nama_toko.required' => 'Isi nama toko.',
            'nama_toko.max' => 'Nama toko paling panjang 120 karakter.',
            'kata_sandi.required' => 'Isi kata sandi.',
            'kata_sandi.min' => 'Kata sandi paling sedikit 8 karakter.',
            'kata_sandi.max' => 'Kata sandi paling panjang 255 karakter.',
        ];
    }

    /** Aturan yang memakai beberapa kolom: panjang nomor, nomor unik, kata sandi tidak sama dengan nomor. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $errors = $validator->errors();

                if (RateLimiter::tooManyAttempts($this->kunciBatas(), self::BATAS_PER_JAM)) {
                    $menit = max(1, (int) ceil(RateLimiter::availableIn($this->kunciBatas()) / 60));
                    $errors->add('daftar', str_replace(':menit', (string) $menit, self::PESAN_DIBATASI));

                    return;
                }

                if (! $errors->has('no_whatsapp')) {
                    $noHp = $this->noHp();
                    if ($noHp === null || ! preg_match('/^0\d{9,14}$/', $noHp)) {
                        $errors->add('no_whatsapp', 'Nomor WhatsApp harus berisi 10 sampai 15 angka.');
                    } elseif (Pengguna::withoutGlobalScopes()->where('no_hp', $noHp)->exists()) {
                        $errors->add('no_whatsapp', PendaftaranService::PESAN_NO_HP_TERPAKAI);
                    }
                }

                if (! $errors->has('kata_sandi') && ! $errors->has('no_whatsapp')) {
                    $sandi = (string) $this->input('kata_sandi');
                    $angka = Pengguna::normalkanNoHp($sandi);
                    if ($sandi === (string) $this->input('no_whatsapp')
                        || (preg_match('/^[\d\s+\-().]+$/', $sandi) && $angka === $this->noHp())) {
                        $errors->add('kata_sandi', 'Kata sandi tidak boleh sama dengan nomor WhatsApp.');
                    }
                }
            },
        ];
    }

    public function noHp(): ?string
    {
        return Pengguna::normalkanNoHp((string) $this->input('no_whatsapp'));
    }

    /** @return array{nama: string, no_hp: string, nama_toko: string, kata_sandi: string} */
    public function dataPendaftaran(): array
    {
        return [
            'nama' => (string) $this->validated('nama'),
            'no_hp' => (string) $this->noHp(),
            'nama_toko' => (string) $this->validated('nama_toko'),
            'kata_sandi' => (string) $this->validated('kata_sandi'),
        ];
    }

    public function kunciBatas(): string
    {
        return 'daftar|'.$this->ip();
    }

    public function catatBerhasil(): void
    {
        RateLimiter::hit($this->kunciBatas(), 3600);
    }
}
