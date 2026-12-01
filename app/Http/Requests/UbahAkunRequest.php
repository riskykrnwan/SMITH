<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AturanAkun;
use App\Models\Pengguna;
use App\Rules\KataSandiSaatIni;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * "Akun saya": pemilik mengubah nama, nama pengguna (bagian depan), dan nomor HP akunnya sendiri (pengaturan.md).
 * Kata sandi saat ini wajib bila nama pengguna atau nomor HP berubah, karena keduanya dipakai untuk masuk.
 * Percobaannya dibatasi bersama form Ganti kata sandi (KataSandiSaatIni).
 * Kolomnya bernama kata_sandi_lama supaya tidak dipotong spasinya dan tidak disimpan di sesi (bootstrap/app.php).
 */
class UbahAkunRequest extends FormRequest
{
    use AturanAkun;

    public function authorize(): bool
    {
        return $this->user()?->adalahPemilik() ?? false;
    }

    /** Selalu akun yang sedang masuk; id dari isian tidak pernah dipakai. */
    protected function akun(): ?Pengguna
    {
        return $this->user();
    }

    protected function prepareForValidation(): void
    {
        $this->rapikanAkun();
    }

    public function rules(): array
    {
        $perluSandi = $this->namaPenggunaBerubah() || $this->noHpBerubah();

        return [
            'nama' => ['required', 'string', 'max:120'],
            'nama_pendek' => $this->aturanNamaPendek(),
            // Nomor yang sudah ada tidak boleh dikosongkan: dipakai untuk masuk dan memulihkan akun.
            'no_hp' => [Rule::requiredIf(filled($this->akun()->no_hp)), 'nullable', ...$this->aturanNoHp()],
            'kata_sandi_lama' => $perluSandi
                ? ['bail', 'required', 'string', new KataSandiSaatIni($this->akun(), 'Kata sandi saat ini tidak cocok.')]
                : ['exclude'],
        ];
    }

    public function messages(): array
    {
        return $this->pesanAkun() + [
            'nama.required' => 'Isi nama Anda.',
            'nama_pendek.required' => 'Isi nama pengguna.',
            'no_hp.required' => 'Isi nomor HP.',
            'kata_sandi_lama.required' => 'Isi kata sandi saat ini untuk mengubah nama pengguna atau nomor HP.',
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->pastikanUnik($validator)];
    }
}
