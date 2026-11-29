<?php

namespace App\Http\Requests;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Pemasok;
use App\Models\RiwayatStok;
use App\Models\Satuan;
use App\Support\Jumlah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Tambah dan ubah barang (layar/data-barang.md). Hanya pemilik (middleware peran).
 *
 * Kategori, pemasok, satuan beli, dan satuan jual datang dari x-combobox: id untuk pilihan yang sudah ada,
 * teks untuk nilai baru dari "Tambah ...". Nilai baru dibuat di toko ini oleh BarangService dalam transaksi simpan.
 * Id milik toko lain dianggap tidak ada.
 */
class SimpanBarangRequest extends FormRequest
{
    /** Ukuran foto barang paling besar, dalam KB (2 MB). */
    public const FOTO_MAKS_KB = 2048;

    /** @var Collection<int, Satuan>|null */
    private ?Collection $satuanToko = null;

    public function authorize(): bool
    {
        return $this->user()?->adalahPemilik() ?? false;
    }

    /** Barang yang sedang diubah (null saat tambah). Barang toko lain sudah 404 lewat route model binding. */
    public function barang(): ?Barang
    {
        $barang = $this->route('barang');

        return $barang instanceof Barang ? $barang : null;
    }

    /**
     * Satuan jual tidak bisa diganti bila barang sudah punya riwayat stok: stok dan riwayat tersimpan
     * dalam satuan jual, jadi menggantinya mengubah arti semua angka lama (layar/data-barang.md, catatan penerapan 2).
     */
    public function satuanJualTerkunci(): bool
    {
        $barang = $this->barang();

        return $barang !== null && RiwayatStok::where('barang_id', $barang->id)->exists();
    }

