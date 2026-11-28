<?php

namespace App\Http\Requests;

use App\Models\Toko;
use App\Services\PesananService;
use App\Support\Jumlah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Keranjang dari katalog halaman toko publik (layar/toko-online.md). jumlah[barang_id] = jumlah satuan jual.
 * Barang harus milik toko itu dan sedang tampil online; jumlah > 0, maks 3 desimal, tidak melebihi stok.
 * Harga tidak dikirim dari peramban: selalu diambil dari database.
 */
class SimpanKeranjangRequest extends FormRequest
{
    public const MAKS_BARIS = 50;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jumlah' => ['nullable', 'array', 'max:'.self::MAKS_BARIS],
            'jumlah.*' => ['nullable', 'decimal:0,3', 'gte:0', 'max:999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah.array' => 'Pilih barang dari daftar.',
            'jumlah.max' => 'Satu pesanan paling banyak '.self::MAKS_BARIS.' barang.',
            'jumlah.*.*' => 'Jumlah harus angka lebih dari 0, paling banyak 3 angka desimal.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $barang = PesananService::barangTampil($this->toko())->keyBy('id');
                $dipilih = $this->dipilih();

                foreach ($dipilih as $id => $jumlah) {
                    $b = $barang->get($id);
                    if ($b === null) {
                        $validator->errors()->add('jumlah', 'Ada barang yang sudah tidak dijual online. Muat ulang halaman lalu pilih lagi.');

                        return;
                    }
                    if (Jumlah::banding($jumlah, $b->stok_jual) > 0) {
                        $validator->errors()->add('jumlah', PesananService::pesanSisa($b));

                        return;
                    }
                }

                if ($dipilih === []) {
                    $validator->errors()->add('jumlah', 'Pilih paling sedikit satu barang.');
                }
            },
        ];
    }

    public function toko(): Toko
    {
        return $this->route('toko');
    }

    /** @return array<int, string> barang_id => jumlah (hanya yang lebih dari 0) */
    public function dipilih(): array
    {
        $hasil = [];
        foreach ((array) $this->input('jumlah', []) as $id => $jumlah) {
            if (is_numeric($id) && is_scalar($jumlah) && is_numeric($jumlah) && Jumlah::banding((string) $jumlah, '0') > 0) {
                $hasil[(int) $id] = Jumlah::normal((string) $jumlah);
            }
        }

        return $hasil;
    }
}
