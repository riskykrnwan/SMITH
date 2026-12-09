<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Terima kiriman (layar/kiriman-masuk.md). Pemilik dan pekerja (middleware peran).
 *
 * diterima[<item_kiriman_id>]: jumlah diterima dalam satuan beli, 0 sampai jumlah dikirim (batas atas diperiksa
 * StokService di dalam transaksi). harga[<item_kiriman_id>]: koreksi harga per satuan beli, hanya pemilik. Pekerja yang
 * mengirim harga ditolak (prohibited), jadi koreksi harga oleh pekerja tidak pernah sampai ke database.
 */
class TerimaKirimanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pengguna = $this->user();

        return $pengguna !== null && ($pengguna->adalahPemilik() || $pengguna->adalahPekerja());
    }

    protected function prepareForValidation(): void
    {
        $rapi = function ($nilai, bool $rupiah) {
            if (! is_array($nilai)) {
                return $nilai;
            }

            return array_map(function ($v) use ($rupiah) {
                if (! is_string($v)) {
                    return $v;
                }
                $v = str_replace(' ', '', trim($v));

                return $rupiah ? str_replace('.', '', preg_replace('/^rp/i', '', $v)) : str_replace(',', '.', $v);
            }, $nilai);
        };

        $this->merge(array_filter([
            'diterima' => $rapi($this->input('diterima'), false),
            'harga' => $rapi($this->input('harga'), true),
        ], fn ($v) => $v !== null));
    }

    public function rules(): array
    {
        $pemilik = $this->user()->adalahPemilik();

        return [
            'diterima' => ['required', 'array'],
            'diterima.*' => ['required', 'decimal:0,3', 'min:0', 'max:999999'],
            'harga' => $pemilik ? ['nullable', 'array'] : ['prohibited'],
            'harga.*' => $pemilik ? ['required', 'regex:/^\d{1,12}$/'] : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'diterima.required' => 'Isi jumlah yang diterima.',
            'diterima.*.required' => 'Isi jumlah yang diterima. Tulis 0 bila barang ini tidak datang.',
            'diterima.*.decimal' => 'Jumlah diterima paling banyak 3 angka desimal.',
            'diterima.*.min' => 'Jumlah diterima tidak boleh kurang dari 0.',
            'diterima.*.max' => 'Jumlah diterima terlalu besar.',
            'harga.prohibited' => 'Hanya pemilik yang boleh mengoreksi harga.',
            'harga.*.prohibited' => 'Hanya pemilik yang boleh mengoreksi harga.',
            'harga.*.required' => 'Isi harga. Tulis 0 bila barang ini gratis.',
            'harga.*.regex' => 'Harga ditulis dalam rupiah tanpa sen, 0 atau lebih. Contoh 195000.',
        ];
    }

    /** @return array<int, string> item_kiriman.id => jumlah diterima */
    public function diterima(): array
    {
        $hasil = [];
        foreach ($this->validated('diterima') as $id => $jumlah) {
            $hasil[(int) $id] = (string) $jumlah;
        }

        return $hasil;
    }

    /** @return array<int, int> item_kiriman.id => harga; selalu kosong untuk pekerja */
    public function harga(): array
    {
        if (! $this->user()->adalahPemilik()) {
            return [];
        }

        $hasil = [];
        foreach ((array) $this->validated('harga', []) as $id => $harga) {
            $hasil[(int) $id] = (int) $harga;
        }

        return $hasil;
    }
}
