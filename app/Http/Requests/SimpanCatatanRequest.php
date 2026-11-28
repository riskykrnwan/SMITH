<?php

namespace App\Http\Requests;

use App\Models\Pengetahuan;
use App\Support\Menu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tulis dan ubah Catatan toko (layar/catatan-toko.md, keamanan.md aturan "Catatan": judul wajib maks 160,
 * isi wajib maks 10.000 karakter, jenis sop atau faq). Kategori bebas dan bisa tumbuh (maks 40, kolom
 * pengetahuan.kategori); kategori yang sudah ada di toko ini dipakai ulang walau beda huruf besar-kecil.
 * Isi disimpan apa adanya sebagai teks biasa; keluaran selalu di-escape.
 */
class SimpanCatatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // hak akses lewat PengetahuanPolicy di controller
    }

    protected function prepareForValidation(): void
    {
        $rapi = fn ($v) => is_string($v) ? trim(preg_replace('/[ \t]+/u', ' ', $v)) : $v;

        $this->merge([
            'kategori' => $rapi($this->input('kategori')),
            'judul' => $rapi($this->input('judul')),
            'isi' => is_string($this->input('isi')) ? trim(str_replace("\r\n", "\n", $this->input('isi'))) : $this->input('isi'),
            'terkait_layar' => $this->input('terkait_layar') ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', 'in:sop,faq'],
            'kategori' => ['required', 'string', 'max:40'],
            'terkait_layar' => ['nullable', 'string', Rule::in(array_keys(Menu::layarTerkait()))],
            'judul' => ['required', 'string', 'max:160'],
            'isi' => ['required', 'string', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.*' => 'Pilih SOP atau Tanya jawab.',
            'kategori.required' => 'Pilih atau ketik kategori.',
            'kategori.max' => 'Kategori paling panjang 40 karakter.',
            'terkait_layar.in' => 'Pilih layar dari daftar.',
            'judul.required' => 'Isi judul catatan.',
            'judul.max' => 'Judul paling panjang 160 karakter.',
            'isi.required' => 'Isi catatan belum ditulis.',
            'isi.max' => 'Isi catatan paling panjang 10.000 karakter.',
        ];
    }

    /** @return array{jenis: string, kategori: string, terkait_layar: ?string, judul: string, isi: string} */
    public function dataCatatan(): array
    {
        $v = $this->validated();

        return [
            'jenis' => $v['jenis'],
            'kategori' => $this->kategori($v['kategori']),
            'terkait_layar' => $v['terkait_layar'] ?? null,
            'judul' => $v['judul'],
            'isi' => $v['isi'],
        ];
    }

    /** Kategori yang sudah ada di toko ini dipakai dengan ejaan lamanya; yang baru diawali huruf kapital. */
    private function kategori(string $kategori): string
    {
        $ada = Pengetahuan::where('toko_id', $this->user()->toko_id)
            ->whereRaw('LOWER(kategori) = ?', [mb_strtolower($kategori)])
            ->value('kategori');

        return $ada ?? mb_strtoupper(mb_substr($kategori, 0, 1)).mb_substr($kategori, 1);
    }
}
