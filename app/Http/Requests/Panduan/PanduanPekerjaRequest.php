<?php

namespace App\Http\Requests\Panduan;

use App\Http\Requests\SimpanPekerjaRequest;

/**
 * Panduan awal langkah 3, "Buat akun pekerja" (layar/panduan-awal.md). Aturan sama dengan Tambah akun pekerja di
 * Pengaturan (SimpanPekerjaRequest): nama pendek, jabatan ("Peran"), kata sandi, nomor HP opsional. Panduan tidak
 * punya kolom nama pekerja, jadi nama memakai nama pengguna pendek dan bisa diganti nanti di Pengaturan.
 *
 * Tombol "Lanjut" dengan nama pengguna kosong berarti pindah langkah tanpa menyimpan: tidak ada yang divalidasi.
 */
class PanduanPekerjaRequest extends SimpanPekerjaRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahPemilik() ?? false;
    }

    public function kosong(): bool
    {
        return $this->input('aksi') === 'lanjut' && blank($this->input('nama_pendek'));
    }

    protected function prepareForValidation(): void
    {
        if (blank($this->input('nama')) && is_string($this->input('nama_pendek'))) {
            $this->merge(['nama' => mb_strtolower(trim($this->input('nama_pendek')))]);
        }

        parent::prepareForValidation();
    }

    public function rules(): array
    {
        return $this->kosong() ? [] : parent::rules();
    }

    public function after(): array
    {
        return $this->kosong() ? [] : parent::after();
    }
}
