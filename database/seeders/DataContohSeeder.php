<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pemasok;
use App\Models\Pengetahuan;
use App\Models\Pengguna;
use App\Models\Penjualan;
use App\Models\Penyesuaian;
use App\Models\Pesanan;
use App\Models\Satuan;
use App\Models\Toko;
use App\Services\PesananService;
use App\Services\StokService;
use App\Support\Jumlah;
use App\Support\PilihanAwal;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * DATA CONTOH dari docs/desain/data-contoh.md. Bukan data lapangan.
 *
 * Yang dibuat cocok persis (database.md, Keputusan 17): sisa stok kelima barang, penjualan hari ini
 * Rp2.350.000 dalam 62 transaksi, empat penjualan terakhir (10.05 sampai 10.42), dua nota hari ini
 * Rp1.150.000, grafik penjualan 7 hari, paling sering dibeli hari ini, pesanan online (Baru 2, Diproses 1,
 * Siap 1; penjualan online 7 hari Rp312.000). Riwayat minyak goreng dan analisis 7 hari per barang hanya
 * mendekati. Tanggal mengikuti hari seeder dijalankan.
 *
 * Semua perubahan stok lewat StokService, jadi stok_jual dan riwayat_stok konsisten.
 */
class DataContohSeeder extends Seeder
{
    /** Kata sandi bawaan, hanya bila WARUNGKITA_DEMO_PASSWORD kosong di lingkungan local atau testing. */
    public const KATA_SANDI_LOKAL = 'rahasia123';

    /** Panjang paling sedikit untuk WARUNGKITA_DEMO_PASSWORD (config warungkita.demo_password). */
    public const PANJANG_MINIMAL = 12;

    /** Lingkungan yang boleh memakai KATA_SANDI_LOKAL bila WARUNGKITA_DEMO_PASSWORD kosong. */
    private const LINGKUNGAN_LOKAL = ['local', 'testing'];

    private string $kataSandi;

    /** Penjualan 7 hari (hari ke-6 lalu sampai kemarin), dari data-contoh.md bagian Beranda. */
    private const PENJUALAN_HARI_LALU = [6 => 1_900_000, 5 => 2_100_000, 4 => 2_000_000, 3 => 1_750_000, 2 => 2_450_000, 1 => 2_200_000];

    /** Sisa akhir dalam satuan jual (data-contoh.md bagian Barang). */
    private const SISA_AKHIR = ['beras' => 25, 'minyak' => 36, 'gula' => 80, 'mi' => 240, 'air' => 0];

    private StokService $stok;

    private PesananService $pesananService;

    private Carbon $hariIni;

    private Toko $toko;

    private Pengguna $pemilik;

    private Pengguna $kasir;

    private Pengguna $pelayan;

    /** @var array<string, Barang> */
    private array $barang = [];

    /** @var array<string, Pemasok> */
    private array $pemasok = [];

    /** @var array<string, Satuan> */
    private array $satuan = [];

    /** @var array<int, array{waktu: Carbon, urut: int, aksi: Closure}> */
    private array $kejadian = [];

    /** Perubahan stok bersih dari semua kejadian, per barang (satuan jual). */
    private array $perubahanBersih = ['beras' => 0, 'minyak' => 0, 'gula' => 0, 'mi' => 0, 'air' => 0];

    private int $urut = 0;

    public function run(StokService $stok, PesananService $pesananService): void
    {
        // Diperiksa paling awal: bila kata sandi tidak sah, seeder berhenti sebelum membuat akun atau data apa pun.
        $this->kataSandi = self::kataSandi();
        $this->stok = $stok;
        $this->pesananService = $pesananService;
        $this->hariIni = Carbon::today();

        try {
            Carbon::setTestNow($this->hariIni->copy()->subDays(8)->setTime(9, 0));
            $this->buatDataInduk();

            $this->rencanakanHariLalu();
            $this->rencanakanHariIni();
            $this->rencanakanPesananTerbuka();
            $this->rencanakanStokAwal();

            $this->jalankanKejadian();
            $this->buatCatatanToko();
        } finally {
            Carbon::setTestNow();
        }

        $this->periksaHasil();

        $this->command?->info('Data contoh Toko Berkah Jaya dimuat (bukan data lapangan).');
        $this->command?->line('  Masuk sebagai pemilik.berkah-jaya, kasir1.berkah-jaya, pelayan1.berkah-jaya, atau agen-sembako.berkah-jaya (pemasok)');
        // Kata sandi dari WARUNGKITA_DEMO_PASSWORD tidak ditulis ke layar atau log; hanya kata sandi bawaan lokal yang ditampilkan.
        $this->command?->line('  Kata sandi semua akun contoh: '.(filled(config('warungkita.demo_password'))
            ? 'nilai WARUNGKITA_DEMO_PASSWORD di .env'
            : self::KATA_SANDI_LOKAL));
    }

