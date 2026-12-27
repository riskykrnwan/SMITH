# Panduan demo WarungKita di localhost

Demo memakai **data contoh** (Toko Berkah Jaya, Beras, Minyak goreng, dan seterusnya). Semua nama, harga, dan nomor di demo adalah contoh, bukan data lapangan.

## a. Persiapan

1. **Bangun aset tampilan** (sekali, atau setiap kali kode tampilan berubah):
   ```
   npm run build
   ```
   Pastikan `npm run dev` **tidak** sedang berjalan dan berkas `public/hot` tidak ada. Bila ada, HP akan mencoba memuat aset dari `localhost:5173` dan tampil tanpa gaya.
2. **Isi ulang database dengan data contoh** (menghapus semua data di database yang dipakai `.env`):
   ```
   php artisan migrate:fresh --seed
   ```
3. **Hubungkan folder foto barang** (sekali per komputer). Foto barang yang diunggah disimpan di `storage/app/public/barang/`; perintah ini membuat tautan `public/storage` supaya fotonya bisa dibuka di peramban:
   ```
   php artisan storage:link
   ```
   Barang tanpa foto tetap memakai ikon kategori, jadi langkah ini hanya perlu bila Anda mengunggah foto.
4. **Ubah `.env` untuk demo** (lalu jalankan `php artisan config:clear` bila konfigurasi pernah di-cache):
   ```
   APP_NAME=WarungKita
   APP_DEBUG=false
   ```
   Biarkan `APP_ENV=local`. Dengan `APP_DEBUG=false` halaman galat tampil sebagai halaman WarungKita tanpa detail teknis, dan halaman uji `/_ui` tidak terdaftar. Jangan menyetel `SESSION_SECURE_COOKIE=true` karena demo memakai `http`. Isi `WARUNGKITA_WHATSAPP_TIM=62...` bila ingin tombol "Minta dibantu" dan "Tanya lewat WhatsApp" tampil; kosong pun tidak apa-apa.
5. **Jalankan server agar bisa dibuka dari HP di Wi-Fi yang sama:**
   ```
   php artisan serve --host=0.0.0.0 --port=8000
   ```
6. **Cari IP laptop** (Windows: `ipconfig`, lihat "IPv4 Address" di adaptor Wi-Fi, mis. `192.168.1.10`; macOS/Linux: `ip addr` atau `ifconfig`). Dari HP buka `http://192.168.1.10:8000`. Bila tidak terbuka, izinkan PHP di Windows Firewall untuk jaringan privat.
7. **Kamera pemindai barcode di HP Android** butuh asal yang dianggap aman. Di Chrome Android buka `chrome://flags`, cari **"Insecure origins treated as secure"**, isi `http://192.168.1.10:8000` (IP laptop Anda), pilih Enabled, lalu Relaunch. Di laptop sendiri (`http://localhost:8000`) kamera sudah boleh dipakai.

## b. Akun contoh

Kata sandi semua akun diatur lewat `WARUNGKITA_DEMO_PASSWORD` di `.env` (paling sedikit 12 karakter), dibaca seeder lewat `config('warungkita.demo_password')`:

- `APP_ENV=local` atau `testing` dan `WARUNGKITA_DEMO_PASSWORD` kosong: kata sandi contoh bawaan `rahasia123` (hanya untuk lokal dan tes).
- Lingkungan lain (mis. `production`, `demo`): `WARUNGKITA_DEMO_PASSWORD` wajib diisi. Bila kosong atau kurang dari 12 karakter, seeder berhenti dengan pesan dan tidak membuat akun atau data apa pun. Kata sandi dari `.env` tidak ditampilkan di layar saat seeding.
- `WARUNGKITA_DEMO_PASSWORD` yang diisi tetapi kurang dari 12 karakter ditolak di lingkungan mana pun, termasuk lokal.
- Nama env lama `SMITH_DEMO_PASSWORD` (dari sebelum ganti nama) masih dibaca sebagai cadangan bila `WARUNGKITA_DEMO_PASSWORD` tidak ada.
- Di `production`, `php artisan db:seed` tidak memuat data contoh sama sekali (`DatabaseSeeder` melewatinya).

Setelah mengubah `.env`, jalankan `php artisan config:clear` bila konfigurasi pernah di-cache.

