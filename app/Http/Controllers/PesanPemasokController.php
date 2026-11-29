<?php

namespace App\Http\Controllers;

use App\Enums\StatusStok;
use App\Models\Barang;
use App\Support\GambarBarang;
use App\Support\Jumlah;
use App\Support\PesanPemasok;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Pesan ke pemasok (docs/desain/layar/pesan-pemasok.md). Khusus pemilik (middleware peran:pemilik).
 *
 * Barang yang tampil: perlu dipesan (Habis atau Menipis, Barang::perluDipesan), dikelompokkan menurut pemasok
 * langganan barang itu (barang.pemasok_id, Keputusan 7). Jumlah pesanan mulai dari batas pesan dalam satuan beli
 * dan diubah pemilik dengan penghitung (tanpa rumus, sesuai spesifikasi). Aplikasi tidak mengirim pesan sendiri:
 * tombol membuka wa.me dengan pesan yang sudah terisi. Halaman ini tidak menulis apa pun ke database.
 */
class PesanPemasokController extends Controller
{
    public function index(Request $request): View
    {
        $toko = $request->user()->toko->nama;

        $perlu = Barang::with(['pemasok', 'kategori', 'satuanBeli', 'satuanJual'])
            ->get()
            ->filter(fn (Barang $b) => $b->perluDipesan())
            ->sortBy(fn (Barang $b) => [$b->statusStok() === StatusStok::Habis ? 0 : 1, Str::lower($b->nama)]);

        // Pemasok yang sudah dihapus tidak dipakai (hapus pemasok mengosongkan barang.pemasok_id, ini hanya jaga-jaga).
        [$berpemasok, $tanpa] = $perlu->partition(fn (Barang $b) => $b->pemasok && ! $b->pemasok->trashed());

        $kelompok = $berpemasok->groupBy('pemasok_id')
            ->map(function (Collection $barang) use ($toko) {
                $pemasok = $barang->first()->pemasok;
                $baris = $barang->map(fn (Barang $b) => $this->baris($b))->values()->all();
                $pesan = PesanPemasok::isi($pemasok->nama, $toko, $baris);

                return [
                    'pemasok' => $pemasok,
                    'nama' => $pemasok->nama,
                    'inisial' => PesanPemasok::inisial($pemasok->nama),
                    'nomor' => PesanPemasok::tampilNomor($pemasok->no_whatsapp),
                    'nomor_wa' => PesanPemasok::nomorInternasional($pemasok->no_whatsapp),
                    'barang' => $baris,
                    'pesan' => $pesan,
                    'url' => PesanPemasok::urlWhatsApp($pemasok->no_whatsapp, $pesan),
                ];
            })
            ->sortBy(fn (array $k) => [Str::lower($k['nama']), $k['pemasok']->id])
            ->values();

        return view('pesan-pemasok.index', [
            'kelompok' => $kelompok,
            'tanpaPemasok' => $tanpa->map(fn (Barang $b) => $this->baris($b))->values(),
            'toko' => $toko,
        ]);
    }

    /**
     * Satu baris barang: keterangan "Sisa 1, batas 2 karung" (Menipis) atau "Habis, batas 3 dus".
     * Sisa yang tidak habis dibagi ditulis lengkap (Keputusan 2), mis. "Sisa 3 karton 4 botol, batas 5 karton";
     * kurang dari satu satuan beli ditulis dalam satuan jual, mis. "Sisa 5 kg, batas 2 karung".
     */
    private function baris(Barang $b): array
    {
        $beli = $b->satuanBeli->nama;
        $batas = Jumlah::tampil($b->batas_pesan);
        $habis = $b->statusStok() === StatusStok::Habis;

        if ($habis) {
            $keterangan = "Habis, batas {$batas} {$beli}";
        } else {
            $sisa = $b->sisaSatuanBeli();
            $teksSisa = match (true) {
                Jumlah::banding($sisa, Jumlah::bulatBawah($sisa)) === 0 => Jumlah::tampil($sisa),
                Jumlah::banding($sisa, '1') < 0 => $b->teksSetara(), // "Sisa 5 kg", bukan "Sisa 0 karung 5 kg"
                default => $b->teksSisa(),
            };
            $keterangan = "Sisa {$teksSisa}, batas {$batas} {$beli}";
        }

        // Batas pesan 0 (barang hanya muncul saat habis): mulai dari 1 supaya pesan tidak kosong.
        $jumlah = Jumlah::banding($b->batas_pesan, '0') > 0 ? Jumlah::normal($b->batas_pesan) : '1.000';

        return [
            'id' => $b->id,
            'nama' => $b->nama,
            'gambar' => GambarBarang::url($b),
            'keterangan' => $keterangan,
            'habis' => $habis,
            'jumlah' => $jumlah,
            'jumlah_angka' => (float) $jumlah,
            'satuan' => $beli,
        ];
    }
}
