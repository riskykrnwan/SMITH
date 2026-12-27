<?php

namespace App\Http\Controllers;

use App\Http\Requests\Panduan\PanduanBarangRequest;
use App\Http\Requests\Panduan\PanduanPekerjaRequest;
use App\Http\Requests\Panduan\PanduanTokoRequest;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Penyesuaian;
use App\Models\Satuan;
use App\Models\Toko;
use App\Services\AkunService;
use App\Services\BarangService;
use App\Services\StokService;
use App\Support\Jumlah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Panduan awal (docs/desain/layar/panduan-awal.md). Khusus pemilik (middleware peran:pemilik, pekerja 403).
 *
 * Empat langkah di alamat sendiri: /panduan/toko, /barang, /pekerja, /selesai. Langkah 1 wajib (jenis toko masih
 * kosong setelah mendaftar); langkah 2 dan 3 boleh dilewati. Penyimpanan memakai layanan yang sama dengan layar
 * Data barang (BarangService, StokService untuk stok awal) dan Pengaturan (AkunService). Setelah tombol di langkah 4
 * ditekan, toko.panduan_selesai_pada terisi dan panduan tidak muncul lagi (semua alamatnya ke Beranda).
 */
class PanduanController extends Controller
{
    public const LANGKAH = ['toko' => 1, 'barang' => 2, 'pekerja' => 3, 'selesai' => 4];

    public function index(Request $request): RedirectResponse
    {
        $toko = $request->user()->toko;

        if ($toko->panduan_selesai_pada) {
            return redirect()->route('beranda');
        }

        return redirect()->route('panduan.langkah', $toko->jenis === '' ? 'toko' : 'barang');
    }

    public function show(Request $request, string $langkah): View|RedirectResponse
    {
        $toko = $request->user()->toko;

        if ($alih = $this->alihkan($toko, $langkah)) {
            return $alih;
        }

        return view('panduan.index', ['langkah' => $langkah, 'nomor' => self::LANGKAH[$langkah], 'toko' => $toko]
            + match ($langkah) {
                'toko' => $this->dataToko($toko),
                'barang' => $this->dataBarang($toko),
                'pekerja' => $this->dataPekerja($toko),
                'selesai' => $this->dataSelesai($toko),
            });
    }

    public function simpanToko(PanduanTokoRequest $request): RedirectResponse
    {
        $toko = $request->user()->toko;
        if ($toko->panduan_selesai_pada) {
            return redirect()->route('beranda');
        }

        $toko->update($request->dataPanduan());
        Log::info('Panduan awal: profil toko', ['toko_id' => $toko->id, 'oleh' => $request->user()->id]);

        return redirect()->route('panduan.langkah', 'barang');
    }

    public function simpanBarang(PanduanBarangRequest $request, BarangService $barang, StokService $stok): RedirectResponse
    {
        $toko = $request->user()->toko;
        if ($alih = $this->alihkan($toko, 'barang')) {
            return $alih;
        }

        if ($request->kosong()) {
            return redirect()->route('panduan.langkah', 'pekerja');
        }

        $pemilik = $request->user();
        $baru = DB::transaction(function () use ($request, $barang, $stok, $pemilik) {
            $baru = $barang->simpan($pemilik, null, $request->dataBarang());

            // Stok awal dalam satuan beli dikali isi, dicatat lewat StokService seperti hitung ulang (riwayat_stok ikut).
            if (($sisa = $request->sisa()) !== null) {
                $stok->simpanPenyesuaian($pemilik, $baru->id, Penyesuaian::HITUNG_ULANG,
                    Jumlah::kali($sisa, $baru->isi_per_satuan_beli), 'Stok awal (panduan awal)');
            }

            return $baru;
        });

        if ($request->input('aksi') === 'lanjut') {
            return redirect()->route('panduan.langkah', 'pekerja');
        }

        return redirect()->route('panduan.langkah', 'barang')
            ->with('panduan_kabar', "{$baru->nama} disimpan. Tambahkan barang berikutnya, atau tekan Lanjut.");
    }

    public function simpanPekerja(PanduanPekerjaRequest $request, AkunService $akun): RedirectResponse
    {
        $toko = $request->user()->toko;
        if ($alih = $this->alihkan($toko, 'pekerja')) {
            return $alih;
        }

        if ($request->kosong()) {
            return redirect()->route('panduan.langkah', 'selesai');
        }

        $pekerja = $akun->buatPekerja($request);

        if ($request->input('aksi') === 'lanjut') {
            return redirect()->route('panduan.langkah', 'selesai');
        }

        return redirect()->route('panduan.langkah', 'pekerja')
            ->with('panduan_kabar', "Akun {$pekerja->nama_pengguna} dibuat. Bagikan nama pengguna dan kata sandinya ke pekerja.");
    }

