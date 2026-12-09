# Pemasok yang masuk (peran pemasok)

Tidak ada screenshot. Dibangun dengan token dan komponen yang ada: tabel dan daftar HP seperti Sisa stok, kartu nota seperti Riwayat, form seperti Pengaturan.

Permintaan pengguna, 2 Desember 2026: aktor baru **pemasok**. Butir bertanda saran adalah keputusan penerapan Claude yang belum dikonfirmasi.

## Akun pemasok

- Dibuat **pemilik** dari halaman Pemasok: kolom "Akun masuk" menampilkan **Belum ada akun**, **Aktif**, atau **Nonaktif**, dengan tautan **Buat akun masuk** atau **Atur akun** (`/pemasok/{pemasok}/akun`).
- Satu akun terhubung ke satu pemasok di satu toko: `pengguna.peran = pemasok`, `pengguna.pemasok_id`, `pengguna.toko_id`. Saran: satu pemasok paling banyak satu akun (`pemasok_id` unik).
- Nama pengguna mengikuti aturan akun lain (`AturanAkun`, `pengaturan.md` "Ubah akun"): bagian depan diisi pemilik, bagian toko tetap. Contoh: `agen-sembako.berkah-jaya`.
- Kata sandi awal dibuat pemilik. Pemilik bisa mengubah nama pengguna, kata sandi, dan status, seperti akun pekerja. Kata sandi diganti atau akun dinonaktifkan: akun keluar dari semua perangkat.
- Akun nonaktif tidak bisa masuk. Pemasok yang dihapus pemilik membuat akunnya nonaktif dan keluar dari semua perangkat. Saran: akun yang pemasoknya sudah dihapus juga ditolak walau statusnya aktif (`Pengguna::aktif()`).
- Saran: nama akun mengikuti nama pemasok (diubah pemilik); akun pemasok tidak punya nomor HP, jadi masuk dengan nama pengguna. Pemasok tidak muncul di Akun pekerja dan tidak bisa diubah lewat rute akun pekerja.
- Batas percobaan masuk sama dengan aktor lain (5 kali per menit per nama pengguna + IP).
- **Belum ada:** status "nonaktif" untuk pemasok itu sendiri (tabel `pemasok` tidak punya kolom status). Yang ada hanya hapus pemasok dan nonaktifkan akun.

## Menu dan kerangka

Empat item tanpa judul grup: **Sisa stok** (`package`), **Kirim barang** (`paper-plane-tilt`, 2 Desember 2026, `kirim-barang.md`), **Riwayat kiriman** (`truck`), **Profil pemasok** (`identification-card`). Tanpa kotak cari, tombol bantuan (Catatan toko), dan lencana. Lonceng berisi pemberitahuan tersimpan untuk pemasok ini (`pemberitahuan.md`). Avatar menampilkan nama pemasok dan peran "Pemasok". Setelah masuk, pemasok mendarat di Sisa stok.

| Layar | Rute |
|---|---|
| Sisa stok | `/pemasok-saya/stok` |
| Kirim barang | `/pemasok-saya/kirim`, satu kiriman `/pemasok-saya/kirim/{kiriman}` (`kirim-barang.md`) |
| Riwayat kiriman | `/pemasok-saya/kiriman`, satu nota `/pemasok-saya/kiriman/{nota}` |
| Profil pemasok | `/pemasok-saya/profil` (GET, PUT) |

## Sisa stok

- Judul "Sisa stok", subjudul "Barang yang Anda pasok ke {toko}. Dihitung otomatis dari penjualan dan barang masuk."
- Hanya barang yang **pemasok langganannya** (`barang.pemasok_id`) adalah pemasok ini.
- Kolom: Barang, Sisa, Status. Sisa dalam satuan jual lalu satuan beli: "36 botol (3 karton)", "40 botol (3 karton 4 botol)". Saran: stok minus tampil 0.
- Urutan: Habis, Menipis, Aman, lalu nama.
- Tidak tampil: harga beli, harga jual, penjualan, riwayat barang, tombol ubah.
- Tombol **Kirim barang** (`paper-plane-tilt`) di sebelah Hubungi toko, membuka form Kirim barang.
- Tombol **Hubungi toko** (`whatsapp-logo`) membuka `wa.me` ke nomor WhatsApp toko dengan pesan "Halo {toko}, ini {pemasok}." Saran: bila nomor toko kosong atau tidak sah, tombol nonaktif dengan keterangan "Nomor WhatsApp toko belum diisi pemilik, ...".

