<?php

namespace App\Services;

use App\Enums\StatusStok;
use App\Models\Barang;
use App\Models\NotaMasuk;
use App\Models\Penjualan;
use App\Models\Pesanan;
use App\Support\Jumlah;
use App\Support\SaranPesan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Angka Beranda dasbor (layar/beranda.md, database.md "Perhitungan untuk layar"). Hanya membaca.
 *
 * - Hanya penjualan berstatus tersimpan yang dihitung (kecuali daftar "Penjualan terakhir", yang menampilkan statusnya).
 * - "Hari ini" dan tujuh hari terakhir dihitung dalam zona waktu aplikasi (Asia/Jakarta, Keputusan 16).
 * - "Hari ini" bisa diganti lewat konstruktor. Rekap (RekapService) memakai rumus per metode bayar
 *   (penjualanPerMetodeAntara) dan daftar perlu dipesan dari kelas ini.
 * - Setiap query dibatasi toko_id secara eksplisit, selain global scope, supaya data toko lain tidak ikut terhitung.
 */
class BerandaService
{
    public const JUMLAH_MENIPIS = 3;

    public const JUMLAH_LAKU = 5;

    public const JUMLAH_TERAKHIR = 4;

    private const BARANG_PER_BARIS = 3;

    private Carbon $hariIni;

    private Carbon $mulai;

    private Carbon $besok;

    /** Hasil yang dipakai beberapa bagian, dihitung sekali per permintaan. */
    private ?Collection $grafik = null;

    private ?Collection $perlu = null;

    private ?Collection $barang = null;

    public function __construct(private readonly int $tokoId, ?Carbon $hariIni = null)
    {
        $this->hariIni = ($hariIni ?? Carbon::today())->copy()->startOfDay();
        $this->mulai = $this->hariIni->copy()->subDays(SaranPesan::HARI - 1);
        $this->besok = $this->hariIni->copy()->addDay();
    }

    public function hariIni(): Carbon
    {
        return $this->hariIni->copy();
    }

    // ---------------------------------------------------------------- Kartu statistik

    /**
     * Penjualan tersimpan pada "hari ini" (tanggal acuan): jumlah rupiah dan jumlah transaksi.
     *
     * @return array{total: int, transaksi: int}
     */
    public function penjualanHari(): array
    {
        $hari = $this->grafik()->last();

        return ['total' => $hari['total'], 'transaksi' => $hari['transaksi']];
    }

    /**
     * Rincian penjualan tersimpan "hari ini" per metode bayar (tahap 6): Tunai, QRIS, Transfer selalu ada; "Belum
     * tercatat" (metode null, penjualan sebelum tahap 6) hanya bila ada. Jumlah semua baris = penjualanHari().
     *
     * @return array<int, array{kunci: string, label: string, total: int, transaksi: int}>
     */
    public function penjualanPerMetode(): array
    {
        return self::penjualanPerMetodeAntara($this->tokoId, $this->hariIni, $this->besok);
    }

    /**
     * Rincian per metode bayar untuk rentang waktu mana pun ($mulai ikut, $selesai tidak), satu query GROUP BY.
     * Dipakai Beranda (hari ini) dan Rekap (harian sampai tahunan).
     *
     * @return array<int, array{kunci: string, label: string, total: int, transaksi: int}>
     */
    public static function penjualanPerMetodeAntara(int $tokoId, Carbon $mulai, Carbon $selesai): array
    {
        $per = Penjualan::query()
            ->where('penjualan.toko_id', $tokoId)
            ->where('status', Penjualan::TERSIMPAN)
            ->where('waktu', '>=', $mulai)
            ->where('waktu', '<', $selesai)
            ->selectRaw('metode_bayar, SUM(total) as jumlah, COUNT(*) as transaksi')
            ->groupBy('metode_bayar')
            ->get()
            ->keyBy(fn ($b) => $b->metode_bayar ?? 'belum');

        $baris = [];
        foreach (Penjualan::METODE + ['belum' => 'Belum tercatat'] as $kunci => $label) {
            $b = $per->get($kunci);
            if ($kunci === 'belum' && $b === null) {
                continue;
            }
            $baris[] = ['kunci' => $kunci, 'label' => $label, 'total' => (int) ($b->jumlah ?? 0), 'transaksi' => (int) ($b->transaksi ?? 0)];
        }

        return $baris;
    }

