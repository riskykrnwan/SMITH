<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Sakelar "Kabari otomatis saat stok menipis" per pemasok (layar/pemasok.md). Hanya pemilik. */
class KabariOtomatisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahPemilik() ?? false;
    }

    public function rules(): array
    {
        return ['kabari' => ['required', 'in:0,1']];
    }

    public function nyala(): bool
    {
        return (string) $this->validated('kabari') === '1';
    }
}