    /**
     * Kata sandi akun contoh dari config warungkita.demo_password (env WARUNGKITA_DEMO_PASSWORD), paling sedikit 12 karakter.
     * Kosong: KATA_SANDI_LOKAL di local dan testing, selain itu berhenti. Terisi tetapi terlalu pendek: berhenti di
     * lingkungan mana pun.
     *
     * @throws RuntimeException dengan pesan yang menjelaskan cara memperbaikinya
     */
    public static function kataSandi(): string
    {
        $nilai = (string) config('warungkita.demo_password');
        $lingkungan = app()->environment();

        if ($nilai === '') {
            if (app()->environment(self::LINGKUNGAN_LOKAL)) {
                return self::KATA_SANDI_LOKAL;
            }

            throw new RuntimeException(
                "Data contoh tidak dimuat: WARUNGKITA_DEMO_PASSWORD belum diisi di .env (lingkungan {$lingkungan}). "
                .'Isi dengan kata sandi paling sedikit '.self::PANJANG_MINIMAL.' karakter untuk akun contoh, '
                .'lalu jalankan php artisan config:clear. Tidak ada akun atau data yang dibuat.'
            );
        }

        if (mb_strlen($nilai) < self::PANJANG_MINIMAL) {
            throw new RuntimeException(
                'Data contoh tidak dimuat: WARUNGKITA_DEMO_PASSWORD terlalu pendek ('.mb_strlen($nilai).' karakter). '
                .'Pakai paling sedikit '.self::PANJANG_MINIMAL.' karakter. Tidak ada akun atau data yang dibuat.'
            );
        }

        return $nilai;
    }

