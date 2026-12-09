<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\Kiriman;
use App\Models\Pemberitahuan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Route;

/**
 * Isi menu per peran (docs/desain/layar/00-kerangka.md "Isi menu") dan nama layar per rute.
 *
 * Pemilik: grup Harian dan Kelola toko. Pekerja: Catat jual, Pesanan online, Sisa stok, Kiriman masuk, Catatan toko,
 * tanpa judul grup dan tanpa lencana stok. Pemasok: Sisa stok, Kirim barang, Riwayat kiriman, Profil pemasok
 * (layar/pemasok-masuk.md, layar/kirim-barang.md), tanpa lencana. Lonceng: jumlah hitungan (pesanan baru, perlu
 * dipesan, kiriman menunggu) dan pemberitahuan tersimpan milik pengguna (layar/pemberitahuan.md).
 * Menu hanya tampilan; rute tetap dijaga middleware peran.
 */
class Menu
{
    /**
     * kunci => [label, rute, ikon Phosphor duotone, pola rute aktif]
     */
    private const ITEM = [
        'beranda' => ['Beranda', 'beranda', 'squares-four', ['beranda']],
        'jual' => ['Catat jual', 'jual', 'receipt', ['jual']],
        'pesanan' => ['Pesanan online', 'pesanan.index', 'shopping-bag', ['pesanan.*']],
        'stok' => ['Sisa stok', 'stok.index', 'package', ['stok.*']],
        'kiriman' => ['Kiriman masuk', 'kiriman-masuk.index', 'truck-trailer', ['kiriman-masuk.*']],
        'barang-masuk' => ['Barang masuk', 'barang-masuk', 'tray-arrow-down', ['barang-masuk', 'barang-masuk.*']],
        'pesan-pemasok' => ['Pesan ke pemasok', 'pesan-pemasok', 'chat-circle-text', ['pesan-pemasok']],
        'rekap' => ['Rekap', 'rekap', 'chart-bar', ['rekap']],
        'barang' => ['Data barang', 'barang.index', 'tag', ['barang.*']],
        'catatan' => ['Catatan toko', 'catatan.index', 'book-open-text', ['catatan.*']],
        'penyesuaian' => ['Retur dan penyesuaian', 'penyesuaian', 'arrow-counter-clockwise', ['penyesuaian', 'penyesuaian.*']],
        'pemasok' => ['Pemasok', 'pemasok', 'truck', ['pemasok', 'pemasok.*']],
        'pengaturan' => ['Pengaturan', 'pengaturan', 'gear-six', ['pengaturan']],
    ];

    /** Menu pemasok. Kuncinya terpisah dari ITEM supaya tidak ikut pilihan "Terkait layar" di Catatan toko. */
    private const ITEM_PEMASOK = [
        'pemasok-stok' => ['Sisa stok', 'pemasok-saya.stok', 'package', ['pemasok-saya.stok']],
        'pemasok-kirim' => ['Kirim barang', 'pemasok-saya.kirim', 'paper-plane-tilt', ['pemasok-saya.kirim', 'pemasok-saya.kirim.ubah']],
        'pemasok-kiriman' => ['Riwayat kiriman', 'pemasok-saya.kiriman', 'truck', ['pemasok-saya.kiriman', 'pemasok-saya.nota', 'pemasok-saya.kirim.show']],
        'pemasok-profil' => ['Profil pemasok', 'pemasok-saya.profil', 'identification-card', ['pemasok-saya.profil']],
    ];

    /** Nama layar untuk rute yang bukan item menu (dipakai halaman 403). */
    private const NAMA_LAYAR = [
        'pesanan.show' => 'Detail pesanan',
        'stok.riwayat' => 'Riwayat',
        'barang-masuk.show' => 'Nota barang masuk',
        'pemasok-saya.nota' => 'Nota kiriman',
        'pemasok-saya.kirim.show' => 'Detail kiriman',
        'pemasok-saya.kirim.ubah' => 'Ubah kiriman',
        'kiriman-masuk.show' => 'Detail kiriman',
        'pemberitahuan' => 'Pemberitahuan',
        'pemasok.akun' => 'Akun masuk pemasok',
        'barang.create' => 'Tambah barang',
        'barang.edit' => 'Ubah barang',
        'catatan.create' => 'Tulis catatan',
        'catatan.edit' => 'Ubah catatan',
        'catatan.show' => 'Catatan toko',
        'pemasok.create' => 'Tambah pemasok',
        'pemasok.edit' => 'Ubah pemasok',
    ];

    private ?array $lencana = null;

    private ?int $belumDibaca = null;

    public function __construct(private readonly Pengguna $pengguna) {}

    /**
     * @return array<int, array{judul: ?string, item: array<int, array<string, mixed>>}>
     */
    public function grup(): array
    {
        if ($this->pengguna->adalahPemasok()) {
            return [['judul' => null, 'item' => $this->susun(array_keys(self::ITEM_PEMASOK), self::ITEM_PEMASOK)]];
        }

        if ($this->pengguna->adalahPekerja()) {
            return [['judul' => null, 'item' => $this->susun(self::MENU_PEKERJA)]];
        }

        return [
            ['judul' => 'Harian', 'item' => $this->susun(['beranda', 'jual', 'pesanan', 'stok', 'kiriman', 'barang-masuk', 'pesan-pemasok', 'rekap'])],
            ['judul' => 'Kelola toko', 'item' => $this->susun(['barang', 'catatan', 'penyesuaian', 'pemasok', 'pengaturan'])],
        ];
    }

