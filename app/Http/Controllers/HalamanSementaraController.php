<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pengetahuan;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Isi sementara untuk rute aplikasi: kerangka + judul dan subjudul tiap layar (tahap 3).
 * Diganti controller layar masing-masing saat layar dibangun (tahap 5).
 * Teks diambil dari sumber-canvas/App.src.html (titles, subs) dan docs/desain/layar/*.md.
 */
class HalamanSementaraController extends Controller
{
    private const LAYAR = [
        'jual' => ['Catat penjualan', 'Pilih barang yang dibeli, atur jumlahnya, lalu simpan.'],
        'pesanan.index' => ['Pesanan online', 'Pesanan pelanggan dari halaman toko. Stok berkurang saat pesanan selesai.'],
        'stok.index' => ['Sisa stok', 'Dihitung otomatis dari penjualan, barang masuk, dan penyesuaian.'],
        'barang-masuk' => ['Barang masuk', 'Salin isi nota pemasok. Satuan beli diubah ke satuan jual otomatis.'],
        'pesan-pemasok' => ['Pesan ke pemasok', 'Barang di bawah batas, dikelompokkan per pemasok.'],
        'rekap' => ['Rekap harian', 'Ringkasan uang dan barang dalam satu hari.'],
        'barang.index' => ['Data barang', 'Satuan, harga jual, dan batas pesan ulang setiap barang.'],
        'barang.create' => ['Tambah barang', 'Diisi sekali, dipakai di semua pencatatan.'],
        'barang.edit' => ['Ubah barang', 'Diisi sekali, dipakai di semua pencatatan.'],
        'penyesuaian' => ['Retur dan penyesuaian', 'Untuk barang rusak, kedaluwarsa, dikembalikan, atau hasil hitung ulang.'],
        'pemasok' => ['Pemasok', 'Dipakai saat mencatat barang masuk dan mengirim pesan.'],
        'pengaturan' => ['Pengaturan', 'Profil toko, akun pekerja, dan paket langganan.'],
        'catatan.create' => ['Tulis catatan', null],
        'catatan.edit' => ['Ubah catatan', null],
    ];

    /** Layar anak: tombol kembali ke layar induk. */
    private const INDUK = [
        'stok.riwayat' => ['stok.index', 'Sisa stok'],
        'pesanan.show' => ['pesanan.index', 'Pesanan online'],
        'barang.create' => ['barang.index', 'Data barang'],
        'barang.edit' => ['barang.index', 'Data barang'],
        'catatan.show' => ['catatan.index', 'Catatan toko'],
        'catatan.create' => ['catatan.index', 'Catatan toko'],
        'catatan.edit' => ['catatan.index', 'Catatan toko'],
    ];

    public function __invoke(Request $request): View
    {
        $rute = $request->route()->getName();
        $pengguna = $request->user();

        [$judul, $subjudul] = match ($rute) {
            'beranda' => [$this->sapaan(), "Ringkasan {$pengguna->toko->nama} hari ini."],
            'catatan.index' => ['Catatan toko', $pengguna->adalahPemilik()
                ? 'SOP dan tanya jawab toko. Pemilik menulis, pekerja bisa membaca dan mencari.'
                : 'SOP dan tanya jawab dari pemilik toko.'],
            'stok.riwayat' => ['Riwayat '.mb_strtolower($this->model($request, 'barang', Barang::class)->nama), 'Semua kejadian yang mengubah stok barang ini.'],
            'pesanan.show' => [$this->model($request, 'pesanan', Pesanan::class)->kode, null],
            'catatan.show' => [$this->model($request, 'pengetahuan', Pengetahuan::class)->judul, null],
            default => self::LAYAR[$rute] ?? ['SMITH', null],
        };

        $kembali = isset(self::INDUK[$rute])
            ? ['url' => route(self::INDUK[$rute][0]), 'label' => self::INDUK[$rute][1]]
            : null;

        return view('sementara', compact('judul', 'subjudul', 'kembali'));
    }

    /** Beranda: sapaan mengikuti jam WIB (desain memakai "Selamat pagi" tetap; README mencatatnya sebagai cacat). */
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

    /**
     * @template T
     *
     * @param  class-string<T>  $kelas
     * @return T
     */
    private function model(Request $request, string $parameter, string $kelas)
    {
        $nilai = $request->route($parameter);

        return $nilai instanceof $kelas ? $nilai : $kelas::findOrFail($nilai);
    }
}