    private function buatDataInduk(): void
    {
        $this->toko = Toko::create([
            'nama' => 'Toko Berkah Jaya',
            'jenis' => 'Kebutuhan harian',
            'lokasi' => 'Pasar Sentral, Blok B no. 12',
            // Disamarkan seperti nomor lain di desain; tombol "Hubungi toko" tidak tampil sampai pemilik mengisi nomor asli.
            'no_whatsapp' => '08xx xxxx xxxx',
            'jam_buka' => '07:00:00',
            'jam_tutup' => '21:00:00',
            'paket' => 'uji_coba',
            'slug' => 'berkah-jaya',
            'terima_pesanan_online' => true,
        ]);
        // Toko contoh sudah disiapkan, jadi Panduan awal tidak muncul lagi (tahap 8).
        $this->toko->forceFill(['panduan_selesai_pada' => now()])->save();

        // Keputusan 1: nama pengguna = <nama pendek>.<slug toko>; pemilik = pemilik.<slug>.
        $akun = fn (string $nama, string $pendek, string $peran, ?string $jabatan) => Pengguna::create([
            'toko_id' => $this->toko->id,
            'nama' => $nama,
            'nama_pengguna' => Pengguna::namaPenggunaUntuk($pendek, $this->toko),
            'kata_sandi' => $this->kataSandi,
            'peran' => $peran,
            'jabatan' => $jabatan,
            'status' => 'aktif',
        ]);

        $this->pemilik = $akun('Pemilik toko', 'pemilik', Pengguna::PEMILIK, null);
        $this->kasir = $akun('kasir1', 'kasir1', Pengguna::PEKERJA, 'Kasir');
        $this->pelayan = $akun('pelayan1', 'pelayan1', Pengguna::PEKERJA, 'Pelayan');

        // Kategori dan satuan awal sama dengan toko yang baru mendaftar (data-contoh.md "Daftar pilihan awal").
        ['kategori' => $kategori, 'satuan' => $this->satuan] = PilihanAwal::isi($this->toko);

        // Nomor contoh berformat sah (tahap 9) supaya tombol "Kirim lewat WhatsApp" di Pesan ke pemasok tampil saat demo.
        // Jelas bukan nomor nyata: 0812 0000 0001 dan 0812 0000 0002. Desain menyamarkannya sebagai "08xx xxxx xxxx".
        $this->pemasok['agen'] = Pemasok::create(['toko_id' => $this->toko->id, 'nama' => 'Agen Sembako Maju', 'no_whatsapp' => '081200000001']);
        $this->pemasok['minuman'] = Pemasok::create(['toko_id' => $this->toko->id, 'nama' => 'Distributor Minuman', 'no_whatsapp' => '081200000002']);

        // Akun pemasok contoh (layar/pemasok-masuk.md): Agen Sembako Maju melihat sisa stok barangnya dan riwayat kirimannya.
        Pengguna::create([
            'toko_id' => $this->toko->id,
            'pemasok_id' => $this->pemasok['agen']->id,
            'nama' => 'Agen Sembako Maju',
            'nama_pengguna' => Pengguna::namaPenggunaUntuk('agen-sembako', $this->toko),
            'kata_sandi' => $this->kataSandi,
            'peran' => Pengguna::PEMASOK,
            'status' => 'aktif',
        ]);

        $data = [
            'beras' => ['Beras', 'Sembako', 'karung', 25, 'kg', 14_000, 2, 'agen'],
            'minyak' => ['Minyak goreng', 'Sembako', 'karton', 12, 'botol', 18_000, 5, 'agen'],
            'gula' => ['Gula pasir', 'Sembako', 'bal', 20, 'bungkus', 17_000, 2, 'agen'],
            'mi' => ['Mi instan', 'Makanan', 'dus', 40, 'bungkus', 3_500, 3, 'agen'],
            'air' => ['Air mineral', 'Minuman', 'dus', 24, 'botol', 4_000, 3, 'minuman'],
        ];

        foreach ($data as $kunci => [$nama, $kat, $satBeli, $isi, $satJual, $harga, $batas, $pemasok]) {
            $this->barang[$kunci] = Barang::create([
                'toko_id' => $this->toko->id,
                'kategori_id' => $kategori[$kat]->id,
                'pemasok_id' => $this->pemasok[$pemasok]->id,
                'satuan_beli_id' => $this->satuan[$satBeli]->id,
                'satuan_jual_id' => $this->satuan[$satJual]->id,
                'nama' => $nama,
                'isi_per_satuan_beli' => $isi,
                'harga_jual' => $harga,
                'batas_pesan' => $batas,
                'tampil_di_kasir' => true,
                'tampil_online' => true,
            ]);
        }
    }

