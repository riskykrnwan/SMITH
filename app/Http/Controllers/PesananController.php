<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanStokException;
use App\Exceptions\StokKurangException;
use App\Exceptions\UangKurangException;
use App\Http\Requests\BatalkanPesananRequest;
use App\Http\Requests\SelesaikanPesananRequest;
use App\Http\Requests\UbahStatusPesananRequest;
use App\Models\Barang;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Support\GambarBarang;
use App\Support\Jumlah;
use App\Support\Rupiah;
use App\Support\TampilanPesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pesanan online (docs/desain/layar/pesanan-online.md). Pemilik dan pekerja (Keputusan 11).
 * Perubahan status lewat PesananService (kunci baris, urutan baru -> diproses -> siap -> selesai);
 * Selesai lewat StokService (pesanan menjadi penjualan, stok berkurang). Pesanan toko lain 404 (global scope).
 */
class PesananController extends Controller
{
    public const STATUS = [Pesanan::BARU, Pesanan::DIPROSES, Pesanan::SIAP, Pesanan::SELESAI, Pesanan::DIBATALKAN];

    /** Status yang angkanya tampil di segmented (yang masih berjalan). */
    public const STATUS_BERJALAN = [Pesanan::BARU, Pesanan::DIPROSES, Pesanan::SIAP];

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), self::STATUS, true) ? $request->query('status') : Pesanan::BARU;
        $daftar = $this->daftar($status);

        return view('pesanan.index', $this->data($request, $status, $daftar, $daftar->first(), false));
    }

    public function show(Request $request, Pesanan $pesanan): View
    {
        Gate::authorize('view', $pesanan);

        return view('pesanan.index', $this->data($request, $pesanan->status, $this->daftar($pesanan->status), $pesanan, true));
    }

    public function proses(UbahStatusPesananRequest $request, Pesanan $pesanan, PesananService $layanan): RedirectResponse
    {
        return $this->ubah($pesanan, fn () => $layanan->proses($pesanan, $request->user()), "Pesanan {$pesanan->kode} sedang diproses.");
    }

    public function siap(UbahStatusPesananRequest $request, Pesanan $pesanan, PesananService $layanan): RedirectResponse
    {
        return $this->ubah($pesanan, fn () => $layanan->tandaiSiap($pesanan, $request->user()), "Pesanan {$pesanan->kode} siap diambil atau diantar.");
    }

    public function selesai(SelesaikanPesananRequest $request, Pesanan $pesanan, PesananService $layanan): RedirectResponse
    {
        Gate::authorize('ubahStatus', $pesanan);

        try {
            $layanan->selesaikan($pesanan, $request->user(), $request->boolean('tetap_catat'), $request->metodeBayar(), $request->uangDiterima());
        } catch (StokKurangException $e) {
            // Keputusan 3: sama dengan Catat jual, boleh dicatat setelah pengguna menjawab "Tetap catat?". Isian Bayar ikut.
            return redirect()->route('pesanan.show', $pesanan)->withInput()->with('stok_kurang', $e->kekurangan);
        } catch (UangKurangException $e) {
            return redirect()->route('pesanan.show', $pesanan)->withInput()->withErrors(['uang_diterima' => $e->getMessage()]);
        } catch (AturanStokException $e) {
            return redirect()->route('pesanan.show', $pesanan)->with('pesanan_galat', $e->getMessage());
        }

        return redirect()->route('pesanan.show', $pesanan)
            ->with('pesanan_kabar', "Pesanan {$pesanan->kode} selesai dan dicatat sebagai penjualan. Stok sudah dikurangi.");
    }

    public function batal(BatalkanPesananRequest $request, Pesanan $pesanan, PesananService $layanan): RedirectResponse
    {
        return $this->ubah($pesanan, fn () => $layanan->batalkan($pesanan, $request->user(), $request->alasan()),
            "Pesanan {$pesanan->kode} dibatalkan. Stok tidak berubah.");
    }

    /** Pemeriksaan ringan tiap 30 detik dari daftar (pesanan.js): jumlah pesanan Baru dan id pesanan Baru terbaru. */
    public function cek(): JsonResponse
    {
        $baru = Pesanan::where('status', Pesanan::BARU);

        return response()->json([
            'baru' => (clone $baru)->count(),
            'terbaru' => (int) (clone $baru)->max('id'),
        ])->header('Cache-Control', 'no-store');
    }

    // ---------------------------------------------------------------- Bantuan

    private function ubah(Pesanan $pesanan, \Closure $aksi, string $kabar): RedirectResponse
    {
        Gate::authorize('ubahStatus', $pesanan);

        try {
            $aksi();
        } catch (AturanStokException $e) {
            return redirect()->route('pesanan.show', $pesanan)->with('pesanan_galat', $e->getMessage());
        }

        return redirect()->route('pesanan.show', $pesanan)->with('pesanan_kabar', $kabar);
    }

    private function daftar(string $status)
    {
        return Pesanan::with('item')
            ->where('status', $status)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }

    private function data(Request $request, string $status, $daftar, ?Pesanan $terpilih, bool $modeDetail): array
    {
        $pengguna = $request->user();
        $toko = $pengguna->toko;

        $angka = Pesanan::whereIn('status', self::STATUS_BERJALAN)
            ->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'status' => $status,
            'modeDetail' => $modeDetail,
            'segmen' => collect(self::STATUS)->mapWithKeys(fn ($s) => [$s => TampilanPesanan::label($s)])->all(),
            'angka' => collect(self::STATUS_BERJALAN)->mapWithKeys(fn ($s) => [$s => (int) ($angka[$s] ?? 0)])->filter()->all(),
            'daftar' => $daftar->map(fn (Pesanan $p) => [
                'id' => $p->id,
                'url' => route('pesanan.show', $p),
                'nama' => $p->nama_pelanggan,
                'kode' => $p->kode,
                'jam' => TampilanPesanan::jam($p->created_at),
                'antar' => $p->cara_terima === 'antar',
                'cara' => TampilanPesanan::caraTerima($p->cara_terima),
                'barang' => $p->item->count().' barang',
                'total' => Rupiah::tampil($p->total),
                'label' => TampilanPesanan::label($p->status),
                'varian' => TampilanPesanan::varian($p->status),
                'terpilih' => $terpilih !== null && $terpilih->id === $p->id,
            ]),
            'detail' => $terpilih ? $this->detail($terpilih, $pengguna) : null,
            'tautanToko' => route('toko.katalog', $toko),
            'alamatToko' => TampilanPesanan::alamatToko($toko),
            'tokoAktif' => (bool) $toko->terima_pesanan_online,
            'terbaru' => (int) Pesanan::where('status', Pesanan::BARU)->max('id'),
            'stokKurang' => $this->stokKurang($request, $terpilih),
            // Galat isian Bayar (Tandai selesai): dialog Bayar dibuka lagi dengan pesannya.
            'bayarBuka' => $request->session()->get('errors')?->hasAny(['metode_bayar', 'uang_diterima']) ?? false,
        ];
    }

    private function detail(Pesanan $p, $pengguna): array
    {
        $p->loadMissing(['item.barang.satuanJual', 'penjualan.pencatat', 'penangan']);

        return [
            'model' => $p,
            'kode' => $p->kode,
            'waktu' => TampilanPesanan::waktu($p->created_at),
            'nama' => $p->nama_pelanggan,
            'status' => $p->status,
            'label' => TampilanPesanan::label($p->status),
            'varian' => TampilanPesanan::varian($p->status),
            'langkah' => TampilanPesanan::langkah($p->status),
            'nomor' => TampilanPesanan::nomor($p->no_hp),
            'antar' => $p->cara_terima === 'antar',
            'cara' => $p->cara_terima === 'antar' ? 'Antar ke '.$p->alamat_antar : 'Ambil di toko',
            'catatan' => $p->catatan,
            'barang' => $p->item->map(fn ($i) => [
                'nama' => $i->barang?->nama ?? 'Barang dihapus',
                'gambar' => $i->barang ? GambarBarang::url($i->barang) : null,
                'rincian' => Jumlah::tampil($i->jumlah).' '.($i->barang?->satuanJual?->nama ?? '').' x '.Rupiah::tampil($i->harga_satuan),
                'subtotal' => Rupiah::tampil($i->subtotal),
            ]),
            'total' => Rupiah::tampil($p->total),
            'aksi' => match ($p->status) {
                Pesanan::BARU => ['rute' => 'pesanan.proses', 'teks' => 'Proses pesanan', 'memuat' => 'Memproses…'],
                Pesanan::DIPROSES => ['rute' => 'pesanan.siap', 'teks' => 'Tandai siap', 'memuat' => 'Menandai…'],
                Pesanan::SIAP => ['rute' => 'pesanan.selesai', 'teks' => 'Tandai selesai', 'memuat' => 'Menandai…'],
                default => null,
            },
            'bisaBatal' => in_array($p->status, self::STATUS_BERJALAN, true),
            'wa' => TampilanPesanan::tautanWa($p, $pengguna->toko),
            'penjualan' => $p->penjualan ? [
                'teks' => 'Dicatat sebagai penjualan '.TampilanPesanan::waktu($p->penjualan->waktu).' oleh '.($p->penjualan->pencatat?->nama ?? '-').'.'
                    .(JualController::teksBayar($p->penjualan) ? ' '.JualController::teksBayar($p->penjualan) : ''),
                'struk' => route('penjualan.struk', $p->penjualan),
                // Rekap hanya untuk pemilik; pekerja melihat keterangannya saja.
                'url' => $pengguna->adalahPemilik() ? route('rekap', ['tanggal' => $p->penjualan->waktu->toDateString()]) : null,
            ] : null,
            'pembatalan' => $p->status === Pesanan::DIBATALKAN
                ? 'Dibatalkan oleh '.($p->penangan?->nama ?? '-').'.'.($p->alasan_batal ? ' Alasan: '.$p->alasan_batal : '')
                : null,
        ];
    }

    /** Kekurangan stok dari StokKurangException, dengan jumlah yang dipesan dalam satuan jual. */
    private function stokKurang(Request $request, ?Pesanan $pesanan): ?array
    {
        $kurang = $request->session()->get('stok_kurang');
        if (! $kurang || $pesanan === null) {
            return null;
        }

        $barang = Barang::withTrashed()->with('satuanJual')->whereIn('id', array_column($kurang, 'barang_id'))->get()->keyBy('id');

        return array_map(fn (array $k) => $k + [
            'diminta_teks' => trim(Jumlah::tampil($k['diminta']).' '.($barang[$k['barang_id']]?->satuanJual?->nama ?? '')),
        ], $kurang);
    }
}
