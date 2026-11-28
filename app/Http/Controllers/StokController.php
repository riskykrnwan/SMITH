<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\RiwayatStok;
use App\Support\GambarBarang;
use App\Support\Jumlah;
use App\Support\RiwayatBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Sisa stok (docs/desain/layar/stok.md). Pemilik dan pekerja. Tidak menampilkan harga apa pun.
 */
class StokController extends Controller
{
    private const URUTAN_STATUS = ['habis' => 0, 'menipis' => 1, 'aman' => 2];

    public function index(Request $request): View
    {
        $saring = $request->query('saring') === 'pesan' ? 'pesan' : 'semua';

        $semua = $this->urutkan(
            Barang::with(['kategori', 'satuanBeli', 'satuanJual'])->get()->map(fn (Barang $b) => $this->baris($b))
        );
        $perluDipesan = $semua->where('perlu_dipesan', true)->values();
        $jumlah = $semua->countBy('status');

        return view('stok.index', [
            'saring' => $saring,
            'baris' => $semua,
            'jumlahSemua' => $semua->count(),
            'jumlahPesan' => $perluDipesan->count(),
            'kondisi' => [
                'aman' => $jumlah['aman'] ?? 0,
                'menipis' => $jumlah['menipis'] ?? 0,
                'habis' => $jumlah['habis'] ?? 0,
            ],
            'perluDipesan' => $perluDipesan,
        ]);
    }

    /** Banyak kejadian per halaman Riwayat. */
    public const PER_HALAMAN = 100;

    /**
     * Riwayat satu barang (docs/desain/layar/riwayat.md). Barang toko lain menjawab 404 lewat global scope.
     * Halaman berikutnya memakai cursor id (?sebelum=), karena urutan id sama dengan urutan waktu.
     */
    public function riwayat(Request $request, Barang $barang): View
    {
        Gate::authorize('view', $barang);
        $barang->load(['kategori', 'pemasok', 'satuanBeli', 'satuanJual']);
        $sebelum = (int) $request->query('sebelum');

        $riwayat = RiwayatStok::with('pengguna')
            ->where('barang_id', $barang->id)
            ->when($sebelum > 0, fn ($q) => $q->where('id', '<', $sebelum))
            ->orderByDesc('id')
            ->limit(self::PER_HALAMAN + 1)
            ->get();

        $adaLagi = $riwayat->count() > self::PER_HALAMAN;
        $riwayat = $riwayat->take(self::PER_HALAMAN);

        // Jangan memotong ringkasan harian "Terjual, N transaksi" di batas halaman: baris penjualan hari lampau
        // di ujung halaman dipindah ke halaman berikutnya (kecuali seluruh halaman satu kelompok).
        if ($adaLagi) {
            $ujung = $riwayat->last();
            $sekelompok = fn (RiwayatStok $r) => $r->jenis === 'terjual' && $r->keterangan === null
                && ! $r->waktu->isToday() && $r->waktu->isSameDay($ujung->waktu);
            if ($sekelompok($ujung)) {
                $dipotong = $riwayat;
                while ($dipotong->isNotEmpty() && $sekelompok($dipotong->last())) {
                    $dipotong = $dipotong->slice(0, -1);
                }
                if ($dipotong->isNotEmpty()) {
                    $riwayat = $dipotong->values();
                }
            }
        }

        $status = $barang->statusStok();

        return view('stok.riwayat', [
            'barang' => $barang,
            'gambar' => GambarBarang::url($barang),
            'asal' => collect([$barang->kategori?->nama, $barang->pemasok ? 'dari '.$barang->pemasok->nama : null])->filter()->implode(', '),
            'sisa' => $barang->teksSisa(),
            'setara' => $barang->teksSetara(),
            'batas' => Jumlah::tampil($barang->batas_pesan).' '.$barang->satuanBeli->nama,
            'status' => $status,
            'perluDicek' => $barang->perluDicek(),
            'baris' => RiwayatBarang::susun($riwayat, $barang->satuanJual->nama, $request->user()->toko?->slug),
            'berikutnya' => $adaLagi ? route('stok.riwayat', [$barang, 'sebelum' => $riwayat->last()->id]) : null,
            'halamanLanjut' => $sebelum > 0,
        ]);
    }

    /** Satu baris tabel dan daftar HP. */
    private function baris(Barang $b): array
    {
        $status = $b->statusStok();
        $beli = $b->satuanBeli->nama;

        return [
            'barang' => $b,
            'nama' => $b->nama,
            'kategori' => $b->kategori?->nama,
            'gambar' => GambarBarang::url($b),
            'sisa' => $b->teksSisa(),
            'setara' => $b->teksSetara(),
            'batas' => Jumlah::tampil($b->batas_pesan).' '.$beli,
            'status' => $status->value,
            'status_label' => $status->label(),
            'varian' => $status->varianBadge(),
            'perlu_dipesan' => $b->perluDipesan(),
            'perlu_dicek' => $b->perluDicek(),
            // Kekurangan terhadap batas pesan dalam satuan beli; besar = lebih mendesak.
            'kurang' => Jumlah::kurang($b->batas_pesan, $b->sisaSatuanBeli()),
        ];
    }

    /**
     * Paling mendesak dulu (stok.md): Habis, Menipis, Aman; di dalam status yang sama, kekurangan terhadap
     * batas pesan (satuan beli) terbesar dulu, lalu nama. Dengan data contoh hasilnya sama dengan desain:
     * air mineral, minyak goreng (kurang 2 karton), beras (kurang 1 karung), gula pasir, mi instan.
     */
    private function urutkan(Collection $baris): Collection
    {
        return $baris->sort(function (array $a, array $b) {
            return [self::URUTAN_STATUS[$a['status']], Jumlah::banding($b['kurang'], $a['kurang']), Str::lower($a['nama'])]
                <=> [self::URUTAN_STATUS[$b['status']], 0, Str::lower($b['nama'])];
        })->values();
    }
}
