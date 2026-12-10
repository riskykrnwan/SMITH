<?php

use App\Http\Controllers\AkunPemasokController;
use App\Http\Controllers\Auth\DaftarController;
use App\Http\Controllers\Auth\MasukController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangMasukController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\CariController;
use App\Http\Controllers\CatatanController;
use App\Http\Controllers\JualController;
use App\Http\Controllers\KirimanMasukController;
use App\Http\Controllers\KirimBarangController;
use App\Http\Controllers\PanduanController;
use App\Http\Controllers\PemasokController;
use App\Http\Controllers\PemasokSayaController;
use App\Http\Controllers\PemberitahuanController;
use App\Http\Controllers\PenyesuaianController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PesanPemasokController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\StrukController;
use App\Http\Controllers\TokoPublikController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Halaman depan (layar/landing.md): tamu melihat Landing; pengguna yang sudah masuk ke halaman awal perannya
// (pemilik Beranda, atau Panduan awal bila belum selesai; pekerja Catat jual).
Route::get('/', fn (Request $request) => $request->user()
    ? redirect($request->user()->halamanAwal())
    : view('landing.index', ['whatsappTim' => PanduanController::urlTim('Halo tim WarungKita, saya ingin bertanya tentang paket Pendampingan.')]))
    ->name('awal');

// Halaman uji tampilan (token dan komponen). Hanya bila APP_ENV=local dan APP_DEBUG=true (tidak terdaftar saat demo).
if (app()->isLocal() && config('app.debug')) {
    Route::view('/_ui', 'dev.ui')->name('dev.ui');
}

/*
| Masuk dan keluar (keamanan.md kontrol 1)
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'create'])->name('masuk');
    Route::post('/masuk', [MasukController::class, 'store'])->name('masuk.kirim');
    Route::get('/daftar', [DaftarController::class, 'create'])->name('daftar');
    Route::post('/daftar', [DaftarController::class, 'store'])->name('daftar.kirim');
});

/*
| Halaman toko publik untuk pelanggan tanpa akun (docs/desain/layar/toko-online.md). Tanpa kerangka aplikasi.
| Kirim pesanan dibatasi 5 pesanan per 10 menit per IP (pembatas "pesanan-online" di AppServiceProvider;
| yang dihitung pesanan yang benar-benar dibuat, lihat KirimPesananRequest).
*/
Route::prefix('/toko/{toko:slug}')->name('toko.')->controller(TokoPublikController::class)->group(function () {
    Route::get('/', 'katalog')->name('katalog');
    Route::post('/keranjang', 'simpanKeranjang')->name('keranjang');
    Route::get('/pesan', 'formPesan')->name('pesan');
    Route::post('/pesan', 'kirim')->name('kirim');
    Route::get('/cek', 'formCek')->name('cek');
    Route::post('/cek', 'cek')->name('cek.kirim');
    Route::get('/pesanan/{kode}', 'status')->where('kode', '[A-Za-z0-9-]{1,20}')->name('status');
});

