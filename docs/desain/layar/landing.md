# Halaman depan (tamu)

Screenshot: `Landing-1.png` sampai `Landing-3.png` (laptop, 1280px, dipotong dari satu halaman setinggi 6294px) dan `LandingHP-1.png` sampai `LandingHP-5.png` (HP, 390px, dipotong dari halaman setinggi 10446px), diurutkan dari atas. Versi utuh ada di `screenshot/penuh/`. Sumber: `sumber-canvas/Landing.src.html`.
Satu halaman gulir untuk pengunjung yang belum masuk. Tujuan: menjelaskan WarungKita dalam beberapa detik dan membawa pengunjung ke "Daftar toko gratis".

Angka dan nama toko di halaman ini adalah data contoh. Beri keterangan "Angka di atas hanya contoh tampilan." seperti di desain.

## Bagian, berurutan

1. **Navigasi**: logo + WarungKita di kiri, tautan "Fitur", "Cara kerja", "Paket", "Pertanyaan" (disembunyikan di HP), tombol teks "Masuk" dan tombol hijau "Daftar toko" di kanan. Karena nama WarungKita lebih panjang dari nama lama, di HP teks merek 18px (token teks logo), dan di bawah 430px serta di 700–819px hanya gambar logo yang tampil (tautan tetap ber-aria-label), supaya header tidak bisa digeser ke samping.
2. **Hero** (rata tengah): h1 "Catat jualan, stok toko terhitung sendiri". Paragraf: "WarungKita membantu toko kebutuhan harian, kelontong, sembako, dan minimarket. Pekerja mencatat penjualan dari HP, pemilik melihat sisa stok dan rekap dari mana saja." Tombol hijau "Daftar toko gratis" dan tombol putih "Lihat cara kerja". Catatan kecil: "Gratis selama masa uji coba. Bisa dibuka di HP, tablet, dan laptop." Di bawahnya ilustrasi pasar selebar layar (`aset/ilustrasi-pasar.svg`): tiga kios, kios tengah bertuliskan SEMBAKO, bendera segitiga, HP di meja kios yang layarnya berkedip kuning sesaat, truk pemasok yang masuk dari kanan, dan lencana "Stok +10 dus" dengan centang.
3. **"Dari lapak ke layar pemilik"**: pratinjau Beranda pemilik di dalam bingkai kartu (sidebar kecil + tiga statistik + grafik + stok menipis). Teks "Setiap penjualan dan barang masuk langsung tampil di beranda pemilik." Catatan: "Angka di atas hanya contoh tampilan."
4. **"Yang dikerjakan WarungKita setiap hari"**: subjudul "Empat pekerjaan yang biasanya dicatat di buku atau diingat-ingat, sekarang tersimpan di satu tempat." Empat blok bergantian kiri-kanan, tiap blok teks + visual:
   - "Penjualan tercatat dalam beberapa ketukan" (dua centang: "Salah catat bisa dibatalkan langsung setelah menyimpan", "Setiap penjualan tercatat atas nama pekerja yang mencatat"), visual: grid kartu barang.
   - "Beli per karton, jual per botol" (kalimat penutup: "Kalau sisa barang turun di bawah batas yang Anda tentukan, barang itu ditandai menipis."), visual: daftar Gula pasir (Aman), Minyak goreng (Menipis), Air mineral (Habis).
   - "Pesan ke pemasok tanpa mengetik ulang", visual: kartu pesan Agen Sembako Maju + tombol WhatsApp.
   - "Rekap harian saat toko tutup", visual: kartu rekap Senin, 7 Desember 2026.
