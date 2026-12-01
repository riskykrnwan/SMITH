<?php

namespace App\Http\Requests;

use App\Rules\KataSandiAman;
use App\Rules\KataSandiSaatIni;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** "Akun saya": pemilik mengganti kata sandinya sendiri, wajib kata sandi lama, dengan batas percobaan (keamanan.md kontrol 3). */
class GantiKataSandiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // rute di grup peran:pemilik
    }

    public function rules(): array
    {
        $pengguna = $this->user();

        return [
            'kata_sandi_lama' => ['bail', 'required', 'string', new KataSandiSaatIni($pengguna, 'Kata sandi lama tidak cocok.')],
            'kata_sandi_baru' => [
                'required', 'string', 'max:255', 'different:kata_sandi_lama', Password::defaults(),
                new KataSandiAman([$pengguna->nama_pengguna, $pengguna->namaPendek()], $pengguna->no_hp),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'kata_sandi_lama.required' => 'Isi kata sandi lama.',
            'kata_sandi_baru.required' => 'Isi kata sandi baru.',
            'kata_sandi_baru.min' => 'Kata sandi paling sedikit 8 karakter.',
            'kata_sandi_baru.max' => 'Kata sandi paling panjang 255 karakter.',
            'kata_sandi_baru.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.',
        ];
    }
}
