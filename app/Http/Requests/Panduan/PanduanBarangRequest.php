<?php

namespace App\Http\Requests\Panduan;

use App\Http\Requests\SimpanBarangRequest;
use App\Support\Jumlah;

/**
 * Panduan awal langkah 2, "Isi barang pertama" (layar/panduan-awal.md). Aturan sama dengan Tambah barang di
 * Data barang (SimpanBarangRequest). Kolom yang tidak ada di panduan memakai nilai bawaan: tanpa pemasok dan
 * barcode, tampil di Catat jual, tidak tampil online, batas pesan 0 (diatur nanti di Data barang).
 * Ditambah "Sisa sekarang" dalam satuan beli (boleh kosong), yang dicatat sebagai stok awal.
 *
 * Tombol "Lanjut" dengan nama barang kosong berarti pindah langkah tanpa menyimpan: tidak ada yang divalidasi.
 */
class PanduanBarangRequest extends SimpanBarangRequest
{
    public function kosong(): bool
    {
        return $this->input('aksi') === 'lanjut' && blank($this->input('nama'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'pemasok' => null,
            'kode_barcode' => null,
            'batas_pesan' => '0',
            'tampil_di_kasir' => '1',
            'tampil_online' => '0',
        ]);

        parent::prepareForValidation();

        $sisa = $this->input('sisa');
        $this->merge([
            'sisa' => is_string($sisa) ? (str_replace(',', '.', str_replace(' ', '', trim($sisa))) ?: null) : $sisa,
        ]);
    }

    public function rules(): array
    {
        if ($this->kosong()) {
            return [];
        }

        return parent::rules() + [
            'sisa' => ['nullable', 'decimal:0,3', 'gte:0', 'max:999999'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'sisa.*' => 'Sisa 0 atau lebih, paling banyak 3 angka desimal. Kosongkan bila belum dihitung.',
        ];
    }

    public function after(): array
    {
        return $this->kosong() ? [] : parent::after();
    }

    /** Stok awal dalam satuan beli, atau null bila kosong atau 0. */
    public function sisa(): ?string
    {
        $sisa = $this->validated('sisa');

        return $sisa !== null && Jumlah::banding($sisa, '0') > 0 ? Jumlah::normal($sisa) : null;
    }
}