    /** @return array{hari_ini: int, kemarin: int, persen: int|null} persen dibulatkan ke arah 0; null bila kemarin 0 */
    public function penjualanHariIni(): array
    {
        $grafik = $this->grafik();
        $hariIni = $grafik->last()['total'];
        $kemarin = $grafik->get($grafik->count() - 2)['total'];

        return [
            'hari_ini' => $hariIni,
            'kemarin' => $kemarin,
            'persen' => $kemarin > 0 ? intdiv(($hariIni - $kemarin) * 100, $kemarin) : null,
        ];
    }

    /** @return array{total: int, nota: int, pemasok: int} */
    public function barangMasukHariIni(): array
    {
        $nota = NotaMasuk::query()
            ->where('nota_masuk.toko_id', $this->tokoId)
            ->whereDate('tanggal', $this->hariIni->toDateString())
            ->get(['total', 'pemasok_id']);

        return [
            'total' => (int) $nota->sum('total'),
            'nota' => $nota->count(),
            'pemasok' => $nota->pluck('pemasok_id')->unique()->count(),
        ];
    }

    /** @return array{jumlah: int, habis: array<int, string>} habis = nama barang yang habis */
    public function perluDipesan(): array
    {
        $perlu = $this->barangPerluDipesan();

        return [
            'jumlah' => $perlu->count(),
            'habis' => $perlu->filter(fn (Barang $b) => $b->statusStok() === StatusStok::Habis)->pluck('nama')->values()->all(),
        ];
    }

    // ---------------------------------------------------------------- Grafik 7 hari

    /**
     * Penjualan tersimpan per tanggal, tujuh hari terakhir (hari tanpa penjualan bernilai 0).
     *
     * @return Collection<int, array{tanggal: Carbon, total: int, transaksi: int}>
     */
    public function grafik(): Collection
    {
        return $this->grafik ??= (function () {
            $per = Penjualan::query()
                ->where('penjualan.toko_id', $this->tokoId)
                ->where('status', Penjualan::TERSIMPAN)
                ->where('waktu', '>=', $this->mulai)
                ->where('waktu', '<', $this->besok)
                ->selectRaw('DATE(waktu) as tanggal, SUM(total) as jumlah, COUNT(*) as transaksi')
                ->groupBy('tanggal')
                ->get()
                ->keyBy(fn ($baris) => (string) $baris->tanggal);

            return collect(range(SaranPesan::HARI - 1, 0))->map(function (int $mundur) use ($per) {
                $tanggal = $this->hariIni->copy()->subDays($mundur);
                $baris = $per->get($tanggal->toDateString());

                return [
                    'tanggal' => $tanggal,
                    'total' => (int) ($baris->jumlah ?? 0),
                    'transaksi' => (int) ($baris->transaksi ?? 0),
                ];
            })->values();
        })();
    }

    /** Jumlah penjualan tersimpan tujuh hari terakhir. */
    public function totalTujuhHari(): int
    {
        return (int) $this->grafik()->sum('total');
    }

    // ---------------------------------------------------------------- Stok menipis

    /**
     * Barang perlu dipesan, paling mendesak dulu (urutan sama dengan Sisa stok): Habis, lalu Menipis dengan
     * kekurangan terhadap batas pesan terbesar, lalu nama.
     *
     * @return Collection<int, Barang>
     */
    public function barangPerluDipesan(): Collection
    {
        return $this->perlu ??= $this->semuaBarang()
            ->filter(fn (Barang $b) => $b->perluDipesan())
            ->sort(function (Barang $a, Barang $b) {
                $urutan = fn (Barang $x) => $x->statusStok() === StatusStok::Habis ? 0 : 1;
                $kurang = fn (Barang $x) => Jumlah::kurang($x->batas_pesan, $x->sisaSatuanBeli());

                return [$urutan($a), Jumlah::banding($kurang($b), $kurang($a)), Str::lower($a->nama)]
                    <=> [$urutan($b), 0, Str::lower($b->nama)];
            })
            ->values();
    }

    // ---------------------------------------------------------------- Paling sering dibeli

