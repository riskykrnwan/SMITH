# Masuk dan daftar (tamu)

Screenshot: `Auth.png` (laptop, tab Masuk), `AuthHP.png` (HP, tab Masuk), `DaftarHP.png` (HP, tab Daftar toko baru). Sumber: `sumber-canvas/Auth.src.html`.

## Laptop

Dua panel berdampingan. Kiri: panel krem `#FCF5E9` radius 24px (margin 16px) berisi logo + WarungKita, judul "Toko Anda, tercatat rapi setiap hari" (hijau tua, 800), paragraf "Pekerja mencatat penjualan dari HP. Sisa stok terhitung sendiri. Pemilik melihat rekap dari mana saja.", dan ilustrasi toko di dasar panel (`aset/ilustrasi-toko.svg`). Kanan: tautan "Halaman depan" (`caret-left`) di pojok atas, lalu form selebar sekitar 420px yang dipusatkan vertikal.

## Tab Masuk

h1 "Masuk ke toko Anda", keterangan "Pemilik dan pekerja masuk di sini. Menu yang tampil menyesuaikan peran." Tab segmen **Masuk** / **Daftar toko baru** (tinggi 44px, radius 11px, aktif putih dengan bayangan tipis).
- **Nama pengguna atau nomor HP** (kotak kosong, lihat keputusan 3)
- **Kata sandi**, tautan "Lupa kata sandi?" (hijau, di kanan label), tombol "Tampilkan" di dalam kolom (berganti "Sembunyikan")
- Kotak centang "Tetap masuk di perangkat ini" (bawaan tercentang)
- Tombol hijau penuh "Masuk"
- Catatan abu: "Pekerja memakai nama pengguna dan kata sandi yang dibuat pemilik toko."

Input: tinggi 48px, radius 12px, tepi `#8C968F`.

## Tab Daftar toko baru

h1 "Daftarkan toko Anda", keterangan "Isi empat hal ini. Setelah itu kami pandu menyiapkan toko dalam empat langkah."
- **Nama Anda**
- **Nomor WhatsApp** (kotak kosong), bantuan "Dipakai untuk masuk dan memulihkan akun."
- **Nama toko** (kotak kosong)
- **Kata sandi**, bantuan "Paling sedikit 8 karakter."
- Tombol hijau penuh "Daftar dan siapkan toko"
- Catatan: "Hanya pemilik yang mendaftar. Akun pekerja dibuat pemilik setelah toko siap."

Setelah mendaftar, pengguna masuk ke Panduan awal (`panduan-awal.md`).

## HP

Tanpa panel krem. Baris atas: logo + WarungKita di kiri, tautan "Halaman depan" di kanan. Form di bawahnya (masuk: dipusatkan vertikal; daftar: mulai dari atas). Tab, kolom, dan tombol selebar penuh. Padding samping 24px.

## Perilaku

- Setelah masuk: pemilik ke Beranda, pekerja ke Catat jual.
- Galat masuk (saran, tidak digambar): pesan di atas tombol yang tidak menyebut mana yang salah ("Nama pengguna atau kata sandi tidak cocok.").
- Pekerja tidak mendaftar sendiri; akun pekerja dibuat pemilik di Pengaturan atau Panduan awal.

## Keputusan

Diputuskan pemilik proyek, 28 November 2026 (tahap 5b).

1. **"Lupa kata sandi?" membuka keterangan singkat, DIPUTUSKAN.** Dialog: pekerja minta pemilik toko mengganti kata sandi di Pengaturan; pemilik menghubungi admin WarungKita. Belum ada pemulihan otomatis (tautan atau kode lewat WhatsApp).
2. **Tautan "Halaman depan" disembunyikan, DIPUTUSKAN,** sampai layar Landing dibangun. Logo di HP tidak menjadi tautan dulu. *Tahap 8: Landing sudah dibangun; tautan "Halaman depan" dan logo HP kembali menuju `/`.*
3. **Kotak isian tanpa contoh data, DIPUTUSKAN** (pengguna, 1 Desember 2026). Placeholder contoh nama toko, nama orang, nama pengguna, lokasi, pemasok, dan nomor HP dihapus dari Masuk, Daftar, Panduan awal (langkah Toko dan Pekerja), Pengaturan (akun pekerja, profil toko), dan form Pemasok. Teks bantuan di bawah kotak tetap ada. Screenshot acuan masih menampilkan contoh lama; aturan ini yang berlaku.

## Catatan penerapan (tahap 5b, saran Claude)

