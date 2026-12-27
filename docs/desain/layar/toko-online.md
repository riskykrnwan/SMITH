# Halaman toko untuk pelanggan (tamu)

Layar baru untuk tugas MIS 10. Dibuka pelanggan tanpa akun. Tidak memakai kerangka aplikasi (tanpa sidebar dan top bar WarungKita).

Screenshot (`screenshot/baru/`): `TokoOnlineHP.png`, `TokoOnlineLaptop.png`, `TokoPesanHP.png`, `TokoStatusHP.png`. HP adalah tampilan utama karena pelanggan membuka dari tautan WhatsApp.

Rute saran: `/toko/{slug}` (katalog), `/toko/{slug}/pesan` (data pemesan), `/toko/{slug}/pesanan/{kode}` (status, perlu nomor HP). Halaman hanya aktif bila `toko.terima_pesanan_online` = true; bila tidak, tampilkan "Toko ini belum menerima pesanan online."

## Susunan

**Kepala (semua halaman):** ubin `storefront` (latar daun), nama toko tebal, baris kecil "Buka 07.00 sampai 21.00" (laptop: diawali lokasi), badge "Buka" hijau di kanan. Saran: badge "Tutup" netral di luar jam buka; pesanan tetap boleh dikirim dan diproses saat toko buka.

**Katalog HP:** judul 22px "Pesan dari rumah, ambil atau diantar", subjudul "Pilih barang, kirim pesanan, lalu toko menghubungi Anda. Bayar saat barang diterima."; kolom cari "Cari barang"; chip kategori (Semua aktif hijau); kisi kartu barang minimal 150px (area gambar barang, nama, harga tebal + "/ satuan jual"; tombol "+ Tambah" atau stepper −/+ bila sudah dipilih, kartu terpilih bertepi hijau 2px); catatan kecil "Barang yang habis tidak ditampilkan. Halaman ini dibuat dengan WarungKita."; bilah bawah: jumlah barang + total 20px/800, tombol hijau "Lanjut pesan".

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

## Catatan penerapan (tahap 5c, saran Claude)

Butir bertanda DIPUTUSKAN sudah disetujui pengguna; sisanya saran yang belum dikonfirmasi.

1. **Keranjang di sesi server**, bukan di peramban: "Lanjut pesan" mengirim jumlah ke `POST /toko/{slug}/keranjang`, server memeriksa barang (milik toko, tampil online, stok cukup) lalu menyimpannya di sesi. Halaman data pemesan meringkas dengan harga database saat itu dan memberi tahu bila harga berubah. Pesanan memakai harga database saat dikirim (snapshot), bukan harga dari peramban.
2. **Stepper bilangan bulat** di katalog, paling banyak stok utuh saat ini. Server tetap menerima jumlah sampai 3 desimal.
3. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **Kode pesanan `PSN-` + 6 huruf acak** dari 31 huruf dan angka (tanpa 0, O, 1, I, L), dibuat dengan `random_int`, unik per toko. Contoh desain memakai 4 huruf (`PSN-7F3K`); 6 huruf dipilih supaya lebih sulit ditebak. Pesanan contoh di seeder tetap 4 huruf.
4. **Batas kirim pesanan: 5 pesanan berhasil per 10 menit per IP.** Percobaan yang gagal validasi tidak dihitung, supaya pelanggan yang salah ketik tidak terkunci. Pesan: "Terlalu banyak pesanan dari perangkat ini. Coba lagi beberapa menit lagi."
5. **Jebakan robot:** kolom tersembunyi `situs` harus kosong; bila terisi pesanan ditolak dengan "Pesanan tidak bisa dikirim. Muat ulang halaman lalu coba lagi."
6. **Halaman status** terbuka tanpa bertanya hanya untuk peramban yang mengirim pesanan itu. Peramban lain melihat form Cek pesanan (kode + nomor HP), dengan jawaban yang sama baik kodenya ada maupun tidak. Galat cek: "Kode pesanan atau nomor HP tidak cocok."; 5 kegagalan per 10 menit per IP per toko lalu ditolak sementara. Halaman status tidak menampilkan nama, nomor HP, alamat, atau alasan pembatalan.
7. **Tautan "Cek pesanan"** ada di catatan bawah katalog ("Sudah memesan? Cek pesanan") karena desain tidak menggambar letaknya.
8. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **"Hubungi toko"** memakai nomor WhatsApp toko (`toko.no_whatsapp`, diisi pemilik di Pengaturan, tahap 5e), bukan nomor pemilik. Bila kosong atau tidak lengkap (mis. nomor contoh yang disamarkan), tombolnya tidak tampil.
9. **Pesanan dibatalkan** tampil di halaman status sebagai "Pesanan ini dibatalkan toko. Hubungi toko bila ada pertanyaan."
10. **Laptop (>= 1180px)** memakai panel "Pesanan Anda"; HP dan tablet memakai bilah bawah. Halaman data pemesan, status, dan cek tetap satu kolom (maks 560px) di layar lebar.
11. **Form yang terlalu lama terbuka (419)** di halaman toko kembali ke katalog dengan pesan "Halaman sudah terlalu lama terbuka. Silakan pilih barang lagi."
12. DIPUTUSKAN (permintaan pengguna, tahap 10b). **Foto barang besar di katalog.** Ubin ikon 52px diganti area gambar 1:1 selebar kartu (sampai tepi kartu, sudut atas mengikuti sudut kartu). Foto unggahan memenuhi area (`object-fit: cover`). Barang tanpa foto memakai area yang sama berlatar krem dengan ikon kategori di tengah (40% lebar area, paling besar 80px), jadi kartu dalam satu baris tetap sama tinggi. Gambar `loading="lazy"`, alt nama barang, `width`/`height` diisi. Panel "Pesanan Anda" tetap memakai ubin kecil.