5. **"Satu hari di toko pasar"**: subjudul "Contoh alur di toko yang buka pukul 07.00 sampai 21.00." Lini masa lima titik: 07.00 Toko buka (`storefront`), 10.00 Pembeli ramai (`receipt`), 13.20 Minyak menipis (`warning`, kuning), 15.00 Pesan ke pemasok (`chat-circle-text`), 21.00 Toko tutup (`chart-bar`). Ini memang urutan waktu, jadi jam boleh dipakai sebagai penanda.
6. **"Pemilik dan pekerja melihat menu yang berbeda"**: tabel Menu / Pekerja / Pemilik dengan tanda centang. Baris: Catat jual (pekerja ya), Sisa stok (pekerja ya), Beranda, Barang masuk, Pesan ke pemasok, Rekap harian, Data barang dan harga, Akun pekerja dan paket (pekerja tidak, pemilik ya). Di samping tabel ada ilustrasi dua HP (`aset/ilustrasi-peran-dua-hp.svg`). Teks: "Pekerja cukup dua halaman untuk bekerja. Harga, data barang, dan rekap uang tetap di tangan pemilik."
7. **Paket**: "Selama masa uji coba semua fitur terbuka tanpa biaya. Harga setiap paket diumumkan setelah uji coba selesai." Tiga kartu paket (`x-plan-card`): Gratis ("Untuk mencoba di toko kecil."), Toko (utama, hijau tua, "Untuk toko dengan pekerja."), Pendampingan ("Untuk toko yang ingin langsung jalan."). Setiap kartu bertanda "Harga menyusul". Tombol: "Daftar toko" (dua pertama), "Tanya lewat WhatsApp" (Pendampingan).
8. **"Pertanyaan yang sering muncul"**: lima akordeon (`caret-down`). Isi di `sumber-canvas/Landing.src.html`: dipakai di HP, barang per karton dijual per botol, siapa membuat akun pekerja, data barang banyak (impor Excel atau Pendampingan), berapa harganya.
9. **Ajakan penutup**: "Coba WarungKita di toko Anda selama masa uji coba", "Daftarkan toko, isi beberapa barang, lalu bagikan akses ke pekerja.", tombol "Daftar toko gratis" dan "Masuk".
10. **Footer**: logo, "Fitur", "Paket", "Masuk", "© 2026 WarungKita".

## HP

Satu kolom. Navigasi hanya logo + "Masuk" + "Daftar toko". Hero tetap rata tengah, tombol bertumpuk. Ilustrasi pasar lebih lebar dari layar (760px) dan dipusatkan, sehingga ujung kiri-kanan terpotong (truk pemasok terpotong di desain; boleh diperbaiki dengan menggulirkan ilustrasi atau memakai `ilustrasi-toko.svg` yang lebih sempit). Blok fitur: teks di atas, visual di bawah. Paket bertumpuk. Padding samping 20px (laptop 32px).

## Gerak

Satu momen gerak yang tidak dipicu pengguna, di ilustrasi hero (SMIL di dalam SVG, sekali putar saat dimuat): truk pemasok meluncur dari kanan (2 detik), lencana "Stok +10 dus" muncul (2,5 detik), layar HP berkedip kuning. Tidak ada animasi masuk per bagian. Matikan bila `prefers-reduced-motion`.

## Catatan penerapan (tahap 8, DIPUTUSKAN, saran Claude, disetujui pengguna tahap 9)

1. **Rute `/`**: tamu melihat Landing; pengguna yang sudah masuk diarahkan ke halaman awal perannya (pemilik Beranda, atau Panduan awal bila belum selesai; pekerja Catat jual).
2. **Navigasi HP** menampilkan logo, "Masuk", dan "Daftar toko" sesuai teks spesifikasi (screenshot HP hanya memperlihatkan "Daftar toko"), karena pekerja masuk dari HP.
3. **"Tanya lewat WhatsApp"** (paket Pendampingan) memakai nomor tim dari konfigurasi `WARUNGKITA_WHATSAPP_TIM` (`config/warungkita.php`). Nomor tidak dikarang; bila kosong, tombol diganti teks "Kontak tim menyusul".
4. **Teks desain dipakai apa adanya**, termasuk paket ("Harga menyusul", "Jumlah barang dibatasi") tanpa angka (Keputusan 10). *Tahap 9 (keputusan pengguna):* teks pekerja disesuaikan dengan Keputusan 11: tabel peran ditambah baris Pesanan online dan Catatan toko (pekerja ya), kalimat "Pekerja cukup membuka Catat jual, Pesanan online, Sisa stok, dan Catatan toko.", dan jawaban FAQ akun pekerja ikut disesuaikan. Jawaban FAQ data banyak menjadi "Impor dari Excel sedang dikembangkan; untuk sekarang barang ditambah lewat Data barang."
5. **Warna canvas di luar `token.md`** diganti token terdekat: `#EEF1EC` jadi `$garis-sangat-halus` (#EEF0EC), `#DCEADF`/`#C9DCCB`/`#6FA182` di atas hijau jadi `$daun`, `#C9D1CA`/`#B4BDB9` jadi `$tepi-netral`.
6. **Gerak**: ilustrasi pasar ditanam langsung sebagai SVG supaya animasinya (sekali putar) langsung ke keadaan akhir bila `prefers-reduced-motion`. Akordeon FAQ memakai `<details>`; panah berputar 150 ms dan mati saat gerak dikurangi. Tidak ada animasi masuk per bagian.
7. **Ilustrasi HP** tetap 760px dipusatkan dan terpotong seperti desain (truk tidak terlihat di HP).
