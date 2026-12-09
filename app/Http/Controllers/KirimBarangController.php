<?php

namespace App\Http\Controllers;

use App\Enums\StatusStok;
use App\Exceptions\AturanStokException;
use App\Http\Requests\KirimBarangRequest;
use App\Models\Barang;
use App\Models\ItemKiriman;
use App\Models\Kiriman;
use App\Models\Pengguna;
use App\Services\KirimanService;
use App\Services\PemberitahuanService;
use App\Support\Jumlah;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Kirim barang, detail kiriman, ubah, dan batalkan, untuk akun pemasok (docs/desain/layar/kirim-barang.md).
 * Rute di grup peran:pemasok. Kiriman diambil lewat global scope toko lalu dicocokkan dengan pemasok akun yang masuk;
 * kiriman pemasok lain atau toko lain menjawab 404.
 */
class KirimBarangController extends Controller
{
    private const URUTAN_STATUS = ['habis' => 0, 'menipis' => 1, 'aman' => 2];

    public function create(Request $request): View
    {
        $akun = $request->user();
        $pilih = (int) $request->query('barang') ?: null;

        return view('kirim-barang.form', [
            'kiriman' => null,
            'baris' => $this->barisForm($akun, null, $pilih),
            'toko' => $akun->toko,
            'nilai' => ['nomor_surat_jalan' => '', 'tanggal_kirim' => Carbon::today()->format('d/m/Y'), 'catatan' => ''],
        ]);
    }

    public function store(KirimBarangRequest $request, KirimanService $layanan): RedirectResponse
    {
        try {
            $kiriman = $layanan->kirim($request->user(), $request->dataKiriman());
        } catch (AturanStokException $e) {
            return redirect()->route('pemasok-saya.kirim')->withInput()->withErrors(['item' => $e->getMessage()]);
        }

        return redirect()->route('pemasok-saya.kirim.show', $kiriman)
            ->with('kiriman_kabar', 'Kiriman dikirim. Toko sudah dikabari dan akan memeriksa barangnya.');
    }

    public function show(Request $request, Kiriman $kiriman): View
    {
        $this->pastikanMilik($request->user(), $kiriman);
        $kiriman->load(['item.barang.satuanBeli', 'pemroses']);

        return view('kirim-barang.show', [
            'kiriman' => $kiriman,
            'baris' => self::barisTampilan($kiriman),
            'total' => Rupiah::tampil($kiriman->diterima() ? $kiriman->totalDiterima() : $kiriman->totalPemasok()),
            'toko' => $request->user()->toko,
        ]);
    }

    public function edit(Request $request, Kiriman $kiriman): View|RedirectResponse
    {
        $akun = $request->user();
        $this->pastikanMilik($akun, $kiriman);
        if (! $kiriman->terbuka()) {
            return redirect()->route('pemasok-saya.kirim.show', $kiriman)
                ->with('kiriman_galat', 'Kiriman ini sudah '.mb_strtolower($kiriman->label()).', jadi tidak bisa diubah lagi.');
        }

        $kiriman->load('item');

        return view('kirim-barang.form', [
            'kiriman' => $kiriman,
            'baris' => $this->barisForm($akun, $kiriman, null),
            'toko' => $akun->toko,
            'nilai' => [
                'nomor_surat_jalan' => $kiriman->nomor_surat_jalan,
                'tanggal_kirim' => $kiriman->tanggal_kirim->format('d/m/Y'),
                'catatan' => $kiriman->catatan,
            ],
        ]);
    }

    public function update(KirimBarangRequest $request, Kiriman $kiriman, KirimanService $layanan): RedirectResponse
    {
        $this->pastikanMilik($request->user(), $kiriman);

        try {
            $layanan->ubah($kiriman, $request->user(), $request->dataKiriman());
        } catch (AturanStokException $e) {
            return redirect()->route('pemasok-saya.kirim.show', $kiriman)->with('kiriman_galat', $e->getMessage());
        }

        return redirect()->route('pemasok-saya.kirim.show', $kiriman)->with('kiriman_kabar', 'Perubahan kiriman disimpan.');
    }

    public function batal(Request $request, Kiriman $kiriman, KirimanService $layanan): RedirectResponse
    {
        $this->pastikanMilik($request->user(), $kiriman);

        try {
            $layanan->batalkan($kiriman, $request->user());
        } catch (AturanStokException $e) {
            return redirect()->route('pemasok-saya.kirim.show', $kiriman)->with('kiriman_galat', $e->getMessage());
        }

        return redirect()->route('pemasok-saya.kirim.show', $kiriman)->with('kiriman_kabar', 'Kiriman dibatalkan.');
    }

