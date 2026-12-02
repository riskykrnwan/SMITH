# Catat jual (pemilik dan pekerja)

Screenshot: `JualLaptop.png`, `JualTablet.png`, `JualHP.png`, `JualPekerjaHP.png`, `JualBerhasilLaptop.png`, `JualBerhasilHP.png`.
Judul "Catat penjualan", subjudul "Pilih barang yang dibeli, atur jumlahnya, lalu simpan." Layar utama pekerja dan layar yang paling sering dipakai.

## Susunan

**Laptop dan tablet:** dua kolom. Kiri: kartu putih berisi kolom cari ("Cari barang atau scan barcode", ikon `magnifying-glass` dan `barcode`), chip kategori (Semua, Sembako, Makanan, Minuman), dan grid kartu barang (otomatis, lebar minimal 150px). Kanan: panel **Pesanan** (344px di laptop, 320px di tablet).

**HP:** satu kolom. Kolom cari, chip kategori (bisa digulir mendatar), grid dua kolom kartu barang (lebar minimal 140px), lalu kartu **Pesanan** penuh lebar di bawah grid (kepala dan baris dengan penghitung, tanpa total dan tombol simpan). Total dan tombol dipindah ke **bilah bawah yang menempel di dasar layar** (di luar area gulir): latar putih, garis atas `#E6E9E4`, padding `10px 16px 14px`. Kiri "3 barang" 14px abu di atas total "Rp46.000" 21px/800, kanan tombol hijau "Simpan penjualan" (tinggi 52px, mengisi sisa lebar).

## Kartu barang

Lihat `komponen.md`. Menampilkan ikon, nama, harga per satuan jual, dan sisa stok dengan titik warna. Mengetuk kartu menambah 1 ke pesanan, kartu berubah jadi terpilih dengan lingkaran kuning berisi jumlah.

Ubin gambar 68px (tahap 10b, permintaan pengguna; desain awal 52px). Foto unggahan memenuhi ubin dan dipotong rapi; barang tanpa foto memakai ikon kategori 40px di tengah ubin krem. Jumlah kolom grid tidak berubah. Daftar di panel Pesanan tetap memakai ubin kecil.

## Panel pesanan

Kepala: ikon, "Pesanan", "3 barang" (jumlah semua satuan), "Kosongkan". Baris: ikon barang, nama, `Rp14.000 / kg`, penghitung, subtotal (`Rp28.000`). Garis putus, "Total" dan `Rp46.000` 26px/800, tombol hijau "Simpan penjualan". Kosong: ilustrasi `aset/ilustrasi-tas-belanja.svg` (170x132px), "Belum ada barang" 16px/700, "Ketuk barang di sebelah kiri untuk menambah." (HP: "di atas"), tombol simpan nonaktif (latar abu).

## Perilaku

1. Ketuk kartu: jumlah +1. Penghitung `+` dan `−` mengubah jumlah, mencapai 0 menghapus baris.
2. Chip kategori menyaring grid. Kolom cari menyaring nama dan kode barcode.
3. "Simpan penjualan": simpan, kurangi stok, tampilkan dialog **Penjualan disimpan** (lihat `komponen.md`, `x-modal`): centang beranimasi, "Rp46.000, 3 barang. Stok sudah dikurangi.", tombol "Catat penjualan baru" (kosongkan pesanan dan tutup) dan tombol teks "Batalkan penjualan ini" (membatalkan penjualan yang baru disimpan: status Dibatalkan, stok dikembalikan).
4. Penjualan tercatat atas nama pengguna yang masuk.
5. Barang yang habis (stok 0) ditampilkan dengan "Habis" merah. Desain tidak menentukan apakah tetap bisa dijual: sarankan menolak atau meminta konfirmasi, lalu tanyakan ke pengguna.

## Pekerja

Layar sama persis. Perbedaan hanya di kerangka: avatar "K", menu dua item, tanpa kartu "Masa uji coba" dan lencana.

## Animasi

Centang di dialog: `aset/animasi-centang-simpan.svg` (lingkaran hijau muda membesar, centang tergambar, titik-titik memercik). Matikan bila `prefers-reduced-motion`.

## Tahap 6: fitur kasir (tanpa desain visual)

Komponen dan token yang sudah ada (`x-modal`, `x-segmented`, `x-field`, `x-button`, `x-note`, `x-chip`).

### Keputusan (DIPUTUSKAN, permintaan pengguna tahap 6)

