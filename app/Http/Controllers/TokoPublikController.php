<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanStokException;
use App\Http\Requests\CekPesananRequest;
use App\Http\Requests\KirimPesananRequest;
use App\Http\Requests\SimpanKeranjangRequest;
use App\Models\Barang;
use App\Models\Pesanan;
use App\Models\Scopes\TokoScope;
use App\Models\Toko;
use App\Services\PesananService;
use App\Support\Jumlah;
use App\Support\TampilanPesanan;
use App\Support\TokoSaatIni;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Halaman toko untuk pelanggan tanpa akun (docs/desain/layar/toko-online.md, tugas MIS 10).
 *
 * - Hanya aktif bila toko.terima_pesanan_online = true.
 * - Keranjang disimpan di sesi server (barang_id => jumlah, plus harga saat dipilih untuk memberi tahu bila harga
 *   berubah). Harga pesanan selalu dari database.
 * - Halaman status hanya terbuka bagi peramban yang mengirim pesanan itu, atau yang memasukkan kode + nomor HP
 *   yang cocok. Data pelanggan lain tidak pernah tampil.
 */
class TokoPublikController extends Controller
{
    /** Pesanan yang boleh dilihat statusnya di sesi ini (id pesanan). */
    private const SESI_AKSES = 'toko_publik.akses';

    public const PESAN_TUTUP = 'Toko ini belum menerima pesanan online.';

    public function katalog(Request $request, Toko $toko): View
    {
        if (! $this->siapkan($toko)) {
            return $this->tutup($toko);
        }

        $barang = PesananService::barangTampil($toko);
        $keranjang = $this->keranjang($request, $toko);

        return view('toko.katalog', $this->dasar($toko) + [
            'barang' => $barang->map(fn (Barang $b) => [
                'id' => $b->id,
                'nama' => $b->nama,
                'harga' => $b->harga_jual,
                'satuan' => $b->satuanJual->nama,
                'gambar' => $b->gambar_url,
                'foto' => $b->ada_foto,
                'kategori' => $b->kategori_id,
                // Stepper bilangan bulat: paling banyak stok utuh saat ini.
                'maks' => (int) Jumlah::bulatBawah($b->stok_jual),
                'jumlah' => (int) Jumlah::bulatBawah($keranjang[$b->id]['jumlah'] ?? '0'),
            ]),
            'kategori' => $barang->pluck('kategori')->filter()->unique('id')->sortBy('id')->values(),
        ]);
    }

    public function simpanKeranjang(SimpanKeranjangRequest $request, Toko $toko): RedirectResponse
    {
        if (! $this->siapkan($toko)) {
            return redirect()->route('toko.katalog', $toko);
        }

        $harga = PesananService::barangTampil($toko)->pluck('harga_jual', 'id');
        $keranjang = [];
        foreach ($request->dipilih() as $id => $jumlah) {
            $keranjang[$id] = ['jumlah' => $jumlah, 'harga' => (int) $harga[$id]];
        }
        $request->session()->put($this->kunciKeranjang($toko), $keranjang);

        return redirect()->route('toko.pesan', $toko);
    }

    public function formPesan(Request $request, Toko $toko): View|RedirectResponse
    {
        if (! $this->siapkan($toko)) {
            return $this->tutup($toko);
        }

        $ringkas = $this->ringkasan($request, $toko);
        if ($ringkas['baris']->isEmpty()) {
            return redirect()->route('toko.katalog', $toko)->with('toko_kabar', 'Pilih barang dulu, lalu tekan Lanjut pesan.');
        }

        return view('toko.pesan', $this->dasar($toko) + $ringkas);
    }

    public function kirim(KirimPesananRequest $request, Toko $toko, PesananService $layanan): RedirectResponse
    {
        if (! $this->siapkan($toko)) {
            return redirect()->route('toko.katalog', $toko);
        }

        $baris = collect($this->keranjang($request, $toko))->map(fn (array $k) => $k['jumlah'])->all();
        if ($baris === []) {
            return redirect()->route('toko.katalog', $toko)->with('toko_kabar', 'Pilih barang dulu, lalu tekan Lanjut pesan.');
        }

        try {
            $pesanan = $layanan->buat($toko, $request->pemesan(), $baris);
        } catch (AturanStokException $e) {
            return redirect()->route('toko.pesan', $toko)->withInput()->withErrors(['keranjang' => $e->getMessage()]);
        }

        $request->catatPesanan();
        $request->session()->forget($this->kunciKeranjang($toko));
        $this->beriAkses($request, $pesanan);

        // Jejak tanpa data pribadi pelanggan (keamanan.md risiko 5).
        Log::info('Pesanan online masuk', ['toko_id' => $toko->id, 'pesanan_id' => $pesanan->id, 'ip' => $request->ip()]);

        return redirect()->route('toko.status', [$toko, $pesanan->kode])->with('pesanan_terkirim', true);
    }