    /**
     * Enam hari lalu. Jumlah penjualan per hari persis PENJUALAN_HARI_LALU.
     * Kemarin: minyak goreng terjual 20 botol dalam 14 transaksi, lalu retur 1 botol bocor pukul 19.30.
     */
    private function rencanakanHariLalu(): void
    {
        // Pesanan online yang selesai di hari lalu; totalnya + PSN-4T8H hari ini = Rp312.000.
        $pesananSelesai = [
            1 => ['PSN-3H6P', '11:20', ['beras' => 5, 'minyak' => 2]],
            3 => ['PSN-9C4V', '14:05', ['mi' => 8, 'gula' => 2, 'air' => 3]],
            5 => ['PSN-6N2B', '09:40', ['beras' => 4, 'gula' => 2, 'air' => 1]],
        ];

        foreach (self::PENJUALAN_HARI_LALU as $hariLalu => $target) {
            $tanggal = $this->hariIni->copy()->subDays($hariLalu);
            $totalPesanan = 0;

            if (isset($pesananSelesai[$hariLalu])) {
                [$kode, $jam, $isi] = $pesananSelesai[$hariLalu];
                $totalPesanan = $this->totalRupiah($isi);
                $this->rencanakanPesananSelesai($kode, $tanggal->copy()->setTimeFromTimeString($jam), $isi, $this->kasir);
            }

            $transaksi = $this->susunTransaksiHariLalu($hariLalu, $target - $totalPesanan);
            $this->jadwalkanPenjualan($transaksi, $tanggal->copy()->setTime(7, 5), $tanggal->copy()->setTime(19, 15), $hariLalu);
        }

        // Hitung gudang mingguan mi instan (+5 bungkus), data-contoh.md bagian Retur dan penyesuaian.
        $this->rencanakan($this->hariIni->copy()->subDays(6)->setTime(6, 45), function () {
            $mi = $this->barang['mi']->fresh();
            $this->stok->simpanPenyesuaian(
                $this->pemilik, $mi->id, Penyesuaian::HITUNG_ULANG, Jumlah::tambah($mi->stok_jual, 5), 'Hitung gudang mingguan',
            );
        });
        $this->perubahanBersih['mi'] += 5;

        // Retur minyak goreng kemarin 19.30, botol bocor.
        $this->rencanakan($this->hariIni->copy()->subDay()->setTime(19, 30), fn () => $this->stok->simpanPenyesuaian(
            $this->pemilik, $this->barang['minyak']->id, Penyesuaian::RETUR, 1, 'Botol bocor',
        ));
        $this->perubahanBersih['minyak'] -= 1;

        // Pesanan dibatalkan dua hari lalu (mengisi kolom alasan_batal).
        $kemarinLusa = $this->hariIni->copy()->subDays(2);
        $this->rencanakan($kemarinLusa->copy()->setTime(15, 0), fn () => $this->buatPesanan('PSN-1X7Z', ['mi' => 10, 'air' => 6]));
        $this->rencanakan($kemarinLusa->copy()->setTime(15, 30), fn () => $this->pesananService->batalkan(
            $this->cariPesanan('PSN-1X7Z'), $this->pemilik, 'Pelanggan tidak jadi memesan (contoh)',
        ));
    }

    /**
     * Baris penjualan satu hari lalu, dengan jumlah yang disetel supaya totalnya persis $target.
     *
     * @return array<int, array<string, int>> daftar transaksi, tiap transaksi: kunci barang => jumlah
     */
    private function susunTransaksiHariLalu(int $hariLalu, int $target): array
    {
        $bawaan = ['mi' => [22, 5], 'air' => [17, 4], 'beras' => [14, 3], 'minyak' => [12, 2], 'gula' => [9, 2]];

        $baris = [];
        foreach ($bawaan as $kunci => [$banyak, $jumlah]) {
            $baris[$kunci] = array_fill(0, $banyak, $jumlah);
        }

        if ($hariLalu === 1) {
            // 13 baris + 1 pesanan online (2 botol) = 14 transaksi, 20 botol.
            $baris['minyak'] = [2, 2, 2, 2, 2, 1, 1, 1, 1, 1, 1, 1, 1];
        }

        $selisih = $target - $this->totalBaris($baris);
        $kgBeras = intdiv($selisih, 14_000);
        [$tambahMi, $tambahAir] = $this->pecahSelisih($selisih - $kgBeras * 14_000);

        $this->sebar($baris['beras'], $kgBeras);
        $this->sebar($baris['mi'], $tambahMi);
        $this->sebar($baris['air'], $tambahAir);

        if ($this->totalBaris($baris) !== $target) {
            throw new RuntimeException("Total penjualan hari ke-{$hariLalu} tidak cocok.");
        }

        // Sepuluh transaksi berisi beras dan minyak goreng sekaligus, sisanya satu barang.
        $transaksi = [];
        $pasangan = min(10, count($baris['beras']), count($baris['minyak']));
        for ($i = 0; $i < $pasangan; $i++) {
            $transaksi[] = ['beras' => $baris['beras'][$i], 'minyak' => $baris['minyak'][$i]];
        }
        foreach ($baris as $kunci => $daftar) {
            $mulai = in_array($kunci, ['beras', 'minyak'], true) ? $pasangan : 0;
            foreach (array_slice($daftar, $mulai) as $jumlah) {
                $transaksi[] = [$kunci => $jumlah];
            }
        }

        mt_srand(2026 + $hariLalu);
        shuffle($transaksi);

        return $transaksi;
    }

