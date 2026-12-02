<?php

namespace App\Http\Controllers;

use App\Enums\StatusStok;
use App\Http\Requests\RekapRequest;
use App\Models\Barang;
use App\Services\RekapService;
use App\Support\Jumlah;
use App\Support\PeriodeRekap;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Rekap harian, mingguan, bulanan, dan tahunan (docs/desain/layar/rekap.md). Khusus pemilik (middleware peran:pemilik).
 * Layar dan halaman cetak ("Unduh rekap") memakai data yang sama dari RekapService.
 */
class RekapController extends Controller
{
    /** Wajib tampil supaya selisih tidak dibaca sebagai laba (rekap.md, database.md). */
    public const CATATAN_SELISIH = 'Belum dikurangi sewa, listrik, gaji';

    public const CATATAN_STOK_KINI = 'Mengikuti sisa stok saat ini.';

    public const TANPA_PEMBANDING = 'Belum ada pembanding';

    /** Judul grafik dan nama satu kelompok per jenis periode. */
    private const GRAFIK = [
        'harian' => ['Penjualan per jam', 'Jam'],
        'mingguan' => ['Penjualan per hari', 'Hari'],
        'bulanan' => ['Penjualan per tanggal', 'Tanggal'],
        'tahunan' => ['Penjualan per bulan', 'Bulan'],
    ];

    public function index(RekapRequest $request): View
    {
        return view('rekap.index', $this->data($request));
    }

    public function cetak(RekapRequest $request): View
    {
        $pengguna = $request->user();

        return view('rekap.cetak', $this->data($request) + [
            'namaToko' => $pengguna->toko->nama,
            'dicetak' => Carbon::now()->locale('id')->translatedFormat('j M Y').', '.Carbon::now()->format('H.i'),
            'pencetak' => $pengguna->nama,
        ]);
    }

    private function data(RekapRequest $request): array
    {
        $periode = $request->periode();
        $rekap = new RekapService($request->user()->toko_id, $periode);
        $r = $rekap->ringkasan();
        $harian = $periode->jenis === 'harian';
        $berikutnya = $periode->berikutnya();

        return [
            'periode' => $periode,
            'teksPeriode' => $periode->teks(pendek: true),
            'judulCetak' => $periode->judul(),
            'tanggalIso' => $request->tanggal()->toDateString(),
            'batasTanggal' => Carbon::today()->toDateString(),
            'hariIni' => $harian && $periode->berjalan(),
            'tab' => collect(PeriodeRekap::JENIS)->map(fn ($label, $jenis) => route('rekap', PeriodeRekap::dari($jenis, $request->tanggal())->kueri()))->all(),
            'sebelumnya' => route('rekap', $periode->sebelumnya()->kueri()),
            'berikutnya' => $berikutnya ? route('rekap', $berikutnya->kueri()) : null,
            'tautanCetak' => route('rekap.cetak', $periode->kueri()),
            'tautanRekap' => route('rekap', $periode->kueri()),
            'stat' => [
                $this->statBanding('money', 'Penjualan', Rupiah::tampil($r['penjualan']), $r['penjualan'], $r['penjualan_sebelumnya'], $r['pembanding']),
                $this->statBanding('receipt', 'Transaksi', $r['transaksi'].' transaksi', $r['transaksi'], $r['transaksi_sebelumnya'], $r['pembanding']),
                ['ikon' => 'tray-arrow-down', 'label' => 'Barang masuk', 'nilai' => Rupiah::tampil($r['masuk']), 'badge' => null, 'varian' => 'netral', 'catatan' => $r['nota'].' nota pemasok'],
                ['ikon' => 'scales', 'label' => 'Selisih uang', 'nilai' => Rupiah::tampil($r['selisih']), 'badge' => null, 'varian' => 'netral', 'catatan' => self::CATATAN_SELISIH],
            ],
            'perMetode' => $rekap->perMetode(),
            'grafik' => $this->grafik($rekap->grafik(), $periode),
            'judulGrafik' => self::GRAFIK[$periode->jenis][0],
            'kolomGrafik' => [self::GRAFIK[$periode->jenis][1], 'Penjualan'],
            'laku' => $rekap->palingLaris()->map(fn (array $l) => [
                'nama' => $l['barang']->nama,
                'gambar' => $l['barang']->gambar_url,
                'nilai' => Rupiah::tampil($l['nilai']),
                'jumlah' => RekapService::teksJumlah($l['jumlah'], $l['barang']->satuanJual?->nama),
                'transaksi' => $l['transaksi'],
                'persen' => $l['persen'],
            ]),
            'pesanan' => $rekap->pesananOnline(),
            // "Perlu dipesan" berisi stok saat ini, bukan data periode: hanya di tab Harian.
            'perlu' => $harian ? $rekap->perluDipesan()->map(function (Barang $b) {
                $habis = $b->statusStok() === StatusStok::Habis;

                return [
                    'nama' => $b->nama,
                    'gambar' => $b->gambar_url,
                    'habis' => $habis,
                    'sisa' => $habis ? 'Habis' : 'Sisa '.$b->teksSisa(),
                    'batas' => Jumlah::tampil($b->batas_pesan).' '.$b->satuanBeli->nama,
                ];
            }) : null,
        ];
    }

