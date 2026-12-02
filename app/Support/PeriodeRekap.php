<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Satu periode Rekap (layar/rekap.md "Rekap per periode"): harian, mingguan (Senin sampai Minggu), bulanan (bulan
 * kalender), atau tahunan (1 Januari sampai 31 Desember), dalam zona waktu aplikasi (Asia/Jakarta).
 *
 * mulai = awal hari pertama; selesai = awal hari sesudah hari terakhir (batas atas tidak ikut), sehingga query
 * memakai waktu >= mulai dan waktu < selesai, dan transaksi 23.59.59 tetap masuk periodenya.
 */
final class PeriodeRekap
{
    public const JENIS = ['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'];

    public const BAWAAN = 'harian';

    private const PEMBANDING = [
        'harian' => 'hari sebelumnya',
        'mingguan' => 'minggu sebelumnya',
        'bulanan' => 'bulan sebelumnya',
        'tahunan' => 'tahun sebelumnya',
    ];

    private function __construct(
        public readonly string $jenis,
        private readonly Carbon $mulai,
        private readonly Carbon $selesai,
    ) {}

    /** Periode berjenis $jenis yang memuat $tanggal. */
    public static function dari(string $jenis, Carbon $tanggal): self
    {
        $hari = $tanggal->copy()->startOfDay();

        $mulai = match ($jenis) {
            'mingguan' => $hari->copy()->startOfWeek(Carbon::MONDAY),
            'bulanan' => $hari->copy()->startOfMonth(),
            'tahunan' => $hari->copy()->startOfYear(),
            default => $hari,
        };
        $selesai = match ($jenis) {
            'mingguan' => $mulai->copy()->addWeek(),
            'bulanan' => $mulai->copy()->addMonthNoOverflow(),
            'tahunan' => $mulai->copy()->addYear(),
            default => $mulai->copy()->addDay(),
        };

        return new self(isset(self::JENIS[$jenis]) ? $jenis : self::BAWAAN, $mulai, $selesai);
    }

    public function mulai(): Carbon
    {
        return $this->mulai->copy();
    }

    /** Awal hari sesudah hari terakhir (tidak ikut periode). */
    public function selesai(): Carbon
    {
        return $this->selesai->copy();
    }

    /** Hari terakhir periode. */
    public function hariTerakhir(): Carbon
    {
        return $this->selesai->copy()->subDay();
    }

    /** Periode yang memuat hari ini: tombol "berikutnya" mati. */
    public function berjalan(): bool
    {
        $hariIni = Carbon::today();

        return $hariIni->gte($this->mulai) && $hariIni->lt($this->selesai);
    }

    public function sebelumnya(): self
    {
        return self::dari($this->jenis, $this->mulai->copy()->subDay());
    }

    /** Null bila periode berikutnya dimulai setelah hari ini. */
    public function berikutnya(): ?self
    {
        return $this->selesai->gt(Carbon::today()) ? null : self::dari($this->jenis, $this->selesai);
    }

    /** "Harian", "Mingguan", ... */
    public function label(): string
    {
        return self::JENIS[$this->jenis];
    }

    /** "hari sebelumnya", "minggu sebelumnya", ... */
    public function pembanding(): string
    {
        return self::PEMBANDING[$this->jenis];
    }