    /**
     * Hari ini. Persis data-contoh.md: 62 penjualan tersimpan Rp2.350.000, 1 dibatalkan (10.18),
     * dua nota masuk pagi (Rp975.000 + Rp175.000), paling sering dibeli: mi instan 24, air mineral 18, beras 15.
     */
    private function rencanakanHariIni(): void
    {
        $jam = fn (string $j) => $this->hariIni->copy()->setTimeFromTimeString($j);

        // Dua nota, satu per pemasok (data-contoh.md: "2 nota dari 2 pemasok").
        $this->rencanakan($jam('07:05'), fn () => $this->stok->simpanBarangMasuk(
            $this->pemilik, $this->pemasok['agen']->id, $this->hariIni->toDateString(), null,
            [['barang_id' => $this->barang['minyak']->id, 'satuan_id' => $this->satuan['karton']->id, 'jumlah' => 5, 'harga_satuan' => 195_000]],
        ));
        $this->rencanakan($jam('07:08'), fn () => $this->stok->simpanBarangMasuk(
            $this->pemilik, $this->pemasok['minuman']->id, $this->hariIni->toDateString(), null,
            [['barang_id' => $this->barang['air']->id, 'satuan_id' => $this->satuan['dus']->id, 'jumlah' => 5, 'harga_satuan' => 35_000]],
        ));
        $this->perubahanBersih['minyak'] += 60;
        $this->perubahanBersih['air'] += 120;

        // 07.12 sampai 08.12: delapan transaksi beras + minyak goreng (minyak 21 botol), supaya sisa minyak
        // 39 -> 37 (08.15) -> 36 (10.42) seperti Riwayat.
        $minyak = [3, 3, 3, 3, 3, 2, 2, 2];
        $pagi = [];
        foreach ($minyak as $i => $botol) {
            $pagi[] = ['beras' => 3, 'minyak' => $botol];
        }
        $this->jadwalkanPenjualan($pagi, $jam('07:12'), $jam('08:12'), 0);

        // Sisanya sampai 10.03: air mineral 18 transaksi (120 botol, habis), beras 6, gula 6, mi instan 22.
        $sisa = [];
        foreach ([7, 7, 7, 7, 7, 7, 7, 7, 7, 7, 7, 7, 6, 6, 6, 6, 6, 6] as $botol) {
            $sisa[] = ['air' => $botol];
        }
        foreach (array_fill(0, 6, 3) as $kg) {
            $sisa[] = ['beras' => $kg];
        }
        $gula = [2, 2, 2, 2, 2, 3];
        $mi = [...array_fill(0, 20, 7), 6, 5];
        for ($i = 0; $i < 3; $i++) {
            $sisa[] = ['gula' => $gula[$i], 'mi' => $mi[$i]];
        }
        for ($i = 3; $i < 6; $i++) {
            $sisa[] = ['gula' => $gula[$i]];
        }
        for ($i = 3; $i < 22; $i++) {
            $sisa[] = ['mi' => $mi[$i]];
        }
        mt_srand(2026);
        shuffle($sisa);
        $this->jadwalkanPenjualan($sisa, $jam('08:17'), $jam('10:03'), 0);

        // Kejadian bernama dari data-contoh.md.
        $this->rencanakanJual($jam('08:15'), $this->pelayan, ['minyak' => 2]);
        $this->rencanakanPesananSelesai('PSN-4T8H', $jam('09:55'), ['mi' => 6, 'gula' => 1], $this->kasir);
        $this->rencanakanJual($jam('10:05'), $this->pelayan, ['gula' => 1]);

        // 10.18: air mineral sudah habis, kasir tetap mencatat (Keputusan 3), lalu membatalkannya.
        $this->rencanakan($jam('10:18'), function () {
            $this->penjualanSalah = $this->stok->simpanPenjualan(
                $this->kasir, [['barang_id' => $this->barang['air']->id, 'jumlah' => 2]], tetapCatat: true,
            );
        });
        $this->rencanakan($jam('10:20'), fn () => $this->stok->batalkanPenjualan($this->penjualanSalah, $this->kasir));

        $this->rencanakanJual($jam('10:31'), $this->pelayan, ['mi' => 5]);
        $this->rencanakanJual($jam('10:42'), $this->kasir, ['beras' => 2, 'minyak' => 1]);
    }

    private ?Penjualan $penjualanSalah = null;

