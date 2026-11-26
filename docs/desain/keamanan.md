# Keamanan SMITH (tugas MIS 8)

Kebijakan, risiko, dan kontrol yang **wajib diimplementasikan**, bukan hanya ditulis di laporan. Tampilan yang berkaitan ada di `layar/keamanan.md`.

## Kontrol yang diimplementasikan

| No | Syarat tugas | Implementasi di Laravel | Terlihat di aplikasi |
|---|---|---|---|
| 1 | Login dan logout | Rute `GET/POST /masuk`, `POST /keluar` (dengan `@csrf`). Masuk memakai `nama_pengguna` atau `no_hp` + kata sandi. | Layar Masuk, tombol Keluar, toast "Anda sudah keluar." |
| 2 | Authentication | Guard `web` dengan model `Pengguna` (`config/auth.php`). Middleware `auth` di semua rute aplikasi. Akun `status = nonaktif` ditolak saat masuk dan sesinya diakhiri. | Tamu yang membuka `/beranda` diarahkan ke `/masuk`. |
| 2 | Authorization | Middleware `peran:pemilik` untuk rute khusus pemilik; Policy per model (`BarangPolicy`, `PesananPolicy`, `PengetahuanPolicy`, ...); global scope `toko_id` di setiap model bertoko. Menu disembunyikan **dan** rute ditolak di server. | Menu pekerja berbeda; halaman 403 "Halaman ini khusus pemilik". Data toko lain menjawab 404. |
| 3 | Password hashing | `Hash::make` (bcrypt bawaan Laravel, cost 12) lewat cast `'kata_sandi' => 'hashed'`. Kata sandi tidak pernah disimpan atau dicatat dalam bentuk asli. Minimal 8 karakter. Ganti kata sandi pekerja oleh pemilik. | Bantuan "Paling sedikit 8 karakter." di Daftar dan Tambah akun. |
| 4 | Session management | `SESSION_DRIVER=database`, `SESSION_LIFETIME=120` (menit tanpa aktivitas), `session()->regenerate()` setelah masuk, `invalidate()` + `regenerateToken()` saat keluar, cookie `http_only`, `same_site=lax`, `secure` di HTTPS. "Tetap masuk di perangkat ini" = remember token. | Lembar "Sesi berakhir"; menonaktifkan akun pekerja membuatnya keluar di permintaan berikutnya. |
| 5 | Input validation | Satu `FormRequest` per form. Aturan utama di bawah. Galat tampil di bawah kolom. Semua keluaran Blade memakai `{{ }}` (di-escape); `{!! !!}` dilarang untuk data pengguna. Query lewat Eloquent/parameter binding. | Pesan galat per kolom. |
| + | Pembatasan percobaan | `RateLimiter`: masuk 5 kali per menit per nama pengguna + IP; kirim pesanan online 5 per 10 menit per IP. | "Terlalu banyak percobaan masuk. Coba lagi dalam 58 detik." |
| + | Jejak | `riwayat_stok`, `dicatat_oleh`, `dibatalkan_oleh`, `ditangani_oleh`, `dibuat_oleh`, `diubah_oleh` mencatat siapa melakukan apa. Penolakan 403 dan masuk gagal ditulis ke log aplikasi (tanpa kata sandi). | Riwayat stok menampilkan nama pengguna; "Percobaan ini tercatat." |

Aturan validasi utama (saran yang dipakai):
- Masuk: `nama_pengguna` wajib; `kata_sandi` wajib.
- Akun: `nama_pengguna` 3–30 karakter, huruf kecil, angka, titik, garis bawah; `kata_sandi` minimal 8; `no_hp` angka 10–15 digit.
- Barang: nama wajib maks 120; `harga_jual` bilangan bulat ≥ 0; `isi_per_satuan_beli` > 0; `batas_pesan` ≥ 0; kategori dan satuan harus milik toko yang sama.
- Penjualan, barang masuk, penyesuaian: minimal satu baris; jumlah > 0 (maks 3 desimal); barang milik toko; retur dan rusak tidak melebihi stok.
- Pesanan online: lihat `layar/toko-online.md`.
- Catatan: judul wajib maks 160; isi wajib maks 10.000 karakter; jenis `sop` atau `faq`.

