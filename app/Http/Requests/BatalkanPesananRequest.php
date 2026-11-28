<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Dialog "Batalkan" di Pesanan online: alasan singkat boleh kosong (Keputusan 15, pesanan.alasan_batal). */
class BatalkanPesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'alasan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'alasan.max' => 'Alasan paling panjang 255 karakter.',
        ];
    }

    public function alasan(): ?string
    {
        $alasan = trim((string) $this->validated('alasan'));

        return $alasan === '' ? null : $alasan;
    }
}