    /** Pesanan yang masih berjalan hari ini: Baru 2, Diproses 1, Siap 1. */
    private function rencanakanPesananTerbuka(): void
    {
        $jam = fn (string $j) => $this->hariIni->copy()->setTimeFromTimeString($j);

        $this->rencanakan($jam('08:40'), fn () => $this->buatPesanan('PSN-5R7W', ['mi' => 4, 'gula' => 2]));
        $this->rencanakan($jam('08:50'), fn () => $this->pesananService->proses($this->cariPesanan('PSN-5R7W'), $this->kasir));
        $this->rencanakan($jam('09:35'), fn () => $this->pesananService->tandaiSiap($this->cariPesanan('PSN-5R7W'), $this->kasir));

        $this->rencanakan($jam('09:10'), fn () => $this->buatPesanan('PSN-8K2D', ['beras' => 3, 'minyak' => 1]));
        $this->rencanakan($jam('09:25'), fn () => $this->pesananService->proses($this->cariPesanan('PSN-8K2D'), $this->pelayan));

        $this->rencanakan($jam('10:21'), fn () => $this->buatPesanan('PSN-2M9Q', ['mi' => 6, 'gula' => 1], 'Pak Dedi'));
        $this->rencanakan($jam('10:48'), fn () => $this->buatPesanan(
            'PSN-7F3K', ['beras' => 5, 'minyak' => 2, 'gula' => 1], 'Ibu Rina', '08xx xxxx 4410',
            'antar', 'Pasar Sentral, Blok C no. 3', 'Antar sebelum jam 12, ya.',
        ));
    }

    /**
     * Stok awal (8 hari lalu) dihitung mundur dari sisa akhir, ditulis sebagai penyesuaian hitung_ulang
     * (database.md bagian Seeder).
     */
    private function rencanakanStokAwal(): void
    {
        foreach (self::SISA_AKHIR as $kunci => $akhir) {
            $awal = $akhir - $this->perubahanBersih[$kunci];

            $this->rencanakan($this->hariIni->copy()->subDays(7)->setTime(18, 0), fn () => $this->stok->simpanPenyesuaian(
                $this->pemilik, $this->barang[$kunci]->id, Penyesuaian::HITUNG_ULANG, $awal, 'Stok awal (data contoh)',
            ), urutDulu: true);
        }
    }

    private function jalankanKejadian(): void
    {
        usort($this->kejadian, fn ($a, $b) => [$a['waktu']->getTimestamp(), $a['urut']] <=> [$b['waktu']->getTimestamp(), $b['urut']]);

        foreach ($this->kejadian as $kejadian) {
            Carbon::setTestNow($kejadian['waktu']);
            ($kejadian['aksi'])();
        }
    }

    /**
     * @param  array<int, array<string, int>>  $transaksi
     */
    private function jadwalkanPenjualan(array $transaksi, Carbon $mulai, Carbon $selesai, int $hariLalu): void
    {
        $banyak = count($transaksi);
        $jarak = intdiv($selesai->getTimestamp() - $mulai->getTimestamp(), max($banyak - 1, 1));

        foreach ($transaksi as $i => $isi) {
            $oleh = match (true) {
                $hariLalu > 0 && $i % 7 === 6 => $this->pemilik,
                $i % 2 === 0 => $this->kasir,
                default => $this->pelayan,
            };

            $this->rencanakanJual($mulai->copy()->addSeconds($jarak * $i), $oleh, $isi);
        }
    }

    /** @param  array<string, int>  $isi */
    private function rencanakanJual(Carbon $waktu, Pengguna $oleh, array $isi): void
    {
        foreach ($isi as $kunci => $jumlah) {
            $this->perubahanBersih[$kunci] -= $jumlah;
        }

        $this->rencanakan($waktu, fn () => $this->stok->simpanPenjualan($oleh, $this->baris($isi)));
    }

    /** @param  array<string, int>  $isi */
    private function rencanakanPesananSelesai(string $kode, Carbon $selesai, array $isi, Pengguna $oleh): void
    {
        foreach ($isi as $kunci => $jumlah) {
            $this->perubahanBersih[$kunci] -= $jumlah;
        }

        $this->rencanakan($selesai->copy()->subMinutes(90), fn () => $this->buatPesanan($kode, $isi));
        $this->rencanakan($selesai->copy()->subMinutes(60), fn () => $this->pesananService->proses($this->cariPesanan($kode), $this->pelayan));
        $this->rencanakan($selesai->copy()->subMinutes(20), fn () => $this->pesananService->tandaiSiap($this->cariPesanan($kode), $this->pelayan));
        $this->rencanakan($selesai, fn () => $this->pesananService->selesaikan($this->cariPesanan($kode), $oleh));
    }

