<?php

namespace App\Http\Requests\Concerns;

use App\Models\Penjualan;

/**
 * Isian dialog Bayar (tahap 6, layar/jual.md): metode_bayar wajib (tunai, qris, transfer); uang_diterima wajib untuk
 * tunai, bilangan bulat rupiah ("Rp50.000" dan "50.000" diterima). Cukup atau tidaknya uang diperiksa StokService
 * terhadap total yang dihitung dari database, bukan dari angka di peramban.
 */
trait AturanPembayaran
{
    protected function rapikanPembayaran(): void
    {
        $uang = $this->input('uang_diterima');

        $this->merge([
            'uang_diterima' => is_string($uang) && trim($uang) !== ''
                ? preg_replace('/\D+/', '', preg_replace('/^\s*rp/i', '', $uang))
                : (is_int($uang) ? (string) $uang : null),
        ]);
    }

    /** @return array<string, array<int, string>> */
    protected function aturanPembayaran(): array
    {
        return [
            'metode_bayar' => ['required', 'in:'.implode(',', array_keys(Penjualan::METODE))],
            'uang_diterima' => ['nullable', 'required_if:metode_bayar,tunai', 'regex:/^\d{1,12}$/'],
        ];
    }

    /** @return array<string, string> */
    protected function pesanPembayaran(): array
    {
        return [
            'metode_bayar.*' => 'Pilih metode bayar: Tunai, QRIS, atau Transfer.',
            'uang_diterima.required_if' => 'Isi uang yang diterima dari pembeli.',
            'uang_diterima.regex' => 'Uang diterima harus angka rupiah, mis. 50.000.',
        ];
    }

    public function metodeBayar(): string
    {
        return (string) $this->validated('metode_bayar');
    }

    /** Uang diterima untuk tunai; null untuk QRIS dan transfer (diisi total oleh StokService). */
    public function uangDiterima(): ?int
    {
        return $this->metodeBayar() === Penjualan::TUNAI ? (int) $this->validated('uang_diterima') : null;
    }
}
