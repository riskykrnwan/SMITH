<?php

namespace App\Http\Requests;

use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Rules\NomorHp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Tambah dan ubah pemasok (layar/pemasok.md). Nama wajib, maks 120, unik per toko tanpa membedakan huruf
 * besar-kecil (pemasok yang sudah dihapus tidak dihitung). Nomor WhatsApp opsional; disimpan hanya angka
 * dengan awalan 62 diubah ke 0 (Pengguna::normalkanNoHp). Jadwal kirim opsional, teks bebas (sama dengan Profil pemasok).
 */
class SimpanPemasokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // rute di grup peran:pemilik; pemasok toko lain 404 lewat global scope dan PemasokPolicy
    }

    /** Pemasok yang sedang diubah, atau null saat tambah. */
    public function pemasok(): ?Pemasok
    {
        return $this->route('pemasok');
    }

    protected function prepareForValidation(): void
    {
        $rapi = fn ($v) => is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v)) : $v;

        $this->merge([
            'nama' => $rapi($this->input('nama')),
            'no_whatsapp' => $rapi($this->input('no_whatsapp')) ?: null,
            'jadwal_kirim' => $rapi($this->input('jadwal_kirim')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'no_whatsapp' => ['nullable', 'string', 'max:20', new NomorHp('Nomor WhatsApp')],
            'jadwal_kirim' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Isi nama pemasok.',
            'nama.max' => 'Nama pemasok paling panjang 120 karakter.',
            'no_whatsapp.max' => 'Nomor WhatsApp harus 10 sampai 15 angka, diawali 08 atau 62.',
            'jadwal_kirim.max' => 'Jadwal kirim paling panjang 120 karakter.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $nama = $this->input('nama');
            if ($validator->errors()->has('nama') || ! is_string($nama)) {
                return;
            }

            // Global scope membatasi ke toko ini; SoftDeletes membuang pemasok yang sudah dihapus.
            $ganda = Pemasok::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
                ->when($this->pemasok(), fn ($q, $p) => $q->whereKeyNot($p->getKey()))
                ->exists();

            if ($ganda) {
                $validator->errors()->add('nama', 'Pemasok dengan nama ini sudah ada.');
            }
        }];
    }

    /** @return array{nama: string, no_whatsapp: ?string, jadwal_kirim: ?string} */
    public function dataPemasok(): array
    {
        $v = $this->validated();

        return [
            'nama' => $v['nama'],
            'no_whatsapp' => Pengguna::normalkanNoHp($v['no_whatsapp'] ?? null),
            'jadwal_kirim' => $v['jadwal_kirim'] ?? null,
        ];
    }
}