| Peran | Nama pengguna | Mendarat di |
|---|---|---|
| Pemilik | `pemilik.berkah-jaya` | Beranda |
| Pekerja (Kasir) | `kasir1.berkah-jaya` | Catat jual |
| Pekerja (Pelayan) | `pelayan1.berkah-jaya` | Catat jual |
| Pemasok (Agen Sembako Maju) | `agen-sembako.berkah-jaya` | Sisa stok barang Agen Sembako Maju |

Halaman toko untuk pembeli: `http://<IP laptop>:8000/toko/berkah-jaya` (tanpa akun).

## c. Skenario demo tiga peran

Siapkan tiga jendela: **pemilik** di laptop, **pembeli** di jendela Incognito atau HP teman, **kasir** di HP atau tablet lain.

1. **Halaman depan** (`/`): tunjukkan Landing sebentar, lalu Masuk sebagai pemilik.
2. **Pemilik, Beranda**: penjualan hari ini, rincian pembayaran (Tunai, QRIS, Transfer, Belum tercatat), grafik 7 hari, stok menipis, pesanan online. Buka Pengaturan, tunjukkan "Terima pesanan online" menyala dan salin alamat toko.
3. **Pembeli, `/toko/berkah-jaya`**: pilih Beras dan Minyak goreng, isi nama dan nomor HP (nomor contoh, mis. `081200000009`), pilih Ambil di toko, kirim. Catat kode pesanan; buka "Cek pesanan" dengan kode dan nomor HP.
4. **Kasir, Pesanan online**: pesanan baru muncul (lencana di menu). Proses, lalu Siap.
5. **Kasir, Tandai selesai**: pilih metode bayar (mis. Tunai, isi uang diterima, lihat kembalian). Stok berkurang dan penjualan tercatat atas nama kasir. Tunjukkan status pesanan di jendela pembeli ikut berubah.
6. **Kasir, Catat jual**: ketuk barang atau pindai barcode, simpan, lalu cetak struk. Coba "Batalkan penjualan ini" untuk menunjukkan stok kembali.
7. **Kasir mencoba membuka `/rekap`**: halaman 403 "Halaman ini khusus pemilik" (aturan peran di server).
8. **Pemilik, Sisa stok dan Riwayat**: angka berkurang dari penjualan tadi; Riwayat menunjukkan kejadian per barang.
9. **Pemilik, Pesan ke pemasok**: ubah jumlah, isi pesan ikut berubah, tekan "Kirim lewat WhatsApp" (membuka wa.me ke nomor contoh; pesan tidak terkirim sendiri).
10. **Pemilik, Barang masuk**: catat nota 2 karton Minyak goreng, lihat stok bertambah 24 botol.
11. **Pemilik, Retur dan penyesuaian**: retur 1 botol bocor, tunjukkan kotak "Stok berubah dari X menjadi Y".
12. **Pemilik, Rekap**: tab Harian, lalu Mingguan, Bulanan, dan Tahunan. Penjualan dan transaksi dengan perbandingan ke periode sebelumnya, grafik, barang masuk, selisih uang, rincian metode bayar, pesanan online, lalu "Unduh rekap" (halaman cetak periode itu, simpan sebagai PDF).

Bonus: Daftar toko baru dari `/daftar` untuk menunjukkan Panduan awal empat langkah (perhatikan batas 3 pendaftaran per jam per IP).

## d. Fitur per layar dan kontrol keamanan

| Layar | Peran | Fitur utama |
|---|---|---|
| Halaman depan `/` | Tamu | Penjelasan WarungKita, paket (harga menyusul), pertanyaan |
| Masuk, Daftar | Tamu | Masuk dengan nama pengguna atau nomor HP; daftar toko baru |
| Panduan awal | Pemilik baru | Toko, barang pertama dengan stok awal, akun pekerja, ringkasan |
| Beranda | Pemilik | Statistik hari ini, pembayaran per metode, grafik, stok menipis, analisis 7 hari |
| Catat jual | Semua | Kartu barang, keranjang, bayar Tunai/QRIS/Transfer, kembalian, struk, barcode kamera, batalkan |
| Pesanan online | Semua | Baru, Diproses, Siap, Selesai, Batalkan dengan alasan |
| Toko publik `/toko/{slug}` | Pembeli | Katalog, pesan, cek status dengan kode + nomor HP |
| Sisa stok, Riwayat | Semua | Sisa dalam satuan beli dan jual, status Aman/Menipis/Habis, riwayat per barang |
| Catatan toko | Pemilik tulis, pekerja baca | SOP dan tanya jawab, cari dan saring |
| Barang masuk | Pemilik | Nota pemasok, konversi satuan beli ke jual |
| Pesan ke pemasok | Pemilik | Barang di bawah batas per pemasok, pesan WhatsApp |
| Rekap | Pemilik | Uang dan barang per hari, minggu, bulan, atau tahun, metode bayar, grafik, cetak |
| Data barang | Pemilik | Tambah, ubah, hapus barang; ikon otomatis per kategori |
| Retur dan penyesuaian | Pemilik | Retur, rusak, hitung ulang |
| Pemasok | Pemilik | Tambah, ubah, hapus pemasok |
| Pengaturan | Pemilik | Profil toko, pesanan online, akun pekerja, ganti kata sandi |