    /**
     * Jumlah penjualan tersimpan berbeda yang memuat barang itu, dalam $hari hari yang berakhir pada "hari ini"
     * (Beranda: 7 hari). Terbanyak dulu, lalu nama. Rekap memakai RekapService::palingSeringDibeli (menurut jumlah).
     * Barang yang sudah dihapus tidak ditampilkan (sama dengan tabel analisis).
     *
     * @return Collection<int, array{barang: Barang, transaksi: int}>
     */
    public function palingSeringDibeli(int $batas = self::JUMLAH_LAKU, int $hari = SaranPesan::HARI): Collection
    {
        $hitung = $this->itemSejak($this->hariIni->copy()->subDays(max(1, $hari) - 1))
            ->selectRaw('i.barang_id, COUNT(DISTINCT penjualan.id) as transaksi')
            ->groupBy('i.barang_id')
            ->pluck('transaksi', 'i.barang_id');

        $barang = Barang::with('kategori')
            ->where('barang.toko_id', $this->tokoId)
            ->whereIn('id', $hitung->keys())
            ->get()
            ->keyBy('id');

        return $hitung
            ->map(fn ($n, $id) => ['barang' => $barang->get($id), 'transaksi' => (int) $n])
            ->filter(fn (array $r) => $r['barang'] !== null)
            ->sort(fn (array $a, array $b) => [$b['transaksi'], Str::lower($a['barang']->nama)] <=> [$a['transaksi'], Str::lower($b['barang']->nama)])
            ->take($batas)
            ->values();
    }

    // ---------------------------------------------------------------- Pesanan online

    /** @return array{baru: int, diproses: int, siap: int, online: int, bagian: string} */
    public function pesananOnline(): array
    {
        $status = Pesanan::query()
            ->where('pesanan.toko_id', $this->tokoId)
            ->whereIn('status', [Pesanan::BARU, Pesanan::DIPROSES, Pesanan::SIAP])
            ->selectRaw('status, COUNT(*) as n')
            ->groupBy('status')
            ->pluck('n', 'status');

        $online = (int) Penjualan::query()
            ->where('penjualan.toko_id', $this->tokoId)
            ->where('status', Penjualan::TERSIMPAN)
            ->where('waktu', '>=', $this->mulai)
            ->where('waktu', '<', $this->besok)
            ->whereHas('pesanan', fn ($q) => $q->where('pesanan.toko_id', $this->tokoId))
            ->sum('total');

        return [
            'baru' => (int) ($status[Pesanan::BARU] ?? 0),
            'diproses' => (int) ($status[Pesanan::DIPROSES] ?? 0),
            'siap' => (int) ($status[Pesanan::SIAP] ?? 0),
            'online' => $online,
            'bagian' => self::persenBagian($online, $this->totalTujuhHari()),
        ];
    }

    /** "2%" (dibulatkan ke bawah); "<1%" bila ada tetapi kurang dari 1%; "0%" bila tidak ada. */
    public static function persenBagian(int $bagian, int $total): string
    {
        if ($bagian <= 0 || $total <= 0) {
            return '0%';
        }

        $persen = intdiv($bagian * 100, $total);

        return $persen < 1 ? '<1%' : $persen.'%';
    }

    // ---------------------------------------------------------------- Analisis stok dan penjualan

    /**
     * Satu baris per barang (tidak termasuk barang yang dihapus), urut dari "cukup untuk" terkecil.
     * Barang tidak laku 7 hari di akhir. Di dalam nilai yang sama: nama.
     *
     * @return Collection<int, array{barang: Barang, nama: string, kategori: string|null, gambar: string|null,
     *     terjual: string, rata: string, sisa: string, cukup: string|null, cukup_hari: int|null, saran: string,
     *     saran_label: string, varian: string, satuan: string}>
     */
    public function analisis(): Collection
    {
        $terjual = $this->itemSejak($this->mulai)
            ->selectRaw('i.barang_id, SUM(i.jumlah) as jumlah')
            ->groupBy('i.barang_id')
            ->pluck('jumlah', 'i.barang_id');

        return $this->semuaBarang()
            ->map(function (Barang $b) use ($terjual) {
                $satuan = $b->satuanJual->nama;
                $jumlah = Jumlah::normal((string) ($terjual[$b->id] ?? '0'));
                $hasil = SaranPesan::hitung($b->stok_jual ?? '0', $jumlah);

                return [
                    'barang' => $b,
                    'nama' => $b->nama,
                    'kategori' => $b->kategori?->nama,
                    'gambar' => $b->gambar_url,
                    'satuan' => $satuan,
                    'terjual' => Jumlah::tampil($jumlah).' '.$satuan,
                    'rata' => self::tampilRata($hasil['rata']).' '.$satuan,
                    'sisa' => Jumlah::tampil($b->stok_jual ?? '0').' '.$satuan,
                    'cukup_hari' => $hasil['cukup'],
                    'cukup' => $hasil['cukup'] === null ? null : $hasil['cukup'].' hari',
                    'saran' => $hasil['saran'],
                    'saran_label' => SaranPesan::label($hasil['saran']),
                    'varian' => SaranPesan::varian($hasil['saran']),
                ];
            })
            ->sort(fn (array $a, array $b) => [$a['cukup_hari'] === null, $a['cukup_hari'] ?? 0, Str::lower($a['nama'])]
                <=> [$b['cukup_hari'] === null, $b['cukup_hari'] ?? 0, Str::lower($b['nama'])])
            ->values();
    }