    public function status(Request $request, Toko $toko, string $kode): View
    {
        if (! $this->siapkan($toko)) {
            return $this->tutup($toko);
        }

        $kode = strtoupper($kode);
        $pesanan = Pesanan::withoutGlobalScope(TokoScope::class)
            ->where('toko_id', $toko->id)->where('kode', $kode)->first();

        // Tanpa akses: form cek yang sama, baik kodenya ada maupun tidak (keberadaan pesanan tidak bocor).
        if ($pesanan === null || ! in_array($pesanan->id, $request->session()->get(self::SESI_AKSES, []), true)) {
            return view('toko.cek', $this->dasar($toko) + ['kode' => $kode]);
        }

        $langkah = TampilanPesanan::langkah($pesanan->status);

        return view('toko.status', $this->dasar($toko) + [
            'pesanan' => $pesanan,
            'terkirim' => (bool) $request->session()->get('pesanan_terkirim'),
            'dibatalkan' => $pesanan->status === Pesanan::DIBATALKAN,
            'langkah' => collect(TampilanPesanan::LANGKAH)->map(fn (string $s, int $i) => [
                'label' => TampilanPesanan::label($s),
                'keterangan' => TampilanPesanan::KETERANGAN_LANGKAH[$s].($i === 0 ? ', '.TampilanPesanan::jam($pesanan->created_at) : ''),
                'lewat' => $langkah >= $i,
            ]),
            // Nomor WhatsApp toko dari Pengaturan (toko.no_whatsapp). Kosong atau tidak lengkap: tombol tidak tampil.
            'waToko' => ($nomor = TampilanPesanan::nomorWa($toko->no_whatsapp))
                ? 'https://wa.me/'.$nomor.'?text='.rawurlencode("Halo {$toko->nama}, saya ingin menanyakan pesanan {$pesanan->kode}.")
                : null,
        ]);
    }

    public function formCek(Toko $toko): View
    {
        if (! $this->siapkan($toko)) {
            return $this->tutup($toko);
        }

        return view('toko.cek', $this->dasar($toko) + ['kode' => old('kode', '')]);
    }

    public function cek(CekPesananRequest $request, Toko $toko): RedirectResponse
    {
        if (! $this->siapkan($toko)) {
            return redirect()->route('toko.katalog', $toko);
        }

        $pesanan = Pesanan::withoutGlobalScope(TokoScope::class)
            ->where('toko_id', $toko->id)->where('kode', $request->kode())->first();

        if ($pesanan === null || $request->noHp() === null || ! hash_equals((string) $pesanan->no_hp, $request->noHp())) {
            $request->catatGagal();

            return redirect()->route('toko.cek', $toko)->withInput($request->only('kode'))
                ->withErrors(['cek' => CekPesananRequest::PESAN_TIDAK_COCOK]);
        }

        $this->beriAkses($request, $pesanan);

        return redirect()->route('toko.status', [$toko, $pesanan->kode]);
    }

    // ---------------------------------------------------------------- Bantuan

    /** Setel global scope ke toko ini. False bila toko belum menerima pesanan online. */
    private function siapkan(Toko $toko): bool
    {
        app(TokoSaatIni::class)->setel($toko->id);

        return (bool) $toko->terima_pesanan_online;
    }

    private function tutup(Toko $toko): View
    {
        return view('toko.tutup', $this->dasar($toko));
    }

    private function dasar(Toko $toko): array
    {
        return ['toko' => $toko, 'buka' => $toko->sedangBuka()];
    }

    private function kunciKeranjang(Toko $toko): string
    {
        return 'toko_publik.keranjang.'.$toko->id;
    }

    /** @return array<int, array{jumlah: string, harga: int}> */
    private function keranjang(Request $request, Toko $toko): array
    {
        $isi = $request->session()->get($this->kunciKeranjang($toko), []);

        return is_array($isi) ? $isi : [];
    }

    /**
     * Ringkasan keranjang dengan harga saat ini. Barang yang tidak lagi tampil dibuang; jumlah yang melebihi
     * stok dibiarkan supaya server menolaknya dengan pesan "Sisa ... tinggal ...".
     *
     * @return array{baris: Collection, total: int, hargaBerubah: bool, terbuang: bool}
     */
    private function ringkasan(Request $request, Toko $toko): array
    {
        $keranjang = $this->keranjang($request, $toko);
        $barang = PesananService::barangTampil($toko)->keyBy('id');

        $baris = collect($keranjang)
            ->filter(fn ($k, $id) => $barang->has($id))
            ->map(function (array $k, int $id) use ($barang) {
                $b = $barang[$id];

                return [
                    'nama' => $b->nama,
                    'jumlah' => Jumlah::tampil($k['jumlah']).' '.$b->satuanJual->nama,
                    'subtotal' => Jumlah::rupiah($k['jumlah'], $b->harga_jual),
                    'berubah' => (int) $k['harga'] !== (int) $b->harga_jual,
                ];
            })->values();

        return [
            'baris' => $baris,
            'total' => (int) $baris->sum('subtotal'),
            'hargaBerubah' => $baris->contains('berubah', true),
            'terbuang' => count($keranjang) > $baris->count(),
        ];
    }

    private function beriAkses(Request $request, Pesanan $pesanan): void
    {
        $akses = $request->session()->get(self::SESI_AKSES, []);
        $akses = array_slice(array_values(array_unique([...$akses, $pesanan->id])), -20);
        $request->session()->put(self::SESI_AKSES, $akses);
    }
}
