<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilPemasokRequest;
use App\Models\Barang;
use App\Models\NotaMasuk;
use App\Models\Pemasok;
use App\Support\Jumlah;
use App\Support\PesanPemasok;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                $jual = Jumlah::banding($b->stok_jual, '0') > 0 ? $b->stok_jual : '0';

                return [
                    'nama' => $b->nama,
                    'gambar' => $b->gambar_url,
                    // "36 botol (3 karton)": satuan jual, lalu satuan beli. Stok minus tampil 0 (Keputusan 3).
                    'sisa' => Jumlah::tampil($jual).' '.$b->satuanJual->nama.' ('.$b->teksSisa().')',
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

    /** Nota barang masuk dari pemasok ini saja, terbaru dulu, per halaman. */
    public function kiriman(Request $request): View
    {
        $pemasok = $this->pemasok($request);

        $daftar = NotaMasuk::with(['item.barang', 'item.satuan'])
            ->where('pemasok_id', $pemasok->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN);

        return view('pemasok-saya.kiriman', [
            'pemasok' => $pemasok,
            'toko' => $request->user()->toko,
            'daftar' => $daftar,
            'nota' => $daftar->getCollection()->map(fn (NotaMasuk $n) => [
                'url' => route('pemasok-saya.nota', $n),
                'judul' => $n->judul(),
                'tanggal' => $n->teksTanggal(),
                'total' => Rupiah::tampil($n->total),
                'baris' => $n->barisTampilan(),
            ]),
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
