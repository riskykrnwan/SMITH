<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AturanAkun;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Rules\KataSandiAman;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Buat dan ubah akun masuk pemasok di halaman Pemasok (layar/pemasok-masuk.md). Hanya pemilik toko yang sama
 * (rute di grup peran:pemilik dan PemasokPolicy). Isian: nama pengguna (bagian depan saja, AturanAkun) dan kata sandi
 * (wajib saat membuat, boleh kosong saat mengubah). Pemilik tidak perlu memasukkan kata sandinya sendiri.
 */
class SimpanAkunPemasokRequest extends FormRequest
{
    use AturanAkun;

    public function authorize(): Response
    {
        return Gate::inspect('kelola', $this->pemasok());
    }

    public function pemasok(): Pemasok
    {
        return $this->route('pemasok');
    }

    /** Akun pemasok yang sudah ada, atau null saat membuat. */
    protected function akun(): ?Pengguna
    {
        return $this->pemasok()->akun;
    }

    protected function prepareForValidation(): void
    {
        $this->rapikanAkun();
    }

    public function rules(): array
    {
        return [
            'nama_pendek' => $this->aturanNamaPendek(),
            'kata_sandi' => [
                $this->akun() ? 'nullable' : 'required', 'string', 'max:255', Password::defaults(),
                new KataSandiAman([$this->namaPengguna(), $this->namaPendek()], null),
            ],
        ];
    }

    public function messages(): array
    {
        return $this->pesanAkun() + [
            'nama_pendek.required' => 'Isi nama pengguna, mis. agen-sembako.',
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
