<?php

namespace App\Http\Controllers;

use App\Enums\StatusStok;
use App\Http\Requests\RekapRequest;
use App\Models\Barang;
use App\Services\RekapService;
use App\Support\GambarBarang;
use App\Support\Jumlah;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Rekap harian (docs/desain/layar/rekap.md). Khusus pemilik (middleware peran:pemilik).
 * Layar dan halaman cetak ("Unduh rekap") memakai data yang sama dari RekapService.
 */
class RekapController extends Controller
{
    /** Wajib tampil supaya selisih tidak dibaca sebagai laba (rekap.md, database.md). */
    public const CATATAN_SELISIH = 'Belum dikurangi sewa, listrik, gaji';

    public const CATATAN_STOK_KINI = 'Mengikuti sisa stok saat ini.';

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
        $rekap = new RekapService($request->user()->toko_id, $request->tanggal());
        $tanggal = $rekap->tanggal()->locale('id');
        $r = $rekap->ringkasan();

        return [
            'tanggal' => $tanggal,
            'tanggalIso' => $tanggal->toDateString(),
            'tanggalTeks' => $tanggal->translatedFormat('l, j M Y'),
            'hariIni' => $rekap->hariIni(),
            'batasTanggal' => Carbon::today()->toDateString(),
            'stat' => [
                ['ikon' => 'money', 'label' => 'Penjualan', 'nilai' => Rupiah::tampil($r['penjualan']), 'catatan' => $r['transaksi'].' transaksi'],
                ['ikon' => 'tray-arrow-down', 'label' => 'Barang masuk', 'nilai' => Rupiah::tampil($r['masuk']), 'catatan' => $r['nota'].' nota pemasok'],
                ['ikon' => 'scales', 'label' => 'Selisih uang', 'nilai' => Rupiah::tampil($r['selisih']), 'catatan' => self::CATATAN_SELISIH],
            ],
            'perMetode' => $rekap->perMetode(),
            'laku' => $rekap->palingSeringDibeli()->map(fn (array $l) => [
                'nama' => $l['barang']->nama,
                'gambar' => GambarBarang::url($l['barang']),
                'transaksi' => $l['transaksi'],
                'persen' => $l['persen'],
            ]),
            'perlu' => $rekap->perluDipesan()->map(function (Barang $b) {
                $habis = $b->statusStok() === StatusStok::Habis;

                return [
                    'nama' => $b->nama,
                    'gambar' => GambarBarang::url($b),
                    'habis' => $habis,
                    'sisa' => $habis ? 'Habis' : 'Sisa '.$b->teksSisa(),
                    'batas' => Jumlah::tampil($b->batas_pesan).' '.$b->satuanBeli->nama,
                ];
            }),
        ];
    }
}