    /** Rapikan isian dari HP: spasi berlebih, "Rp4.000" jadi 4000, "1,5" jadi 1.5, satuan huruf kecil. */
    protected function prepareForValidation(): void
    {
        $rapi = fn ($v) => is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v)) : $v;
        $angka = fn ($v) => is_string($v) ? str_replace(',', '.', str_replace(' ', '', trim($v))) : $v;

        $data = [
            'nama' => $rapi($this->input('nama')),
            'kategori' => $rapi($this->input('kategori')),
            'pemasok' => $rapi($this->input('pemasok')),
            'kode_barcode' => $rapi($this->input('kode_barcode')),
            'satuan_beli' => is_string($this->input('satuan_beli')) ? mb_strtolower($rapi($this->input('satuan_beli'))) : $this->input('satuan_beli'),
            'satuan_jual' => is_string($this->input('satuan_jual')) ? mb_strtolower($rapi($this->input('satuan_jual'))) : $this->input('satuan_jual'),
            'isi' => $angka($this->input('isi')),
            'batas_pesan' => $angka($this->input('batas_pesan')),
            'harga_jual' => is_string($this->input('harga_jual'))
                ? str_replace(['.', ' '], '', preg_replace('/^\s*rp/i', '', $this->input('harga_jual')))
                : $this->input('harga_jual'),
            'tampil_di_kasir' => $this->boolean('tampil_di_kasir'),
            'tampil_online' => $this->boolean('tampil_online'),
            'hapus_foto' => $this->boolean('hapus_foto'),
        ];

        // Satuan jual terkunci: nilai dari peramban diabaikan, yang dipakai satuan jual barang itu.
        if ($this->satuanJualTerkunci()) {
            $data['satuan_jual'] = (string) $this->barang()->satuan_jual_id;
        }

        $this->merge(array_map(fn ($v) => $v === '' ? null : $v, $data));
    }

    public function rules(): array
    {
        $tokoId = $this->user()->toko_id;

        return [
            'nama' => ['required', 'string', 'max:120'],
            'kategori' => ['required', 'string', 'max:60'],
            'pemasok' => ['nullable', 'string', 'max:120'],
            // Unik per toko, termasuk barang yang sudah dihapus (indeks unik database juga mencakupnya).
            'kode_barcode' => [
                'nullable', 'string', 'max:50',
                Rule::unique('barang', 'kode_barcode')->where('toko_id', $tokoId)->ignore($this->barang()?->id),
            ],
            'satuan_beli' => ['required', 'string', 'max:30'],
            'isi' => ['required', 'decimal:0,3', 'gt:0', 'max:999999'],
            'satuan_jual' => ['required', 'string', 'max:30'],
            'harga_jual' => ['required', 'regex:/^\d{1,12}$/'],
            'batas_pesan' => ['required', 'decimal:0,3', 'gte:0', 'max:999999'],
            'tampil_di_kasir' => ['boolean'],
            'tampil_online' => ['boolean'],
            // Foto barang (tahap 10): hanya JPG, PNG, WebP sampai 2 MB. SVG ditolak (bisa berisi skrip). Ekstensi dan
            // isi berkas sama-sama diperiksa. Batas 5000 px per sisi menjaga memori saat GD menggambar ulang foto.
            'foto' => [
                'nullable', 'file', 'max:'.self::FOTO_MAKS_KB,
                'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp',
                'dimensions:max_width=5000,max_height=5000',
            ],
            'hapus_foto' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Isi nama barang.',
            'nama.max' => 'Nama barang paling banyak 120 huruf.',
            'kategori.required' => 'Pilih kategori atau ketik kategori baru.',
            'kategori.max' => 'Nama kategori paling banyak 60 huruf.',
            'pemasok.max' => 'Nama pemasok paling banyak 120 huruf.',
            'kode_barcode.max' => 'Kode barcode paling banyak 50 karakter.',
            'kode_barcode.unique' => 'Kode barcode ini sudah dipakai barang lain di toko Anda (termasuk barang yang sudah dihapus).',
            'satuan_beli.required' => 'Pilih satuan beli atau ketik satuan baru.',
            'satuan_beli.max' => 'Nama satuan paling banyak 30 huruf.',
            'satuan_jual.required' => 'Pilih satuan jual atau ketik satuan baru.',
            'satuan_jual.max' => 'Nama satuan paling banyak 30 huruf.',
            'isi.required' => 'Isi jumlah satuan jual dalam satu satuan beli, mis. 24.',
            'isi.*' => 'Isi harus lebih dari 0, paling banyak 3 angka desimal.',
            'harga_jual.required' => 'Isi harga jual. Tulis 0 bila belum ada harga.',
            'harga_jual.regex' => 'Harga jual ditulis dalam rupiah tanpa sen, 0 atau lebih. Contoh 4000.',
            'batas_pesan.required' => 'Isi batas pesan ulang. Tulis 0 bila barang ini tidak perlu diingatkan.',
            'batas_pesan.*' => 'Batas pesan 0 atau lebih, paling banyak 3 angka desimal.',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya paling besar 2 MB, lalu coba lagi.',
            'foto.max' => 'Ukuran foto paling besar 2 MB.',
            'foto.dimensions' => 'Foto terlalu besar. Lebar dan tinggi paling besar 5000 piksel.',
            'foto.*' => 'Foto harus berupa gambar JPG, PNG, atau WebP.',
        ];
    }

    /** Pilihan milik toko ini, dan satuan beli = satuan jual hanya bila isinya 1. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $tokoId = $this->user()->toko_id;
                $galat = $validator->errors();

                $idAsing = function (string $kolom, string $kelas, string $pesan) use ($galat, $tokoId) {
                    $nilai = $this->input($kolom);
                    if (! $galat->has($kolom) && is_string($nilai) && ctype_digit($nilai)
                        && ! $kelas::where('toko_id', $tokoId)->whereKey((int) $nilai)->exists()) {
                        $galat->add($kolom, $pesan);
                    }
                };
                $idAsing('kategori', Kategori::class, 'Kategori ini tidak ada di toko Anda. Pilih dari daftar atau ketik kategori baru.');
                $idAsing('pemasok', Pemasok::class, 'Pemasok ini tidak ada di toko Anda. Pilih dari daftar atau ketik nama baru.');
                $idAsing('satuan_beli', Satuan::class, 'Satuan ini tidak ada di toko Anda. Pilih dari daftar atau ketik satuan baru.');
                $idAsing('satuan_jual', Satuan::class, 'Satuan ini tidak ada di toko Anda. Pilih dari daftar atau ketik satuan baru.');

                if ($galat->hasAny(['satuan_beli', 'satuan_jual', 'isi'])) {
                    return;
                }

                $beli = $this->namaSatuan((string) $this->input('satuan_beli'));
                $jual = $this->namaSatuan((string) $this->input('satuan_jual'));
                if ($beli === $jual && Jumlah::banding((string) $this->input('isi'), '1') !== 0) {
                    $galat->add('isi', "Dibeli dan dijual per {$jual}, jadi isinya harus 1. Atau pilih satuan beli lain, mis. dus.");
                }
            },
        ];
    }

    /** Nama satuan (huruf kecil) dari id atau teks, untuk membandingkan satuan beli dan jual. */
    private function namaSatuan(string $nilai): string
    {
        if (! ctype_digit($nilai)) {
            return mb_strtolower($nilai);
        }

        $this->satuanToko ??= Satuan::where('toko_id', $this->user()->toko_id)->get()->keyBy('id');

        return mb_strtolower((string) $this->satuanToko->get((int) $nilai)?->nama);
    }

    /**
     * Data untuk BarangService: pilihan berupa id (int) atau nama baru (string).
     *
     * @return array<string, mixed>
     */
    public function dataBarang(): array
    {
        $v = $this->validated();
        $pilihan = fn ($x) => $x === null ? null : (ctype_digit((string) $x) ? (int) $x : (string) $x);

        return [
            'nama' => $v['nama'],
            'kategori' => $pilihan($v['kategori']),
            'pemasok' => $pilihan($v['pemasok'] ?? null),
            'kode_barcode' => $v['kode_barcode'] ?? null,
            'satuan_beli' => $pilihan($v['satuan_beli']),
            'satuan_jual' => $pilihan($v['satuan_jual']),
            'isi_per_satuan_beli' => Jumlah::normal($v['isi']),
            'harga_jual' => (int) $v['harga_jual'],
            'batas_pesan' => Jumlah::normal($v['batas_pesan']),
            'tampil_di_kasir' => (bool) ($v['tampil_di_kasir'] ?? false),
            'tampil_online' => (bool) ($v['tampil_online'] ?? false),
            'foto' => $this->file('foto'),
            // Foto baru yang dipilih selalu menang atas "Hapus foto".
            'hapus_foto' => (bool) ($v['hapus_foto'] ?? false),
        ];
    }
}
