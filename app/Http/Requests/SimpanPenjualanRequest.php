<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AturanPembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Simpan penjualan dari Catat jual, lewat dialog Bayar (metode bayar dan uang diterima, tahap 6) (keamanan.md: minimal satu baris, jumlah > 0 maks 3 desimal,
 * barang milik toko). Stok kurang tidak ditolak di sini: StokService meminta konfirmasi (Keputusan 3).
 */
class SimpanPenjualanRequest extends FormRequest
{
    use AturanPembayaran;

    protected function prepareForValidation(): void
    {
        $this->rapikanPembayaran();
    }

    public function authorize(): bool
    {
        return true; // pemilik dan pekerja sama-sama boleh mencatat jual
    }

    public function rules(): array
    {
        return [
            'item' => ['required', 'array', 'min:1', 'max:200'],
            'item.*.barang_id' => [
                'required',
                'integer',
                Rule::exists('barang', 'id')
                    ->where('toko_id', $this->user()->toko_id)
                    ->where('tampil_di_kasir', true)
                    ->whereNull('deleted_at'),
            ],
            'item.*.jumlah' => ['required', 'decimal:0,3', 'gt:0', 'max:999999'],
            'tetap_catat' => ['nullable', 'boolean'],
        ] + $this->aturanPembayaran();
    }

    public function messages(): array
    {
        return [
            'item.required' => 'Pilih paling sedikit satu barang.',
            'item.min' => 'Pilih paling sedikit satu barang.',
            'item.max' => 'Satu penjualan paling banyak 200 baris. Simpan sebagian dulu.',
            'item.*.barang_id.required' => 'Ada barang yang tidak dikenal. Muat ulang halaman lalu pilih lagi.',
            'item.*.barang_id.integer' => 'Ada barang yang tidak dikenal. Muat ulang halaman lalu pilih lagi.',
            'item.*.barang_id.exists' => 'Ada barang yang sudah tidak dijual di kasir. Muat ulang halaman lalu pilih lagi.',
            'item.*.jumlah.*' => 'Jumlah harus lebih dari 0, paling banyak 3 angka desimal.',
        ] + $this->pesanPembayaran();
    }

    /**
     * @return array<int, array{barang_id:int, jumlah:string}>
     */
    public function baris(): array
    {
        return array_map(fn (array $b) => [
            'barang_id' => (int) $b['barang_id'],
            'jumlah' => (string) $b['jumlah'],
        ], array_values($this->validated('item')));
    }
}
