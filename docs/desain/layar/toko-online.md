# Halaman toko untuk pelanggan (tamu)

Layar baru untuk tugas MIS 10. Dibuka pelanggan tanpa akun. Tidak memakai kerangka aplikasi (tanpa sidebar dan top bar SMITH).

Screenshot (`screenshot/baru/`): `TokoOnlineHP.png`, `TokoOnlineLaptop.png`, `TokoPesanHP.png`, `TokoStatusHP.png`. HP adalah tampilan utama karena pelanggan membuka dari tautan WhatsApp.

Rute saran: `/toko/{slug}` (katalog), `/toko/{slug}/pesan` (data pemesan), `/toko/{slug}/pesanan/{kode}` (status, perlu nomor HP). Halaman hanya aktif bila `toko.terima_pesanan_online` = true; bila tidak, tampilkan "Toko ini belum menerima pesanan online."

## Susunan

**Kepala (semua halaman):** ubin `storefront` (latar daun), nama toko tebal, baris kecil "Buka 07.00 sampai 21.00" (laptop: diawali lokasi), badge "Buka" hijau di kanan. Saran: badge "Tutup" netral di luar jam buka; pesanan tetap boleh dikirim dan diproses saat toko buka.

**Katalog HP:** judul 22px "Pesan dari rumah, ambil atau diantar", subjudul "Pilih barang, kirim pesanan, lalu toko menghubungi Anda. Bayar saat barang diterima."; kolom cari "Cari barang"; chip kategori (Semua aktif hijau); kisi kartu barang minimal 150px (ikon barang 52px di ubin krem, nama, harga tebal + "/ satuan jual"; tombol "+ Tambah" atau stepper −/+ bila sudah dipilih, kartu terpilih bertepi hijau 2px); catatan kecil "Barang yang habis tidak ditampilkan. Halaman ini dibuat dengan SMITH."; bilah bawah: jumlah barang + total 20px/800, tombol hijau "Lanjut pesan".

**Katalog laptop:** isi maksimal 1120px di tengah; kiri katalog (kartu minimal 170px), kanan panel "Pesanan Anda" 340px (daftar barang dipilih, total 26px, tombol "Lanjut pesan", catatan "Bayar saat barang diterima. ...").

**Data pemesan (`TokoPesanHP`):** tautan kembali "Kembali pilih barang", judul "Data pemesan", kartu form: Nama; Nomor HP atau WhatsApp (bantuan: "Dipakai bersama kode pesanan untuk melihat status."); Cara terima (segmented Ambil di toko / Diantar); Alamat antar (textarea, "Wajib bila memilih Diantar.", disembunyikan bila Ambil); Catatan untuk toko (boleh kosong). Kartu Ringkasan dan total. Teks privasi dengan ikon `shield-check`: "Nama, nomor HP, dan alamat hanya dilihat oleh Toko Berkah Jaya untuk pesanan ini." Tombol "Kirim pesanan" (`paper-plane-tilt`).

**Terkirim dan status (`TokoStatusHP`):** ikon `check-circle` 80px di lingkaran daun, "Pesanan terkirim", kartu kode pesanan besar (28px/800, spasi huruf), petunjuk menyimpan kode, kartu Status vertikal (Baru, Diproses, Siap, Selesai; langkah yang sudah lewat bercentang hijau), tombol "Hubungi toko" (WhatsApp), tautan "Kembali ke halaman toko".

## Perilaku dan validasi

- Hanya barang `tampil_online` = true dan stok > 0. Harga dari `barang.harga_jual`.
- Validasi server (pesan galat di bawah kolom, warna bahaya): nama wajib 2–120 karakter; nomor HP wajib, hanya angka, 10–15 digit, awalan 08 atau 62; alamat wajib bila Diantar; minimal 1 barang; jumlah > 0 dan tidak melebihi stok saat ini ("Sisa beras tinggal 25 kg."). Teks bebas di-escape saat ditampilkan.
- Kirim dibatasi (rate limit) 5 pesanan per 10 menit per alamat IP; lebih dari itu: "Terlalu banyak pesanan dari perangkat ini. Coba lagi beberapa menit lagi."
- Keranjang disimpan di sesi browser; bila harga berubah sebelum kirim, tampilkan harga baru di ringkasan.
- Halaman status meminta kode + nomor HP; keduanya harus cocok. Tidak menampilkan data pelanggan lain.
- Tidak ada pembayaran online dan ongkos kirim (Keputusan 13).
