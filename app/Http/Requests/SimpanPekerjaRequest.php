<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AturanAkun;
use App\Models\Pengguna;
use App\Rules\KataSandiAman;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Tambah dan ubah akun pekerja di Pengaturan (layar/pengaturan.md, database.md Keputusan 1, keamanan.md
 * kebijakan 2). Isian: nama, nama pengguna (bagian depan saja, lihat AturanAkun), jabatan, nomor HP opsional dan
 * unik, kata sandi (boleh kosong saat mengubah). Pemilik tidak perlu memasukkan kata sandinya sendiri.
 */
class SimpanPekerjaRequest extends FormRequest
{
    use AturanAkun;

    public function authorize(): bool
    {
        return true; // rute di grup peran:pemilik; akun toko lain 404 lewat global scope
    }

    /** Pekerja yang sedang diubah, atau null saat tambah. */
    public function pekerja(): ?Pengguna
    {
        return $this->route('pengguna');
    }

    protected function akun(): ?Pengguna
    {
        return $this->pekerja();
    }

    protected function prepareForValidation(): void
    {
        $this->rapikanAkun();
        $jabatan = $this->input('jabatan');
        $jabatan = is_string($jabatan) ? trim((string) preg_replace('/\s+/u', ' ', $jabatan)) : $jabatan;

        $this->merge([
            'jabatan' => is_string($jabatan) && $jabatan !== '' ? mb_strtoupper(mb_substr($jabatan, 0, 1)).mb_substr($jabatan, 1) : $jabatan,
        ]);
    }

    public function rules(): array
    {
        $ubah = $this->pekerja() !== null;

        return [
            'nama' => ['required', 'string', 'max:120'],
            'nama_pendek' => $this->aturanNamaPendek(),
            'jabatan' => ['required', 'string', 'max:40'],
            'no_hp' => ['nullable', ...$this->aturanNoHp()],
            'kata_sandi' => [
                $ubah ? 'nullable' : 'required', 'string', 'max:255', Password::defaults(),
                new KataSandiAman([$this->namaPengguna(), $this->namaPendek()], $this->noHp() ?? $this->pekerja()?->no_hp),
            ],
        ];
    }

    public function messages(): array
    {
        return $this->pesanAkun() + [
            'nama.required' => 'Isi nama pekerja.',
            'nama_pendek.required' => 'Isi nama pengguna, mis. kasir2.',
            'jabatan.required' => 'Pilih atau ketik jabatan, mis. Kasir.',
            'jabatan.max' => 'Jabatan paling panjang 40 karakter.',
            'kata_sandi.required' => 'Isi kata sandi.',
            'kata_sandi.min' => 'Kata sandi paling sedikit 8 karakter.',
            'kata_sandi.max' => 'Kata sandi paling panjang 255 karakter.',
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->pastikanUnik($validator)];
    }
}
