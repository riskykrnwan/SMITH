<?php

namespace App\Http\Controllers;

use App\Services\BerandaService;
use App\Support\GambarBarang;
use App\Support\Jumlah;
use App\Support\Rupiah;
use App\Support\SaranPesan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Beranda dasbor (docs/desain/layar/beranda.md, tugas MIS 12). Khusus pemilik (middleware peran:pemilik).
 * Semua angka dari BerandaService; unduhan CSV memakai data yang sama dengan tabel analisis.
 */
class BerandaController extends Controller
{
    /** Kolom CSV analisis, sama dengan tabel (kategori dipisah dari nama barang). */
    public const KOLOM_CSV = ['Barang', 'Kategori', 'Terjual', 'Rata-rata per hari', 'Sisa', 'Cukup untuk', 'Saran'];

    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $dasbor = new BerandaService($pengguna->toko_id);
        $hariIni = $dasbor->hariIni()->locale('id');

        $penjualan = $dasbor->penjualanHariIni();
        $masuk = $dasbor->barangMasukHariIni();
        $perlu = $dasbor->perluDipesan();

        $grafik = $dasbor->grafik()->map(fn (array $h, int $i) => [
            'label' => $h['tanggal']->isSameDay($hariIni) ? 'Hari ini' : $h['tanggal']->locale('id')->translatedFormat('D'),
            'judul' => $h['tanggal']->locale('id')->translatedFormat('l, j M'),
            'nilai' => $h['total'],
            'teks' => Rupiah::tampil($h['total']),
        ])->all();

        $laku = $dasbor->palingSeringDibeli();
        $puncakLaku = max(1, (int) $laku->max('transaksi'));

