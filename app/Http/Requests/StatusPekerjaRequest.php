<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Nonaktifkan atau aktifkan akun pekerja (keamanan.md kebijakan 3). */
class StatusPekerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // rute di grup peran:pemilik; hanya akun pekerja toko ini (controller)
    }

    public function rules(): array
    {
        return [
            'aktif' => ['required', 'boolean'],
        ];
    }
}
