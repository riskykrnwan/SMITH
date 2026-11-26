# Masuk dan daftar (tamu)

Screenshot: `Auth.png` (laptop, tab Masuk), `AuthHP.png` (HP, tab Masuk), `DaftarHP.png` (HP, tab Daftar toko baru). Sumber: `sumber-canvas/Auth.src.html`.

## Laptop

Dua panel berdampingan. Kiri: panel krem `#FCF5E9` radius 24px (margin 16px) berisi logo + SMITH, judul "Toko Anda, tercatat rapi setiap hari" (hijau tua, 800), paragraf "Pekerja mencatat penjualan dari HP. Sisa stok terhitung sendiri. Pemilik melihat rekap dari mana saja.", dan ilustrasi toko di dasar panel (`aset/ilustrasi-toko.svg`). Kanan: tautan "Halaman depan" (`caret-left`) di pojok atas, lalu form selebar sekitar 420px yang dipusatkan vertikal.

## Tab Masuk

h1 "Masuk ke toko Anda", keterangan "Pemilik dan pekerja masuk di sini. Menu yang tampil menyesuaikan peran." Tab segmen **Masuk** / **Daftar toko baru** (tinggi 44px, radius 11px, aktif putih dengan bayangan tipis).
- **Nama pengguna atau nomor HP**, placeholder "contoh: kasir1"
- **Kata sandi**, tautan "Lupa kata sandi?" (hijau, di kanan label), tombol "Tampilkan" di dalam kolom (berganti "Sembunyikan")
- Kotak centang "Tetap masuk di perangkat ini" (bawaan tercentang)
- Tombol hijau penuh "Masuk"
- Catatan abu: "Pekerja memakai nama pengguna dan kata sandi yang dibuat pemilik toko."

Input: tinggi 48px, radius 12px, tepi `#8C968F`.

## Tab Daftar toko baru

h1 "Daftarkan toko Anda", keterangan "Isi empat hal ini. Setelah itu kami pandu menyiapkan toko dalam empat langkah."
- **Nama Anda**
- **Nomor WhatsApp**, placeholder "08xx xxxx xxxx", bantuan "Dipakai untuk masuk dan memulihkan akun."
- **Nama toko**, placeholder "contoh: Toko Berkah Jaya"
- **Kata sandi**, bantuan "Paling sedikit 8 karakter."
- Tombol hijau penuh "Daftar dan siapkan toko"
- Catatan: "Hanya pemilik yang mendaftar. Akun pekerja dibuat pemilik setelah toko siap."

Setelah mendaftar, pengguna masuk ke Panduan awal (`panduan-awal.md`).

## HP

Tanpa panel krem. Baris atas: logo + SMITH di kiri, tautan "Halaman depan" di kanan. Form di bawahnya (masuk: dipusatkan vertikal; daftar: mulai dari atas). Tab, kolom, dan tombol selebar penuh. Padding samping 24px.

## Perilaku

- Setelah masuk: pemilik ke Beranda, pekerja ke Catat jual.
- Galat masuk (saran, tidak digambar): pesan di atas tombol yang tidak menyebut mana yang salah ("Nama pengguna atau kata sandi tidak cocok.").
- Pekerja tidak mendaftar sendiri; akun pekerja dibuat pemilik di Pengaturan atau Panduan awal.
