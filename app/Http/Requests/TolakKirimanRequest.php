<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Tolak kiriman (layar/kiriman-masuk.md): alasan wajib. Pemilik dan pekerja (middleware peran). */
class TolakKirimanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pengguna = $this->user();

        return $pengguna !== null && ($pengguna->adalahPemilik() || $pengguna->adalahPekerja());
    }

    protected function prepareForValidation(): void
    {
        $alasan = $this->input('alasan');

        $this->merge(['alasan' => is_string($alasan) ? trim((string) preg_replace('/\s+/u', ' ', $alasan)) : $alasan]);
    }

    public function rules(): array
    {
        return ['alasan' => ['required', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Tulis alasan menolak kiriman ini.',
            'alasan.max' => 'Alasan paling banyak 255 karakter.',
        ];
    }

    public function alasan(): string
    {
        return $this->validated('alasan');
    }
}
