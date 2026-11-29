<?php

namespace App\Http\Requests\Panduan;

use App\Http\Requests\UbahProfilTokoRequest;

/**
 * Panduan awal langkah 1, "Kenalkan toko Anda" (layar/panduan-awal.md). Aturan nama, lokasi, dan jam sama dengan
 * profil toko di Pengaturan (UbahProfilTokoRequest); ditambah jenis toko. Jam boleh ditulis "07.00" atau "07:00".
 * Nomor WhatsApp toko tidak ada di langkah ini dan tidak diubah.
 */
class PanduanTokoRequest extends UbahProfilTokoRequest
{
    /** Pilihan chip "Jenis toko", disimpan sebagai teksnya. */
    public const JENIS = ['Kebutuhan harian', 'Kelontong', 'Sembako', 'Grosir kecil', 'Minimarket'];

    public const JENIS_LAIN = 'lain';

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        // "7.00", "07.00", "07:00" jadi "07:00".
        $jam = fn ($v) => is_string($v) && preg_match('/^\s*(\d{1,2})[.:](\d{2})\s*$/', $v, $m)
            ? str_pad($m[1], 2, '0', STR_PAD_LEFT).':'.$m[2]
            : $v;
        $lain = $this->input('jenis_lain');

        $this->merge([
            'jam_buka' => $jam($this->input('jam_buka')),
            'jam_tutup' => $jam($this->input('jam_tutup')),
            'jenis_lain' => is_string($lain) ? (trim(preg_replace('/\s+/u', ' ', $lain)) ?: null) : $lain,
        ]);
    }

    public function rules(): array
    {
        $aturan = parent::rules();
        unset($aturan['no_whatsapp']);

        return $aturan + [
            'jenis' => ['required', 'in:'.implode(',', [...self::JENIS, self::JENIS_LAIN])],
            'jenis_lain' => ['nullable', 'required_if:jenis,'.self::JENIS_LAIN, 'string', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'jenis.*' => 'Pilih jenis toko.',
            'jenis_lain.required_if' => 'Ketik jenis toko Anda.',
            'jenis_lain.max' => 'Jenis toko paling panjang 60 karakter.',
        ];
    }

    /** @return array{nama: string, jenis: string, lokasi: ?string, jam_buka: string, jam_tutup: string} */
    public function dataPanduan(): array
    {
        $v = $this->validated();
        $jenis = $v['jenis'] === self::JENIS_LAIN
            ? mb_strtoupper(mb_substr($v['jenis_lain'], 0, 1)).mb_substr($v['jenis_lain'], 1)
            : $v['jenis'];

        return [
            'nama' => $v['nama'],
            'jenis' => $jenis,
            'lokasi' => $v['lokasi'] ?? null,
            'jam_buka' => $v['jam_buka'].':00',
            'jam_tutup' => $v['jam_tutup'].':00',
        ];
    }
}
