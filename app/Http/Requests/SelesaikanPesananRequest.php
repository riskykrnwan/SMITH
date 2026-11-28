<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AturanPembayaran;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Tandai selesai" di Pesanan online: pesanan dibayar saat diterima, jadi metode bayar ditanyakan lewat dialog Bayar
 * (tahap 6). tetap_catat setelah peringatan stok kurang (Keputusan 3). Hak akses lewat PesananPolicy di controller.
 */
class SelesaikanPesananRequest extends FormRequest
{
    use AturanPembayaran;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->rapikanPembayaran();
    }

    public function rules(): array
    {
        return $this->aturanPembayaran() + [
            'tetap_catat' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return $this->pesanPembayaran();
    }
}
