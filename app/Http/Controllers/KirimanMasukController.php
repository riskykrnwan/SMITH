<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanStokException;
use App\Http\Requests\TerimaKirimanRequest;
use App\Http\Requests\TolakKirimanRequest;
use App\Models\ItemKiriman;
use App\Models\Kiriman;
use App\Services\StokService;
use App\Support\Jumlah;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Kiriman masuk (docs/desain/layar/kiriman-masuk.md). Pemilik dan pekerja (middleware peran:pemilik,pekerja).
 *
 * Pemilik melihat barang, jumlah, harga, dan total, dan boleh mengoreksi harga saat menerima. Pekerja hanya melihat
 * barang dan jumlah: harga beli dan total tidak pernah dimasukkan ke data tampilan pekerja, jadi tidak terkirim ke
 * peramban. Kiriman toko lain menjawab 404 lewat global scope. Terima dan Tolak lewat StokService (sekali saja).
 */
class KirimanMasukController extends Controller
{
    public const PER_HALAMAN = 10;

    public const SEGMEN = ['menunggu' => 'Menunggu', 'selesai' => 'Sudah diproses'];

    private const BARANG_PER_KARTU = 3;

    public function index(Request $request): View
    {
        $status = $request->query('status') === 'selesai' ? 'selesai' : 'menunggu';
        $pemilik = $request->user()->adalahPemilik();

        $daftar = Kiriman::with(['pemasok', 'item.barang.satuanBeli'])
            ->when($status === 'menunggu',
                fn ($q) => $q->where('status', Kiriman::DIKIRIM)->orderByDesc('created_at'),
                fn ($q) => $q->where('status', '!=', Kiriman::DIKIRIM)->orderByDesc('diproses_pada'))
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('kiriman-masuk.index', [
            'status' => $status,
            'angka' => ['menunggu' => Kiriman::where('status', Kiriman::DIKIRIM)->count()],
            'daftar' => $daftar,
            'kartu' => $daftar->getCollection()->map(fn (Kiriman $k) => [
                'url' => route('kiriman-masuk.show', $k),
                'pemasok' => $k->pemasok->nama,
                'judul' => $k->judul(),
                'tanggal' => 'Dikirim '.$k->teksTanggal(),
                'barang' => $this->ringkasBarang($k),
                'label' => $k->label(),
                'varian' => $k->varian(),
                'total' => $pemilik ? Rupiah::tampil($k->diterima() ? $k->totalDiterima() : $k->totalPemasok()) : null,
            ]),
            'pemilik' => $pemilik,
        ]);
    }

    public function show(Request $request, Kiriman $kiriman): View
    {
        $pemilik = $request->user()->adalahPemilik();
        $kiriman->load(['pemasok', 'item.barang.satuanBeli', 'item.barang.satuanJual', 'pemroses']);

        return view('kiriman-masuk.show', [
            'kiriman' => $kiriman,
            'pemilik' => $pemilik,
            'baris' => $kiriman->item->map(fn (ItemKiriman $i) => $this->baris($i, $kiriman, $pemilik)),
            'total' => $pemilik ? Rupiah::tampil($kiriman->diterima() ? $kiriman->totalDiterima() : $kiriman->totalPemasok()) : null,
            'diproses' => $kiriman->pemroses
                ? $kiriman->label().' oleh '.$kiriman->pemroses->namaPendek().', '.$kiriman->diproses_pada->copy()->locale('id')->translatedFormat('j M Y').', '.$kiriman->diproses_pada->format('H.i')
                : null,
            'nota' => $pemilik && $kiriman->nota_masuk_id ? route('barang-masuk.show', $kiriman->nota_masuk_id) : null,
        ]);
    }

    public function terima(TerimaKirimanRequest $request, Kiriman $kiriman, StokService $stok): RedirectResponse
    {
        try {
            $hasil = $stok->terimaKiriman($kiriman, $request->user(), $request->diterima(), $request->harga());
        } catch (AturanStokException $e) {
            return redirect()->route('kiriman-masuk.show', $kiriman)->withInput()->with('kiriman_galat', $e->getMessage());
        }

        $kabar = match ($hasil->status) {
            Kiriman::DITOLAK => 'Semua jumlah diterima 0, jadi kiriman dicatat ditolak. Stok tidak berubah.',
            Kiriman::SEBAGIAN => 'Kiriman diterima sebagian. Stok sudah bertambah sesuai jumlah yang diterima.',
            default => 'Kiriman diterima. Stok sudah bertambah.',
        };

        return redirect()->route('kiriman-masuk.show', $kiriman)->with('kiriman_kabar', $kabar);
    }

    public function tolak(TolakKirimanRequest $request, Kiriman $kiriman, StokService $stok): RedirectResponse
    {
        try {
            $stok->tolakKiriman($kiriman, $request->user(), $request->alasan());
        } catch (AturanStokException $e) {
            return redirect()->route('kiriman-masuk.show', $kiriman)->with('kiriman_galat', $e->getMessage());
        }

        return redirect()->route('kiriman-masuk.show', $kiriman)->with('kiriman_kabar', 'Kiriman ditolak. Stok tidak berubah.');
    }

    /** Satu baris barang. Kunci harga hanya ada untuk pemilik. */
    private function baris(ItemKiriman $i, Kiriman $kiriman, bool $pemilik): array
    {
        $b = $i->barang;
        $satuan = $b->satuanBeli->nama;
        $setara = Jumlah::tampil(Jumlah::kali($i->jumlah, $b->isi_per_satuan_beli)).' '.$b->satuanJual->nama;

        $baris = [
            'id' => $i->id,
            'nama' => $b->nama,
            'gambar' => $b->gambar_url,
            'satuan' => $satuan,
            'dikirim' => Jumlah::tampil($i->jumlah)." {$satuan}",
            'setara' => $setara,
            'jumlah' => Jumlah::tampil($i->jumlah),
            // "1 dari 2 karton" bila kurang, "2 karton" bila penuh.
            'diterima' => $kiriman->diterima()
                ? ($i->kurang() ? Jumlah::tampil($i->jumlah_diterima).' dari '.Jumlah::tampil($i->jumlah)." {$satuan}" : Jumlah::tampil($i->jumlah_diterima)." {$satuan}")
                : null,
        ];

        if ($pemilik) {
            $harga = $kiriman->diterima() ? (int) $i->harga_dipakai : (int) $i->harga_pemasok;
            $baris += [
                'harga_pemasok' => (string) $i->harga_pemasok,
                'harga' => Rupiah::tampil($harga)." per {$satuan}",
                'koreksi' => $kiriman->diterima() && $i->hargaDikoreksi() ? 'Dari pemasok '.Rupiah::tampil($i->harga_pemasok) : null,
                'subtotal' => Rupiah::tampil(Jumlah::rupiah($kiriman->diterima() ? $i->jumlah_diterima : $i->jumlah, $harga)),
            ];
        }

        return $baris;
    }

    /** "Minyak goreng 2 karton, beras 1 karung, dan 2 lainnya". */
    private function ringkasBarang(Kiriman $k): string
    {
        $teks = $k->item->take(self::BARANG_PER_KARTU)->values()
            ->map(fn (ItemKiriman $i, int $n) => ($n > 0 ? Str::lcfirst($i->barang->nama) : $i->barang->nama)
                .' '.Jumlah::tampil($i->jumlah).' '.$i->barang->satuanBeli->nama)
            ->implode(', ');

        if ($k->item->count() > self::BARANG_PER_KARTU) {
            $teks .= ', dan '.($k->item->count() - self::BARANG_PER_KARTU).' lainnya';
        }

        return $teks;
    }
}
