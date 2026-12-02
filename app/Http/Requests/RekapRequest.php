<?php

namespace App\Http\Requests;

use App\Support\PeriodeRekap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Pilihan periode Rekap dan halaman cetaknya (layar/rekap.md keputusan 2 dan "Rekap per periode").
 * ?periode=harian|mingguan|bulanan|tahunan (tanpa periode = harian, jadi tautan lama tetap jalan) dan
 * ?tanggal=YYYY-MM-DD, tanggal mana saja di dalam periode, tidak boleh setelah hari ini (WIB). Isian yang ditolak
 * kembali ke periode berjalan dengan pesan singkat.
 */
class RekapRequest extends FormRequest
{
    public const PESAN_TIDAK_SAH = 'Tanggal tidak sah. Rekap hari ini yang ditampilkan.';

    public const PESAN_MASA_DEPAN = 'Rekap hanya bisa dilihat sampai hari ini.';

    public const PESAN_PERIODE = 'Periode tidak sah. Rekap harian yang ditampilkan.';

    public function authorize(): bool
    {
        return true; // rute di grup peran:pemilik
    }

    public function rules(): array
    {
        return [
            'periode' => ['bail', 'nullable', 'string', Rule::in(array_keys(PeriodeRekap::JENIS))],
            'tanggal' => ['bail', 'nullable', 'string', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'periode.string' => self::PESAN_PERIODE,
            'periode.in' => self::PESAN_PERIODE,
            'tanggal.string' => self::PESAN_TIDAK_SAH,
            'tanggal.date_format' => self::PESAN_TIDAK_SAH,
            'tanggal.before_or_equal' => self::PESAN_MASA_DEPAN,
        ];
    }

    /** Kembali ke alamat yang sama tanpa tanggal: periode berjalan, dengan jenis periode yang sah bila ada. */
    protected function getRedirectUrl(): string
    {
        $periode = $this->query('periode');

        return is_string($periode) && isset(PeriodeRekap::JENIS[$periode]) && $periode !== PeriodeRekap::BAWAAN
            ? $this->url().'?'.http_build_query(['periode' => $periode])
            : $this->url();
    }

    /** Tanggal acuan (awal hari WIB), atau hari ini bila tidak diisi. */
    public function tanggal(): Carbon
    {
        $tanggal = $this->validated('tanggal');

        return $tanggal ? Carbon::createFromFormat('!Y-m-d', $tanggal) : Carbon::today();
    }

    public function periode(): PeriodeRekap
    {
        return PeriodeRekap::dari($this->validated('periode') ?? PeriodeRekap::BAWAAN, $this->tanggal());
    }
}