1. **Metode bayar dan uang diterima** disimpan di `penjualan.metode_bayar` (tunai, qris, transfer) dan `penjualan.uang_diterima`. Penjualan lama tetap null dan tampil "–" ("Belum tercatat" di rincian). Kembalian tidak disimpan: `uang_diterima − total`.
2. **"Simpan penjualan" membuka dialog Bayar**: total besar, segmented Tunai/QRIS/Transfer. Tunai: kolom uang diterima, tombol cepat "Uang pas" dan pecahan Rp10.000/20.000/50.000/100.000 terdekat di atas total, kembalian langsung; uang kurang menonaktifkan tombol simpan dengan "Uang kurang Rp…". QRIS/Transfer: "Cek uang sudah masuk sebelum menyimpan.", uang diterima = total.
3. **Server memeriksa ulang**: metode wajib; tunai ditolak bila uang diterima kurang dari total yang dihitung dari harga database ("Uang kurang Rp6.000. Total Rp46.000."), bukan total dari peramban. Penjualan tidak tersimpan dan stok tidak berubah.
4. **Peringatan stok kurang (Keputusan 3) tetap berjalan**: isian Bayar ikut terkirim saat "Tetap catat".
5. **Dialog "Penjualan disimpan"** menampilkan metode dan kembalian ("Tunai. Uang diterima Rp50.000, kembalian Rp4.000." atau "Dibayar dengan QRIS.") dan tombol "Cetak struk".
6. **Pesanan online "Tandai selesai"** juga membuka dialog Bayar (judul "Pembayaran pesanan"), karena pesanan dibayar saat diterima.
7. **Rincian per metode** (Tunai, QRIS, Transfer, Belum tercatat) di Rekap (keempat periode, layar dan halaman cetak) dan Beranda, hanya penjualan tersimpan, satu rumus (`BerandaService::penjualanPerMetodeAntara`, dipakai `RekapService`).
8. **Struk 58 mm** di `/penjualan/{id}/struk`: nama toko, lokasi, nomor WhatsApp toko bila ada, tanggal dan jam WIB, nomor penjualan, kasir (nama pendek), barang (jumlah x harga, subtotal), total, metode, uang diterima, kembalian, "Terima kasih". Penjualan dibatalkan diberi tanda DIBATALKAN. Pemilik dan pekerja boleh mencetak struk penjualan toko mereka; toko lain 404.
9. **Barcode kamera**: ikon kamera di kolom cari membuka dialog "Scan barcode" (kamera belakang bila ada). `BarcodeDetector` bawaan peramban bila tersedia; bila tidak, `@zxing/browser` (satu-satunya library baru, versi 0.2.1) dimuat dengan import dinamis hanya saat dialog dibuka. Kode yang cocok dengan `kode_barcode` barang di kasir menambah 1 (fungsi yang sama dengan pemindai USB), bunyi bip singkat (bisa dimatikan), kamera tetap terbuka; kode tidak dikenal: "Kode … belum terdaftar." tanpa menutup kamera. Galat jelas untuk izin ditolak, tidak ada kamera, kamera dipakai aplikasi lain, dan halaman bukan HTTPS atau localhost. Kamera selalu dimatikan saat dialog ditutup, halaman berpindah, atau tab tersembunyi.

### Catatan penerapan (DIPUTUSKAN, saran Claude, disetujui pengguna tahap 7)

1. **Jeda kode yang sama** dihitung dari saat kode itu **terakhir terlihat** kamera, bukan terakhir dihitung: barang yang ditahan di depan kamera hanya terhitung sekali; barang kedua yang sama terhitung setelah barang pertama disingkirkan dari pandangan kamera selama 1,5 detik. (Dengan jeda dari saat terakhir dihitung, barang yang ditahan bertambah setiap 1,5 detik.)
2. **Tombol cepat**: "Uang pas" lalu paling banyak tiga pecahan berbeda di atas total (mis. total Rp46.000: Rp50.000, Rp60.000, Rp100.000). Bila total tepat kelipatan pecahan, pecahan berikutnya yang dipakai.
3. **Kolom uang diterima** menerima "50000", "50.000", atau "Rp50.000"; tampil dengan titik ribuan. Paling banyak 12 angka.
4. **Uang kurang dicek sebelum stok**: bila uang kurang dan stok juga kurang, yang muncul lebih dulu pesan uang kurang di dialog Bayar.
5. **Galat isian Bayar dari server** membuka dialog Bayar lagi dengan pesannya, kecuali saat dialog "Tetap catat?" sedang terbuka.
6. **Nomor penjualan di struk**: `J-` + id penjualan 6 digit (mis. J-000459). Kasir = nama pendek pencatat (Keputusan 1). Pesanan online menampilkan kode pesanannya. Nomor WhatsApp toko yang disamarkan tidak dicetak.
7. **Kertas cetak struk**: halaman cetak bernama `struk`, lebar 58 mm dan tinggi 297 mm (CSS tidak punya tinggi otomatis); printer thermal memotong sesuai isi, PDF menyisakan ruang kosong di bawah. Halaman cetak Rekap tetap A4.
8. **"Cetak struk"** membuka halaman struk di tab yang sama dengan tautan "Kembali" dan tombol "Cetak struk" (dialog cetak peramban). Struk juga bisa dibuka dari detail pesanan online yang selesai.
9. **Bunyi bip** (1800 Hz, 80 ms, Web Audio) disimpan per peramban di localStorage; pilihan bawaan menyala.
10. **Format barcode** yang dicari `BarcodeDetector`: EAN-13, EAN-8, UPC-A, UPC-E, Code 128, Code 39, ITF, QR. ZXing memakai format bawaannya (semua format satu dimensi dan QR).
11. **Penjualan contoh di seeder** tidak diberi metode bayar (data contoh tidak menyebutnya), jadi tampil di rincian sebagai "Belum tercatat".