    /**
     * Baris detail kiriman untuk pemasok (juga dipakai Riwayat kiriman): jumlah, "1 dari 2 karton" bila diterima
     * sebagian, harga dari pemasok, dan harga yang dipakai toko bila dikoreksi.
     *
     * @return Collection<int, array{nama: string, jumlah: string, harga: string, koreksi: ?string, subtotal: string}>
     */
    public static function barisTampilan(Kiriman $kiriman): Collection
    {
        $diterima = $kiriman->diterima();

        return $kiriman->item->map(function (ItemKiriman $i) use ($diterima) {
            $satuan = $i->barang->satuanBeli->nama;
            $jumlah = $diterima
                ? ($i->kurang() ? Jumlah::tampil($i->jumlah_diterima).' dari '.Jumlah::tampil($i->jumlah)." {$satuan}" : Jumlah::tampil($i->jumlah_diterima)." {$satuan}")
                : Jumlah::tampil($i->jumlah)." {$satuan}";
            $harga = $diterima ? (int) $i->harga_dipakai : (int) $i->harga_pemasok;

            return [
                'nama' => $i->barang->nama,
                'jumlah' => $jumlah,
                'harga' => Rupiah::tampil($harga)." per {$satuan}",
                'koreksi' => $diterima && $i->hargaDikoreksi() ? 'Dikoreksi toko, dari Anda '.Rupiah::tampil($i->harga_pemasok) : null,
                'subtotal' => Rupiah::tampil(Jumlah::rupiah($diterima ? $i->jumlah_diterima : $i->jumlah, $harga)),
            ];
        });
    }

    /** Kiriman pemasok lain (di toko yang sama) dianggap tidak ada. Toko lain sudah 404 lewat global scope. */
    private function pastikanMilik(Pengguna $akun, Kiriman $kiriman): void
    {
        abort_unless((int) $kiriman->pemasok_id === (int) $akun->pemasok_id, 404);
    }

    /**
     * Satu baris per barang yang pemasok langganannya adalah pemasok ini: Habis dulu, lalu Menipis, lalu Aman.
     * Jumlah diisi dari kiriman yang diubah, atau saran (batas pesan) untuk barang dari pemberitahuan (?barang=).
     * Harga diisi dari harga terakhir pemasok ini untuk barang itu.
     */
    private function barisForm(Pengguna $akun, ?Kiriman $kiriman, ?int $pilih): Collection
    {
        $barang = Barang::with(['kategori', 'satuanBeli', 'satuanJual'])->where('pemasok_id', $akun->pemasok_id)->get();
        $lama = $kiriman?->item->keyBy('barang_id') ?? collect();
        $hargaTerakhir = $this->hargaTerakhir($akun, $barang->pluck('id')->all());

        return $barang->map(function (Barang $b) use ($lama, $pilih, $hargaTerakhir, $kiriman) {
            $status = $b->statusStok();
            $item = $lama->get($b->id);
            $jumlah = $item?->jumlah ?? (! $kiriman && $pilih === $b->id ? PemberitahuanService::jumlahSaran($b) : null);
            $harga = $item?->harga_pemasok ?? $hargaTerakhir[$b->id] ?? null;

            return [
                'id' => $b->id,
                'nama' => $b->nama,
                'gambar' => $b->gambar_url,
                'satuan' => $b->satuanBeli->nama,
                'isi' => '1 '.$b->satuanBeli->nama.' = '.Jumlah::tampil($b->isi_per_satuan_beli).' '.$b->satuanJual->nama,
                'status' => $status->value,
                'label' => $status->label(),
                'varian' => $status->varianBadge(),
                'sisa' => 'Sisa '.PemberitahuanService::teksSisa($b),
                'saran' => $status !== StatusStok::Aman ? 'Saran '.PemberitahuanService::saranKirim($b).' (batas pesan toko)' : null,
                'jumlah' => $jumlah !== null ? Jumlah::tampil($jumlah) : '',
                'harga' => $harga !== null ? (string) $harga : '',
                'dipilih' => $pilih === $b->id,
            ];
        })->sort(fn (array $a, array $b) => [self::URUTAN_STATUS[$a['status']], Str::lower($a['nama'])]
            <=> [self::URUTAN_STATUS[$b['status']], Str::lower($b['nama'])])
            ->values();
    }

    /**
     * Harga terakhir per satuan beli dari pemasok ini: dari kiriman terakhirnya, atau dari nota barang masuk terakhir
     * dengan satuan beli. Hanya harga pemasok ini sendiri.
     *
     * @param  array<int, int>  $ids
     * @return array<int, int> barang_id => harga
     */
    private function hargaTerakhir(Pengguna $akun, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $hasil = [];
        $dariNota = DB::table('item_nota_masuk as i')
            ->join('nota_masuk as n', 'n.id', '=', 'i.nota_masuk_id')
            ->join('barang as b', 'b.id', '=', 'i.barang_id')
            ->where('n.toko_id', $akun->toko_id)
            ->where('n.pemasok_id', $akun->pemasok_id)
            ->whereColumn('i.satuan_id', 'b.satuan_beli_id')
            ->whereIn('i.barang_id', $ids)
            ->orderBy('n.tanggal')->orderBy('i.id')
            ->get(['i.barang_id', 'i.harga_satuan']);
        foreach ($dariNota as $r) {
            $hasil[(int) $r->barang_id] = (int) $r->harga_satuan;
        }

        $dariKiriman = DB::table('item_kiriman as i')
            ->join('kiriman as k', 'k.id', '=', 'i.kiriman_id')
            ->where('k.toko_id', $akun->toko_id)
            ->where('k.pemasok_id', $akun->pemasok_id)
            ->whereIn('i.barang_id', $ids)
            ->orderBy('k.id')
            ->get(['i.barang_id', 'i.harga_pemasok']);
        foreach ($dariKiriman as $r) {
            $hasil[(int) $r->barang_id] = (int) $r->harga_pemasok;
        }

        return $hasil;
    }
}