Butir bertanda DIPUTUSKAN sudah disetujui pengguna; sisanya saran yang belum dikonfirmasi.

1. **Tab Masuk dan Daftar adalah dua alamat:** `/masuk` dan `/daftar`, satu tampilan (`auth/masuk.blade.php`). Tab berupa tautan (`x-segmented` mode tautan), jadi tetap jalan tanpa skrip dan galat validasi kembali ke tab yang benar.
2. **Galat masuk di kotak bahaya di atas tombol**, tidak di bawah kolom, supaya tidak menyebut kolom mana yang salah. Galat isian kosong ("Isi nama pengguna atau nomor HP.") tetap di bawah kolomnya.
3. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **Keadaan terkunci tampil pada percobaan ke-6**, yaitu saat server menolak karena batas 5 kali per menit sudah tercapai (sama dengan uji "percobaan ke-6 ditolak"). Tombol nonaktif sejak HTML dengan hitung mundur dari server; tanpa skrip tombol tetap nonaktif sampai halaman dimuat ulang, dan server tetap menolak sampai waktunya habis.
4. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **Slug toko dari nama toko** tanpa awalan "toko" ("Toko Berkah Jaya" = `berkah-jaya`), huruf kecil dan tanda hubung, paling panjang **19 karakter** dipotong di batas kata. Angka 19 berasal dari `nama_pengguna` varchar(50) = nama pendek pekerja (maks 30, Keputusan 1) + "." + slug. Slug yang sudah dipakai diberi akhiran `-2`, `-3`, dan seterusnya. Nama toko tanpa huruf atau angka memakai slug `toko`.
5. **Nomor WhatsApp** disimpan hanya angka, awalan 62 jadi 0, harus 10 sampai 15 angka dan diawali 0 setelah dinormalkan, serta unik di semua toko. Kata sandi minimal 8 karakter dan tidak boleh sama dengan nomor WhatsApp (dalam format apa pun).
6. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **Batas pendaftaran: 3 pendaftaran berhasil per jam per alamat IP.** Angkanya saran; percobaan yang gagal validasi tidak dihitung. Saat terlampaui, form menampilkan "Terlalu banyak pendaftaran dari jaringan ini. Coba lagi dalam N menit."
7. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **Isi toko baru:** `jenis` kosong (dipilih di Panduan awal), `paket` uji coba, `uji_coba_sampai` kosong (lama uji coba belum diputuskan), `terima_pesanan_online` mati. Kategori dan satuan dari `data-contoh.md` "Daftar pilihan awal" (`App\Support\PilihanAwal`, dipakai juga oleh seeder).
8. **Setelah mendaftar** pemilik langsung masuk (sesi baru, tanpa "tetap masuk") dan mendarat di Panduan awal langkah 1 (tahap 8; sebelumnya Beranda).
9. **"Sesi berakhir" muncul di tiga keadaan:** (a) di dalam aplikasi setelah 120 menit tanpa aktivitas di semua tab peramban itu (waktu aktivitas terakhir dibagi lewat localStorage), tidak dipasang bila "Tetap masuk" dipakai; (b) saat membuka halaman aplikasi setelah sesi habis, halaman Masuk dibuka dengan lembar itu (cookie penanda `warungkita_pernah_masuk`, dipasang saat masuk dan dihapus saat keluar); (c) saat form terkirim setelah sesi habis (419), tidak ada yang disimpan dan setelah masuk lagi pengguna kembali ke halaman tadi. Form Masuk atau Daftar yang terlalu lama terbuka kembali ke form dengan pesan "Halaman sudah terlalu lama terbuka. Silakan coba lagi."
10. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **Tombol Masuk nonaktif saat terkunci** memakai gaya nonaktif bawaan komponen (memudar, `komponen.md`), bukan abu `#B9C4BC` dari `layar/keamanan.md`, karena warna itu tidak ada di `token.md`.

## Sisa pekerjaan

- ~~Panduan awal~~: sudah dibangun (tahap 8). Pendaftaran diarahkan ke sana dan jenis toko diisi di langkah 1.
- ~~Halaman depan (Landing)~~: sudah dibangun (tahap 8); tautan "Halaman depan" dan tautan logo tampil lagi.
- ~~Ganti kata sandi pekerja oleh pemilik~~: sudah ada di Pengaturan (tahap 5e).
- **Halaman `/kebijakan`** (kebijakan keamanan, tautan di Masuk dan Pengaturan) belum dibangun.
