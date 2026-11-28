<?php

namespace App\Providers;

use App\Models\Barang;
use App\Models\ItemNotaMasuk;
use App\Models\ItemPenjualan;
use App\Models\Pengetahuan;
use App\Models\Penyesuaian;
use App\Models\Pesanan;
use App\Support\TokoSaatIni;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /** layar/toko-online.md "Perilaku dan validasi". */
    public const PESAN_PESANAN_DIBATASI = 'Terlalu banyak pesanan dari perangkat ini. Coba lagi beberapa menit lagi.';

    public function register(): void
    {
        // Satu nilai per permintaan (dan per job antrean).
        $this->app->scoped(TokoSaatIni::class);
    }

    public function boot(): void
    {
        // riwayat_stok.sumber_tipe memakai nama tabel, bukan nama kelas (database.md).
        Relation::enforceMorphMap([
            'item_penjualan' => ItemPenjualan::class,
            'item_nota_masuk' => ItemNotaMasuk::class,
            'penyesuaian' => Penyesuaian::class,
        ]);

        // Pengikatan model di rute. Query memakai global scope toko, jadi data toko lain menjawab 404.
        Route::model('barang', Barang::class);
        Route::model('pesanan', Pesanan::class);
        Route::model('pengetahuan', Pengetahuan::class);

        // Kata sandi minimal 8 karakter (keamanan.md).
        Password::defaults(fn () => Password::min(8));

        // Kirim pesanan online: 5 pesanan per 10 menit per IP (keamanan.md "Pembatasan percobaan",
        // toko-online.md). Dipakai KirimPesananRequest dan TokoPublikController::kirim: yang dihitung pesanan yang
        // berhasil dibuat, jadi pelanggan yang salah ketik tidak ikut terkunci.
        RateLimiter::for('pesanan-online', fn (Request $request) => Limit::perMinutes(10, 5)->by($request->ip()));
    }
}
