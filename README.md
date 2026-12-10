# WarungKita

**Sistem Manajemen Informasi Toko Harian.** Aplikasi web untuk mencatat stok dan penjualan toko kebutuhan harian (kelontong, sembako, minimarket kecil). Satu tampilan responsif yang bisa dipakai di HP, tablet, dan laptop.

Studi kasus: Toko Harian Mutia, Pasar Tuah Sarumpun KM 4, Perawang, Kab. Siak, Riau.

Proyek ini dikerjakan untuk mata kuliah Sistem Informasi Manajemen (SIM), Kewirausahaan TI, dan Manajemen Basis Data (MBD), UIN Sultan Syarif Kasim Riau.

## Fitur

- **Stok barang**: sisa stok, riwayat stok, barang dengan stok menipis, foto barang dan kategori.
- **Barang masuk**: pencatatan belanja dari pemasok.
- **Kasir**: pencatatan penjualan, pilihan metode bayar, hitung kembalian, cetak struk, dan pindai barcode lewat kamera.
- **Rekap**: ringkasan harian, mingguan, bulanan, dan tahunan.
- **Pemasok**: login sendiri untuk melihat sisa stok barangnya, riwayat kiriman, dan profil; kiriman barang dari pemasok dicatat dan diterima oleh toko.
- **Pemberitahuan**: peringatan saat stok menipis.
- **Katalog dan pesanan online** untuk pembeli.
- **Catatan** untuk pengetahuan internal toko.
- **Keamanan**: login berperan, pembatasan percobaan kata sandi, sesi berakhir otomatis, halaman 403 dan 404.

## Teknologi

Laravel, Blade, Bootstrap 5, Sass, Vite, dan MySQL.

## Menjalankan di laptop

Syarat: PHP, Composer, Node.js, dan MySQL (cara termudah: Laragon di Windows).

```powershell
git clone https://github.com/riskykrnwan/SMITH.git
cd SMITH
composer install
copy .env.example .env
php artisan key:generate
```

Buat database kosong di MySQL, lalu atur `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di file `.env` milik sendiri (file ini tidak ikut ke GitHub). Setelah itu:

```powershell
php artisan migrate
npm install
npm run dev
```

Buka aplikasi lewat alamat yang dilayani server lokal (di Laragon biasanya `smith.test`).

Menjalankan pengujian:

```powershell
php artisan test
```

## Dokumentasi

| Folder | Isi |
|---|---|
| `docs/desain/` | Desain sistem: database, keamanan, dan rancangan tiap layar |
| `docs/mbd/` | Tugas besar MBD: database `db_smith`, file SQL, ERD, dan flowchart |
| `docs/laporan/` | Bahan laporan tugas |

## Bekerja bareng

- Jangan commit file `.env`, password, atau token.
- Kerjakan perubahan di branch sendiri (`git checkout -b nama-fitur`), lalu buka pull request ke `main`.
- Sebelum mulai kerja, jalankan `git pull`.
