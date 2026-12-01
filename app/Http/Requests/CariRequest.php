<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Kata cari dari kotak cari di header (docs/desain/layar/00-kerangka.md "Pencarian"). */
class CariRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:100']];
    }

    /** Spasi dirapikan. Teks yang bukan UTF-8 dianggap kosong. */
    public function kata(): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $this->validated('q')));
    }
}
