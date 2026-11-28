<?php

namespace App\Http\Controllers;

use App\Models\Penjualan;
use App\Support\Jumlah;
use App\Support\Rupiah;
use App\Support\TampilanPesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Struk penjualan 58 mm (tahap 6, docs/desain/layar/jual.md "Struk"). Dicetak lewat dialog cetak peramban, tanpa
 * library. Pemilik dan pekerja, hanya penjualan toko mereka (global scope + PenjualanPolicy::lihat, toko lain 404).
 */
class StrukController extends Controller
{
    public function show(Request $request, Penjualan $penjualan): View
    {
        Gate::authorize('lihat', $penjualan);

        $penjualan->load(['item.barang.satuanJual', 'pencatat.toko', 'pesanan']);
        $toko = $request->user()->toko;
        $waktu = $penjualan->waktu->copy()->locale('id');

        return view('struk.show', [
            'penjualan' => $penjualan,
            'toko' => $toko,
            'nomorToko' => $toko->no_whatsapp && TampilanPesanan::nomorWa($toko->no_whatsapp)
                ? TampilanPesanan::nomor($toko->no_whatsapp) : null,
            'tanggal' => $waktu->translatedFormat('j M Y').', '.$waktu->format('H.i').' WIB',
            'nomor' => self::nomor($penjualan),
            'kasir' => $penjualan->pencatat?->namaPendek() ?? '-',
            'dibatalkan' => ! $penjualan->tersimpan(),
            'barang' => $penjualan->item->map(fn ($i) => [
                'nama' => $i->barang?->nama ?? 'Barang dihapus',
                'rincian' => Jumlah::tampil($i->jumlah).' '.($i->barang?->satuanJual?->nama ?? '').' x '.Rupiah::tampil($i->harga_satuan),
                'subtotal' => Rupiah::tampil($i->subtotal),
            ]),
            'total' => Rupiah::tampil($penjualan->total),
            'metode' => $penjualan->teksMetode(),
            'uang' => $penjualan->uang_diterima !== null ? Rupiah::tampil($penjualan->uang_diterima) : '–',
            'kembalian' => $penjualan->metode_bayar === null ? '–' : Rupiah::tampil((int) $penjualan->kembalian()),
            'kembali' => url()->previous() !== url()->current() && str_starts_with(url()->previous(), url('/'))
                ? url()->previous() : route('jual'),
        ]);
    }

    /** Nomor penjualan di struk: "J-000123" (id penjualan, unik di seluruh aplikasi). */
    public static function nomor(Penjualan $p): string
    {
        return 'J-'.str_pad((string) $p->id, 6, '0', STR_PAD_LEFT);
    }
}
