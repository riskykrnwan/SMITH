<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilPemasokRequest;
use App\Models\Barang;
use App\Models\Kiriman;
use App\Models\NotaMasuk;
use App\Models\Pemasok;
use App\Services\PemberitahuanService;
use App\Support\PesanPemasok;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Halaman pemasok yang masuk (docs/desain/layar/pemasok-masuk.md): Sisa stok, Riwayat kiriman, Profil pemasok.
 * Rute di grup peran:pemasok. Semua query memakai global scope toko dan selalu difilter ke pemasok akun yang masuk;
 * id pemasok tidak pernah diambil dari alamat atau isian. Tidak ada harga jual, penjualan, atau riwayat barang.
 */
class PemasokSayaController extends Controller
{
    public const PER_HALAMAN = 10;

    private const URUTAN_STATUS = ['habis' => 0, 'menipis' => 1, 'aman' => 2];

    /** Barang yang pemasok langganannya adalah pemasok ini, Habis dulu, lalu Menipis, lalu Aman. */
    public function stok(Request $request): View
    {
        $pemasok = $this->pemasok($request);
        $toko = $request->user()->toko;

        $baris = Barang::with(['kategori', 'satuanBeli', 'satuanJual'])
            ->where('pemasok_id', $pemasok->id)
            ->get()
            ->map(function (Barang $b) {
                $status = $b->statusStok();

                return [
                    'nama' => $b->nama,
                    'gambar' => $b->gambar_url,
                    // "36 botol (3 karton)", "6 botol (0,5 karton)": satuan jual, lalu satuan beli, sama dengan
                    // pemberitahuan stok. Stok minus tampil 0 (Keputusan 3).
                    'sisa' => PemberitahuanService::teksSisa($b),
                    'status' => $status->value,
                    'label' => $status->label(),
                    'varian' => $status->varianBadge(),
                ];
            })
            ->sort(fn (array $a, array $b) => [self::URUTAN_STATUS[$a['status']], Str::lower($a['nama'])]
                <=> [self::URUTAN_STATUS[$b['status']], Str::lower($b['nama'])])
            ->values();

        return view('pemasok-saya.stok', [
            'pemasok' => $pemasok,
            'toko' => $toko,
            'baris' => $baris,
            'hubungi' => PesanPemasok::urlWhatsApp($toko->no_whatsapp, "Halo {$toko->nama}, ini {$pemasok->nama}."),
        ]);
    }

    /**
     * Riwayat kiriman (layar/pemasok-masuk.md, DIPUTUSKAN 2 Desember 2026): satu daftar gabungan terbaru dulu, per
     * halaman. Isinya kiriman pemasok ini dengan statusnya (tanggal kirim), ditambah nota barang masuk yang dicatat
     * pemilik sendiri untuk pemasok ini (berlabel "Dicatat toko"). Nota yang dibuat dari kiriman yang diterima tidak
     * ditampilkan lagi, jadi kiriman itu tampil sekali saja.
     */
    public function kiriman(Request $request): View
    {
        $pemasok = $this->pemasok($request);
        $tokoId = $request->user()->toko_id;

        $dariKiriman = DB::table('kiriman')
            ->where('toko_id', $tokoId)
            ->where('pemasok_id', $pemasok->id)
            ->selectRaw("'kiriman' as jenis, id, tanggal_kirim as tanggal, created_at as dibuat");
        $dariNota = DB::table('nota_masuk')
            ->where('toko_id', $tokoId)
            ->where('pemasok_id', $pemasok->id)
            ->whereNotIn('id', DB::table('kiriman')->whereNotNull('nota_masuk_id')->select('nota_masuk_id'))
            ->selectRaw("'nota' as jenis, id, tanggal, created_at as dibuat");

        $daftar = DB::query()->fromSub($dariKiriman->unionAll($dariNota), 'riwayat')
            ->orderByDesc('tanggal')
            ->orderByDesc('dibuat')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN);

        $baris = collect($daftar->items());
        $nota = NotaMasuk::with(['item.barang', 'item.satuan'])
            ->whereIn('id', $baris->where('jenis', 'nota')->pluck('id'))->get()->keyBy('id');
        $kiriman = Kiriman::with(['item.barang.satuanBeli'])
            ->where('pemasok_id', $pemasok->id)
            ->whereIn('id', $baris->where('jenis', 'kiriman')->pluck('id'))->get()->keyBy('id');

        return view('pemasok-saya.kiriman', [
            'pemasok' => $pemasok,
            'toko' => $request->user()->toko,
            'daftar' => $daftar,
            'riwayat' => $baris->map(function ($r) use ($nota, $kiriman) {
                if ($r->jenis === 'kiriman') {
                    $k = $kiriman[$r->id];

                    return [
                        'jenis' => 'kiriman',
                        'url' => route('pemasok-saya.kirim.show', $k),
                        'judul' => $k->judul(),
                        'tanggal' => 'Dikirim '.$k->teksTanggal(),
                        'label' => $k->label(),
                        'varian' => $k->varian(),
                        'alasan' => $k->status === Kiriman::DITOLAK ? $k->alasan_tolak : null,
                        'total' => Rupiah::tampil($k->diterima() ? $k->totalDiterima() : $k->totalPemasok()),
                        'baris' => KirimBarangController::barisTampilan($k),
                    ];
                }

                $n = $nota[$r->id];

                return [
                    'jenis' => 'nota',
                    'url' => route('pemasok-saya.nota', $n),
                    'judul' => $n->judul(),
                    'tanggal' => $n->teksTanggal(),
                    'label' => 'Dicatat toko',
                    'varian' => 'netral',
                    'alasan' => null,
                    'total' => Rupiah::tampil($n->total),
                    'baris' => $n->barisTampilan()->map(fn (array $b) => $b + ['koreksi' => null]),
                ];
            }),
        ]);
    }

    /** Satu nota, hanya dibaca. Nota pemasok lain dan toko lain 404. */
    public function nota(Request $request, NotaMasuk $nota): View
    {
        abort_unless((int) $nota->pemasok_id === (int) $this->pemasok($request)->id, 404);
        $nota->load(['pemasok', 'item.barang', 'item.satuan']);

        return view('barang-masuk.nota', [
            'nota' => $nota,
            'baris' => $nota->barisTampilan(),
            'kembali' => ['url' => route('pemasok-saya.kiriman'), 'label' => 'Riwayat kiriman'],
            'tampilPencatat' => false,
        ]);
    }

    public function profil(Request $request): View
    {
        return view('pemasok-saya.profil', [
            'pemasok' => $this->pemasok($request),
            'toko' => $request->user()->toko,
            'kabar' => $request->session()->get('profil_kabar'),
        ]);
    }

    /** Hanya nomor WhatsApp dan jadwal kirim; nama pemasok diubah pemilik. */
    public function simpanProfil(ProfilPemasokRequest $request): RedirectResponse
    {
        $this->pemasok($request)->update($request->dataProfil());

        return redirect()->route('pemasok-saya.profil')->with('profil_kabar', 'Profil disimpan.');
    }

    /** Pemasok akun yang masuk. Akun tanpa pemasok sudah dikeluarkan middleware aktif, jadi ini hanya cadangan. */
    private function pemasok(Request $request): Pemasok
    {
        return $request->user()->pemasok ?? abort(404);
    }
}
