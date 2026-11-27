<?php

namespace App\Http\Requests;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Satuan;
use App\Support\Jumlah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Simpan barang masuk (layar/barang-masuk.md, database.md "Simpan barang masuk").
 * Hanya pemilik (middleware peran). Minimal satu baris, jumlah > 0, harga >= 0, barang dan pemasok
 * milik toko ini. Satuan harus satuan beli atau satuan jual barang itu, selain itu tidak bisa diubah
 * ke satuan jual dan ditolak.
 *
 * Pemasok dan satuan datang dari x-combobox: id untuk pilihan yang sudah ada, teks untuk nilai yang
 * baru ditambahkan. Pemasok baru dibuat oleh StokService dalam transaksi simpan.
 */
class SimpanBarangMasukRequest extends FormRequest
{
    public const MAKS_BARIS = 100;

    /** @var Collection<int, Barang>|null */
    private ?Collection $barang = null;

    /** @var Collection<int, Satuan>|null */
    private ?Collection $satuan = null;

    public function authorize(): bool
    {
        return $this->user()?->adalahPemilik() ?? false;
    }

    /** Rapikan isian dari HP: "Rp195.000" jadi 195000, "1,5" jadi 1.5, spasi berlebih dibuang. */
    protected function prepareForValidation(): void
    {
        $item = $this->input('item');

        if (is_array($item)) {
            $item = array_values(array_map(function ($b) {
                if (! is_array($b)) {
                    return $b;
                }
                foreach (['jumlah', 'harga'] as $k) {
                    if (isset($b[$k]) && is_string($b[$k])) {
                        $b[$k] = str_replace(' ', '', trim($b[$k]));
                    }
                }
                if (isset($b['jumlah']) && is_string($b['jumlah'])) {
                    $b['jumlah'] = str_replace(',', '.', $b['jumlah']);
                }
                if (isset($b['harga']) && is_string($b['harga'])) {
                    $b['harga'] = str_replace('.', '', preg_replace('/^rp/i', '', $b['harga']));
                }
                if (isset($b['satuan']) && is_string($b['satuan'])) {
                    $b['satuan'] = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $b['satuan'])));
                }

                return $b;
            }, $item));
        }

        $this->merge(array_filter([
            'item' => $item,
            'pemasok' => is_string($this->input('pemasok')) ? trim(preg_replace('/\s+/u', ' ', $this->input('pemasok'))) : null,
            'nomor_nota' => is_string($this->input('nomor_nota')) ? trim($this->input('nomor_nota')) : null,
            'tanggal' => is_string($this->input('tanggal')) ? trim($this->input('tanggal')) : null,
        ], fn ($v) => $v !== null));
    }

    public function rules(): array
    {
        $tokoId = $this->user()->toko_id;

        return [
            'pemasok' => ['required', 'string', 'max:120'],
            'nomor_nota' => ['nullable', 'string', 'max:60'],
            'tanggal' => ['required', 'date_format:d/m/Y', 'before_or_equal:'.Carbon::today()->format('d/m/Y')],
            'item' => ['required', 'array', 'min:1', 'max:'.self::MAKS_BARIS],
            'item.*' => ['array'],
            'item.*.barang_id' => [
                'required',
                'integer',
                Rule::exists('barang', 'id')->where('toko_id', $tokoId)->whereNull('deleted_at'),
            ],
            'item.*.jumlah' => ['required', 'decimal:0,3', 'gt:0', 'max:999999'],
            'item.*.satuan' => ['required', 'string', 'max:30'],
            'item.*.harga' => ['required', 'regex:/^\d{1,12}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'pemasok.required' => 'Pilih pemasok atau ketik nama pemasok baru.',
            'pemasok.max' => 'Nama pemasok paling banyak 120 huruf.',
            'nomor_nota.max' => 'Nomor nota paling banyak 60 karakter.',
            'tanggal.required' => 'Isi tanggal nota.',
            'tanggal.date_format' => 'Tulis tanggal sebagai hari/bulan/tahun, contoh 07/12/2026.',
            'tanggal.before_or_equal' => 'Tanggal nota tidak boleh setelah hari ini.',
            'item.required' => 'Isi paling sedikit satu barang.',
            'item.min' => 'Isi paling sedikit satu barang.',
            'item.max' => 'Satu nota paling banyak '.self::MAKS_BARIS.' baris. Simpan sebagian dulu.',
            'item.*.barang_id.required' => 'Pilih barang.',
            'item.*.barang_id.integer' => 'Pilih barang dari daftar.',
            'item.*.barang_id.exists' => 'Barang ini tidak ada di toko Anda. Pilih dari daftar.',
            'item.*.jumlah.*' => 'Jumlah harus lebih dari 0, paling banyak 3 angka desimal.',
            'item.*.satuan.required' => 'Pilih satuan.',
            'item.*.satuan.max' => 'Nama satuan paling banyak 30 huruf.',
            'item.*.harga.required' => 'Isi harga. Tulis 0 bila barang ini gratis.',
            'item.*.harga.regex' => 'Harga ditulis dalam rupiah tanpa sen, 0 atau lebih. Contoh 195000.',
        ];
    }

    public function attributes(): array
    {
        return ['pemasok' => 'pemasok', 'tanggal' => 'tanggal'];
    }

    /** Pemasok milik toko ini, dan satuan yang bisa diubah ke satuan jual barangnya. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $pemasok = $this->input('pemasok');
                if (! $validator->errors()->has('pemasok') && is_string($pemasok) && ctype_digit($pemasok)
                    && ! Pemasok::where('toko_id', $this->user()->toko_id)->whereKey((int) $pemasok)->exists()) {
                    // Id pemasok toko lain dianggap tidak ada.
                    $validator->errors()->add('pemasok', 'Pemasok ini tidak ada di toko Anda. Pilih dari daftar atau ketik nama baru.');
                }

                foreach ((array) $this->input('item', []) as $i => $b) {
                    if (! is_array($b) || $validator->errors()->has("item.{$i}.barang_id") || $validator->errors()->has("item.{$i}.satuan")) {
                        continue;
                    }
                    $barang = $this->barangToko()->get((int) $b['barang_id']);
                    if (! $barang) {
                        continue;
                    }
                    $satuan = $this->cariSatuan((string) $b['satuan']);
                    $boleh = [(int) $barang->satuan_beli_id, (int) $barang->satuan_jual_id];

                    if (! $satuan || ! in_array((int) $satuan->id, $boleh, true)) {
                        $nama = $satuan?->nama ?? (ctype_digit((string) $b['satuan']) ? 'ini' : '"'.$b['satuan'].'"');
                        $validator->errors()->add(
                            "item.{$i}.satuan",
                            "Satuan {$nama} tidak bisa diubah ke {$barang->satuanJual->nama}. "
                            ."Pilih {$barang->satuanBeli->nama} atau {$barang->satuanJual->nama}.",
                        );
                    }
                }
            },
        ];
    }

    /** Id pemasok toko ini, atau nama pemasok baru (teks dari "Tambah pemasok"). */
    public function pemasok(): int|string
    {
        $nilai = (string) $this->validated('pemasok');

        return ctype_digit($nilai) ? (int) $nilai : $nilai;
    }

    public function tanggal(): Carbon
    {
        return Carbon::createFromFormat('d/m/Y', $this->validated('tanggal'))->startOfDay();
    }

    public function nomorNota(): ?string
    {
        return filled($this->validated('nomor_nota')) ? $this->validated('nomor_nota') : null;
    }

    /**
     * @return array<int, array{barang_id:int, satuan_id:int, jumlah:string, harga_satuan:int}>
     */
    public function baris(): array
    {
        return array_map(fn (array $b) => [
            'barang_id' => (int) $b['barang_id'],
            'satuan_id' => (int) $this->cariSatuan((string) $b['satuan'])->id,
            'jumlah' => Jumlah::normal($b['jumlah']),
            'harga_satuan' => (int) $b['harga'],
        ], array_values($this->validated('item')));
    }

    /** @return Collection<int, Barang> */
    private function barangToko(): Collection
    {
        return $this->barang ??= Barang::with(['satuanBeli', 'satuanJual'])
            ->where('toko_id', $this->user()->toko_id)
            ->whereIn('id', collect((array) $this->input('item', []))
                ->map(fn ($b) => is_array($b) ? ($b['barang_id'] ?? null) : null)
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->unique())
            ->get()
            ->keyBy('id');
    }

    /** Satuan toko ini menurut id (pilihan yang ada) atau nama (nilai yang diketik). */
    private function cariSatuan(string $nilai): ?Satuan
    {
        $this->satuan ??= Satuan::where('toko_id', $this->user()->toko_id)->orderBy('id')->get();

        return ctype_digit($nilai)
            ? $this->satuan->firstWhere('id', (int) $nilai)
            : $this->satuan->first(fn (Satuan $s) => mb_strtolower($s->nama) === mb_strtolower($nilai));
    }
}