    private function rencanakan(Carbon $waktu, Closure $aksi, bool $urutDulu = false): void
    {
        $this->kejadian[] = ['waktu' => $waktu, 'urut' => $urutDulu ? -1000 + $this->urut++ : $this->urut++, 'aksi' => $aksi];
    }

    /**
     * Pesanan online contoh. Dibuat langsung (halaman toko publik belum ada); stok tidak berubah.
     *
     * @param  array<string, int>  $isi
     */
    private function buatPesanan(
        string $kode,
        array $isi,
        string $nama = 'Pelanggan (contoh)',
        string $noHp = '08xx xxxx xxxx',
        string $cara = 'ambil',
        ?string $alamat = null,
        ?string $catatan = null,
    ): Pesanan {
        $pesanan = Pesanan::create([
            'toko_id' => $this->toko->id,
            'kode' => $kode,
            'nama_pelanggan' => $nama,
            'no_hp' => $noHp,
            'cara_terima' => $cara,
            'alamat_antar' => $alamat,
            'catatan' => $catatan,
            'status' => Pesanan::BARU,
            'total' => $this->totalRupiah($isi),
        ]);

        foreach ($isi as $kunci => $jumlah) {
            $barang = $this->barang[$kunci];
            ItemPesanan::create([
                'pesanan_id' => $pesanan->id,
                'barang_id' => $barang->id,
                'jumlah' => $jumlah,
                'harga_satuan' => $barang->harga_jual,
                'subtotal' => $jumlah * $barang->harga_jual,
            ]);
        }

        return $pesanan;
    }

    private function cariPesanan(string $kode): Pesanan
    {
        return Pesanan::where('toko_id', $this->toko->id)->where('kode', $kode)->firstOrFail();
    }

    /** Catatan toko (data-contoh.md bagian Catatan toko). Isi lengkap hanya untuk SOP pertama. */
    private function buatCatatanToko(): void
    {
        $catatan = [
            ['sop', 'Stok', 'Menerima barang dari pemasok', 'barang-masuk', 4, implode("\n", [
                'Dipakai setiap kali barang datang dari pemasok, supaya sisa stok di WarungKita sama dengan barang di rak.',
                '1. Cocokkan nama pemasok dan barang di nota dengan barang yang datang.',
                '2. Hitung jumlah per satuan beli (karton, dus, karung). Pisahkan barang yang rusak atau bocor.',
                '3. Buka Barang masuk, salin isi nota. Stok bertambah otomatis dalam satuan jual.',
                '4. Barang rusak jangan ikut dicatat masuk. Catat di Retur dan penyesuaian, lalu kabari pemasok.',
                '5. Simpan nota kertas di map nota bulan berjalan.',
            ])],
            ['sop', 'Stok', 'Hitung ulang stok mingguan', 'penyesuaian', 7,
                'Catatan contoh. Setiap Senin pagi hitung barang di rak dan gudang, lalu catat hasilnya di Retur dan penyesuaian dengan pilihan Hitung ulang.'],
            ['sop', 'Pemasok', 'Retur barang rusak ke pemasok', 'penyesuaian', 9,
                'Catatan contoh. Pisahkan barang rusak, catat sebagai Retur di Retur dan penyesuaian, lalu kabari pemasok lewat WhatsApp.'],
            ['sop', 'Pesanan online', 'Memproses pesanan online', 'pesanan', 2,
                'Catatan contoh. Buka Pesanan online, siapkan barang, lalu tandai Siap. Setelah pelanggan menerima dan membayar, tandai Selesai.'],
            ['faq', 'Kasir', 'Pembeli minta barang yang tercatat habis', 'jual', 5,
                'Catatan contoh. Cek rak dulu. Bila barangnya ada, tetap catat penjualan lalu kabari pemilik supaya stok dihitung ulang.'],
            ['faq', 'Kasir', 'Salah mencatat penjualan', 'jual', 6,
                'Catatan contoh. Batalkan penjualan itu pada hari yang sama, lalu catat ulang dengan jumlah yang benar.'],
        ];

        foreach ($catatan as [$jenis, $kategori, $judul, $layar, $hariLalu, $isi]) {
            Carbon::setTestNow($this->hariIni->copy()->subDays($hariLalu)->setTime(16, 0));
            Pengetahuan::create([
                'toko_id' => $this->toko->id,
                'jenis' => $jenis,
                'kategori' => $kategori,
                'judul' => $judul,
                'isi' => $isi,
                'terkait_layar' => $layar,
                'dibuat_oleh' => $this->pemilik->id,
            ]);
        }
    }

