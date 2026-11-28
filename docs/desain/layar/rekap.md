# Rekap harian (pemilik)

Screenshot: `RekapLaptop.png`, `RekapTablet.png`, `RekapHP.png`.
Judul "Rekap harian", subjudul "Ringkasan uang dan barang dalam satu hari." Laptop dan tablet: tombol tanggal "Senin, 7 Des 2026" dan "Unduh rekap" di kanan judul.

## Susunan

1. Tiga kartu: **Penjualan** (`money`, Rp2.350.000, "62 transaksi"), **Barang masuk** (`tray-arrow-down`, Rp1.150.000, "2 nota pemasok"), **Selisih uang** (`scales`, Rp1.200.000, "Belum dikurangi sewa, listrik, gaji"). Di HP digabung jadi satu kartu berbaris (label, angka tebal, catatan singkat di kanan, mis. "sebelum biaya").
2. Dua kartu sejajar (HP: bertumpuk):
   - **Paling sering dibeli**: tiga baris dengan ikon barang, nama, jumlah transaksi ("24 transaksi") rata kanan, dan bilah hijau panjang sebanding. Bilah penuh = nilai terbesar.
   - **Perlu dipesan**: tombol hijau "Buat pesan" di kepala, baris barang dengan badge ("Habis" merah, "Sisa 3 karton" kuning).

## Perilaku

- Tanggal dapat diganti untuk melihat hari lain (keputusan 2). Desain awal menyebut rekap "ditutup" mengikuti jam tutup di profil toko; untuk sekarang rekap memakai tanggal kalender (keputusan 1).
- Selisih uang = penjualan dikurangi barang masuk pada hari itu. Teks "belum dikurangi sewa, listrik, gaji" wajib tampil supaya angka tidak disalahartikan sebagai laba.
- "Buat pesan" menuju Pesan ke pemasok. "Unduh rekap" membuka halaman cetak rekap hari terpilih (keputusan 3).

## Keputusan

Diputuskan pemilik proyek, 28 November 2026 (tahap 5).

1. **Rekap per tanggal kalender WIB (00.00 sampai 23.59), DIPUTUSKAN.** Jam tutup toko belum dipakai. Penjualan dihitung menurut `penjualan.waktu`, barang masuk menurut `nota_masuk.tanggal`. Hanya penjualan berstatus `tersimpan` yang dihitung; penjualan yang dibatalkan tidak ikut di angka penjualan, jumlah transaksi, maupun "Paling sering dibeli".
2. **Tanggal lewat `?tanggal=YYYY-MM-DD`, DIPUTUSKAN.** Tanggal tidak boleh setelah hari ini. Tanggal masa depan ditolak dan halaman kembali ke rekap hari ini dengan pesan "Rekap hanya bisa dilihat sampai hari ini."; tanggal yang tidak sah (format salah, tanggal yang tidak ada) kembali ke hari ini dengan pesan "Tanggal tidak sah. Rekap hari ini yang ditampilkan.". Tombol tanggal membuka pemilih tanggal peramban dengan batas hari ini, lalu halaman dimuat ulang dengan tanggal terpilih.
3. **"Unduh rekap" membuka halaman cetak, DIPUTUSKAN.** `/rekap/cetak?tanggal=...` berisi rekap hari terpilih dalam tata letak lembar A4 yang rapi saat dicetak atau disimpan sebagai PDF lewat dialog cetak peramban. Tanpa library baru. Tombol "Unduh rekap" di kepala Beranda membuka halaman cetak hari ini. Aturan tanggal sama dengan keputusan 2.

## Catatan penerapan

- Angka memakai hitungan yang sama dengan Beranda (`BerandaService`): penjualan dan jumlah transaksi per tanggal, barang masuk dan jumlah nota, daftar perlu dipesan, dan "Paling sering dibeli" (di Rekap jendelanya satu hari, tiga barang teratas, bilah penuh = nilai terbesar). Barang yang sudah dihapus tidak tampil di "Paling sering dibeli", sama dengan Beranda keputusan 3.
- **Perlu dipesan, DIPUTUSKAN (disetujui pengguna, 29 November 2026):** selalu mengikuti sisa stok saat ini, juga ketika tanggal lampau dipilih, karena tombol "Buat pesan" dipakai untuk memesan sekarang. Untuk tanggal lampau kartu dan halaman cetak menulis "Mengikuti sisa stok saat ini."
- **Tombol "Buat pesan" disembunyikan bila semua stok aman, DIPUTUSKAN (disetujui pengguna, 29 November 2026),** sama dengan Beranda; kartu menampilkan "Semua stok aman".
- Selisih uang boleh negatif (barang masuk lebih besar dari penjualan) dan tampil dengan tanda minus. Kalimat "Belum dikurangi sewa, listrik, gaji" tampil di semua ukuran layar, termasuk HP (desain HP menulis "sebelum biaya").
- Di HP tombol tanggal tetap tampil di bawah judul supaya tanggal bisa diganti; "Unduh rekap" hanya di laptop dan tablet, sesuai desain.
