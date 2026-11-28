<?php

namespace App\Http\Requests;

use App\Models\Pengguna;
use App\Models\Scopes\TokoScope;
use App\Rules\KataSandiAman;
use App\Rules\NomorHp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Tambah dan ubah akun pekerja di Pengaturan (layar/pengaturan.md, database.md Keputusan 1, keamanan.md
 * kebijakan 2). Tambah: nama, nama pendek (3–30 huruf kecil, angka, titik, garis bawah; disimpan sebagai
 * <nama pendek>.<slug toko>), jabatan, nomor HP opsional dan unik, kata sandi. Ubah: nama, jabatan, nomor HP,
 * kata sandi baru (boleh kosong). Nama pendek tidak bisa diubah.
 */
class SimpanPekerjaRequest extends FormRequest
{
    public const POLA_NAMA_PENDEK = '/^[a-z0-9._]{3,30}$/';

    public function authorize(): bool
    {
        return true; // rute di grup peran:pemilik; akun toko lain 404 lewat global scope
    }

    /** Pekerja yang sedang diubah, atau null saat tambah. */
    public function pekerja(): ?Pengguna
    {
        return $this->route('pengguna');
    }

    protected function prepareForValidation(): void
    {
        $rapi = fn ($v) => is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v)) : $v;
        $jabatan = $rapi($this->input('jabatan'));

        $this->merge([
            'nama' => $rapi($this->input('nama')),
            'nama_pendek' => is_string($this->input('nama_pendek')) ? mb_strtolower(trim($this->input('nama_pendek'))) : $this->input('nama_pendek'),
            'jabatan' => is_string($jabatan) && $jabatan !== '' ? mb_strtoupper(mb_substr($jabatan, 0, 1)).mb_substr($jabatan, 1) : $jabatan,
            'no_hp' => $rapi($this->input('no_hp')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $ubah = $this->pekerja() !== null;

        return [
            'nama' => ['required', 'string', 'max:120'],
            'nama_pendek' => $ubah ? ['prohibited'] : ['required', 'string', 'regex:'.self::POLA_NAMA_PENDEK],
            'jabatan' => ['required', 'string', 'max:40'],
            'no_hp' => ['nullable', 'string', 'max:20', new NomorHp],
            'kata_sandi' => [
                $ubah ? 'nullable' : 'required', 'string', 'max:255', Password::defaults(),
                new KataSandiAman([$this->namaPengguna(), $this->namaPendek()], $this->input('no_hp') ?? $this->pekerja()?->no_hp),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Isi nama pekerja.',
            'nama.max' => 'Nama paling panjang 120 karakter.',
            'nama_pendek.required' => 'Isi nama pengguna, mis. kasir2.',
            'nama_pendek.regex' => 'Nama pengguna 3 sampai 30 karakter: huruf kecil, angka, titik, atau garis bawah.',
            'nama_pendek.prohibited' => 'Nama pengguna tidak bisa diubah.',
            'jabatan.required' => 'Pilih atau ketik jabatan, mis. Kasir.',
            'jabatan.max' => 'Jabatan paling panjang 40 karakter.',
            'no_hp.max' => NomorHp::PESAN,
            'kata_sandi.required' => 'Isi kata sandi.',
            'kata_sandi.min' => 'Kata sandi paling sedikit 8 karakter.',
            'kata_sandi.max' => 'Kata sandi paling panjang 255 karakter.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $errors = $validator->errors();

                if ($this->pekerja() === null && ! $errors->has('nama_pendek')
                    && Pengguna::withoutGlobalScope(TokoScope::class)->where('nama_pengguna', $this->namaPengguna())->exists()) {
                    $errors->add('nama_pendek', 'Nama pengguna ini sudah dipakai. Pilih nama lain, mis. '.$this->namaPendek().'2.');
                }

                if (! $errors->has('no_hp') && ($noHp = $this->noHp()) !== null
                    && Pengguna::withoutGlobalScope(TokoScope::class)->where('no_hp', $noHp)
                        ->when($this->pekerja(), fn ($q, $p) => $q->whereKeyNot($p->id))->exists()) {
                    $errors->add('no_hp', 'Nomor HP ini sudah dipakai akun lain.');
                }
            },
        ];
    }

    public function namaPendek(): ?string
    {
        if ($this->pekerja()) {
            return explode('.', $this->pekerja()->nama_pengguna, 2)[0];
        }

        return is_string($this->input('nama_pendek')) ? $this->input('nama_pendek') : null;
    }

    /** Nama pengguna lengkap yang disimpan: <nama pendek>.<slug toko> (Keputusan 1). */
    public function namaPengguna(): ?string
    {
        if ($this->pekerja()) {
            return $this->pekerja()->nama_pengguna;
        }

        return $this->namaPendek() !== null ? Pengguna::namaPenggunaUntuk($this->namaPendek(), $this->user()->toko) : null;
    }

    public function noHp(): ?string
    {
        return $this->input('no_hp') ? Pengguna::normalkanNoHp((string) $this->input('no_hp')) : null;
    }
}