    /**
     * Rentang pembanding untuk perbandingan Penjualan dan Transaksi ($selesai tidak ikut).
     *
     * - Periode yang sudah lewat: periode sebelumnya yang penuh ("dari minggu sebelumnya").
     * - Periode berjalan: rentang yang sama panjangnya di periode sebelumnya. Harian: kemarin sampai jam sekarang.
     *   Mingguan: Senin sampai hari yang sama minggu lalu. Bulanan: tanggal 1 sampai tanggal yang sama bulan lalu,
     *   atau tanggal terakhirnya bila bulan lalu lebih pendek (31 Maret dibanding 1–28 Februari). Tahunan: 1 Januari
     *   sampai tanggal yang sama tahun lalu (29 Februari dibanding sampai 28 Februari).
     *
     * @return array{mulai: Carbon, selesai: Carbon, teks: string}
     */
    public function rentangPembanding(): array
    {
        $lalu = $this->sebelumnya();
        if (! $this->berjalan()) {
            return ['mulai' => $lalu->mulai(), 'selesai' => $lalu->selesai(), 'teks' => 'dari '.$this->pembanding()];
        }

        $sekarang = Carbon::now();
        $hariIni = Carbon::today();
        $awal = $lalu->mulai()->locale('id');

        if ($this->jenis === 'harian') {
            return ['mulai' => $awal, 'selesai' => $sekarang->copy()->subDay(), 'teks' => 'dibanding kemarin sampai pukul '.$sekarang->format('H.i')];
        }

        [$akhir, $teks] = match ($this->jenis) {
            'mingguan' => (function () use ($awal, $hariIni) {
                $akhir = $awal->copy()->addDays((int) $this->mulai->diffInDays($hariIni));
                $hari = $akhir->isSameDay($awal) ? 'Senin' : 'Senin–'.$akhir->translatedFormat('l');

                return [$akhir, "dibanding {$hari} minggu lalu"];
            })(),
            'bulanan' => (function () use ($awal, $hariIni, $lalu) {
                $tanggal = min($hariIni->day, $lalu->hariTerakhir()->day);
                $akhir = $awal->copy()->addDays($tanggal - 1);
                $bulan = $akhir->translatedFormat('F').($akhir->year !== $hariIni->year ? ' '.$akhir->year : '');

                return [$akhir, 'dibanding '.($tanggal === 1 ? '1 ' : "1–{$tanggal} ").$bulan];
            })(),
            default => (function () use ($awal, $hariIni) {
                $akhir = $hariIni->copy()->locale('id')->subYearNoOverflow();

                return [$akhir, $akhir->isSameDay($awal)
                    ? 'dibanding 1 Januari '.$akhir->year
                    : 'dibanding 1 Januari – '.$akhir->translatedFormat('j F Y')];
            })(),
        };

        return ['mulai' => $awal, 'selesai' => $akhir->copy()->addDay(), 'teks' => $teks];
    }

    /** Kata untuk tombol periode: "Hari", "Minggu", "Bulan", "Tahun". */
    public function satuan(): string
    {
        return ucfirst(explode(' ', self::PEMBANDING[$this->jenis])[0]);
    }

    /**
     * "Senin, 7 Desember 2026" (pendek: "Senin, 7 Des 2026" seperti desain), "7–13 Desember 2026",
     * "30 November – 6 Desember 2026", "Desember 2026", "2026".
     */
    public function teks(bool $pendek = false): string
    {
        $mulai = $this->mulai->copy()->locale('id');
        $akhir = $this->hariTerakhir()->locale('id');
        $bulan = $pendek ? 'M' : 'F';

        return match ($this->jenis) {
            'mingguan' => match (true) {
                $mulai->month === $akhir->month => $mulai->format('j').'–'.$akhir->translatedFormat("j {$bulan} Y"),
                $mulai->year === $akhir->year => $mulai->translatedFormat("j {$bulan}").' – '.$akhir->translatedFormat("j {$bulan} Y"),
                default => $mulai->translatedFormat("j {$bulan} Y").' – '.$akhir->translatedFormat("j {$bulan} Y"),
            },
            'bulanan' => $mulai->translatedFormat("{$bulan} Y"),
            'tahunan' => $mulai->format('Y'),
            default => $mulai->translatedFormat("l, j {$bulan} Y"),
        };
    }

    /** Judul halaman cetak: "Rekap mingguan 7–13 Desember 2026". */
    public function judul(): string
    {
        return 'Rekap '.strtolower($this->label()).' '.$this->teks();
    }

    /** Parameter alamat untuk periode ini: tanpa periode bila harian, tanpa tanggal bila berjalan. */
    public function kueri(): array
    {
        return array_filter([
            'periode' => $this->jenis === self::BAWAAN ? null : $this->jenis,
            'tanggal' => $this->berjalan() ? null : $this->mulai->toDateString(),
        ]);
    }
}
