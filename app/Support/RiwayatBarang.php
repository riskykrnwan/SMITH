<?php

namespace App\Support;

use App\Models\ItemNotaMasuk;
use App\Models\RiwayatStok;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Baris tampilan layar Riwayat (docs/desain/layar/riwayat.md) dari riwayat_stok, terbaru dulu.
 *
 * Keputusan 6: penjualan biasa di hari lampau digabung per hari ("Terjual, 14 transaksi"); hari ini tetap
 * per transaksi. Yang digabung hanya penjualan yang berurutan tanpa kejadian lain di antaranya, supaya
 * kolom Sisa tetap berantai benar. Penjualan dari pesanan online tidak digabung (keterangannya berbeda).
 */
final class RiwayatBarang
{
    /**
     * @param  Collection<int, RiwayatStok>  $riwayat  terbaru dulu, dengan relasi pengguna
     * @param  string  $satuanJual  nama satuan jual barang (botol, kg)
     * @param  string|null  $slugToko  akhiran nama pengguna yang dibuang ("kasir1.berkah-jaya" jadi "kasir1")
     * @return array<int, array{waktu:string, kejadian:string, oleh:string, perubahan:string, naik:bool, sisa:string}>
     */
    public static function susun(Collection $riwayat, string $satuanJual, ?string $slugToko): array
    {
        $nota = ItemNotaMasuk::with('satuan')
            ->whereIn('id', $riwayat->where('sumber_tipe', 'item_nota_masuk')->pluck('sumber_id'))
            ->get()
            ->keyBy('id');

        $hasil = [];
        $kelompok = [];

        $tutupKelompok = function () use (&$kelompok, &$hasil, $satuanJual, $slugToko) {
            if ($kelompok === []) {
                return;
            }
            if (count($kelompok) === 1) {
                $hasil[] = self::baris($kelompok[0], $satuanJual, $slugToko, null);
            } else {
                $terbaru = $kelompok[0];
                $total = array_reduce($kelompok, fn ($t, RiwayatStok $r) => Jumlah::tambah($t, $r->perubahan), '0');
                $oleh = collect($kelompok)->map(fn ($r) => self::namaPendek($r, $slugToko))->unique()->sort()->values();

                $hasil[] = [
                    'waktu' => self::hari($terbaru->waktu),
                    'kejadian' => 'Terjual, '.count($kelompok).' transaksi',
                    'oleh' => $oleh->implode(', '),
                    'perubahan' => self::teksPerubahan($total, $satuanJual),
                    'naik' => false,
                    'sisa' => Jumlah::tampil($terbaru->sisa_setelah),
                ];
            }
            $kelompok = [];
        };

        $hariIni = Carbon::today();
        foreach ($riwayat as $r) {
            $bisaDigabung = $r->jenis === 'terjual' && $r->keterangan === null && $r->waktu->lt($hariIni);

            if ($bisaDigabung && ($kelompok === [] || $kelompok[0]->waktu->isSameDay($r->waktu))) {
                $kelompok[] = $r;

                continue;
            }

            $tutupKelompok();

            if ($bisaDigabung) {
                $kelompok[] = $r;
            } else {
                $hasil[] = self::baris($r, $satuanJual, $slugToko, $nota[$r->sumber_id] ?? null);
            }
        }
        $tutupKelompok();

        return $hasil;
    }

    private static function baris(RiwayatStok $r, string $satuanJual, ?string $slugToko, ?ItemNotaMasuk $nota): array
    {
        // Barang masuk ditulis dalam satuan di nota ("+5 karton"); yang lain dalam satuan jual.
        $perubahan = $r->jenis === 'masuk' && $nota && $r->sumber_tipe === 'item_nota_masuk'
            ? self::teksPerubahan($nota->jumlah, $nota->satuan->nama)
            : self::teksPerubahan($r->perubahan, $satuanJual);

        return [
            'waktu' => self::waktu($r->waktu),
            'kejadian' => self::kejadian($r),
            'oleh' => self::namaPendek($r, $slugToko),
            'perubahan' => $perubahan,
            'naik' => Jumlah::banding($r->perubahan, '0') > 0,
            'sisa' => Jumlah::tampil($r->sisa_setelah),
        ];
    }

    private static function kejadian(RiwayatStok $r): string
    {
        $ket = $r->keterangan ? Str::lcfirst(trim($r->keterangan)) : null;

        return match ($r->jenis) {
            'terjual' => $ket ? 'Terjual, '.$ket : 'Terjual',
            'batal_jual' => 'Penjualan dibatalkan',
            'masuk' => $r->keterangan ?: 'Barang masuk',
            'retur' => $ket ? 'Retur, '.$ket : 'Retur ke pemasok',
            'rusak' => $ket ? 'Rusak atau kedaluwarsa, '.$ket : 'Rusak atau kedaluwarsa',
            'hitung_ulang' => $ket ? 'Hitung ulang, '.$ket : 'Hitung ulang',
            default => Str::ucfirst(str_replace('_', ' ', $r->jenis)),
        };
    }

    /** "+5 karton", "−1 botol" (tanda minus U+2212 seperti desain). */
    private static function teksPerubahan(string $jumlah, string $satuan): string
    {
        $tanda = match (Jumlah::banding($jumlah, '0')) {
            1 => '+',
            -1 => '−',
            default => '',
        };

        return $tanda.ltrim(Jumlah::tampil($jumlah), '-').' '.$satuan;
    }

    /** "Hari ini 10.42", "Kemarin 19.30", "30 Nov 08.15" (tahun ditulis bila beda tahun). */
    private static function waktu(Carbon $w): string
    {
        return self::hari($w).' '.$w->format('H.i');
    }

    private static function hari(Carbon $w): string
    {
        $w = $w->copy()->locale('id');

        return match (true) {
            $w->isToday() => 'Hari ini',
            $w->isYesterday() => 'Kemarin',
            $w->isSameYear(Carbon::now()) => $w->translatedFormat('j M'),
            default => $w->translatedFormat('j M Y'),
        };
    }

    private static function namaPendek(RiwayatStok $r, ?string $slugToko): string
    {
        $nama = (string) $r->pengguna?->nama_pengguna;
        $akhiran = $slugToko ? '.'.$slugToko : null;

        return $akhiran && str_ends_with($nama, $akhiran) ? substr($nama, 0, -strlen($akhiran)) : ($nama ?: '-');
    }
}