Kontrol keamanan utama (rincian di `docs/desain/keamanan.md`):

- **Masuk dan keluar** dengan CSRF; batas 5 percobaan masuk per menit; pesan galat tidak menyebut kolom yang salah.
- **Otorisasi di server**: middleware peran (pekerja 403 di layar pemilik), Policy, dan global scope `toko_id` (data toko lain 404).
- **Kata sandi** di-hash bcrypt, minimal 8 karakter, tidak pernah dicatat di log.
- **Sesi** di database, habis 120 menit, diganti saat masuk, dihapus saat keluar; menonaktifkan atau mengganti kata sandi mengeluarkan akun dari semua perangkat.
- **Validasi** lewat FormRequest di setiap form; keluaran selalu di-escape.
- **Batas kiriman**: pendaftaran 3 per jam per IP, pesanan online 5 per 10 menit per IP.
- **Header keamanan** (X-Frame-Options, CSP frame-ancestors, Permissions-Policy kamera) dan halaman galat 403, 404, 419, 429, 500 tanpa detail teknis.

## e. Masalah yang sering muncul

| Masalah | Penyebab | Solusi |
|---|---|---|
| `Failed to listen on 0.0.0.0:8000` | Port 8000 dipakai program lain (mis. server lama) | Tutup server lama, atau pakai `--port=8001` |
| HP tidak bisa membuka alamat | Beda Wi-Fi, IP salah, atau diblokir firewall | Pastikan satu jaringan, cek `ipconfig`, izinkan PHP di firewall |
| Tampilan tanpa gaya di HP | `npm run dev` berjalan (ada `public/hot`) atau aset belum dibangun | Hentikan `npm run dev`, hapus `public/hot`, jalankan `npm run build` |
| Kamera ditolak atau tidak muncul | Alamat `http://IP` tidak dianggap aman, atau izin kamera ditolak | Aktifkan flag "Insecure origins treated as secure" (bagian a.7), izinkan kamera di pengaturan situs Chrome |
| Barang tidak tampil di toko online | Stok 0 (mis. Air mineral di data contoh) atau "Tampilkan di toko online" mati | Catat Barang masuk atau hitung ulang; nyalakan "Tampilkan di toko online" di Ubah barang |
| Toko online "belum menerima pesanan" | Pengaturan "Terima pesanan online" mati | Nyalakan di Pengaturan |
| "Terlalu banyak..." saat mendaftar, masuk, atau memesan | Batas per IP (semua jendela di laptop yang sama memakai IP yang sama) | Tunggu sesuai hitung mundur, atau jalankan `php artisan cache:clear` sebelum demo |
| Foto barang tidak tampil (gambar rusak) | Tautan `public/storage` belum dibuat | Jalankan `php artisan storage:link` (bagian a.3) |
| "Halaman kedaluwarsa" (419) | Form terbuka terlalu lama atau sesi habis | Muat ulang halaman, masuk lagi |
| Tombol Kirim lewat WhatsApp tidak ada | Pemasok belum punya nomor sah | Lengkapi nomor di Pemasok (data contoh sudah berisi nomor contoh) |

## f. Saran pengembangan

- **Payment gateway QRIS** (mis. QRIS dinamis dari penyedia pembayaran) supaya status bayar tercatat otomatis, termasuk untuk pesanan online.
- **Impor barang dari Excel** di Data barang (sudah disebut di desain, belum dibangun).
- **Foto barang** diunggah pemilik (kolom `foto_path` sudah ada) sebagai pengganti ikon kategori.
- **Hosting dengan HTTPS** (VPS atau hosting Laravel) supaya bisa dipakai di luar jaringan lokal, kamera berjalan tanpa flag, dan cookie sesi `secure`.
- Pemulihan kata sandi lewat WhatsApp atau email, batas paket, dan laporan laba (perlu harga beli per barang).
