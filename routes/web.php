<?php

use App\Http\Controllers\Auth\MasukController;
use App\Http\Controllers\HalamanSementaraController as Sementara;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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
});

/*
| Aplikasi. Rute mengikuti docs/desain/layar/00-kerangka.md.
| Isi sementara (HalamanSementaraController) diganti saat tiap layar dibangun.
*/
Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/keluar', [MasukController::class, 'destroy'])->name('keluar');

    // Pemilik dan pekerja: Catat jual, Pesanan online, Sisa stok, Riwayat, Catatan toko (baca).
    Route::get('/jual', Sementara::class)->defaults('judul', 'Catat jual')->name('jual');
    Route::get('/pesanan', Sementara::class)->defaults('judul', 'Pesanan online')->name('pesanan.index');
    Route::get('/pesanan/{pesanan}', Sementara::class)->defaults('judul', 'Detail pesanan')->name('pesanan.show');
    Route::get('/stok', Sementara::class)->defaults('judul', 'Sisa stok')->name('stok.index');
    Route::get('/stok/{barang}', Sementara::class)->defaults('judul', 'Riwayat')->name('stok.riwayat');
    Route::get('/catatan', Sementara::class)->defaults('judul', 'Catatan toko')->name('catatan.index');

    // Khusus pemilik. Ditolak 403 di server untuk pekerja.
    Route::middleware('peran:pemilik')->group(function () {
        Route::get('/beranda', Sementara::class)->defaults('judul', 'Beranda')->name('beranda');
        Route::get('/barang-masuk', Sementara::class)->defaults('judul', 'Barang masuk')->name('barang-masuk');
        Route::get('/pesan-pemasok', Sementara::class)->defaults('judul', 'Pesan ke pemasok')->name('pesan-pemasok');
        Route::get('/rekap', Sementara::class)->defaults('judul', 'Rekap harian')->name('rekap');
        Route::get('/barang', Sementara::class)->defaults('judul', 'Data barang')->name('barang.index');
        Route::get('/barang/tambah', Sementara::class)->defaults('judul', 'Tambah barang')->name('barang.create');
        Route::get('/barang/{barang}/ubah', Sementara::class)->defaults('judul', 'Ubah barang')->name('barang.edit');
        Route::get('/penyesuaian', Sementara::class)->defaults('judul', 'Retur dan penyesuaian')->name('penyesuaian');
        Route::get('/pemasok', Sementara::class)->defaults('judul', 'Pemasok')->name('pemasok');
        Route::get('/pengaturan', Sementara::class)->defaults('judul', 'Pengaturan')->name('pengaturan');
        Route::get('/catatan/tulis', Sementara::class)->defaults('judul', 'Tulis catatan')->name('catatan.create');
        Route::get('/catatan/{pengetahuan}/ubah', Sementara::class)->defaults('judul', 'Ubah catatan')
            ->whereNumber('pengetahuan')->name('catatan.edit');
    });

    // Didaftarkan setelah /catatan/tulis supaya "tulis" tidak dibaca sebagai id.
    Route::get('/catatan/{pengetahuan}', Sementara::class)->defaults('judul', 'Catatan')
        ->whereNumber('pengetahuan')->name('catatan.show');
});
