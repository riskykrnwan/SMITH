<?php

namespace App\Http\Requests;

use App\Models\Barang;
use App\Models\Kiriman;
use App\Support\Jumlah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * Kirim barang dan Ubah kiriman oleh pemasok (layar/kirim-barang.md). Hanya akun pemasok.
 *
 * Isian barang: item[<barang_id>][jumlah] dalam satuan beli dan item[<barang_id>][harga] per satuan beli. Baris dengan
 * jumlah kosong tidak dikirim. Barang harus barang yang pemasok langganannya adalah pemasok akun ini, di toko akun ini;
 * selain itu ditolak. Toko dan pemasok tidak pernah diambil dari isian.
 */
class KirimBarangRequest extends FormRequest
{
    public const MAKS_BARIS = 100;

    public function authorize(): bool
    {
        if (! ($this->user()?->adalahPemasok() ?? false)) {
            return false;
        }

        // Ubah kiriman: kiriman pemasok lain di toko yang sama dijawab 404 sebelum isian diperiksa (toko lain sudah 404
        // lewat global scope saat route model binding).
        $kiriman = $this->route('kiriman');
        abort_if($kiriman instanceof Kiriman && (int) $kiriman->pemasok_id !== (int) $this->user()->pemasok_id, 404);

        return true;
    }

    /** Rapikan isian dari HP: "Rp195.000" jadi 195000, "1,5" jadi 1.5. Baris tanpa jumlah dibuang. */
    protected function prepareForValidation(): void
    {
        $item = $this->input('item');
        if (is_array($item)) {
            $rapi = [];
            foreach ($item as $id => $b) {
                if (! is_array($b)) {
                    $rapi[$id] = $b;

                    continue;
                }
                $jumlah = is_string($b['jumlah'] ?? null) ? str_replace([' ', ','], ['', '.'], trim($b['jumlah'])) : ($b['jumlah'] ?? null);
                if ($jumlah === '' || $jumlah === null) {
                    continue;
                }
                $harga = is_string($b['harga'] ?? null)
                    ? str_replace(['.', ' '], '', preg_replace('/^rp/i', '', trim($b['harga'])))
                    : ($b['harga'] ?? null);
                $rapi[$id] = ['jumlah' => $jumlah, 'harga' => $harga];
            }
            $item = $rapi;
        }

        $teks = fn ($v) => is_string($v) ? trim((string) preg_replace('/\s+/u', ' ', $v)) : $v;

        $this->merge([
            'item' => $item ?? [],
            'nomor_surat_jalan' => $teks($this->input('nomor_surat_jalan')),
            'tanggal_kirim' => $teks($this->input('tanggal_kirim')),
            'catatan' => $teks($this->input('catatan')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nomor_surat_jalan' => ['required', 'string', 'max:60'],
            'tanggal_kirim' => ['required', 'date_format:d/m/Y', 'before_or_equal:'.Carbon::today()->format('d/m/Y')],
            'catatan' => ['nullable', 'string', 'max:500'],
            'item' => ['required', 'array', 'min:1', 'max:'.self::MAKS_BARIS],
            'item.*' => ['array'],
            'item.*.jumlah' => ['required', 'decimal:0,3', 'gt:0', 'max:999999'],
            'item.*.harga' => ['required', 'regex:/^\d{1,12}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_surat_jalan.required' => 'Isi nomor surat jalan atau nota.',
            'nomor_surat_jalan.max' => 'Nomor surat jalan paling banyak 60 karakter.',
            'tanggal_kirim.required' => 'Isi tanggal kirim.',
            'tanggal_kirim.date_format' => 'Tulis tanggal sebagai hari/bulan/tahun, contoh 07/12/2026.',
            'tanggal_kirim.before_or_equal' => 'Tanggal kirim tidak boleh setelah hari ini.',
            'catatan.max' => 'Catatan paling banyak 500 karakter.',
            'item.required' => 'Isi jumlah paling sedikit satu barang.',
            'item.min' => 'Isi jumlah paling sedikit satu barang.',
            'item.max' => 'Satu kiriman paling banyak '.self::MAKS_BARIS.' barang.',
            'item.*.jumlah.*' => 'Jumlah harus lebih dari 0, paling banyak 3 angka desimal.',
            'item.*.harga.required' => 'Isi harga per satuan. Tulis 0 bila gratis.',
            'item.*.harga.regex' => 'Harga ditulis dalam rupiah tanpa sen, 0 atau lebih. Contoh 195000.',
        ];
    }

    /** Barang harus milik pemasok akun ini di toko akun ini (barang pemasok lain dan toko lain ditolak). */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $ids = array_keys((array) $this->input('item', []));
                $sah = array_filter($ids, fn ($id) => is_int($id) || ctype_digit((string) $id));
                $milik = Barang::query()
                    ->where('toko_id', $this->user()->toko_id)
                    ->where('pemasok_id', $this->user()->pemasok_id)
                    ->whereIn('id', $sah)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if (count($sah) !== count($ids) || array_diff(array_map('intval', $sah), $milik) !== []) {
                    $validator->errors()->add('item', 'Ada barang yang bukan barang yang Anda pasok ke toko ini. Muat ulang halaman, lalu isi lagi.');
                }
            },
        ];
    }

    /**
     * @return array{nomor_surat_jalan: string, tanggal_kirim: Carbon, catatan: ?string, item: array<int, array{jumlah: string, harga: int}>}
     */
    public function dataKiriman(): array
    {
        $item = [];
        foreach ($this->validated('item') as $id => $b) {
            $item[(int) $id] = ['jumlah' => Jumlah::normal($b['jumlah']), 'harga' => (int) $b['harga']];
        }

        return [
            'nomor_surat_jalan' => $this->validated('nomor_surat_jalan'),
            'tanggal_kirim' => Carbon::createFromFormat('d/m/Y', $this->validated('tanggal_kirim'))->startOfDay(),
            'catatan' => $this->validated('catatan'),
            'item' => $item,
        ];
    }
}
