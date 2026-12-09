# Bahan laporan tugas MIS 8 sampai 12: SMITH

SMITH adalah aplikasi web pencatatan penjualan dan stok untuk toko kebutuhan harian. Dibuat dengan Laravel, Blade, Bootstrap 5, dan MySQL. Ada tiga jenis pengguna: pemilik, pekerja, dan pelanggan tanpa akun.

- **Kondisi kode:** commit `8335ad0`, diperiksa 30 November 2026.
- **Data:** semua nama toko, barang, harga, pelanggan, dan transaksi adalah **data contoh** dari seeder, bukan data lapangan.
- **Berkas pendamping:** [erd.png](erd.png) (ERD, salinan `docs/desain/database/erd.png`), [keamanan.md](keamanan.md) (salinan `docs/desain/keamanan.md`), dan folder [screenshot/](screenshot/).
- **Letak berkas:** path kode ditulis dari akar proyek. Nama test tanpa folder ada di `tests/Feature/`.

Isi:

1. [Hal yang perlu diperhatikan saat menulis laporan](#1-hal-yang-perlu-diperhatikan-saat-menulis-laporan)
2. [Peta tugas](#2-peta-tugas)
3. [Kontrol keamanan](#3-kontrol-keamanan)
4. [Rekonsiliasi per metode bayar](#4-rekonsiliasi-per-metode-bayar)
5. [Statistik](#5-statistik)
6. [Riwayat git](#6-riwayat-git)
7. [Daftar screenshot](#7-daftar-screenshot)

## 1. Hal yang perlu diperhatikan saat menulis laporan

1. **Rekonsiliasi belum menjadi fitur.** SMITH menghitung total penjualan per metode bayar. Mencocokkannya dengan uang di laci atau mutasi rekening masih dilakukan manual di luar aplikasi (bagian 4).
2. **Penjualan seeder tidak punya metode bayar.** Dengan data seeder saja, Tunai, QRIS, dan Transfer bernilai Rp0, sedangkan Rp2.350.000 masuk ke "Belum tercatat". Angka per metode ada di screenshot `...-setelah-transaksi`.
3. **Angka skenario di `docs/desain/tugas-mis.md` tidak sama dengan hasil seeder.** Untuk laporan yang memakai screenshot di folder ini, pakai kolom "Screenshot seeder":

   | Angka | `tugas-mis.md` | Screenshot seeder |
   |---|---|---|
   | Air mineral, rata-rata terjual per hari | 24 botol | 76 botol |
   | Air mineral, jumlah transaksi 7 hari | 118 | 122 |
   | Beras, cukup untuk | 2 hari | 0 hari (sisa 25 kg, rata-rata 47 kg per hari) |
   | Minyak goreng, cukup untuk | 3 hari | 1 hari |
   | Gula pasir, cukup untuk | 8 hari | 4 hari (Pesan minggu ini) |
   | Mi instan, cukup untuk | 8 hari | 2 hari (Pesan sekarang) |

   Keputusan 17 di `docs/desain/database.md` memang menyebut analisis 7 hari di seeder hanya mendekati data contoh. Akibatnya, **kesimpulan skenario itu juga berubah**: di data seeder, mi instan perlu dipesan sekarang dan gula pasir minggu ini, jadi keduanya tidak bisa ditunda.
4. **`keamanan.md` belum memuat semua kontrol.** Validasi unggah foto dan `trustProxies` sudah ada di kode, tetapi belum tercatat di dokumen itu. Keduanya dijelaskan di bagian 3. Baris "layarnya belum dibangun" untuk `PesananPolicy` dan `PengetahuanPolicy` juga sudah usang, karena kedua layarnya sudah ada.
5. **Yang belum dibuat:** halaman `/kebijakan`, pencadangan harian, dan pembayaran QRIS otomatis. Kebijakan keamanan baru ada sebagai dokumen. Di laporan, sebut ketiganya sebagai rencana pengembangan.

## 2. Peta tugas

| Tugas | Tema | Wujud di SMITH |
|---|---|---|
| 8 | Keamanan | Masuk, hak akses, isolasi data toko, pembatasan percobaan, sesi, halaman galat |
| 9 | Integrasi modul | Barang masuk, Catat jual, Sisa stok, dan Rekap terhubung lewat `StokService` |
| 10 | Layanan digital untuk pengguna luar | Halaman toko pelanggan dan Pesanan online |
| 11 | Pengetahuan | Catatan toko (SOP dan tanya jawab) |
| 12 | Dasbor manajemen | Beranda pemilik |

Semua rute aplikasi (selain halaman depan, masuk, daftar, dan halaman toko publik) memakai middleware `auth`, `auth.session`, dan `aktif`. Rute bertanda **pemilik** juga memakai `peran:pemilik`, sehingga pekerja mendapat jawaban 403.

### Tugas 8: keamanan

**Fitur**

- Masuk dengan nama pengguna atau nomor HP, dan keluar lewat POST. Pesan gagal tidak menyebut kolom yang salah.
- Masuk dikunci sementara setelah 5 percobaan gagal, dengan hitung mundur.
- Hak akses pemilik dan pekerja diperiksa di server. Data toko lain dijawab 404.
- Pemberitahuan sesi berakhir, serta halaman galat 403, 404, 419, 429, dan 500 tanpa detail teknis.
- Pemilik mengelola akun pekerja. Mengganti kata sandi atau menonaktifkan akun mengakhiri akses akun itu di perangkat lain.

**Tabel:** `pengguna`, `toko`, dan `sessions`. Pembatasan percobaan disimpan di cache. Kolom `toko_id` ada di 11 tabel.

**File utama**

| Jenis | File |
|---|---|
| Controller | `app/Http/Controllers/Auth/MasukController.php`, `Auth/DaftarController.php`, `PengaturanController.php` |
| Middleware | `app/Http/Middleware/PastikanPeran.php`, `PastikanAkunAktif.php`, `HeaderKeamanan.php` |
| Model dan isolasi toko | `app/Models/Pengguna.php`, `app/Models/Toko.php`, `app/Models/Scopes/TokoScope.php`, `app/Models/Concerns/MilikToko.php`, `app/Support/TokoSaatIni.php` |
| Policy | `app/Policies/` (Barang, Pemasok, Pengetahuan, Penjualan, Pesanan) |
| Service dan pendukung | `app/Services/AkunService.php`, `PendaftaranService.php`, `app/Support/PenandaSesi.php`, `app/Rules/KataSandiAman.php` |
| Request | `app/Http/Requests/MasukRequest.php`, `DaftarRequest.php`, `GantiKataSandiRequest.php`, `SimpanPekerjaRequest.php` |
| Konfigurasi | `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `config/session.php` |
| View | `resources/views/auth/masuk.blade.php`, `errors/*.blade.php`, `components/galat.blade.php`, `components/sesi-berakhir.blade.php`, `pengaturan/*.blade.php` |

**Rute**

| Metode dan alamat | Nama | Akses |
|---|---|---|
| GET, POST `/masuk` | `masuk`, `masuk.kirim` | Tamu |
| GET, POST `/daftar` | `daftar`, `daftar.kirim` | Tamu |
| POST `/keluar` | `keluar` | Pemilik dan pekerja |
| GET `/pengaturan` | `pengaturan` | Pemilik |
| GET `/pengaturan/pekerja/tambah`, POST `/pengaturan/pekerja` | `pengaturan.pekerja.tambah`, `.simpan` | Pemilik |
| GET `/pengaturan/pekerja/{pengguna}/ubah`, PUT `/pengaturan/pekerja/{pengguna}` | `pengaturan.pekerja.ubah`, `.perbarui` | Pemilik |
| PUT `/pengaturan/pekerja/{pengguna}/status` | `pengaturan.pekerja.status` | Pemilik |
| GET, PUT `/pengaturan/kata-sandi` | `pengaturan.kata-sandi`, `.simpan` | Pemilik |

**Test:** `AutentikasiTest`, `KeamananTest`, `PeranTest`, `TokoLainTest`, `DaftarTest`, `PengaturanTest`, `ModeDemoTest`, `KerangkaTest` (menu per peran dan halaman 403), dan `FotoBarangTest` (unggah foto).

### Tugas 9: integrasi modul (alur stok terpadu)

**Fitur**

- **Barang masuk:** mencatat nota pemasok, mengubah satuan beli ke satuan jual, lalu menambah stok.
- **Catat jual:** menyimpan penjualan dan pembayaran, lalu mengurangi stok. Penjualan yang salah bisa dibatalkan dan stoknya kembali.
- **Sisa stok dan Riwayat:** menampilkan sisa, status, dan setiap kejadian yang mengubah stok.
- **Rekap harian:** merangkum penjualan, barang masuk, selisih uang, dan pembayaran. Selisih uang bukan laba.
- **Sumber perubahan stok lain:** Retur dan penyesuaian, pesanan online yang selesai, dan stok awal dari Panduan awal juga lewat `StokService`.

```mermaid
flowchart LR
  M[Barang masuk] --> S((StokService))
  J[Catat jual dan pembatalan] --> S
  O[Pesanan online selesai] --> S
  R[Retur dan penyesuaian] --> S
  S --> B[(barang.stok_jual)]
  S --> L[(riwayat_stok)]
  S --> P[(penjualan, nota_masuk, penyesuaian)]
  B --> T[Sisa stok]
  L --> W[Riwayat barang]
  P --> K[Rekap harian dan Beranda]
  B --> K
```

**Cara `StokService` menjaga data tetap cocok**

1. Setiap alur berjalan dalam satu transaksi database (`DB::transaction`). Bila satu langkah gagal, semuanya dibatalkan.
2. Baris barang dikunci dengan `lockForUpdate` dan diurutkan menurut id. Dua transaksi tidak bisa saling menimpa stok, dan risiko saling menunggu (deadlock) berkurang.
3. Semua alur mengubah stok lewat satu metode privat, `ubahStok()`. Metode ini memperbarui `barang.stok_jual` dan menulis `riwayat_stok` dalam transaksi yang sama.
4. `barang.stok_jual` selalu sama dengan `sisa_setelah` pada riwayat terbaru barang itu. Aturan ini diuji di `KonsistensiStokTest`.
5. Jika stok kurang, penjualan hanya disimpan setelah pengguna memilih "Tetap catat". Stok lalu bisa minus dan ditandai perlu dicek. Retur dan barang rusak yang melebihi stok ditolak.

| Metode `StokService` | Dipakai oleh | `riwayat_stok.jenis` |
|---|---|---|
| `simpanBarangMasuk` | Barang masuk | `masuk` |
| `simpanPenjualan` | Catat jual | `terjual` |
| `batalkanPenjualan` | Batalkan penjualan | `batal_jual` |
| `selesaikanPesanan` | Pesanan online, Tandai selesai | `terjual` |
| `simpanPenyesuaian` | Retur dan penyesuaian, stok awal Panduan awal | `retur`, `rusak`, `hitung_ulang` |

**Contoh yang dijalankan pada data seeder: minyak goreng, isi 12 botol per karton**

| Urutan | Kejadian | Perubahan | Sisa |
|---|---|---|---|
| Awal | Data seeder | | 36 botol |
| 1 | Pesanan online PSN-UY4CW2 selesai | −1 botol | 35 botol |
| 2 | Barang masuk 2 karton dari Agen Sembako Maju (Rp390.000) | +24 botol | 59 botol |
| 3 | Catat jual oleh kasir1 | −1 botol | 58 botol (4 karton 10 botol) |

Pada hari yang sama, Rekap dan Beranda ikut berubah:

| Angka hari itu | Seeder | Setelah transaksi |
|---|---|---|
| Penjualan | Rp2.350.000 (62 transaksi) | Rp2.434.500 (66 transaksi) |
| Barang masuk | Rp1.150.000 (2 nota) | Rp1.540.000 (3 nota) |
| Selisih uang (hanya di Rekap) | Rp1.200.000 | Rp894.500 |

Empat transaksi tambahannya: satu pesanan online (Rp32.000) serta tiga penjualan kasir (Rp32.000, Rp17.000, dan Rp3.500). Setelah semuanya dicatat, `stok_jual` kelima barang dibandingkan langsung di database dengan `sisa_setelah` terbaru, dan semuanya cocok.

**Tabel:** `barang`, `satuan`, `kategori`, `pemasok`, `pengguna`, `nota_masuk`, `item_nota_masuk`, `penjualan`, `item_penjualan`, `penyesuaian`, dan `riwayat_stok`. Saat pesanan online selesai, alur ini juga memakai `pesanan` dan `item_pesanan`.

**File utama**

| Jenis | File |
|---|---|
| Controller | `app/Http/Controllers/BarangMasukController.php`, `JualController.php`, `StokController.php`, `RekapController.php`, `PenyesuaianController.php`, `StrukController.php` |
| Service | `app/Services/StokService.php` (pusat perubahan stok), `RekapService.php`, `BerandaService.php` (rumus yang dipakai bersama Rekap) |
| Model | `app/Models/Barang.php`, `NotaMasuk.php`, `ItemNotaMasuk.php`, `Penjualan.php`, `ItemPenjualan.php`, `Penyesuaian.php`, `RiwayatStok.php` |
| Pendukung | `app/Support/Jumlah.php` (hitungan desimal), `app/Support/RiwayatBarang.php`, `app/Enums/StatusStok.php`, `app/Exceptions/*.php` |
| Request | `app/Http/Requests/SimpanBarangMasukRequest.php`, `SimpanPenjualanRequest.php`, `SimpanPenyesuaianRequest.php`, `RekapRequest.php`, `Concerns/AturanPembayaran.php` |
| View | `resources/views/barang-masuk/`, `jual/`, `stok/`, `rekap/`, `penyesuaian/`, `struk/`, `components/dialog-bayar.blade.php` |
| Skrip | `resources/js/masuk.js`, `jual.js`, `bayar.js`, `stok.js`, `rekap.js`, `penyesuaian.js` |

**Rute**

| Metode dan alamat | Nama | Akses |
|---|---|---|
| GET, POST `/barang-masuk` | `barang-masuk`, `barang-masuk.simpan` | Pemilik |
| GET, POST `/jual` | `jual`, `jual.simpan` | Pemilik dan pekerja |
| POST `/penjualan/{penjualan}/batal` | `penjualan.batal` | Pemilik kapan saja; pekerja hanya penjualannya sendiri pada hari yang sama |
| GET `/penjualan/{penjualan}/struk` | `penjualan.struk` | Pemilik dan pekerja |
| GET `/stok`, `/stok/{barang}` | `stok.index`, `stok.riwayat` | Pemilik dan pekerja |
| GET `/rekap`, `/rekap/cetak` | `rekap`, `rekap.cetak` | Pemilik |
| GET, POST `/penyesuaian` | `penyesuaian`, `penyesuaian.simpan` | Pemilik |

**Test:** `KonsistensiStokTest`, `PerhitunganStokTest`, `BarangMasukTest`, `CatatJualTest`, `PembatalanPenjualanTest`, `PembayaranTest`, `PenyesuaianTest`, `SisaStokTest`, `RiwayatBarangTest`, `RekapTest`, `DataContohTest`, dan `tests/Unit/JumlahTest.php`.

### Tugas 10: layanan digital untuk pengguna luar

**Fitur**

- **Halaman toko pelanggan:** pelanggan memilih barang tanpa akun, mengisi data, mengirim pesanan, lalu menerima kode pesanan. Katalog hanya menampilkan barang yang dijual online dan stoknya masih ada.
- **Status pesanan:** status bisa dilihat di peramban yang mengirim pesanan, atau dengan kode dan nomor HP yang cocok.
- **Pesanan online:** pemilik atau pekerja memproses Baru → Diproses → Siap → Selesai. Pesanan bisa dibatalkan sebelum Selesai, dengan alasan (boleh kosong).
- **Integrasi:** harga pesanan diambil dari database saat pesanan dikirim. Stok baru berkurang saat pesanan Selesai. Pada saat itu, pesanan dicatat sebagai penjualan beserta metode bayarnya. Pembayaran dilakukan saat barang diterima, bukan di aplikasi.
- **Pengaturan:** pemilik bisa mematikan atau menyalakan penerimaan pesanan online.

**Tabel:** `pesanan`, `item_pesanan`, `barang`, `kategori`, `satuan`, dan `toko` (`slug`, `terima_pesanan_online`). Saat Selesai juga menulis `penjualan`, `item_penjualan`, dan `riwayat_stok`. Keranjang disimpan di sesi server.

**File utama**

| Jenis | File |
|---|---|
| Controller | `app/Http/Controllers/TokoPublikController.php`, `PesananController.php`, `PengaturanController.php` (sakelar pesanan online) |
| Service | `app/Services/PesananService.php`, `StokService.php` (`selesaikanPesanan`) |
| Model dan policy | `app/Models/Pesanan.php`, `ItemPesanan.php`, `Toko.php`, `app/Policies/PesananPolicy.php` |
| Pendukung | `app/Support/TampilanPesanan.php` |
| Request | `SimpanKeranjangRequest`, `KirimPesananRequest`, `CekPesananRequest`, `UbahStatusPesananRequest`, `SelesaikanPesananRequest`, `BatalkanPesananRequest`, dan `PesananOnlineRequest` di `app/Http/Requests/` |
| View | `resources/views/toko/` (katalog, pesan, status, cek, tutup), `pesanan/index.blade.php`, `components/layouts/toko.blade.php` |
| Skrip | `resources/js/toko.js`, `pesanan.js`, `bayar.js` |

**Rute**

| Metode dan alamat | Nama | Akses |
|---|---|---|
| GET `/toko/{slug}` | `toko.katalog` | Publik |
| POST `/toko/{slug}/keranjang` | `toko.keranjang` | Publik |
| GET, POST `/toko/{slug}/pesan` | `toko.pesan`, `toko.kirim` | Publik, kirim dibatasi |
| GET, POST `/toko/{slug}/cek` | `toko.cek`, `toko.cek.kirim` | Publik, percobaan gagal dibatasi |
| GET `/toko/{slug}/pesanan/{kode}` | `toko.status` | Pengirim pesanan, atau kode dan nomor HP cocok. Selain itu yang tampil form cek |
| GET `/pesanan`, `/pesanan/{pesanan}` | `pesanan.index`, `pesanan.show` | Pemilik dan pekerja |
| GET `/pesanan/cek` | `pesanan.cek` | Pemilik dan pekerja, pemeriksaan pesanan baru tiap 30 detik |
| POST `/pesanan/{pesanan}/proses`, `/siap`, `/selesai`, `/batal` | `pesanan.proses`, `.siap`, `.selesai`, `.batal` | Pemilik dan pekerja |
| PUT `/pengaturan/pesanan-online` | `pengaturan.pesanan-online` | Pemilik |

**Test:** `TokoOnlineTest`, `PesananOnlineTest`, `PesananLayarTest`, ditambah bagian terkait di `PembayaranTest`, `TokoLainTest`, `PengaturanTest`, dan `KeamananTest`.

### Tugas 11: fitur pengetahuan (Catatan toko)

**Fitur**

- Dua jenis catatan: SOP dan tanya jawab.
- Pencarian di judul dan isi, serta saringan jenis dan kategori. Kategori baru bisa ditambahkan saat menulis.
- Catatan bisa ditautkan ke layar terkait, misalnya Barang masuk.
- Pemilik bisa menulis, mengubah, dan menghapus. Pekerja hanya bisa membaca dan mencari. Pelanggan tidak punya akses.
- Penulis dan pengubah catatan tercatat. Isi catatan ditampilkan sebagai teks biasa, jadi kode HTML di dalamnya tidak dijalankan.

**Tabel:** `pengetahuan` (`jenis`, `kategori`, `judul`, `isi`, `terkait_layar`, `dibuat_oleh`, `diubah_oleh`), `pengguna`, dan `toko`.

**File utama**

| Jenis | File |
|---|---|
| Controller | `app/Http/Controllers/CatatanController.php` |
| Model dan policy | `app/Models/Pengetahuan.php`, `app/Policies/PengetahuanPolicy.php` |
| Request | `app/Http/Requests/SimpanCatatanRequest.php` |
| Pendukung | `app/Support/IsiCatatan.php`, `app/Support/Menu.php`. Tidak ada service khusus: controller langsung memakai model |
| View | `resources/views/catatan/index.blade.php`, `catatan/form.blade.php`, `components/teks-catatan.blade.php` |

**Rute**

| Metode dan alamat | Nama | Akses |
|---|---|---|
| GET `/catatan`, `/catatan/{pengetahuan}` | `catatan.index`, `catatan.show` | Pemilik dan pekerja |
| GET `/catatan/tulis`, POST `/catatan` | `catatan.create`, `catatan.store` | Pemilik |
| GET `/catatan/{pengetahuan}/ubah` | `catatan.edit` | Pemilik |
| PUT, DELETE `/catatan/{pengetahuan}` | `catatan.update`, `catatan.destroy` | Pemilik |

**Test:** `CatatanTest`, ditambah `PeranTest` (aturan baca saja untuk pekerja), `TokoLainTest`, dan `DataContohTest` (isi catatan contoh).

### Tugas 12: dasbor manajemen (Beranda)

**Fitur**

| Bagian | Keputusan yang didukung |
|---|---|
| Penjualan hari ini dan perbandingan dengan kemarin | Menilai apakah hari ini lebih ramai atau lebih sepi |
| Barang masuk hari ini | Melihat belanja stok dan memeriksa nota yang belum dicatat |
| Perlu dipesan dan Stok menipis | Menentukan barang yang dipesan dan membuat pesan ke pemasok |
| Pembayaran hari ini | Melihat penjualan per metode bayar |
| Grafik penjualan 7 hari | Membaca pola ramai dan sepi |
| Paling sering dibeli, 7 hari | Memprioritaskan barang yang harus selalu tersedia |
| Pesanan online | Memantau pesanan berjalan dan bagian penjualan online |
| Analisis stok dan penjualan, bisa diunduh sebagai CSV | Memilih antara pesan sekarang, pesan minggu ini, atau belum perlu |
| Penjualan terakhir | Memeriksa transaksi terbaru, termasuk yang dibatalkan |

Semua angka dihitung dari database toko yang sedang masuk, memakai waktu WIB. Penjualan yang dibatalkan tidak ikut dihitung, tetapi tetap terlihat di Penjualan terakhir.

**Aturan saran** (`app/Support/SaranPesan.php`): cukup untuk = sisa stok ÷ rata-rata terjual per hari selama 7 hari, dibulatkan ke bawah.

| Kondisi, diperiksa berurutan | Saran |
|---|---|
| Stok 0 atau minus | Pesan sekarang |
| Tidak terjual selama 7 hari | Tidak laku 7 hari |
| Cukup kurang dari 3 hari | Pesan sekarang |
| Cukup kurang dari 7 hari | Pesan minggu ini |
| Selain itu | Aman |

**Analisis pada data seeder**

| Barang | Terjual 7 hari | Rata-rata per hari | Sisa | Cukup untuk | Saran |
|---|---|---|---|---|---|
| Air mineral | 532 botol | 76 botol | 0 botol | 0 hari | Pesan sekarang |
| Beras | 329 kg | 47 kg | 25 kg | 0 hari | Pesan sekarang |
| Minyak goreng | 164 botol | 23 botol | 36 botol | 1 hari | Pesan sekarang |
| Mi instan | 830 bungkus | 118 bungkus | 240 bungkus | 2 hari | Pesan sekarang |
| Gula pasir | 127 bungkus | 18 bungkus | 80 bungkus | 4 hari | Pesan minggu ini |

Kartu "Perlu dipesan" dan kolom "Saran" memakai aturan yang berbeda. Kartu membandingkan sisa dengan batas pesan, sedangkan saran memakai kecepatan terjual. Karena itu, mi instan bisa berstatus Aman di Sisa stok tetapi mendapat saran "Pesan sekarang". Perbedaan ini bisa dibahas di laporan: batas pesan yang tetap belum tentu cukup untuk barang yang cepat terjual.

**Tabel:** hanya dibaca, yaitu `penjualan`, `item_penjualan`, `nota_masuk`, `pesanan`, `barang`, `kategori`, `satuan`, dan `pengguna`.

**File utama**

| Jenis | File |
|---|---|
| Controller | `app/Http/Controllers/BerandaController.php` |
| Service | `app/Services/BerandaService.php` |
| Model | `app/Models/Penjualan.php`, `NotaMasuk.php`, `Pesanan.php`, `Barang.php` |
| Pendukung | `app/Support/SaranPesan.php`, `SkalaGrafik.php`, `Jumlah.php`, `Rupiah.php` |
| View | `resources/views/beranda/index.blade.php`, `components/stat.blade.php`, `bar-chart.blade.php`, `rincian-bayar.blade.php`, `stock-bar.blade.php` |
| Skrip | `resources/js/grafik.js` |

**Rute** (keduanya khusus pemilik)

| Metode dan alamat | Nama |
|---|---|
| GET `/beranda` | `beranda` |
| GET `/beranda/analisis.csv` | `beranda.analisis` |

**Test:** `BerandaTest`, ditambah `PembayaranTest::test_beranda_menampilkan_pembayaran_hari_ini` dan `DataContohTest::test_angka_beranda_dan_rekap`.

## 3. Kontrol keamanan

Enam risiko dan delapan butir kebijakan ada di [keamanan.md](keamanan.md). Tabel ini merangkum kontrol yang diminta untuk laporan dan letaknya di kode.

| Kontrol | Cara kerja | Letak kode | Test |
|---|---|---|---|
| Isolasi toko | `TokoScope` menyaring data menurut `toko_id` pada 11 model bertoko. Tabel item mengikuti induknya. Policy dan service memeriksa toko sekali lagi, dan data toko lain dijawab 404 | `TokoScope`, `MilikToko`, `TokoSaatIni`, `app/Policies/` | `TokoLainTest`, `KeamananTest` |
| CSRF | Form POST, PUT, dan DELETE memakai token `@csrf`. Form dengan token kedaluwarsa tidak diproses, dan pengguna diberi pesan yang sesuai (419) | Grup `web`, `bootstrap/app.php`, view form | `KeamananTest`, `TokoOnlineTest` (419) |
| Batas percobaan masuk | 5 kegagalan per menit untuk setiap pasangan nama pengguna dan IP. Percobaan berikutnya ditolak dan layar menampilkan hitung mundur | `MasukRequest` | `AutentikasiTest`, `KeamananTest` |
| Batas kirim pesanan | 5 pesanan berhasil per 10 menit per IP. Kiriman yang gagal validasi tidak dihitung | `AppServiceProvider`, `KirimPesananRequest` | `TokoOnlineTest`, `KeamananTest` |
| Batas lain | Cek pesanan: 5 kegagalan per 10 menit per IP per toko. Pendaftaran: 3 yang berhasil per jam per IP | `CekPesananRequest`, `DaftarRequest` | `TokoOnlineTest`, `DaftarTest` |
| Honeypot | Kolom `situs` tersembunyi dari pengguna. Pesanan ditolak bila kolom ini terisi | `KirimPesananRequest`, `toko/pesan.blade.php` | `TokoOnlineTest::test_jebakan_robot_menolak_pesanan` |
| Validasi unggah foto | Menerima JPG, PNG, atau WebP sampai 2 MB dan 5.000 piksel per sisi. Ekstensi dan isi berkas diperiksa, dan SVG ditolak. Foto digambar ulang dengan GD (paling besar 800 piksel, tanpa EXIF atau lokasi GPS), lalu disimpan dengan nama acak. Hanya pemilik yang bisa mengunggah | `SimpanBarangRequest`, `FotoBarangService` | `FotoBarangTest` |
| Sesi | Masa aktif 120 menit tanpa aktivitas. ID sesi diganti setelah masuk, lalu sesi dihapus saat keluar. Cookie memakai `http_only` dan `same_site=lax`, serta `secure` otomatis saat HTTPS. Driver bawaannya database. "Tetap masuk" memakai remember token, jadi pengguna bisa masuk otomatis setelah sesi habis | `config/session.php`, `MasukController`, `AkunService`, `PenandaSesi`, middleware `auth.session` dan `aktif` | `AutentikasiTest`, `KeamananTest`, `PengaturanTest` |
| `trustProxies` localhost | Header `X-Forwarded-*` hanya dipercaya dari `127.0.0.1` dan `::1`, tempat `cloudflared` berjalan. Header dari alamat lain diabaikan, sehingga IP palsu dari LAN tidak bisa melewati batas per IP | `bootstrap/app.php` | **Belum ada test otomatis.** Hasil cek manual ada di bawah |
| Halaman galat saat debug mati | Dengan `APP_DEBUG=false`, halaman 403, 404, 419, 429, dan 500 tidak menampilkan detail teknis. Halaman uji `/_ui` hanya terdaftar di lingkungan lokal dengan debug menyala | `resources/views/errors/`, `components/galat.blade.php`, `routes/web.php` | `ModeDemoTest`, `KeamananTest` |
| Hak akses | Middleware `peran:pemilik` dan Policy memeriksa hak di server. Penolakan 403 ditulis ke log | `PastikanPeran`, `app/Policies/`, `bootstrap/app.php` | `PeranTest`, `KeamananTest` |
| Kata sandi | Minimal 8 karakter dan disimpan sebagai hash lewat cast `hashed`. Kata sandi tidak ditulis ke log dan tidak disimpan sebagai isian lama di sesi | `Pengguna`, `KataSandiAman`, `AppServiceProvider`, `bootstrap/app.php` | `AutentikasiTest`, `KeamananTest`, `PengaturanTest` |
| Keluaran aman (XSS) | Keluaran Blade di-escape. Tidak ada `{!! !!}` di `resources/views` | `resources/views/` | `KeamananTest::test_tidak_ada_keluaran_blade_tanpa_escape` |
| Header keamanan | `X-Frame-Options`, CSP `frame-ancestors`, `nosniff`, `Referrer-Policy`, dan `Permissions-Policy`, serta HSTS saat HTTPS | `HeaderKeamanan` | `KeamananTest` |

**Cek manual `trustProxies`.** Permintaan simulasi ke `/masuk` membawa header `X-Forwarded-Proto: https`, host publik contoh, dan `X-Forwarded-For: 203.0.113.7`. Tunnel Cloudflare sungguhan tidak ikut diuji.

| Asal permintaan | IP yang terbaca | HTTPS | Alamat form dan CSS |
|---|---|---|---|
| `127.0.0.1` | `203.0.113.7` | Ya | Host publik dengan HTTPS |
| `::1` | `203.0.113.7` | Ya | Host publik dengan HTTPS |
| `192.168.1.20` | `192.168.1.20` | Tidak | Host asli dengan HTTP, header diabaikan |

Batasnya: program lain di laptop yang sama juga datang dari localhost, jadi header yang dikirimnya tetap dipercaya.

**Batas bukti pada screenshot**

- `t8-sesi-berakhir` dibuat dengan menghapus cookie sesi, bukan dengan menunggu 120 menit.
- `t8-halaman-404` menampilkan alamat yang tidak ada, bukan percobaan membuka data toko lain. Bukti isolasi toko ada di `TokoLainTest`.
- Nilai `.env` di komputer pengembang tidak diperiksa. Pastikan `APP_DEBUG=false` sebelum aplikasi dibuka lewat tunnel.

## 4. Rekonsiliasi per metode bayar

### Yang sudah dihitung SMITH

- Kasir memilih **Tunai**, **QRIS**, atau **Transfer** saat menyimpan penjualan di Catat jual dan saat menandai pesanan online selesai.
- **Tunai:** `uang_diterima` tidak boleh kurang dari total yang dihitung server. Kembalian = `uang_diterima` − `total`, dan tidak disimpan di database.
- **QRIS dan Transfer:** `uang_diterima` diisi sama dengan `total`. Aplikasi mengingatkan kasir untuk mengecek uang masuk, tetapi tidak terhubung ke bank atau penyedia QRIS. Jadi, pencatatan ini **bukan bukti bahwa uang sudah diterima**.
- Beranda menampilkan rincian hari ini. Rekap harian dan halaman cetaknya menampilkan rincian untuk tanggal yang dipilih. Semuanya memakai `BerandaService::penjualanPerMetode()`.
- Yang dijumlahkan adalah `penjualan.total`, bukan `uang_diterima`, sehingga kembalian tidak ikut terhitung. Penjualan yang dibatalkan tidak dihitung. Penjualan tanpa metode masuk ke "Belum tercatat".

Aturan yang diuji di `PembayaranTest`:

> Tunai + QRIS + Transfer + Belum tercatat = Penjualan hari itu

### Contoh dari data seeder dan transaksi tambahan

| Metode | Seeder | Transaksi tambahan | Total di Rekap |
|---|---|---|---|
| Tunai | Rp0 (0) | Rp64.000 (2) | Rp64.000 (2) |
| QRIS | Rp0 (0) | Rp17.000 (1) | Rp17.000 (1) |
| Transfer | Rp0 (0) | Rp3.500 (1) | Rp3.500 (1) |
| Belum tercatat | Rp2.350.000 (62) | Rp0 (0) | Rp2.350.000 (62) |
| **Jumlah** | **Rp2.350.000 (62)** | **Rp84.500 (4)** | **Rp2.434.500 (66)** |

Angka dalam kurung adalah jumlah transaksi. Tunai berasal dari satu pesanan online dan satu penjualan kasir, masing-masing Rp32.000. Satu penjualan seeder senilai Rp8.000 dibatalkan, jadi tidak ikut dihitung.

### Langkah pencocokan manual

Langkah ini adalah **usulan prosedur**, bukan fitur aplikasi:

| Metode | Angka SMITH | Pembanding di luar SMITH |
|---|---|---|
| Tunai | Total Tunai di Rekap harian | Uang di laci − modal awal laci + uang yang diambil dari laci − uang lain yang dimasukkan ke laci |
| QRIS | Total QRIS di Rekap harian | Transaksi hari itu di laporan penyedia QRIS, sebelum biaya layanan |
| Transfer | Total Transfer di Rekap harian | Uang masuk dari penjualan hari itu di mutasi rekening |

1. Setelah toko tutup, buka Rekap harian untuk tanggal yang dicocokkan.
2. Bandingkan tiap metode: selisih = angka pembanding − angka SMITH.
3. Jika ada selisih, periksa metode yang salah dipilih, transaksi yang belum dicatat, penjualan yang dibatalkan, pengembalian uang, dan waktu dana masuk. Untuk penjualan tanpa metode, cocokkan dengan catatan lain.
4. Catat hasil, penyebab selisih, dan nama pemeriksa di luar aplikasi.

### Yang belum tersedia

- Isian modal awal laci, hasil hitung uang fisik, dan uang yang keluar dari laci.
- Perhitungan selisih otomatis, status "sudah dicocokkan", dan tutup kas harian.
- Impor mutasi bank, koneksi ke penyedia QRIS, dan pencatatan biaya layanan.
- Tabel untuk menyimpan hasil pencocokan. "Selisih uang" di Rekap berarti penjualan − barang masuk, **bukan selisih kas**.

## 5. Statistik

### Test

Perintah `php artisan test` dijalankan pada 30 November 2026. `phpunit.xml` mengarahkan test ke database `smith_test`.

| Ukuran | Hasil |
|---|---|
| Test yang dijalankan | 471 |
| Lulus | 471 |
| Asersi | 4.164 |
| Durasi | 275 detik |
| Metode test | 429 |
| File test | 33 (32 Feature, 1 Unit) |

Jumlah test lebih banyak daripada metode karena beberapa metode dijalankan dengan lebih dari satu set data (data provider). Cakupan kode (code coverage) tidak diukur.

### Baris kode

Yang dihitung adalah file yang dilacak git di `app`, `routes`, `database`, `resources`, `tests`, dan `config`. "Semua baris" mencakup komentar dan baris kosong. "Baris berisi" tidak menghitung baris kosong, tetapi tetap menghitung komentar.

| Folder | Jenis | File | Semua baris | Baris berisi |
|---|---|---:|---:|---:|
| `app` | PHP | 97 | 8.664 | 7.286 |
| `routes` | PHP | 2 | 157 | 144 |
| `database` | PHP | 26 | 1.395 | 1.205 |
| `tests` | PHP | 35 | 8.558 | 7.033 |
| `config` | PHP | 11 | 1.320 | 1.126 |
| `resources` | Blade | 73 | 5.129 | 4.762 |
| `resources` | JavaScript | 18 | 2.737 | 2.437 |
| `resources` | SCSS | 39 | 10.139 | 8.608 |
| **Jumlah** | | **301** | **38.099** | **32.601** |

| Jenis | File | Semua baris | Baris berisi |
|---|---:|---:|---:|
| PHP, tanpa Blade | 171 | 20.094 | 16.794 |
| Blade | 73 | 5.129 | 4.762 |
| JavaScript | 18 | 2.737 | 2.437 |
| SCSS | 39 | 10.139 | 8.608 |

Folder `tests` berisi 35 file PHP: 33 file test dan 2 file pendukung. Sebagian file di `config` berasal dari Laravel, jadi tidak semua baris ditulis khusus untuk SMITH.

## 6. Riwayat git

Perintah: `git log --oneline -40`. Repositori baru memiliki **26 commit**, jadi semuanya tercantum.

```text
8335ad0 Percayai proxy lokal untuk akses lewat tunnel
54932ee Foto besar di katalog pelanggan dan ubin kasir, 471 test
aea5491 Foto barang, sembunyikan kartu paket, normalisasi nama pengguna, 468 test
84b0b3e Cek akhir: ikon 18 kategori, mode demo, docs/demo.md, 443 test
e17dd6e Landing dan Panduan awal, 434 test
6f5c3e1 Pemasok, Pesan ke pemasok, Retur dan penyesuaian, 409 test
f2faa5f Kasir: metode bayar dan kembalian, cetak struk, barcode kamera, 376 test
b07160b Pengaturan: profil toko, WhatsApp toko, akun pekerja, ganti kata sandi, 360 test
8d9fe94 Catatan toko (Tugas 11): SOP dan tanya jawab, cari, tulis, 346 test
0e0b5eb Pesanan online (Tugas 10): toko pelanggan, proses pesanan, status, 327 test
694807f Keamanan (Tugas 8): masuk/daftar, terkunci, sesi berakhir, halaman galat, header keamanan, 291 test
4fdaf93 Rekap harian: tanggal, cetak PDF, rute awal, 252 test
be6a074 Polesan menyeluruh: transisi halaman, keadaan memuat, umpan balik sentuh
0e0c0a9 Data barang: daftar, tambah, ubah, hapus, combobox tumbuh, 225 test
60bc569 Beranda dasbor: statistik, grafik 7 hari, analisis stok, CSV titik koma, 200 test
acd4318 Layar Barang masuk: nota pemasok, pemasok baru, satuan per barang, validasi toko, 179 test
543f8bd Layar Riwayat satu barang: gabung terjual per hari, halaman bertahap, jarak baris HP Sisa stok, uji tanpa rupiah
c17fc1a Layar Sisa stok: kondisi stok, saring, 147 test
572dbf9 Layar Catat jual: simpan, stok kurang, pembatalan, 136 test
f24c44f Tahap 4: komponen Blade, combobox, dialog, 116 test
b741dd5 Tahap 3: kerangka aplikasi, menu per peran, halaman 403
70ba8bd ERD: tambah pesanan.alasan_batal
871fed3 Tahap 2: database 15 tabel, StokService, login, peran, 93 test
63c7542 Tahap 1: Bootstrap, token, dan halaman uji
ba0c015 Tahap 0: Playwright terpasang
69be035 Dasar proyek SMITH
```

## 7. Daftar screenshot

Ada 34 keadaan layar, masing-masing dalam dua ukuran. Totalnya 68 gambar. Setiap nama di bawah punya file `-laptop.png` (lebar 1280) dan `-hp.png` (lebar 390).

Semua gambar diambil dengan Playwright pada 30 November 2026 dari `smith_test` yang baru diisi seeder, dengan debug mati. Layar biasa diambil utuh dengan menambah tinggi jendela. Dialog dan keranjang katalog diambil setinggi layar (800 piksel di laptop, 844 piksel di HP).

Kolom **Data**:

- **Seeder:** hanya data seeder.
- **Tambahan:** data seeder ditambah transaksi atau pesanan contoh yang dibuat lewat aplikasi.

| Nama | Isi | Data |
|---|---|---|
| `masuk` | Halaman masuk | Seeder |
| `t8-masuk-gagal` | Pesan saat masuk gagal | Seeder |
| `t8-masuk-terkunci` | Masuk dikunci dengan hitung mundur | Seeder |
| `t8-sesi-berakhir` | Pemberitahuan sesi berakhir (simulasi) | Seeder |
| `t8-akses-ditolak-403` | Pekerja ditolak saat membuka Rekap | Seeder |
| `t8-halaman-404` | Alamat tidak ditemukan | Seeder |
| `t8-pengaturan-akun` | Pengaturan dan akun pekerja | Seeder |
| `t9-barang-masuk` | Form Barang masuk kosong | Seeder |
| `t9-catat-jual` | Catat jual sebagai pekerja | Seeder |
| `t9-sisa-stok` | Sisa stok | Seeder |
| `t9-riwayat-minyak` | Riwayat minyak goreng | Seeder |
| `t9-rekap` | Rekap harian | Seeder |
| `t9-alur-1-barang-masuk-terisi` | Nota 2 karton minyak goreng sebelum disimpan | Tambahan |
| `t9-alur-2-barang-masuk-tersimpan` | Barang masuk tersimpan | Tambahan |
| `t9-alur-3-dialog-bayar` | Pembayaran tunai dan kembalian | Tambahan |
| `t9-alur-4-penjualan-disimpan` | Penjualan tersimpan | Tambahan |
| `t9-alur-5-sisa-stok-setelah-transaksi` | Sisa stok setelah transaksi | Tambahan |
| `t9-alur-6-riwayat-minyak-setelah-transaksi` | Riwayat 36, 35, 59, lalu 58 botol | Tambahan |
| `t9-alur-7-rekap-setelah-transaksi` | Rekap dengan tiga metode bayar | Tambahan |
| `t10-katalog` | Katalog toko pelanggan | Seeder |
| `t10-katalog-keranjang` | Katalog dengan dua barang dipilih | Tambahan (keranjang) |
| `t10-data-pemesan` | Data pemesan dan ringkasan | Tambahan (belum dikirim) |
| `t10-status-terkirim` | Kode dan status setelah pesanan dikirim | Tambahan |
| `t10-cek-pesanan` | Form cek pesanan terisi, sebelum dikirim | Tambahan |
| `t10-pesanan-online` | Pesanan online sebagai pemilik | Seeder |
| `t10-pesanan-detail-baru` | Detail pesanan baru sebagai pekerja | Tambahan |
| `t10-pesanan-dialog-bayar` | Pembayaran saat menandai selesai | Tambahan |
| `t10-pesanan-selesai` | Pesanan selesai dan tercatat sebagai penjualan | Tambahan |
| `t11-catatan-pemilik` | Catatan toko sebagai pemilik | Seeder |
| `t11-catatan-cari` | Hasil pencarian "retur" | Seeder |
| `t11-catatan-tulis` | Form tulis catatan | Seeder |
| `t11-catatan-baca-pekerja` | Pekerja membaca SOP tanpa tombol Ubah | Seeder |
| `t12-beranda` | Beranda lengkap | Seeder |
| `t12-beranda-setelah-transaksi` | Beranda setelah transaksi tambahan | Tambahan |

Tanggal dan jam di gambar mengikuti waktu pengambilan. Alamat `127.0.0.1:8123` adalah server sementara, bukan alamat publik. Seeder memakai tanggal saat dijalankan, sehingga tanggal dan jam akan berbeda bila gambar diambil ulang. Kode pesanan baru juga akan berbeda karena dibuat secara acak.
