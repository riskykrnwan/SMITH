<?php

namespace App\Http\Controllers;

use App\Enums\StatusStok;
use App\Exceptions\AturanStokException;
use App\Exceptions\StokKurangException;
use App\Exceptions\UangKurangException;
use App\Http\Requests\SimpanPenjualanRequest;
use App\Models\Barang;
use App\Models\Penjualan;
use App\Services\StokService;
use App\Support\GambarBarang;
use App\Support\Jumlah;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Catat jual (docs/desain/layar/jual.md). Pemilik dan pekerja.
 * Pesanan disusun di peramban (resources/js/jual.js), disimpan lewat StokService.
 */
class JualController extends Controller
{
    public function index(Request $request): View
    {
        $barang = Barang::with(['kategori', 'satuanJual'])
            ->where('tampil_di_kasir', true)
            ->orderBy('id')
            ->get();

        $kategori = $barang->pluck('kategori')->filter()->unique('id')->sortBy('id')->values();

        // Penjualan yang baru disimpan: dialog "Penjualan disimpan", pesanannya tetap tampil di belakang dialog.
        $disimpan = null;
        if ($id = $request->session()->get('penjualan_disimpan')) {
            $disimpan = Penjualan::with('item')->find($id);
        }

        $keranjang = match (true) {
            $request->old('item') !== null => collect($request->old('item'))
                ->map(fn ($b) => ['id' => (int) ($b['barang_id'] ?? 0), 'jumlah' => (float) ($b['jumlah'] ?? 0)]),
            // Setelah simpan: urutan baris mengikuti urutan barang diketuk, bukan urutan simpan.
            // Setelah batal: pesanan dikembalikan ke panel supaya bisa langsung dikoreksi.
            is_array($request->session()->get('keranjang')) => collect($request->session()->get('keranjang'))
                ->map(fn ($b) => ['id' => (int) $b['barang_id'], 'jumlah' => (float) $b['jumlah']]),
            $disimpan !== null => $disimpan->item
                ->map(fn ($b) => ['id' => $b->barang_id, 'jumlah' => (float) $b->jumlah]),
            default => collect(),
        };

        return view('jual.index', [
            'barang' => $barang->map(fn (Barang $b) => $this->kartu($b)),
            'kategori' => $kategori,
            'keranjang' => $keranjang->filter(fn ($b) => $b['jumlah'] > 0)->values(),
            'disimpan' => $disimpan,
            'ringkasDisimpan' => $disimpan ? $this->ringkas($disimpan) : null,
            'bayarDisimpan' => $disimpan ? self::teksBayar($disimpan) : null,
            // Galat isian Bayar dari server: dialog Bayar dibuka lagi dengan pesannya.
            'bayarBuka' => $request->session()->get('errors')?->hasAny(['metode_bayar', 'uang_diterima']) ?? false,
            'stokKurang' => $this->stokKurang($request, $barang),
            'dibatalkan' => $request->session()->get('penjualan_dibatalkan'),
            'galatBatal' => $request->session()->get('galat_batal'),
        ]);
    }

    public function simpan(SimpanPenjualanRequest $request, StokService $stok): RedirectResponse
    {
        try {
            $penjualan = $stok->simpanPenjualan($request->user(), $request->baris(), $request->boolean('tetap_catat'),
                $request->metodeBayar(), $request->uangDiterima());
        } catch (StokKurangException $e) {
            // Keputusan 3: boleh dijual, setelah pengguna menjawab "Tetap catat?". Isian Bayar ikut dikembalikan.
            return redirect()->route('jual')->withInput()->with('stok_kurang', $e->kekurangan);
        } catch (UangKurangException $e) {
            return redirect()->route('jual')->withInput()->withErrors(['uang_diterima' => $e->getMessage()]);
        } catch (AturanStokException $e) {
            return redirect()->route('jual')->withInput()->withErrors(['item' => $e->getMessage()]);
        }

        return redirect()->route('jual')
            ->with('penjualan_disimpan', $penjualan->id)
            ->with('keranjang', $request->baris());
    }

    /** Keputusan 5: pemilik kapan saja; pekerja hanya penjualannya sendiri pada hari yang sama (PenjualanPolicy). */
    public function batal(Request $request, Penjualan $penjualan, StokService $stok): RedirectResponse
    {
        Gate::authorize('batalkan', $penjualan);

        try {
            $stok->batalkanPenjualan($penjualan, $request->user());
        } catch (AturanStokException $e) {
            return redirect()->route('jual')->with('galat_batal', $e->getMessage());
        }

        $penjualan = $penjualan->fresh('item');

        return redirect()->route('jual')
            ->with('penjualan_dibatalkan', $this->ringkas($penjualan))
            ->with('keranjang', $penjualan->item->map(fn ($i) => [
                'barang_id' => $i->barang_id,
                'jumlah' => (string) $i->jumlah,
            ])->all());
    }

    /** Data satu kartu barang. */
    private function kartu(Barang $b): array
    {
        $status = $b->statusStok();

        return [
            'id' => $b->id,
            'nama' => $b->nama,
            'harga' => $b->harga_jual,
            'satuan' => $b->satuanJual->nama,
            'gambar' => GambarBarang::url($b),
            'kategori_id' => $b->kategori_id,
            'barcode' => $b->kode_barcode,
            'status' => $status->value,
            'stok' => $status === StatusStok::Habis ? 'Habis' : 'Sisa '.$b->teksSetara(),
        ];
    }

    /**
     * Kekurangan stok dari StokKurangException, ditambah jumlah yang dijual dalam satuan jual.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function stokKurang(Request $request, $barang): ?array
    {
        $kurang = $request->session()->get('stok_kurang');
        if (! $kurang) {
            return null;
        }

        return array_map(function (array $k) use ($barang) {
            $satuan = $barang->firstWhere('id', $k['barang_id'])?->satuanJual->nama;

            return $k + ['diminta_teks' => trim(Jumlah::tampil($k['diminta']).' '.$satuan)];
        }, $kurang);
    }

    /** "Tunai. Uang diterima Rp50.000, kembalian Rp4.000." atau "Dibayar dengan QRIS." (tahap 6). */
    public static function teksBayar(Penjualan $p): ?string
    {
        return match (true) {
            $p->metode_bayar === null => null,
            $p->metode_bayar === Penjualan::TUNAI => 'Tunai. Uang diterima '.Rupiah::tampil((int) $p->uang_diterima)
                .', kembalian '.Rupiah::tampil((int) $p->kembalian()).'.',
            default => 'Dibayar dengan '.$p->teksMetode().'.',
        };
    }

    /** "Rp46.000, 3 barang" (jumlah semua satuan, data-contoh.md). */
    private function ringkas(Penjualan $p): string
    {
        $jumlah = $p->item->reduce(fn ($total, $i) => Jumlah::tambah($total, $i->jumlah), '0');

        return Rupiah::tampil($p->total).', '.Jumlah::tampil($jumlah).' barang';
    }
}
