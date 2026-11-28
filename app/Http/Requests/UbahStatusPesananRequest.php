<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Tombol status di Pesanan online: Proses pesanan, Tandai siap, Tandai selesai (layar/pesanan-online.md).
 * tetap_catat hanya untuk Tandai selesai setelah peringatan stok kurang (Keputusan 3).
 * Hak akses lewat PesananPolicy di controller; urutan status dijaga PesananService.
 */
class UbahStatusPesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tetap_catat' => ['nullable', 'boolean'],
        ];
    }
}
