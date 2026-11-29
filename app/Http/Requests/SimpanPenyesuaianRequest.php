<?php

namespace App\Http\Requests;

use App\Models\Barang;
use App\Models\Penyesuaian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Catat penyesuaian (layar/retur-penyesuaian.md, database.md "Simpan penyesuaian").
 * Jenis retur, rusak, atau hitung_ulang; barang milik toko ini (global scope); jumlah dalam satuan jual,
 * paling banyak 3 angka desimal (koma atau titik). Retur dan rusak harus lebih dari 0; hasil hitung boleh 0.
 * Aturan stok (retur dan rusak tidak boleh melebihi stok) diperiksa StokService di dalam transaksi.
 */
class SimpanPenyesuaianRequest extends FormRequest
{
    public const JENIS = [
        Penyesuaian::RETUR => 'Retur ke pemasok',
        Penyesuaian::RUSAK => 'Rusak atau kedaluwarsa',
        Penyesuaian::HITUNG_ULANG => 'Hitung ulang',
    ];

    private ?Barang $barang = null;

    public function authorize(): bool
    {
        return true; // rute di grup peran:pemilik
    }

    protected function prepareForValidation(): void
    {
        $jumlah = $this->input('jumlah');
        $keterangan = $this->input('keterangan');

        $this->merge([
            'jumlah' => is_string($jumlah) ? str_replace(',', '.', preg_replace('/\s+/u', '', $jumlah)) : $jumlah,
            'keterangan' => is_string($keterangan) ? (trim(preg_replace('/\s+/u', ' ', $keterangan)) ?: null) : $keterangan,
        ]);
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(array_keys(self::JENIS))],
            'barang_id' => ['required', 'integer'],
            // decimal(12,3): paling banyak 9 angka di depan koma.
            'jumlah' => ['required', 'string', 'regex:/^\d{1,9}(\.\d{1,3})?$/'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.*' => 'Pilih Retur ke pemasok, Rusak atau kedaluwarsa, atau Hitung ulang.',
            'barang_id.*' => 'Pilih barang dari daftar.',
            'jumlah.required' => 'Isi jumlahnya.',
            'jumlah.regex' => 'Jumlah berupa angka, paling banyak 3 angka di belakang koma.',
            'jumlah.string' => 'Jumlah berupa angka, paling banyak 3 angka di belakang koma.',
            'keterangan.max' => 'Keterangan paling panjang 255 karakter.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (! $validator->errors()->has('barang_id')) {
                // Global scope toko_id: barang toko lain atau yang sudah dihapus dianggap tidak ada.
                $this->barang = Barang::find((int) $this->input('barang_id'));
                if (! $this->barang) {
                    $validator->errors()->add('barang_id', 'Barang ini tidak ada di toko Anda. Pilih dari daftar.');
                }
            }

            if (! $validator->errors()->has('jumlah') && ! $validator->errors()->has('jenis')
                && $this->input('jenis') !== Penyesuaian::HITUNG_ULANG && (float) $this->input('jumlah') <= 0) {
                $validator->errors()->add('jumlah', 'Jumlah harus lebih dari 0.');
            }
        }];
    }

    public function barang(): Barang
    {
        return $this->barang;
    }
}
