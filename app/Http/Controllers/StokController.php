<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Support\GambarBarang;
use App\Support\Jumlah;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