/*
| Aplikasi. Rute mengikuti docs/desain/layar/00-kerangka.md.
| Setiap layar punya controller sendiri.
*/
// auth.session (AuthenticateSession): sesi dan cookie "tetap masuk" dengan hash kata sandi lama ditolak setelah
// kata sandi diganti, jadi ganti kata sandi mengeluarkan akun itu dari perangkat lain (Pengaturan).
Route::middleware(['auth', 'auth.session', 'aktif'])->group(function () {
    Route::post('/keluar', [MasukController::class, 'destroy'])->name('keluar');

    // Pemberitahuan tersimpan (layar/pemberitahuan.md): semua peran, hanya milik pengguna yang masuk.
    Route::get('/pemberitahuan', [PemberitahuanController::class, 'index'])->name('pemberitahuan');
    Route::post('/pemberitahuan/baca-semua', [PemberitahuanController::class, 'bacaSemua'])->name('pemberitahuan.baca-semua');
    Route::post('/pemberitahuan/{pemberitahuan}/buka', [PemberitahuanController::class, 'buka'])
        ->whereNumber('pemberitahuan')->name('pemberitahuan.buka');

    // Pemasok (docs/desain/layar/pemasok-masuk.md): hanya tiga halaman ini dan Keluar. Data difilter ke pemasoknya
    // sendiri di PemasokSayaController, di atas global scope toko.
    Route::middleware('peran:pemasok')->prefix('/pemasok-saya')->name('pemasok-saya.')
        ->controller(PemasokSayaController::class)->group(function () {
            Route::get('/stok', 'stok')->name('stok');
            Route::get('/kiriman', 'kiriman')->name('kiriman');
            Route::get('/kiriman/{nota}', 'nota')->whereNumber('nota')->name('nota');
            Route::get('/profil', 'profil')->name('profil');
            Route::put('/profil', 'simpanProfil')->name('profil.simpan');
        });

    // Kirim barang (layar/kirim-barang.md): pemasok membuat, mengubah, dan membatalkan kirimannya sendiri.
    Route::middleware('peran:pemasok')->prefix('/pemasok-saya/kirim')->name('pemasok-saya.kirim')
        ->controller(KirimBarangController::class)->group(function () {
            Route::get('/', 'create');
            Route::post('/', 'store')->name('.simpan');
            Route::get('/{kiriman}', 'show')->whereNumber('kiriman')->name('.show');
            Route::get('/{kiriman}/ubah', 'edit')->whereNumber('kiriman')->name('.ubah');
            Route::put('/{kiriman}', 'update')->whereNumber('kiriman')->name('.perbarui');
            Route::post('/{kiriman}/batal', 'batal')->whereNumber('kiriman')->name('.batal');
        });

    // Pemilik dan pekerja. Pemasok ditolak 403 di semua rute ini.
    Route::middleware('peran:pemilik,pekerja')->group(function () {
        // Pencarian di header. Pekerja hanya mendapat barang dan pesanan online (CariService).
        Route::get('/cari', CariController::class)->name('cari');

        // Pemilik dan pekerja: Catat jual, Pesanan online, Sisa stok, Riwayat, Catatan toko (baca).
        Route::get('/jual', [JualController::class, 'index'])->name('jual');
        Route::post('/jual', [JualController::class, 'simpan'])->name('jual.simpan');
        Route::post('/penjualan/{penjualan}/batal', [JualController::class, 'batal'])
            ->whereNumber('penjualan')->name('penjualan.batal');
        Route::get('/penjualan/{penjualan}/struk', [StrukController::class, 'show'])
            ->whereNumber('penjualan')->name('penjualan.struk');
        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/cek', [PesananController::class, 'cek'])->name('pesanan.cek');
        Route::get('/pesanan/{pesanan}', [PesananController::class, 'show'])->whereNumber('pesanan')->name('pesanan.show');
        Route::post('/pesanan/{pesanan}/proses', [PesananController::class, 'proses'])->whereNumber('pesanan')->name('pesanan.proses');
        Route::post('/pesanan/{pesanan}/siap', [PesananController::class, 'siap'])->whereNumber('pesanan')->name('pesanan.siap');
        Route::post('/pesanan/{pesanan}/selesai', [PesananController::class, 'selesai'])->whereNumber('pesanan')->name('pesanan.selesai');
        Route::post('/pesanan/{pesanan}/batal', [PesananController::class, 'batal'])->whereNumber('pesanan')->name('pesanan.batal');
        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
        Route::get('/stok/{barang}', [StokController::class, 'riwayat'])->name('stok.riwayat');
        Route::get('/catatan', [CatatanController::class, 'index'])->name('catatan.index');

        // Kiriman masuk (layar/kiriman-masuk.md): pemilik dan pekerja. Koreksi harga hanya pemilik (TerimaKirimanRequest).
        Route::get('/kiriman-masuk', [KirimanMasukController::class, 'index'])->name('kiriman-masuk.index');
        Route::get('/kiriman-masuk/{kiriman}', [KirimanMasukController::class, 'show'])->whereNumber('kiriman')->name('kiriman-masuk.show');
        Route::post('/kiriman-masuk/{kiriman}/terima', [KirimanMasukController::class, 'terima'])->whereNumber('kiriman')->name('kiriman-masuk.terima');
        Route::post('/kiriman-masuk/{kiriman}/tolak', [KirimanMasukController::class, 'tolak'])->whereNumber('kiriman')->name('kiriman-masuk.tolak');

        // Khusus pemilik. Ditolak 403 di server untuk pekerja.
        Route::middleware('peran:pemilik')->group(function () {
            // Panduan awal (layar/panduan-awal.md): empat langkah untuk pemilik yang baru mendaftar.
            Route::get('/panduan', [PanduanController::class, 'index'])->name('panduan');
            Route::get('/panduan/{langkah}', [PanduanController::class, 'show'])
                ->whereIn('langkah', array_keys(PanduanController::LANGKAH))->name('panduan.langkah');
            Route::post('/panduan/toko', [PanduanController::class, 'simpanToko'])->name('panduan.toko');
            Route::post('/panduan/barang', [PanduanController::class, 'simpanBarang'])->name('panduan.barang');
            Route::post('/panduan/pekerja', [PanduanController::class, 'simpanPekerja'])->name('panduan.pekerja');
            Route::post('/panduan/selesai', [PanduanController::class, 'selesai'])->name('panduan.selesai');

            Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');
            Route::get('/beranda/analisis.csv', [BerandaController::class, 'unduhAnalisis'])->name('beranda.analisis');
            Route::get('/barang-masuk', [BarangMasukController::class, 'index'])->name('barang-masuk');
            Route::post('/barang-masuk', [BarangMasukController::class, 'simpan'])->name('barang-masuk.simpan');
            Route::get('/barang-masuk/{nota}', [BarangMasukController::class, 'show'])->whereNumber('nota')->name('barang-masuk.show');
            Route::get('/pesan-pemasok', [PesanPemasokController::class, 'index'])->name('pesan-pemasok');
            Route::get('/rekap', [RekapController::class, 'index'])->name('rekap');
            Route::get('/rekap/cetak', [RekapController::class, 'cetak'])->name('rekap.cetak');
            Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
            Route::get('/barang/tambah', [BarangController::class, 'create'])->name('barang.create');
            Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
            Route::get('/barang/{barang}/ubah', [BarangController::class, 'edit'])->whereNumber('barang')->name('barang.edit');
            Route::put('/barang/{barang}', [BarangController::class, 'update'])->whereNumber('barang')->name('barang.update');
            Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->whereNumber('barang')->name('barang.destroy');
            Route::get('/penyesuaian', [PenyesuaianController::class, 'index'])->name('penyesuaian');
            Route::post('/penyesuaian', [PenyesuaianController::class, 'simpan'])->name('penyesuaian.simpan');
            Route::get('/pemasok', [PemasokController::class, 'index'])->name('pemasok');
            Route::get('/pemasok/tambah', [PemasokController::class, 'create'])->name('pemasok.create');
            Route::post('/pemasok', [PemasokController::class, 'store'])->name('pemasok.store');
            Route::get('/pemasok/{pemasok}/ubah', [PemasokController::class, 'edit'])->whereNumber('pemasok')->name('pemasok.edit');
            Route::put('/pemasok/{pemasok}', [PemasokController::class, 'update'])->whereNumber('pemasok')->name('pemasok.update');
            Route::delete('/pemasok/{pemasok}', [PemasokController::class, 'destroy'])->whereNumber('pemasok')->name('pemasok.destroy');
            Route::put('/pemasok/{pemasok}/kabari', [PemasokController::class, 'kabari'])->whereNumber('pemasok')->name('pemasok.kabari');
            Route::controller(AkunPemasokController::class)->prefix('/pemasok/{pemasok}/akun')->whereNumber('pemasok')
                ->name('pemasok.akun')->group(function () {
                    Route::get('/', 'edit');
                    Route::post('/', 'store')->name('.simpan');
                    Route::put('/', 'update')->name('.perbarui');
                    Route::put('/status', 'status')->name('.status');
                });
            Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
            Route::get('/pengaturan/profil', [PengaturanController::class, 'editProfil'])->name('pengaturan.profil');
            Route::put('/pengaturan/profil', [PengaturanController::class, 'updateProfil'])->name('pengaturan.profil.simpan');
            Route::put('/pengaturan/pesanan-online', [PengaturanController::class, 'pesananOnline'])->name('pengaturan.pesanan-online');
            Route::get('/pengaturan/pekerja/tambah', [PengaturanController::class, 'createPekerja'])->name('pengaturan.pekerja.tambah');
            Route::post('/pengaturan/pekerja', [PengaturanController::class, 'storePekerja'])->name('pengaturan.pekerja.simpan');
            Route::get('/pengaturan/pekerja/{pengguna}/ubah', [PengaturanController::class, 'editPekerja'])
                ->whereNumber('pengguna')->name('pengaturan.pekerja.ubah');
            Route::put('/pengaturan/pekerja/{pengguna}', [PengaturanController::class, 'updatePekerja'])
                ->whereNumber('pengguna')->name('pengaturan.pekerja.perbarui');
            Route::put('/pengaturan/pekerja/{pengguna}/status', [PengaturanController::class, 'statusPekerja'])
                ->whereNumber('pengguna')->name('pengaturan.pekerja.status');
            Route::get('/pengaturan/akun', [PengaturanController::class, 'editAkun'])->name('pengaturan.akun');
            Route::put('/pengaturan/akun', [PengaturanController::class, 'updateAkun'])->name('pengaturan.akun.simpan');
            Route::get('/pengaturan/kata-sandi', [PengaturanController::class, 'editKataSandi'])->name('pengaturan.kata-sandi');
            Route::put('/pengaturan/kata-sandi', [PengaturanController::class, 'updateKataSandi'])->name('pengaturan.kata-sandi.simpan');
            Route::get('/catatan/tulis', [CatatanController::class, 'create'])->name('catatan.create');
            Route::post('/catatan', [CatatanController::class, 'store'])->name('catatan.store');
            Route::get('/catatan/{pengetahuan}/ubah', [CatatanController::class, 'edit'])
                ->whereNumber('pengetahuan')->name('catatan.edit');
            Route::put('/catatan/{pengetahuan}', [CatatanController::class, 'update'])
                ->whereNumber('pengetahuan')->name('catatan.update');
            Route::delete('/catatan/{pengetahuan}', [CatatanController::class, 'destroy'])
                ->whereNumber('pengetahuan')->name('catatan.destroy');
        });

        // Didaftarkan setelah /catatan/tulis supaya "tulis" tidak dibaca sebagai id.
        Route::get('/catatan/{pengetahuan}', [CatatanController::class, 'show'])
            ->whereNumber('pengetahuan')->name('catatan.show');
    });
});

// Alamat yang tidak ada dijawab 404 lewat grup web, supaya halaman galat tampil di dalam kerangka bila sudah masuk.
Route::fallback(fn () => abort(404));
