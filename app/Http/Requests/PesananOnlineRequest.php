<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Sakelar "Pesanan online" di Pengaturan: toko.terima_pesanan_online. */
class PesananOnlineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // rute di grup peran:pemilik
    }

    public function rules(): array
    {
        return [
            'terima' => ['required', 'boolean'],
        ];
    }
}
