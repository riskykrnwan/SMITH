<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * Pilihan tanggal Rekap harian dan halaman cetaknya (layar/rekap.md keputusan 2).
 * ?tanggal=YYYY-MM-DD, tidak boleh setelah hari ini (WIB). Tanggal yang ditolak kembali ke rekap hari ini
 * (alamat yang sama tanpa ?tanggal) dengan pesan singkat.
 */
class RekapRequest extends FormRequest
{
    public const PESAN_TIDAK_SAH = 'Tanggal tidak sah. Rekap hari ini yang ditampilkan.';

    public const PESAN_MASA_DEPAN = 'Rekap hanya bisa dilihat sampai hari ini.';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['bail', 'nullable', 'string', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.string' => self::PESAN_TIDAK_SAH,
            'tanggal.date_format' => self::PESAN_TIDAK_SAH,
            'tanggal.before_or_equal' => self::PESAN_MASA_DEPAN,
        ];
    }

    /** Kembali ke alamat yang sama tanpa query, yaitu rekap hari ini. */
    protected function getRedirectUrl(): string
    {
        return $this->url();
    }

    /** Tanggal terpilih (awal hari WIB), atau hari ini bila tidak diisi. */
    public function tanggal(): Carbon
    {
        $tanggal = $this->validated('tanggal');

        return $tanggal ? Carbon::createFromFormat('!Y-m-d', $tanggal) : Carbon::today();
    }
}