    /** Pemeriksaan akhir: seeder gagal keras bila angka utama tidak cocok dengan data-contoh.md. */
    private function periksaHasil(): void
    {
        foreach (self::SISA_AKHIR as $kunci => $akhir) {
            $stok = $this->barang[$kunci]->fresh()->stok_jual;
            if (Jumlah::banding($stok, $akhir) !== 0) {
                throw new RuntimeException("Sisa {$kunci} {$stok}, seharusnya {$akhir}.");
            }
        }

        $hariIni = Penjualan::where('toko_id', $this->toko->id)
            ->where('status', 'tersimpan')
            ->whereBetween('waktu', [$this->hariIni, $this->hariIni->copy()->endOfDay()]);

        if ((int) (clone $hariIni)->sum('total') !== 2_350_000 || (clone $hariIni)->count() !== 62) {
            throw new RuntimeException('Penjualan hari ini tidak sama dengan Rp2.350.000 dalam 62 transaksi.');
        }
    }

    /**
     * @param  array<string, int>  $isi
     * @return array<int, array{barang_id:int, jumlah:int}>
     */
    private function baris(array $isi): array
    {
        $hasil = [];
        foreach ($isi as $kunci => $jumlah) {
            $hasil[] = ['barang_id' => $this->barang[$kunci]->id, 'jumlah' => $jumlah];
        }

        return $hasil;
    }

    /** @param  array<string, int>  $isi */
    private function totalRupiah(array $isi): int
    {
        $total = 0;
        foreach ($isi as $kunci => $jumlah) {
            $total += $jumlah * $this->barang[$kunci]->harga_jual;
        }

        return $total;
    }

    /** @param  array<string, array<int, int>>  $baris */
    private function totalBaris(array $baris): int
    {
        $total = 0;
        foreach ($baris as $kunci => $daftar) {
            $total += array_sum($daftar) * $this->barang[$kunci]->harga_jual;
        }

        return $total;
    }

    /**
     * Pecah sisa rupiah (kelipatan 500) menjadi tambahan mi instan (Rp3.500) dan air mineral (Rp4.000).
     *
     * @return array{0:int, 1:int}
     */
    private function pecahSelisih(int $rupiah): array
    {
        $terbaik = null;
        for ($mi = -40; $mi <= 40; $mi++) {
            $sisa = $rupiah - $mi * 3_500;
            if ($sisa % 4_000 === 0) {
                $air = intdiv($sisa, 4_000);
                if ($terbaik === null || abs($mi) + abs($air) < abs($terbaik[0]) + abs($terbaik[1])) {
                    $terbaik = [$mi, $air];
                }
            }
        }

        return $terbaik ?? throw new RuntimeException("Selisih Rp{$rupiah} tidak bisa dipecah.");
    }

    /**
     * Tambah atau kurangi $n satuan secara bergiliran ke daftar jumlah, tiap baris paling sedikit 1.
     *
     * @param  array<int, int>  $daftar
     */
    private function sebar(array &$daftar, int $n): void
    {
        $arah = $n <=> 0;
        $i = 0;
        $gagal = 0;

        while ($n !== 0) {
            $indeks = $i % count($daftar);
            if ($daftar[$indeks] + $arah >= 1) {
                $daftar[$indeks] += $arah;
                $n -= $arah;
                $gagal = 0;
            } elseif (++$gagal > count($daftar)) {
                throw new RuntimeException('Jumlah penjualan contoh tidak bisa dikurangi lagi.');
            }
            $i++;
        }
    }
}
