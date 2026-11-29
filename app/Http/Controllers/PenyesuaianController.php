<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanStokException;
use App\Http\Requests\SimpanPenyesuaianRequest;
use App\Models\Barang;
use App\Models\Penyesuaian;
use App\Services\StokService;
use App\Support\Jumlah;
use App\Support\RiwayatBarang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Retur dan penyesuaian (docs/desain/layar/retur-penyesuaian.md). Khusus pemilik (middleware peran:pemilik).
 * Semua perubahan stok lewat StokService::simpanPenyesuaian, yang juga menulis riwayat_stok, jadi setiap
 * penyesuaian muncul di Riwayat barang. Pratinjau "Stok ... berubah dari X menjadi Y" dihitung di peramban
 * (resources/js/penyesuaian.js); server tetap memeriksa ulang di dalam transaksi.
 */
class PenyesuaianController extends Controller
{
    /** Banyak baris di kartu "Terakhir dicatat". */
    public const TERAKHIR = 5;

    private const LABEL_JUMLAH = [
        Penyesuaian::RETUR => 'Jumlah dikembalikan',
        Penyesuaian::RUSAK => 'Jumlah rusak',
        Penyesuaian::HITUNG_ULANG => 'Jumlah hasil hitung',
    ];

    private const CONTOH_KETERANGAN = [
        Penyesuaian::RETUR => 'Contoh: botol bocor',
        Penyesuaian::RUSAK => 'Contoh: sudah lewat tanggal',
        Penyesuaian::HITUNG_ULANG => 'Contoh: hitung gudang mingguan',
    ];

    private const JUDUL_JENIS = [
        Penyesuaian::RETUR => 'Retur',
        Penyesuaian::RUSAK => 'Rusak',
        Penyesuaian::HITUNG_ULANG => 'Hitung ulang',
    ];

    public function index(Request $request): View
    {
        $barang = Barang::with('satuanJual')->orderBy('nama')->get();
        $jenis = old('jenis', $request->query('jenis'));
        $jenis = array_key_exists((string) $jenis, SimpanPenyesuaianRequest::JENIS) ? $jenis : Penyesuaian::RETUR;
        $terpilih = $barang->firstWhere('id', (int) old('barang_id', $request->query('barang')));

        $terakhir = Penyesuaian::with(['barang.satuanJual'])
            ->orderByDesc('waktu')->orderByDesc('id')
            ->limit(self::TERAKHIR)
            ->get()
            ->map(fn (Penyesuaian $p) => [
                'judul' => self::JUDUL_JENIS[$p->jenis].' '.Str::lcfirst($p->barang->nama),
                'keterangan' => collect([self::hari($p->waktu), $p->keterangan ? Str::lcfirst($p->keterangan) : null])->filter()->implode(', '),
                'perubahan' => RiwayatBarang::teksPerubahan($p->perubahan, $p->barang->satuanJual->nama),
                'naik' => Jumlah::banding($p->perubahan, '0') > 0,
                'turun' => Jumlah::banding($p->perubahan, '0') < 0,
                'riwayat' => $p->barang->trashed() ? null : route('stok.riwayat', $p->barang_id),
            ]);

        return view('penyesuaian.index', [
            'opsiBarang' => $barang->pluck('nama', 'id')->all(),
            // Sumber pratinjau di peramban: nama, satuan jual, dan stok tercatat tiap barang, label jumlah, contoh keterangan.
            'dataPratinjau' => [
                'barang' => $barang->mapWithKeys(fn (Barang $b) => [$b->id => [
                    'nama' => $b->nama,
                    'satuan' => $b->satuanJual->nama,
                    'stok' => (float) $b->stok_jual,
                ]])->all(),
                'label' => self::LABEL_JUMLAH,
                'contoh' => self::CONTOH_KETERANGAN,
            ],
            'jenis' => $jenis,
            'terpilih' => $terpilih,
            'labelJumlah' => self::LABEL_JUMLAH,
            'contohKeterangan' => self::CONTOH_KETERANGAN,
            'terakhir' => $terakhir,
            'disimpan' => $request->session()->get('penyesuaian_disimpan'),
        ]);
    }

    public function simpan(SimpanPenyesuaianRequest $request, StokService $stok): RedirectResponse
    {
        $barang = $request->barang();

        try {
            $penyesuaian = $stok->simpanPenyesuaian(
                $request->user(),
                $barang->id,
                $request->validated('jenis'),
                $request->validated('jumlah'),
                $request->validated('keterangan'),
            );
        } catch (AturanStokException $e) {
            return redirect()->route('penyesuaian')->withInput()->withErrors(['jumlah' => $e->getMessage()]);
        }

        $barang = $barang->fresh('satuanJual');

        return redirect()->route('penyesuaian')->with('penyesuaian_disimpan', [
            'barang' => Str::lcfirst($barang->nama),
            'perubahan' => RiwayatBarang::teksPerubahan($penyesuaian->perubahan, $barang->satuanJual->nama),
            'stok' => $barang->teksSetara(),
            'riwayat' => route('stok.riwayat', $barang),
        ]);
    }

    /** "Hari ini 10.42", "Kemarin", nama hari dalam seminggu terakhir ("Senin"), selain itu "21 Nov". */
    private static function hari(Carbon $w): string
    {
        $w = $w->copy()->locale('id');

        return match (true) {
            $w->isToday() => 'Hari ini '.$w->format('H.i'),
            $w->isYesterday() => 'Kemarin',
            $w->gte(Carbon::today()->subDays(6)) => $w->translatedFormat('l'),
            $w->isSameYear(Carbon::now()) => $w->translatedFormat('j M'),
            default => $w->translatedFormat('j M Y'),
        };
    }
}
