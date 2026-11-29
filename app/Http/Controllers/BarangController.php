<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanStokException;
use App\Exceptions\FotoBarangException;
use App\Http\Requests\SimpanBarangRequest;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Pemasok;
use App\Models\RiwayatStok;
use App\Models\Satuan;
use App\Services\BarangService;
use App\Support\GambarBarang;
use App\Support\Jumlah;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Data barang, Tambah barang, Ubah barang (docs/desain/layar/data-barang.md). Khusus pemilik
 * (middleware peran:pemilik). Barang toko lain menjawab 404 lewat global scope pada route model binding.
 */
class BarangController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));

        $barang = Barang::with(['kategori', 'satuanBeli', 'satuanJual'])
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('nama', 'like', '%'.addcslashes($cari, '%_\\').'%')
                ->orWhere('kode_barcode', $cari)))
            ->orderBy('id')
            ->get()
            ->map(fn (Barang $b) => [
                'barang' => $b,
                'nama' => $b->nama,
                'kategori' => $b->kategori?->nama,
                'gambar' => $b->gambar_url,
                'dibeli' => $b->satuanBeli->nama.', isi '.Jumlah::tampil($b->isi_per_satuan_beli).' '.$b->satuanJual->nama,
                'harga' => Rupiah::tampil($b->harga_jual).' / '.$b->satuanJual->nama,
                'batas' => Jumlah::tampil($b->batas_pesan).' '.$b->satuanBeli->nama,
                'cari' => Str::lower($b->nama.' '.$b->kode_barcode),
            ]);

        return view('barang.index', [
            'barang' => $barang,
            'cari' => $cari,
            'adaBarang' => $cari === '' ? $barang->isNotEmpty() : Barang::exists(),
            'kabar' => $request->session()->get('barang_kabar'),
        ]);
    }

    public function create(): View
    {
        return view('barang.form', $this->dataForm(null));
    }

    public function store(SimpanBarangRequest $request, BarangService $layanan): RedirectResponse
    {
        $barang = $this->simpan($layanan, $request, null);

        return redirect()->route('barang.index')
            ->with('barang_kabar', "{$barang->nama} disimpan. Barang ini sudah ada di Catat jual, Sisa stok, dan Barang masuk.");
    }

    public function edit(Barang $barang): View
    {
        Gate::authorize('kelola', $barang);

        return view('barang.form', $this->dataForm($barang));
    }

    public function update(SimpanBarangRequest $request, Barang $barang, BarangService $layanan): RedirectResponse
    {
        Gate::authorize('kelola', $barang);
        $barang = $this->simpan($layanan, $request, $barang);

        return redirect()->route('barang.index')->with('barang_kabar', "Perubahan {$barang->nama} disimpan.");
    }

    public function destroy(Request $request, Barang $barang, BarangService $layanan): RedirectResponse
    {
        Gate::authorize('kelola', $barang);

        try {
            $layanan->hapus($request->user(), $barang);
        } catch (AturanStokException) {
            $kode = implode(', ', BarangService::kodePesananAktif($barang));

            return redirect()->route('barang.edit', $barang)->with('barang_galat',
                "{$barang->nama} belum bisa dihapus karena masih ada di pesanan online {$kode}. Selesaikan atau batalkan pesanan itu dulu.");
        }

        return redirect()->route('barang.index')
            ->with('barang_kabar', "{$barang->nama} dihapus. Riwayat stok dan penjualannya tetap tersimpan.");
    }

    /** Foto yang lolos validasi tetapi tidak bisa dibaca GD (berkas rusak) kembali ke form sebagai galat kolom foto. */
    private function simpan(BarangService $layanan, SimpanBarangRequest $request, ?Barang $barang): Barang
    {
        try {
            return $layanan->simpan($request->user(), $barang, $request->dataBarang());
        } catch (FotoBarangException $e) {
            throw ValidationException::withMessages(['foto' => $e->getMessage()]);
        }
    }

    /** Data form tambah dan ubah. Nilai lama (old) diambil x-field dan x-combobox sendiri. */
    private function dataForm(?Barang $barang): array
    {
        $barang?->load(['kategori', 'pemasok', 'satuanBeli', 'satuanJual']);
        $satuan = Satuan::orderBy('id')->get();
        // Daftar "sering dipakai" per kolom menurut jenis; satuan barang ini selalu ikut supaya namanya tampil.
        $opsiSatuan = fn (string $jenis, ?int $milik) => $satuan
            ->filter(fn (Satuan $s) => in_array($s->jenis, [$jenis, 'keduanya'], true) || $s->id === $milik)
            ->pluck('nama', 'id')->all();

        $terkunci = $barang !== null && RiwayatStok::where('barang_id', $barang->id)->exists();

        return [
            'barang' => $barang,
            'judul' => $barang ? 'Ubah barang' : 'Tambah barang',
            'opsiKategori' => Kategori::orderBy('id')->pluck('nama', 'id')->all(),
            'opsiPemasok' => Pemasok::orderBy('nama')->pluck('nama', 'id')->all(),
            'opsiBeli' => $opsiSatuan('beli', $barang?->satuan_beli_id),
            'opsiJual' => $opsiSatuan('jual', $barang?->satuan_jual_id),
            'nilai' => [
                'nama' => $barang?->nama,
                'kategori' => $barang?->kategori_id,
                'pemasok' => $barang?->pemasok && ! $barang->pemasok->trashed() ? $barang->pemasok_id : null,
                'kode_barcode' => $barang?->kode_barcode,
                // Barang baru: bawaan dus dan botol (data-barang.md), bila satuan itu ada di toko ini.
            'satuan_beli' => $barang?->satuan_beli_id ?? $satuan->firstWhere('nama', 'dus')?->id,
                'isi' => $barang ? Jumlah::tampil($barang->isi_per_satuan_beli) : null,
                'satuan_jual' => $barang?->satuan_jual_id ?? $satuan->firstWhere('nama', 'botol')?->id,
                'harga_jual' => $barang ? Rupiah::tampil($barang->harga_jual) : null,
                'batas_pesan' => $barang ? Jumlah::tampil($barang->batas_pesan) : null,
                'tampil_di_kasir' => $barang?->tampil_di_kasir ?? true,
                'tampil_online' => $barang?->tampil_online ?? false,
            ],
            'satuanJualTerkunci' => $terkunci,
            'gambar' => $barang?->gambar_url,
            'adaFoto' => (bool) $barang?->foto_path,
            'petaGambar' => GambarBarang::peta(),
            'galatHapus' => session('barang_galat'),
        ];
    }
}