Uji yang wajib ada (feature test): pekerja ditolak 403 di rute pemilik; pengguna toko A mendapat 404 untuk data toko B; tamu diarahkan ke /masuk; kata sandi tersimpan sebagai hash; percobaan masuk ke-6 dalam semenit ditolak; form dengan data tidak valid tidak menyimpan apa pun.

## Risiko keamanan

| No | Risiko | Dampak | Kontrol |
|---|---|---|---|
| 1 | Kata sandi ditebak berulang (brute force) atau kata sandi lemah | Orang lain masuk sebagai pemilik, melihat uang, mengubah stok | Hash bcrypt, minimal 8 karakter, batas 5 percobaan per menit, pesan galat tidak menyebut kolom yang salah |
| 2 | Akses melebihi hak: pekerja membuka rekap uang, atau toko A membuka data toko B dengan mengganti ID di URL | Data keuangan bocor, data toko lain terbaca atau berubah | Middleware peran, Policy, global scope `toko_id`, jawaban 403/404, feature test |
| 3 | HP kasir tertinggal dalam keadaan masuk, atau pekerja berhenti kerja | Orang lain mencatat atau membatalkan penjualan atas nama pekerja | Sesi habis 120 menit, tombol Keluar, pemilik menonaktifkan akun, pembatalan pekerja hanya untuk penjualannya sendiri pada hari yang sama |
| 4 | Pesanan palsu atau isian berbahaya di halaman toko publik (spam, skrip) | Waktu toko terbuang, tampilan rusak, skrip berjalan di browser pemilik (XSS) | Validasi, rate limit, CSRF, escape keluaran Blade, stok baru berkurang saat Selesai |
| 5 | Data pribadi pelanggan (nama, nomor HP, alamat) bocor | Pelanggan dirugikan, kepercayaan turun | Hanya pengguna toko itu yang melihat, status pesanan butuh kode + nomor HP, nomor tidak ditulis ke log, HTTPS saat online |
| 6 | Data hilang karena server rusak atau salah hapus | Riwayat penjualan dan stok hilang | Soft delete, pembatalan tanpa hapus, cadangan harian `mysqldump` (saran, saat hosting) |

## Kebijakan keamanan penggunaan SMITH

Kebijakan ini ditampilkan di aplikasi (saran: halaman `/kebijakan`, tautan di layar Masuk dan Pengaturan) dan dipakai di laporan.

1. **Satu akun satu orang.** Setiap pekerja punya akun sendiri. Akun dan kata sandi tidak dipinjamkan.
2. **Kata sandi.** Minimal 8 karakter, tidak sama dengan nama pengguna atau nomor HP. Pemilik mengganti kata sandi pekerja bila bocor atau pekerja berhenti.
3. **Pekerja berhenti atau HP hilang.** Pemilik segera menonaktifkan akun pekerja di Pengaturan.
4. **Keluar dari perangkat bersama.** Tekan Keluar bila HP atau komputer dipakai orang lain. Sesi berakhir otomatis setelah 2 jam tanpa aktivitas.
5. **Hak akses.** Pekerja hanya mencatat jual, memproses pesanan online, melihat sisa stok, dan membaca catatan toko. Uang, harga beli, data barang, dan pengaturan hanya untuk pemilik.
6. **Data pelanggan.** Nama, nomor HP, dan alamat pemesan hanya dipakai untuk pesanan itu. Tidak dibagikan, tidak dipakai untuk promosi tanpa izin pelanggan.
7. **Koreksi data.** Data tidak dihapus untuk menutupi kesalahan. Penjualan yang salah dibatalkan, stok yang salah dikoreksi lewat penyesuaian, dan semuanya tercatat di riwayat.
8. **Laporan masalah.** Bila ada aktivitas aneh (penjualan yang tidak dikenal, masuk gagal berulang), pekerja melapor ke pemilik, dan pemilik mengganti kata sandi.
