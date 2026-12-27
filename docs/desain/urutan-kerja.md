# Urutan kerja dengan Claude Code

Prinsip: satu tahap satu sesi atau satu prompt, satu layar per prompt, dan setiap tahap diakhiri pemeriksaan dengan screenshot. Hasilnya mirip desain karena Claude Code membandingkan gambar, bukan menebak dari kata-kata.

## Tahap 0: siapkan proyek di komputer (sekali)

Cara utama: **VS Code + ekstensi Claude Code** di komputer sendiri (Windows, Laragon, PowerShell). GitHub tidak wajib; `git` lokal sudah cukup sebagai tombol "undo" antar layar.

1. **Prasyarat.** Laragon (PHP 8.2 atau lebih baru, Composer, MySQL, Node), VS Code, dan Git. Cek di PowerShell:
   ```
   php -v
   composer -V
   node -v
   git --version
   ```
   Bila ada yang belum terpasang, pasang dulu (Laragon sudah membawa PHP, Composer, MySQL, dan Node bila memilih edisi Full).
2. **Buat proyek Laravel.** Di folder `www` Laragon:
   ```
   composer create-project laravel/laravel smith
   ```
3. **Salin paket ini ke root proyek** (folder yang berisi `composer.json`): `CLAUDE.md` dan folder `docs/`. Jangan memasukkannya ke subfolder. Susunan akhirnya:
   ```
   smith/
   ├── CLAUDE.md
   ├── docs/desain/ (token.md, komponen.md, database.md, layar/, screenshot/, aset/, sumber-canvas/ ...)
   ├── app/  resources/  routes/  ...
   ```
4. **Siapkan database.** Di Laragon, jalankan MySQL, buat database `smith` (HeidiSQL atau `mysql`), lalu isi `.env`: `DB_CONNECTION=mysql`, `DB_DATABASE=smith`, `DB_USERNAME=root`, `DB_PASSWORD=` (kosong bila bawaan Laragon). Pakai MySQL, bukan SQLite, karena alur stok memakai penguncian baris (`lockForUpdate`) yang tidak berlaku di SQLite.
5. **Git lokal.** `git init`, `git add .`, `git commit -m "Dasar proyek WarungKita"`. Setelah itu commit setiap selesai satu layar. Bila hasil sebuah layar berantakan, `git restore .` atau `git reset --hard` mengembalikannya.
6. **Buka di VS Code.** `code .` di folder `smith`, pasang ekstensi **Claude Code** (anthropic.claude-code), masuk dengan akun Claude, lalu mulai sesi baru. `CLAUDE.md` terbaca otomatis. Di panel Claude Code, gunakan mode rencana (plan) untuk tahap besar supaya rencananya bisa Anda setujui dulu.
7. **Pemeriksaan lingkungan di sesi pertama:**
   ```
   Periksa lingkungan: php -v, composer -V, node -v, koneksi database di .env (php artisan migrate:status),
   dan pasang Playwright (npm i -D @playwright/test, lalu npx playwright install chromium).
   Laporkan apa yang gagal dan jangan lanjut ke tahap berikutnya.
   ```

Opsional: bila nanti ingin memakai claude.ai/code (web) atau berbagi kode, buat repositori GitHub privat dan push dari folder yang sama. Tidak diperlukan untuk bekerja di VS Code.

Catatan Windows: bila `npx playwright` gagal karena kebijakan PowerShell, jalankan `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned` sekali. Jalankan server lewat Laragon (`smith.test`) atau `php artisan serve`; pilih satu dan beri tahu Claude Code alamatnya untuk screenshot.

## Tahap 1: token dan dasar tampilan

```
Baca CLAUDE.md, docs/desain/README.md, docs/desain/token.md, dan docs/desain/komponen.md.
Siapkan dasar tampilan proyek: pasang bootstrap, sass, @popperjs/core, @fontsource/plus-jakarta-sans,
dan @phosphor-icons/web lewat npm; atur Vite untuk Sass; buat resources/sass/app.scss yang menimpa
variabel Bootstrap sesuai token.md (warna, font, radius, tinggi input). Buat halaman uji /_ui
yang menampilkan palet, skala huruf, semua varian badge dan tombol, serta contoh ikon duotone.
Jalankan Playwright, screenshot /_ui di lebar 1280, dan tunjukkan hasilnya. Jangan membuat layar aplikasi dulu.
```

## Tahap 2: data, peran, dan masuk

```
Baca CLAUDE.md bagian "Aturan peran" dan "Aturan logika stok", docs/desain/database.md (skema 15 tabel, ERD,
alur transaksi), dan docs/desain/data-contoh.md.
Buat migrasi, model (dengan protected $table), dan seeder persis sesuai database.md. Buat StokService yang
menjalankan alur simpan penjualan, batalkan penjualan, barang masuk, dan penyesuaian dalam satu transaksi.
Bagian "Keputusan" di database.md: yang bertanda DIPUTUSKAN ikuti persis; yang masih terbuka, tanyakan ke saya dulu, jangan mengarang.
Seeder memakai data contoh di data-contoh.md.
Pasang autentikasi sederhana (masuk dengan nama pengguna atau nomor HP) dan middleware peran:
pekerja hanya boleh membuka Catat jual, Sisa stok, dan Riwayat. Tulis feature test untuk aturan peran
dan untuk perhitungan sisa stok (satuan beli ke satuan jual). Belum perlu tampilan.
```

## Tahap 3: kerangka aplikasi

