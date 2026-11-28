<?php

use App\Http\Controllers\Auth\DaftarController;
use App\Http\Controllers\Auth\MasukController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangMasukController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\HalamanSementaraController as Sementara;
use App\Http\Controllers\JualController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\StokController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Sampai layar Landing dibangun: tamu ke halaman masuk, pengguna yang sudah masuk ke halaman awal perannya
// (pemilik Beranda, pekerja Catat jual).
Route::get('/', fn (Request $request) => $request->user()
    ? redirect($request->user()->halamanAwal())
    : redirect()->route('masuk'))->name('awal');

// Halaman uji tampilan (token dan komponen). Hanya di lingkungan lokal.
if (app()->isLocal()) {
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
| Aplikasi. Rute mengikuti docs/desain/layar/00-kerangka.md.
| Isi sementara (HalamanSementaraController) diganti saat tiap layar dibangun.
*/
Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/keluar', [MasukController::class, 'destroy'])->name('keluar');

    // Pemilik dan pekerja: Catat jual, Pesanan online, Sisa stok, Riwayat, Catatan toko (baca).
    Route::get('/jual', [JualController::class, 'index'])->name('jual');
    Route::post('/jual', [JualController::class, 'simpan'])->name('jual.simpan');
    Route::post('/penjualan/{penjualan}/batal', [JualController::class, 'batal'])
        ->whereNumber('penjualan')->name('penjualan.batal');
    Route::get('/pesanan', Sementara::class)->name('pesanan.index');
    Route::get('/pesanan/{pesanan}', Sementara::class)->name('pesanan.show');
    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    Route::get('/stok/{barang}', [StokController::class, 'riwayat'])->name('stok.riwayat');
    Route::get('/catatan', Sementara::class)->name('catatan.index');

    // Khusus pemilik. Ditolak 403 di server untuk pekerja.
    Route::middleware('peran:pemilik')->group(function () {
        Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');
        Route::get('/beranda/analisis.csv', [BerandaController::class, 'unduhAnalisis'])->name('beranda.analisis');
        Route::get('/barang-masuk', [BarangMasukController::class, 'index'])->name('barang-masuk');
        Route::post('/barang-masuk', [BarangMasukController::class, 'simpan'])->name('barang-masuk.simpan');
        Route::get('/pesan-pemasok', Sementara::class)->name('pesan-pemasok');
        Route::get('/rekap', [RekapController::class, 'index'])->name('rekap');
        Route::get('/rekap/cetak', [RekapController::class, 'cetak'])->name('rekap.cetak');
        Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
        Route::get('/barang/tambah', [BarangController::class, 'create'])->name('barang.create');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::get('/barang/{barang}/ubah', [BarangController::class, 'edit'])->whereNumber('barang')->name('barang.edit');
        Route::put('/barang/{barang}', [BarangController::class, 'update'])->whereNumber('barang')->name('barang.update');
        Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->whereNumber('barang')->name('barang.destroy');
        Route::get('/penyesuaian', Sementara::class)->name('penyesuaian');
        Route::get('/pemasok', Sementara::class)->name('pemasok');
        Route::get('/pengaturan', Sementara::class)->name('pengaturan');
        Route::get('/catatan/tulis', Sementara::class)->name('catatan.create');
        Route::get('/catatan/{pengetahuan}/ubah', Sementara::class)
            ->whereNumber('pengetahuan')->name('catatan.edit');
    });

    // Didaftarkan setelah /catatan/tulis supaya "tulis" tidak dibaca sebagai id.
    Route::get('/catatan/{pengetahuan}', Sementara::class)
        ->whereNumber('pengetahuan')->name('catatan.show');
});

// Alamat yang tidak ada dijawab 404 lewat grup web, supaya halaman galat tampil di dalam kerangka bila sudah masuk.
Route::fallback(fn () => abort(404));