    /** Jumlah hitungan untuk lonceng: kiriman menunggu, pesanan baru, dan perlu dipesan (pemilik). */
    public function pemberitahuan(): array
    {
        $lencana = $this->lencana();
        $daftar = [];

        if ($lencana['kiriman'] > 0) {
            $daftar[] = ['teks' => "{$lencana['kiriman']} kiriman menunggu diterima", 'url' => route('kiriman-masuk.index'), 'ikon' => 'truck-trailer'];
        }
        if ($lencana['pesanan'] > 0) {
            $daftar[] = ['teks' => "{$lencana['pesanan']} pesanan online baru", 'url' => route('pesanan.index'), 'ikon' => 'shopping-bag'];
        }
        if ($lencana['stok'] > 0) {
            $daftar[] = ['teks' => "{$lencana['stok']} barang perlu dipesan", 'url' => route('stok.index'), 'ikon' => 'package'];
        }

        return $daftar;
    }

    /** Pemberitahuan tersimpan milik pengguna ini yang belum dibaca (angka di lonceng). */
    public function belumDibaca(): int
    {
        return $this->belumDibaca ??= Pemberitahuan::untuk($this->pengguna)->belumDibaca()->count();
    }

    /**
     * Pemberitahuan tersimpan terbaru untuk daftar di lonceng.
     *
     * @return \Illuminate\Support\Collection<int, Pemberitahuan>
     */
    public function terbaru(int $batas = self::JUMLAH_LONCENG): \Illuminate\Support\Collection
    {
        return Pemberitahuan::untuk($this->pengguna)->latest()->orderByDesc('id')->limit($batas)->get();
    }

    public const JUMLAH_LONCENG = 5;

    /** Item menu pekerja (yang juga boleh dibuka pekerja). */
    private const MENU_PEKERJA = ['jual', 'pesanan', 'stok', 'kiriman', 'catatan'];

    /**
     * Layar yang bisa dipilih sebagai "Terkait layar" di Catatan toko (semua item menu kecuali Catatan toko).
     *
     * @return array<string, string> kunci => label
     */
    public static function layarTerkait(): array
    {
        return collect(self::ITEM)->except('catatan')->map(fn (array $i) => $i[0])->all();
    }

    /** Label, ikon, dan alamat satu layar menurut kuncinya, atau null bila kunci tidak dikenal. */
    public static function layar(?string $kunci): ?array
    {
        if ($kunci === null || ! isset(self::ITEM[$kunci])) {
            return null;
        }
        [$label, $rute, $ikon] = self::ITEM[$kunci];

        return ['kunci' => $kunci, 'label' => $label, 'ikon' => $ikon, 'url' => Route::has($rute) ? route($rute) : null];
    }

    /** Pekerja hanya membuka layar di menunya; pemilik semua. Sama dengan middleware peran di routes/web.php. */
    public static function bolehDibuka(string $kunci, Pengguna $pengguna): bool
    {
        return $pengguna->adalahPemilik() || ($pengguna->adalahPekerja() && in_array($kunci, self::MENU_PEKERJA, true));
    }

    public static function namaLayar(?string $rute): ?string
    {
        if ($rute === null) {
            return null;
        }

        foreach ([...array_values(self::ITEM), ...array_values(self::ITEM_PEMASOK)] as [$label, $ruteItem]) {
            if ($ruteItem === $rute) {
                return $label;
            }
        }

        return self::NAMA_LAYAR[$rute] ?? null;
    }

    /** @param  array<int, string>  $kunci */
    private function susun(array $kunci, array $sumber = self::ITEM): array
    {
        $lencana = $this->lencana();

        return array_map(function (string $k) use ($lencana, $sumber) {
            [$label, $rute, $ikon, $pola] = $sumber[$k];
            $jumlah = $lencana[$k] ?? 0;

            return [
                'kunci' => $k,
                'label' => $label,
                'url' => route($rute),
                'ikon' => $ikon,
                'aktif' => request()->routeIs(...$pola),
                'lencana' => $jumlah > 0 ? $jumlah : null,
                'aria' => match (true) {
                    $jumlah > 0 && $k === 'stok' => "{$label}, {$jumlah} perlu dipesan",
                    $jumlah > 0 && $k === 'pesanan' => "{$label}, {$jumlah} pesanan baru",
                    $jumlah > 0 && $k === 'kiriman' => "{$label}, {$jumlah} menunggu diterima",
                    default => $label,
                },
            ];
        }, $kunci);
    }

    /**
     * Lencana menu. Sisa stok (hanya pemilik): barang yang perlu dipesan, yaitu sisa kurang dari batas pesan
     * atau habis. Pesanan online: pesanan berstatus Baru. Kiriman masuk: kiriman berstatus Dikirim.
     * Query memakai global scope toko.
     *
     * @return array{stok: int, pesanan: int, kiriman: int}
     */
    private function lencana(): array
    {
        if ($this->pengguna->adalahPemasok()) {
            return $this->lencana ??= ['stok' => 0, 'pesanan' => 0, 'kiriman' => 0];
        }

        return $this->lencana ??= [
            'stok' => $this->pengguna->adalahPemilik()
                ? Barang::where(fn ($q) => $q->whereRaw('stok_jual < batas_pesan * isi_per_satuan_beli')->orWhere('stok_jual', '<=', 0))->count()
                : 0,
            'pesanan' => Route::has('pesanan.index') ? Pesanan::where('status', Pesanan::BARU)->count() : 0,
            'kiriman' => Kiriman::where('status', Kiriman::DIKIRIM)->count(),
        ];
    }
}