## Riwayat kiriman

- **Satu daftar gabungan (DIPUTUSKAN, pengguna, 2 Desember 2026):** kiriman pemasok ini (semua status, menurut tanggal kirim) dan nota barang masuk dengan `nota_masuk.pemasok_id` = pemasok ini yang dicatat pemilik sendiri (berlabel "Dicatat toko"), terbaru dulu (tanggal, lalu waktu dibuat), 10 per halaman dengan tombol "Lebih baru" dan "Lebih lama" serta "Halaman X dari Y". Nota yang dibuat dari kiriman yang diterima tidak tampil lagi, jadi kiriman itu tampil sekali saja.
- Kartu kiriman: "Surat jalan SJ-0412", "Dikirim 1 Des 2026", badge status (Dikirim, Diterima, Diterima sebagian, Ditolak, Dibatalkan), Total, alasan bila ditolak, tabel dengan "1 dari 2 karton" bila diterima sebagian dan harga yang dipakai toko ("Dikoreksi toko, dari Anda Rp195.000"), tombol "Buka kiriman". Tombol "Kirim barang" di kepala halaman.
- Setiap nota: judul ("Nota A-102" atau "Nota tanpa nomor"), tanggal, Total, dan tabel Barang, Jumlah, Harga beli, Subtotal. Harga beli di sini harga yang dibayar toko ke pemasok ini sendiri.
- "Buka nota" membuka satu nota (hanya baca, tampilan yang sama dengan halaman nota pemilik, tanpa nama pencatat). Nota pemasok lain atau toko lain: 404.

## Profil pemasok

- Nama pemasok hanya dibaca ("Nama hanya bisa diubah pemilik toko.").
- **Nomor WhatsApp** (opsional): dirapikan seperti form lain (hanya angka, 62 jadi 0), 10 sampai 15 angka.
- **Jadwal kirim** (opsional, teks bebas maks 120, mis. "Senin dan Kamis pagi"): kolom baru `pemasok.jadwal_kirim`.
- Setelah disimpan: "Profil disimpan." Perubahan langsung terlihat di halaman Pemasok milik pemilik (nomor dan "Kirim {jadwal}"). Saran: pemilik juga bisa mengisi jadwal kirim di Ubah pemasok.
- Yang disimpan hanya dua kolom itu untuk pemasok akun yang masuk; nama, id, atau toko yang dikirim lewat form diabaikan.

## Batas akses (server)

- Rute pemasok di grup `peran:pemasok`. Semua rute pemilik dan pekerja di grup `peran:pemilik,pekerja`, jadi pemasok ditolak 403 di semua rute selain halaman pemasok (Sisa stok, Kirim barang, Riwayat kiriman, Profil pemasok), Pemberitahuan, dan Keluar, termasuk `/cari`. Halaman 403 menampilkan "Halaman ini tidak tersedia" dan tombol "Kembali ke Sisa stok".
- Semua query lewat global scope toko, lalu difilter `pemasok_id` akun yang masuk di `PemasokSayaController`. Id pemasok tidak pernah diambil dari alamat atau isian.
- Pekerja tidak bisa membuat atau mengubah akun pemasok (rute di grup `peran:pemilik`). Pemilik tidak bisa mengatur akun pemasok toko lain (404).
- Halaman toko publik `/toko/{slug}` tetap terbuka untuk siapa saja, termasuk pemasok yang sedang masuk, karena memang halaman untuk tamu.

Uji: `tests/Feature/PemasokMasukTest.php`, `tests/Feature/KirimanTest.php`.
