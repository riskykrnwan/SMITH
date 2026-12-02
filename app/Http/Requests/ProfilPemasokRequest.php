<?php

namespace App\Http\Requests;

use App\Models\Pengguna;
use App\Rules\NomorHp;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Profil pemasok yang diubah pemasoknya sendiri (layar/pemasok-masuk.md). Hanya nomor WhatsApp dan jadwal kirim.
 * Nama pemasok, toko, dan pemasok mana yang diubah tidak pernah diambil dari isian: selalu pemasok akun yang masuk.
 */
class ProfilPemasokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahPemasok() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rapi = fn ($v) => is_string($v) ? trim((string) preg_replace('/\s+/u', ' ', $v)) : $v;

        $this->merge([
            'no_whatsapp' => $rapi($this->input('no_whatsapp')) ?: null,
            'jadwal_kirim' => $rapi($this->input('jadwal_kirim')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'no_whatsapp' => ['nullable', 'string', 'max:20', new NomorHp('Nomor WhatsApp')],
            'jadwal_kirim' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_whatsapp.max' => 'Nomor WhatsApp harus 10 sampai 15 angka, diawali 08 atau 62.',
            'jadwal_kirim.max' => 'Jadwal kirim paling panjang 120 karakter.',
        ];
    }

    /** @return array{no_whatsapp: ?string, jadwal_kirim: ?string} nomor hanya angka, awalan 62 jadi 0 */
    public function dataProfil(): array
    {
        return [
            'no_whatsapp' => Pengguna::normalkanNoHp($this->validated('no_whatsapp')),
            'jadwal_kirim' => $this->validated('jadwal_kirim'),
        ];
    }
}