        return view('beranda.index', [
            'sapaan' => $this->sapaan(),
            'namaToko' => $pengguna->toko->nama,
            'tanggal' => $hariIni->translatedFormat('l, j M Y'),
            'stat' => [
                'penjualan' => $this->statPenjualan($penjualan),
                'masuk' => $this->statMasuk($masuk),
                'perlu' => $this->statPerlu($perlu),
            ],
            'grafik' => $grafik,
            'perMetode' => $dasbor->penjualanPerMetode(),
            'menipis' => $dasbor->barangPerluDipesan()->take(BerandaService::JUMLAH_MENIPIS)->map(function ($b) {
                $batasJual = $b->batasPesanJual();
                $persen = Jumlah::banding($batasJual, '0') > 0
                    ? (int) bcdiv(bcmul(Jumlah::normal($b->stok_jual ?? '0'), '100', 3), $batasJual, 0)
                    : 0;
                $habis = Jumlah::banding($b->stok_jual ?? '0', '0') <= 0;

                return [
                    'nama' => $b->nama,
                    'gambar' => GambarBarang::url($b),
                    'habis' => $habis,
                    'sisa' => $habis ? 'Habis' : $b->teksSisa(),
                    'persen' => max(0, min(100, $persen)),
                    'batas' => 'Batas pesan '.Jumlah::tampil($b->batas_pesan).' '.$b->satuanBeli->nama,
                ];
            })->values(),
            'jumlahPerluDipesan' => $perlu['jumlah'],
            'laku' => $laku->map(fn (array $r) => [
                'nama' => $r['barang']->nama,
                'gambar' => GambarBarang::url($r['barang']),
                'transaksi' => $r['transaksi'],
                'persen' => (int) round($r['transaksi'] / $puncakLaku * 100),
            ]),
            'rentang' => $this->rentang($hariIni->copy()->subDays(SaranPesan::HARI - 1), $hariIni),
            'pesanan' => $dasbor->pesananOnline(),
            'analisis' => $dasbor->analisis(),
            'penjelasan' => SaranPesan::penjelasan(),
            'penjelasanPendek' => SaranPesan::penjelasan(false),
            'terakhir' => $dasbor->penjualanTerakhir(),
        ]);
    }

    /** Pemisah kolom CSV: titik koma, supaya langsung terbaca per kolom di Excel berbahasa Indonesia (beranda.md keputusan 4). */
    public const PEMISAH_CSV = ';';

    /** CSV tabel analisis: kolom dan isi sama dengan tabel di Beranda. BOM UTF-8 di awal berkas. */
    public function unduhAnalisis(Request $request): StreamedResponse
    {
        $pengguna = $request->user();
        $dasbor = new BerandaService($pengguna->toko_id);
        $baris = $dasbor->analisis();
        $nama = 'analisis-stok-'.SaranPesan::HARI.'-hari-'.$pengguna->toko->slug.'-'.$dasbor->hariIni()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($baris) {
            $keluar = fopen('php://output', 'w');
            fwrite($keluar, "\xEF\xBB\xBF"); // BOM supaya huruf terbaca benar di spreadsheet
            fputcsv($keluar, self::KOLOM_CSV, self::PEMISAH_CSV, '"', '');
            foreach ($baris as $b) {
                fputcsv($keluar, [
                    self::selAman($b['nama']),
                    self::selAman((string) $b['kategori']),
                    $b['terjual'],
                    $b['rata'],
                    $b['sisa'],
                    $b['cukup'] ?? '-',
                    $b['saran_label'],
                ], self::PEMISAH_CSV, '"', '');
            }
            fclose($keluar);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Teks dari pengguna yang diawali =, +, -, @ dibuat tidak terbaca sebagai rumus spreadsheet. */
    private static function selAman(string $teks): string
    {
        return $teks !== '' && in_array($teks[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$teks : $teks;
    }

    /** @param  array{hari_ini: int, kemarin: int, persen: int|null}  $p */
    private function statPenjualan(array $p): array
    {
        if ($p['persen'] === null) {
            return ['nilai' => Rupiah::tampil($p['hari_ini']), 'badge' => null, 'varian' => 'netral', 'catatan' => 'kemarin belum ada penjualan'];
        }

        return [
            'nilai' => Rupiah::tampil($p['hari_ini']),
            'badge' => ($p['persen'] > 0 ? '+' : '').$p['persen'].'%',
            'varian' => match (true) {
                $p['persen'] > 0 => 'ok',
                $p['persen'] < 0 => 'warn',
                default => 'netral',
            },
            'catatan' => 'dari kemarin',
        ];
    }

    /** @param  array{total: int, nota: int, pemasok: int}  $m */
    private function statMasuk(array $m): array
    {
        return [
            'nilai' => Rupiah::tampil($m['total']),
            'badge' => $m['nota'].' nota',
            'varian' => 'netral',
            'catatan' => $m['nota'] > 0 ? 'dari '.$m['pemasok'].' pemasok' : 'belum ada hari ini',
        ];
    }

    /** @param  array{jumlah: int, habis: array<int, string>}  $p */
    private function statPerlu(array $p): array
    {
        $habis = count($p['habis']);

        if ($habis > 0) {
            $nama = collect($p['habis'])->map(fn ($n) => Str::lower($n));
            $catatan = $nama->take(2)->implode(', ').($habis > 2 ? ', dan '.($habis - 2).' lainnya' : '');

            return ['nilai' => $p['jumlah'].' barang', 'badge' => $habis.' habis', 'varian' => 'bad', 'catatan' => $catatan];
        }

        return $p['jumlah'] > 0
            ? ['nilai' => $p['jumlah'].' barang', 'badge' => $p['jumlah'].' menipis', 'varian' => 'warn', 'catatan' => null]
            : ['nilai' => '0 barang', 'badge' => 'Semua aman', 'varian' => 'ok', 'catatan' => null];
    }

    /** "1 sampai 7 Des", atau "28 Nov sampai 4 Des" bila bulannya berbeda. */
    private function rentang(Carbon $mulai, Carbon $akhir): string
    {
        [$mulai, $akhir] = [$mulai->copy()->locale('id'), $akhir->copy()->locale('id')];
        $awal = $mulai->isSameMonth($akhir) ? $mulai->format('j') : $mulai->translatedFormat('j M');

        return $awal.' sampai '.$akhir->translatedFormat('j M');
    }

    /** Sapaan mengikuti jam WIB (desain memakai "Selamat pagi" tetap). */
    private function sapaan(): string
    {
        $jam = Carbon::now()->hour;

        return match (true) {
            $jam < 11 => 'Selamat pagi',
            $jam < 15 => 'Selamat siang',
            $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