    /** Langkah 4: "Buka beranda toko" atau "Catat penjualan pertama". Panduan ditandai selesai. */
    public function selesai(Request $request): RedirectResponse
    {
        $toko = $request->user()->toko;

        if ($toko->jenis === '') {
            return redirect()->route('panduan.langkah', 'toko');
        }

        if (! $toko->panduan_selesai_pada) {
            $toko->forceFill(['panduan_selesai_pada' => now()])->save();
            Log::info('Panduan awal selesai', ['toko_id' => $toko->id, 'oleh' => $request->user()->id]);
        }

        return redirect()->route($request->input('tujuan') === 'jual' ? 'jual' : 'beranda');
    }

    /**
     * Panduan yang sudah selesai ke Beranda; langkah 2 sampai 4 sebelum langkah 1 disimpan ke langkah 1.
     */
    private function alihkan(Toko $toko, string $langkah): ?RedirectResponse
    {
        if ($toko->panduan_selesai_pada) {
            return redirect()->route('beranda');
        }

        if ($langkah !== 'toko' && $toko->jenis === '') {
            return redirect()->route('panduan.langkah', 'toko')->with('panduan_kabar', 'Isi data toko dulu, lalu lanjut ke langkah berikutnya.');
        }

        return null;
    }

    private function dataToko(Toko $toko): array
    {
        $jenis = $toko->jenis;
        $pilihan = PanduanTokoRequest::JENIS;
        $lain = $jenis !== '' && ! in_array($jenis, $pilihan, true);

        return [
            'pilihanJenis' => $pilihan,
            'nilai' => [
                'nama' => $toko->nama,
                // Toko baru: bawaan "Kebutuhan harian" seperti desain.
                'jenis' => $jenis === '' ? $pilihan[0] : ($lain ? PanduanTokoRequest::JENIS_LAIN : $jenis),
                'jenis_lain' => $lain ? $jenis : null,
                'lokasi' => $toko->lokasi,
                'jam_buka' => self::jam($toko->jam_buka ?? '07:00:00'),
                'jam_tutup' => self::jam($toko->jam_tutup ?? '21:00:00'),
            ],
        ];
    }

    private function dataBarang(Toko $toko): array
    {
        $satuan = Satuan::orderBy('id')->get();
        $opsi = fn (string $jenis) => $satuan->filter(fn (Satuan $s) => in_array($s->jenis, [$jenis, 'keduanya'], true))->pluck('nama', 'id')->all();

        return [
            'opsiKategori' => Kategori::orderBy('id')->pluck('nama', 'id')->all(),
            'opsiBeli' => $opsi('beli'),
            'opsiJual' => $opsi('jual'),
            // Bawaan dus dan botol seperti Tambah barang (data-barang.md), bila satuan itu ada di toko ini.
            'bawaanBeli' => $satuan->firstWhere('nama', 'dus')?->id,
            'bawaanJual' => $satuan->firstWhere('nama', 'botol')?->id,
            'namaBeli' => 'dus',
            'namaJual' => 'botol',
            'barang' => Barang::with(['satuanBeli', 'satuanJual'])->orderBy('id')->get()
                ->map(fn (Barang $b) => ['nama' => $b->nama, 'detail' => 'Sisa '.$b->teksSisa().', dijual per '.$b->satuanJual->nama]),
            'whatsappTim' => self::urlTim('Halo tim WarungKita, saya ingin dibantu mengisi data barang toko '.$toko->nama.'.'),
        ];
    }

    private function dataPekerja(Toko $toko): array
    {
        return [
            'slug' => $toko->slug,
            'opsiJabatan' => collect(PengaturanController::JABATAN)
                ->merge(Pengguna::where('peran', Pengguna::PEKERJA)->whereNotNull('jabatan')->pluck('jabatan'))
                ->unique()->values()->all(),
            'pekerja' => Pengguna::where('peran', Pengguna::PEKERJA)->orderBy('id')->get(),
        ];
    }

    private function dataSelesai(Toko $toko): array
    {
        return [
            'jumlahBarang' => Barang::count(),
            'jumlahPekerja' => Pengguna::where('peran', Pengguna::PEKERJA)->count(),
        ];
    }

    /** "07:00:00" jadi "07.00" seperti desain. */
    public static function jam(string $jam): string
    {
        return str_replace(':', '.', substr($jam, 0, 5));
    }

    /** Tautan wa.me ke tim WarungKita (config warungkita.whatsapp_tim), atau null bila nomornya belum diatur. */
    public static function urlTim(string $pesan): ?string
    {
        $nomor = preg_replace('/\D+/', '', (string) config('warungkita.whatsapp_tim'));

        return $nomor !== '' ? 'https://wa.me/'.$nomor.'?text='.rawurlencode($pesan) : null;
    }
}
