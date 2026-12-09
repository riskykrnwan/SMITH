<?php

namespace App\Http\Controllers;

use App\Http\Requests\KabariOtomatisRequest;
use App\Http\Requests\SimpanPemasokRequest;
use App\Models\Barang;
use App\Models\Pemasok;
use App\Services\PemasokService;
use App\Support\PesanPemasok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Pemasok, Tambah pemasok, Ubah pemasok (docs/desain/layar/pemasok.md). Khusus pemilik (middleware
 * peran:pemilik). Pemasok toko lain dan pemasok yang sudah dihapus menjawab 404 lewat route model binding.
 * Barang yang dipasok diturunkan dari barang.pemasok_id (pemasok langganan, Keputusan 7).
 */
class PemasokController extends Controller
{
    public function index(Request $request): View
    {
        $barang = Barang::whereNotNull('pemasok_id')->orderBy('id')->get(['id', 'pemasok_id', 'nama'])->groupBy('pemasok_id');

        $pemasok = Pemasok::with('akun')->orderBy('nama')->orderBy('id')->get()->values()->map(fn (Pemasok $p, int $i) => [
            'pemasok' => $p,
            'nama' => $p->nama,
            'inisial' => PesanPemasok::inisial($p->nama),
            // Warna avatar bergantian: hijau muda, kuning muda.
            'warna' => $i % 2 === 0 ? 'hijau' : 'kuning',
            'nomor' => PesanPemasok::tampilNomor($p->no_whatsapp),
            'jadwal' => $p->jadwal_kirim,
            // Akun masuk pemasok (layar/pemasok-masuk.md): null = belum ada akun.
            'akun' => $p->akun?->status,
            'kabari' => $p->kabari_otomatis,
            'barang' => $this->daftarBarang($barang->get($p->id, collect())->pluck('nama')->all()),
        ]);

        return view('pemasok.index', [
            'pemasok' => $pemasok,
            'kabar' => $request->session()->get('pemasok_kabar'),
        ]);
    }

    public function create(): View
    {
        return view('pemasok.form', ['pemasok' => null, 'barang' => [], 'teksBarang' => null]);
    }

    public function store(SimpanPemasokRequest $request, PemasokService $layanan): RedirectResponse
    {
        $pemasok = $layanan->simpan($request->user(), null, $request->dataPemasok());

        return redirect()->route('pemasok')->with('pemasok_kabar', "{$pemasok->nama} ditambahkan.");
    }

    public function edit(Pemasok $pemasok): View
    {
        Gate::authorize('kelola', $pemasok);

        $barang = Barang::where('pemasok_id', $pemasok->id)->orderBy('id')->pluck('nama')->all();

        return view('pemasok.form', ['pemasok' => $pemasok, 'barang' => $barang, 'teksBarang' => $this->daftarBarang($barang)]);
    }

    public function update(SimpanPemasokRequest $request, Pemasok $pemasok, PemasokService $layanan): RedirectResponse
    {
        Gate::authorize('kelola', $pemasok);
        $pemasok = $layanan->simpan($request->user(), $pemasok, $request->dataPemasok());

        return redirect()->route('pemasok')->with('pemasok_kabar', "Perubahan {$pemasok->nama} disimpan.");
    }

    public function destroy(Pemasok $pemasok, PemasokService $layanan): RedirectResponse
    {
        Gate::authorize('kelola', $pemasok);
        $barang = $layanan->hapus($pemasok);

        $kabar = "{$pemasok->nama} dihapus. Nota barang masuk lama tetap tersimpan.";
        if ($barang > 0) {
            $kabar .= " {$barang} barang sekarang belum punya pemasok tetap; pilih pemasoknya di Data barang.";
        }

        return redirect()->route('pemasok')->with('pemasok_kabar', $kabar);
    }

    /**
     * Sakelar "Kabari otomatis saat stok menipis" (layar/pemasok.md). Bawaan mati. Pemasok baru benar-benar dikabari
     * bila sakelar menyala dan akun masuknya aktif (PemberitahuanService::stokTurun).
     */
    public function kabari(KabariOtomatisRequest $request, Pemasok $pemasok): RedirectResponse
    {
        Gate::authorize('kelola', $pemasok);
        $pemasok->forceFill(['kabari_otomatis' => $request->nyala()])->save();

        $kabar = $pemasok->kabari_otomatis
            ? "{$pemasok->nama} akan dikabari otomatis saat stok barangnya menipis atau habis."
            : "{$pemasok->nama} tidak lagi dikabari otomatis.";
        if ($pemasok->kabari_otomatis && ! $pemasok->akun?->aktif()) {
            $kabar .= ' Pemberitahuan baru sampai setelah pemasok punya akun masuk yang aktif.';
        }

        return redirect()->route('pemasok')->with('pemasok_kabar', $kabar);
    }

    /** "Beras, minyak goreng, gula pasir" seperti desain: urut barang dibuat, hanya nama pertama berhuruf kapital. */
    private function daftarBarang(array $nama): ?string
    {
        if ($nama === []) {
            return null;
        }

        return collect($nama)->map(fn (string $n, int $i) => $i === 0 ? $n : Str::lcfirst($n))->implode(', ');
    }
}