    // ---------------------------------------------------------------- Penjualan terakhir

    /**
     * Penjualan terbaru (tersimpan dan dibatalkan), dengan sumber kasir atau online.
     *
     * @return Collection<int, array{penjualan: Penjualan, waktu: string, barang: string, oleh: string, online: bool,
     *     total: int, tersimpan: bool}>
     */
    public function penjualanTerakhir(int $batas = self::JUMLAH_TERAKHIR): Collection
    {
        return Penjualan::query()
            ->with(['pencatat', 'item.barang.satuanJual', 'pesanan'])
            ->where('penjualan.toko_id', $this->tokoId)
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->limit($batas)
            ->get()
            ->map(fn (Penjualan $p) => [
                'penjualan' => $p,
                'waktu' => $p->waktu->isSameDay($this->hariIni)
                    ? $p->waktu->format('H.i')
                    : $p->waktu->copy()->locale('id')->translatedFormat('j M').', '.$p->waktu->format('H.i'),
                'barang' => $this->teksBarang($p),
                'oleh' => $p->pencatat?->nama ?? '-',
                'online' => $p->pesanan !== null,
                'total' => (int) $p->total,
                'tersimpan' => $p->tersimpan(),
            ]);
    }

    /** "Beras 2 kg, minyak goreng 1 botol" atau "Pesanan PSN-4T8H: mi instan, gula pasir". */
    private function teksBarang(Penjualan $p): string
    {
        $item = $p->item->filter(fn ($i) => $i->barang !== null)->values();
        $online = $p->pesanan !== null;

        $bagian = $item->take(self::BARANG_PER_BARIS)->map(function ($i, int $k) use ($online) {
            $nama = $online || $k > 0 ? Str::lcfirst($i->barang->nama) : $i->barang->nama;

            return $online ? $nama : $nama.' '.Jumlah::tampil($i->jumlah).' '.($i->barang->satuanJual?->nama ?? '');
        })->implode(', ');

        if ($item->count() > self::BARANG_PER_BARIS) {
            $bagian .= ', dan '.($item->count() - self::BARANG_PER_BARIS).' lainnya';
        }

        return $online ? 'Pesanan '.$p->pesanan->kode.': '.$bagian : $bagian;
    }

    // ---------------------------------------------------------------- Bantuan

    /**
     * Rata-rata per hari untuk tampilan (layar/beranda.md keputusan 2): 1 atau lebih dibulatkan ke bawah ke
     * bilangan bulat ("24 botol"); di bawah 1 dibulatkan ke bawah ke satu desimal ("0,4 botol").
     */
    public static function tampilRata(string $rata): string
    {
        return Jumlah::banding($rata, '1') < 0
            ? Jumlah::tampil(bcadd(Jumlah::normal($rata), '0', 1))
            : Jumlah::tampil(Jumlah::bulatBawah($rata));
    }

    /** Item penjualan tersimpan milik toko ini dari $mulai sampai akhir "hari ini" (join ke penjualan). */
    private function itemSejak(Carbon $mulai)
    {
        return Penjualan::query()
            ->join('item_penjualan as i', 'i.penjualan_id', '=', 'penjualan.id')
            ->where('penjualan.toko_id', $this->tokoId)
            ->where('penjualan.status', Penjualan::TERSIMPAN)
            ->where('penjualan.waktu', '>=', $mulai)
            ->where('penjualan.waktu', '<', $this->besok);
    }

    /** @return Collection<int, Barang> */
    private function semuaBarang(): Collection
    {
        return $this->barang ??= Barang::with(['kategori', 'satuanBeli', 'satuanJual'])
            ->where('barang.toko_id', $this->tokoId)
            ->orderBy('nama')
            ->get();
    }
}
