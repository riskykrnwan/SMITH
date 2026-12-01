<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanStokException;
use App\Http\Requests\SimpanBarangMasukRequest;
use App\Models\Barang;
use App\Models\ItemNotaMasuk;
use App\Models\NotaMasuk;
use App\Models\Pemasok;
use App\Services\StokService;
use App\Support\Jumlah;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Barang masuk (docs/desain/layar/barang-masuk.md). Khusus pemilik (middleware peran:pemilik).
 * Baris nota disusun di peramban (resources/js/masuk.js), disimpan lewat StokService dalam satu transaksi.
 */
class BarangMasukController extends Controller
{
    public function index(Request $request): View
    {
        $barang = Barang::with(['satuanBeli', 'satuanJual'])->orderBy('nama')->get();

        $baris = collect($request->old('item', []))
            ->filter(fn ($b) => is_array($b))
            ->map(fn (array $b) => [
                'barang_id' => (string) ($b['barang_id'] ?? ''),
                'jumlah' => (string) ($b['jumlah'] ?? ''),
                'satuan' => (string) ($b['satuan'] ?? ''),
                'harga' => (string) ($b['harga'] ?? ''),
            ])
            ->values();

        // Halaman baru: satu baris kosong. Setelah gagal validasi dengan semua baris dihapus: tetap kosong.
        if ($baris->isEmpty() && ! $request->session()->hasOldInput()) {
            $baris = collect([['barang_id' => '', 'jumlah' => '', 'satuan' => '', 'harga' => '']]);
        }

        return view('barang-masuk.index', [
            'pemasok' => Pemasok::orderBy('nama')->pluck('nama', 'id')->all(),
            'opsiBarang' => $barang->pluck('nama', 'id')->all(),
            // Juga sumber pilihan Satuan per baris: satuan beli dulu (yang biasa tertulis di nota), lalu satuan jual.
            'dataBarang' => $barang->mapWithKeys(fn (Barang $b) => [$b->id => [
                'nama' => $b->nama,
                'beli' => ['id' => $b->satuan_beli_id, 'nama' => $b->satuanBeli->nama],
                'jual' => ['id' => $b->satuan_jual_id, 'nama' => $b->satuanJual->nama],
                'isi' => (float) $b->isi_per_satuan_beli,
            ]])->all(),
            'baris' => $baris,
            'hariIni' => Carbon::today()->format('d/m/Y'),
            'disimpan' => $request->session()->get('masuk_disimpan'),
        ]);
    }

    /** Satu nota, hanya dibaca. Dibuka dari pencarian di header. Nota toko lain 404 lewat global scope. */
    public function show(NotaMasuk $nota): View
    {
        Gate::authorize('view', $nota);
        $nota->load(['pemasok', 'pencatat', 'item.barang', 'item.satuan']);

        return view('barang-masuk.nota', [
            'nota' => $nota,
            'baris' => $nota->item->map(fn (ItemNotaMasuk $i) => [
                'nama' => $i->barang->nama,
                'jumlah' => Jumlah::tampil($i->jumlah).' '.$i->satuan->nama,
                'harga' => Rupiah::tampil($i->harga_satuan).' per '.$i->satuan->nama,
                'subtotal' => Rupiah::tampil($i->subtotal),
            ]),
        ]);
    }

    public function simpan(SimpanBarangMasukRequest $request, StokService $stok): RedirectResponse
    {
        $pemasok = $request->pemasok();
        $pemasokBaru = is_string($pemasok)
            && ! Pemasok::whereRaw('LOWER(nama) = ?', [mb_strtolower($pemasok)])->exists();

        try {
            $nota = $stok->simpanBarangMasuk(
                $request->user(),
                $pemasok,
                $request->tanggal(),
                $request->nomorNota(),
                $request->baris(),
            );
        } catch (AturanStokException $e) {
            return redirect()->route('barang-masuk')->withInput()->withErrors(['item' => $e->getMessage()]);
        }

        $nota->load(['pemasok', 'item']);

        return redirect()->route('barang-masuk')->with('masuk_disimpan', [
            'pemasok' => $nota->pemasok->nama,
            'pemasok_baru' => $pemasokBaru,
            'total' => Rupiah::tampil($nota->total),
            'barang' => $nota->item->pluck('barang_id')->unique()->count(),
        ]);
    }
}
