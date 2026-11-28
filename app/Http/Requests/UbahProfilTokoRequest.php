<?php

namespace App\Http\Requests;

use App\Models\Pengguna;
use App\Rules\NomorHp;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Profil toko di Pengaturan (layar/pengaturan.md): nama, lokasi, jam buka, jam tutup, nomor WhatsApp toko.
 * Slug tidak bisa diubah di sini (tautan toko sudah tersebar). Nomor disimpan hanya angka, awalan 0.
 */
class UbahProfilTokoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // rute di grup peran:pemilik
    }

    protected function prepareForValidation(): void
    {
        $rapi = fn ($v) => is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v)) : $v;

        $this->merge([
            'nama' => $rapi($this->input('nama')),
            'lokasi' => $rapi($this->input('lokasi')) ?: null,
            'no_whatsapp' => $rapi($this->input('no_whatsapp')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'jam_buka' => ['required', 'date_format:H:i'],
            'jam_tutup' => ['required', 'date_format:H:i', 'different:jam_buka'],
            'no_whatsapp' => ['nullable', 'string', 'max:20', new NomorHp],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Isi nama toko.',
            'nama.max' => 'Nama toko paling panjang 120 karakter.',
            'lokasi.max' => 'Lokasi paling panjang 255 karakter.',
            'jam_buka.*' => 'Isi jam buka, mis. 07.00.',
            'jam_tutup.different' => 'Jam tutup harus berbeda dari jam buka.',
            'jam_tutup.*' => 'Isi jam tutup, mis. 21.00.',
            'no_whatsapp.max' => NomorHp::PESAN,
        ];
    }

    /** @return array{nama: string, lokasi: ?string, jam_buka: string, jam_tutup: string, no_whatsapp: ?string} */
    public function dataToko(): array
    {
        $v = $this->validated();

        return [
            'nama' => $v['nama'],
            'lokasi' => $v['lokasi'] ?? null,
            'jam_buka' => $v['jam_buka'].':00',
            'jam_tutup' => $v['jam_tutup'].':00',
            'no_whatsapp' => isset($v['no_whatsapp']) ? Pengguna::normalkanNoHp($v['no_whatsapp']) : null,
        ];
    }
}