    /**
     * Kartu dengan perbandingan: "Naik 12%" + keterangan rentang pembanding ("dari minggu sebelumnya", atau untuk
     * periode berjalan mis. "dibanding Senin–Selasa minggu lalu"), atau "Belum ada pembanding".
     */
    private function statBanding(string $ikon, string $label, string $nilai, int $kini, int $lalu, string $pembanding): array
    {
        $banding = RekapService::perbandingan($kini, $lalu);

        return [
            'ikon' => $ikon,
            'label' => $label,
            'nilai' => $nilai,
            'badge' => $banding['teks'] ?? null,
            'varian' => match ($banding['arah'] ?? null) {
                'naik' => 'ok',
                'turun' => 'warn',
                default => 'netral',
            },
            'catatan' => $banding ? $pembanding : self::TANPA_PEMBANDING,
        ];
    }

    /**
     * Data x-bar-chart. Label dijarangkan supaya terbaca di HP: tiap 3 jam, tanggal 1 dan kelipatan 5, bulan ganjil.
     * Batang yang disorot: saat ini (jam, hari, atau bulan berjalan) bila periode berjalan; bila tidak, nilai terbesar.
     *
     * @return array{data: array<int, array{label: string, judul: string, nilai: int, teks: string}>, aktif: int}
     */
    private function grafik(array $baris, PeriodeRekap $periode): array
    {
        $sekarang = Carbon::now();

        $data = array_map(function (array $b) use ($periode) {
            $t = $b['tanggal']->copy()->locale('id');
            [$label, $judul] = match ($periode->jenis) {
                'harian' => [$t->hour % 3 === 0 ? $t->format('H') : '', 'Pukul '.$t->format('H').'.00 sampai '.$t->format('H').'.59'],
                'mingguan' => [$t->translatedFormat('D'), $t->translatedFormat('l, j M')],
                'bulanan' => [$t->day === 1 || $t->day % 5 === 0 ? (string) $t->day : '', $t->translatedFormat('l, j M')],
                default => [$t->month % 2 === 1 ? $t->translatedFormat('M') : '', $t->translatedFormat('F Y')],
            };

            return ['label' => $label, 'judul' => $judul, 'nilai' => $b['total'], 'teks' => Rupiah::tampil($b['total'])];
        }, $baris);

        if ($periode->berjalan()) {
            $aktif = match ($periode->jenis) {
                'harian' => $sekarang->hour,
                'tahunan' => $sekarang->month - 1,
                default => (int) $periode->mulai()->diffInDays($sekarang->copy()->startOfDay()),
            };
        } else {
            $nilai = array_column($data, 'nilai');
            $aktif = max($nilai) > 0 ? (int) array_search(max($nilai), $nilai, true) : count($data) - 1;
        }

        return ['data' => $data, 'aktif' => $aktif];
    }
}