```
Bangun kerangka aplikasi sesuai docs/desain/layar/00-kerangka.md dan screenshot App.png, MenuLaptopCiut.png,
MenuTabletBuka.png, MenuHPBuka.png, MenuPekerjaHPBuka.png: sidebar yang bisa diciutkan, rel di tablet,
laci di HP dan tablet, top bar, menu avatar, dan menu berbeda untuk pemilik dan pekerja.
Satu layout Blade, tiga tata letak lewat breakpoint (HP < 700, tablet < 1180, laptop >= 1180).
Isi halaman sementara berupa judul dan subjudul tiap layar. Setelah selesai, screenshot di lebar 390, 1024, 1280
(sebagai pemilik dan sebagai pekerja), bandingkan dengan screenshot acuan, sebutkan perbedaannya, perbaiki.
```

## Tahap 4: komponen Blade

```
Buat komponen Blade dari docs/desain/komponen.md: x-card, x-stat, x-badge, x-button, x-field, x-note,
x-combobox (bisa tumbuh, lengkap dengan perilaku keyboard), x-segmented, x-chip, x-tabel, x-modal.
Tambahkan semuanya ke halaman /_ui. Screenshot /_ui di tiga lebar dan bandingkan dengan komponen yang tampil
di screenshot layar. Combobox: uji mengetik "sisir" di satuan dan memilih "Tambah satuan".
```

## Tahap 5: layar, satu per satu

Urutan yang disarankan: Catat jual, Sisa stok, Riwayat, Beranda, Barang masuk, Pesan ke pemasok, Rekap harian, Data barang dan Tambah barang, Retur dan penyesuaian, Pemasok, Pengaturan.

Templat prompt (ganti nama layar):

```
Bangun layar Sisa stok untuk pemilik dan pekerja.
Acuan: docs/desain/layar/stok.md; screenshot docs/desain/screenshot/StokHP.png, StokTablet.png,
StokLaptop.png, StokPekerjaHP.png. Pakai komponen Blade yang sudah ada dan data dari database (seeder).
Setelah selesai, jalankan Playwright: screenshot layar ini di lebar 390, 1024, dan 1280 sebagai pemilik,
dan 390 sebagai pekerja. Bandingkan satu per satu dengan screenshot acuan, tulis daftar perbedaannya
(tata letak, jarak, warna, teks, ikon), lalu perbaiki sampai mirip. Jangan mengubah token atau layar lain.
```

Setelah tiap layar: periksa hasilnya sendiri di browser, lihat diff di VS Code, `git commit`, lalu layar berikutnya.

## Tahap 5b: keamanan (tugas MIS 8)

```
Baca docs/desain/keamanan.md dan docs/desain/layar/keamanan.md, lihat screenshot baru/MasukTerkunciHP.png,
baru/AksesDitolakLaptop.png, baru/SesiBerakhirHP.png. Implementasikan semua baris di tabel "Kontrol yang
diimplementasikan": rate limit masuk, sesi 120 menit, halaman 403 di dalam kerangka, lembar Sesi berakhir,
FormRequest untuk semua form yang sudah ada, global scope toko_id, dan feature test yang disebut di dokumen itu.
Jalankan php artisan test dan tunjukkan hasilnya.
```

## Tahap 5c: layar tambahan tugas MIS 9 sampai 12

Satu prompt per layar, urutan: Pesanan online, Halaman toko pelanggan (katalog, data pemesan, status), Pengaturan pesanan online, Catatan toko (daftar, baca, tulis), Beranda dasbor. Templat sama dengan Tahap 5, tetapi acuan screenshot di `docs/desain/screenshot/baru/` dan spesifikasi di `layar/pesanan-online.md`, `layar/toko-online.md`, `layar/catatan-toko.md`, dan bagian Perluasan di `layar/beranda.md`. Papan baru digambar setinggi isi: bandingkan dengan screenshot halaman penuh (`fullPage: true`). Untuk Pesanan online, uji juga alur ujung ke ujung: kirim pesanan dari halaman toko, proses sampai Selesai, lalu pastikan penjualan, riwayat stok, dan Beranda berubah.

## Tahap 6: halaman tamu

Halaman depan (`layar/landing.md`), masuk dan daftar (`layar/masuk-daftar.md`), panduan awal (`layar/panduan-awal.md`). Satu prompt per halaman, pakai templat yang sama. Untuk halaman depan, bandingkan per potongan (`Landing-1..3`, `LandingHP-1..5`).

## Tahap 7: pemeriksaan akhir

```
Tulis skrip Playwright yang membuka semua layar di docs/desain/README.md (peta layar) sebagai peran yang sesuai,
mengambil screenshot di lebar 390, 1024, 1280, dan menyimpannya ke storage/ui-check/. Lalu bandingkan satu per satu
dengan docs/desain/screenshot/ dan buat laporan perbedaan yang masih ada, urut dari yang paling mencolok.
Perbaiki yang mudah, sisanya biarkan tercatat di laporan.
```

## Tips

- Bila hasil menyimpang, jangan hanya bilang "kurang mirip". Tunjuk screenshot acuan dan sebut bagian yang beda ("jarak antar kartu di Beranda lebih rapat dari StokLaptop.png").
- Jika Claude Code mengubah warna atau font demi satu layar, hentikan dan minta kembali ke `token.md`.
- Ukur dulu sebelum menyatakan selesai: hasil Playwright dibandingkan dengan acuan, bukan hanya "terlihat bagus".
- Untuk nilai yang terasa ambigu, minta Claude Code membaca `docs/desain/sumber-canvas/App.src.html` pada bagian layar itu.
