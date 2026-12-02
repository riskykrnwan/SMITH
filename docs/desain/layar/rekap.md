# Rekap (pemilik)

Screenshot: `RekapLaptop.png`, `RekapTablet.png`, `RekapHP.png` (desain awal: Rekap harian). Sejak 2 Desember 2026 menu bernama **Rekap** dengan tab Harian, Mingguan, Bulanan, Tahunan; lihat "Rekap per periode" di bawah. Bagian sebelumnya tetap berlaku untuk tab Harian kecuali yang diganti di sana.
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

## Rekap per periode (2 Desember 2026)

Permintaan pengguna. Butir bertanda saran adalah keputusan penerapan Claude yang belum dikonfirmasi.

1. **Satu halaman, empat tab:** Harian, Mingguan, Bulanan, Tahunan (`x-segmented` mode tautan; bisa digeser di layar sempit). Judul "Rekap", subjudul "Ringkasan uang dan barang per hari, minggu, bulan, atau tahun." Menu: **Rekap** (`chart-bar`).
2. **Alamat:** `/rekap?periode=harian|mingguan|bulanan|tahunan&tanggal=YYYY-MM-DD`. Tanpa `periode` = harian, jadi tautan lama `/rekap?tanggal=...` tetap jalan. `tanggal` boleh tanggal mana saja di dalam periode; tautan yang dibuat aplikasi memakai hari pertama periode, dan tanpa `tanggal` untuk periode berjalan. Periode tidak sah kembali ke harian dengan pesan "Periode tidak sah. Rekap harian yang ditampilkan."; tanggal setelah hari ini ditolak seperti keputusan 2 dan kembali ke periode berjalan dengan jenis yang sama.
3. **Periode (WIB):** Harian 00.00 sampai 23.59; Mingguan Senin sampai Minggu; Bulanan bulan kalender; Tahunan 1 Januari sampai 31 Desember. Query memakai `waktu >= awal` dan `waktu < awal periode berikutnya` (`App\Support\PeriodeRekap`).
4. **Pindah periode:** tombol panah sebelumnya, tombol periode (membuka pemilih tanggal; tanggal terpilih memuat periode yang memuatnya), dan panah berikutnya. Panah berikutnya mati di periode berjalan. Saran: tab membawa tanggal yang sedang dilihat (mis. dari Harian 20 Nov ke Mingguan 16 sampai 22 Nov).
5. **Isi yang sama di keempat tab:**
   - Empat kartu: **Penjualan**, **Transaksi** (keduanya dengan perbandingan: "Naik 12%", "Turun 5%", "Sama", atau "Belum ada pembanding" bila pembandingnya nol; keterangan rentang pembanding kecil di bawah persentase), **Barang masuk** (+ jumlah nota pemasok), **Selisih uang** (+ "Belum dikurangi sewa, listrik, gaji"). Saran: persen dibulatkan ke arah nol, di bawah 1% ditulis "<1%".
   - **Rentang pembanding (DIPUTUSKAN, pengguna, 2 Desember 2026):** periode yang sudah lewat dibandingkan penuh dengan penuh ("dari minggu sebelumnya"). Periode berjalan dibandingkan dengan rentang yang sama panjangnya di periode sebelumnya (`PeriodeRekap::rentangPembanding`): Harian dengan kemarin sampai jam yang sama ("dibanding kemarin sampai pukul 10.00"); Mingguan dengan Senin sampai hari yang sama minggu lalu ("dibanding Senin–Rabu minggu lalu", Senin: "dibanding Senin minggu lalu"); Bulanan dengan tanggal 1 sampai tanggal yang sama bulan lalu, atau tanggal terakhirnya bila bulan lalu lebih pendek (31 Maret: "dibanding 1–28 Februari"; Januari: "dibanding 1–5 Desember 2025"); Tahunan dengan 1 Januari sampai tanggal yang sama tahun lalu ("dibanding 1 Januari – 7 Desember 2025"; 29 Februari dibanding sampai 28 Februari). Hari pembanding dihitung penuh, kecuali Harian yang berhenti di jam sekarang. Angka periode berjalan yang dibandingkan adalah angka yang tampil di kartu.
   - **Grafik** `x-bar-chart`: per jam (Harian, 24 batang), per hari (Mingguan, 7), per tanggal (Bulanan, 28 sampai 31), per bulan (Tahunan, 12). Saran: label di bawah batang dijarangkan (tiap 3 jam, tanggal 1 dan kelipatan 5, bulan ganjil), batang lebih dari 12 dirapatkan; batang yang disorot = jam, hari, atau bulan sekarang bila periode berjalan, bila tidak = nilai terbesar.
   - **Pembayaran**: Tunai, QRIS, Transfer, Belum tercatat (`x-rincian-bayar`, rumus `BerandaService::penjualanPerMetodeAntara`).
   - **Paling laris** (DIPUTUSKAN, pengguna, 2 Desember 2026; dulu "Paling sering dibeli" menurut jumlah): 5 barang menurut **nilai penjualan** (jumlah `item_penjualan.subtotal`) dalam periode, lalu jumlah transaksi, lalu nama, karena satuan tiap barang berbeda. Bilah mengikuti nilai rupiah (penuh = terbesar). Tiap baris: nama dan "Rp168.000", bilah, lalu "12 kg, 1 transaksi" kecil di bawahnya (dipisah koma, bukan titik tengah, sesuai aturan bahasa antarmuka). Barang yang dihapus tidak tampil. Halaman cetak: Barang, Jumlah, Transaksi, Penjualan.
   - **Pesanan online**: jumlah selesai (menurut waktu penjualannya) dan dibatalkan (menurut `pesanan.updated_at`, yaitu saat dibatalkan) dalam periode.
6. **Perlu dipesan hanya di tab Harian,** karena isinya stok saat ini, bukan data periode.
7. **Laba kotor tidak ditampilkan:** harga beli tidak tersimpan per penjualan (`database.md` Keputusan 8), jadi laba tidak bisa dihitung dengan benar.
8. **Halaman cetak** `/rekap/cetak` dengan parameter yang sama, untuk keempat periode. Judul menyebut periodenya: "Rekap harian Senin, 7 Desember 2026", "Rekap mingguan 7–13 Desember 2026", "Rekap mingguan 30 November – 6 Desember 2026", "Rekap bulanan Desember 2026", "Rekap tahunan 2026". Isi: ringkasan uang dengan perbandingan, pembayaran, penjualan per kelompok grafik (hanya yang ada penjualannya), paling laris, pesanan online, dan Perlu dipesan (Harian saja).
9. **Hitungan di database:** SUM, COUNT, dan GROUP BY (`HOUR`, `DATE`, `MONTH`), tanpa mengambil transaksi satu per satu (`RekapService`). Hanya penjualan berstatus `tersimpan`. Akses tetap hanya pemilik.

## Catatan penerapan

- Angka memakai hitungan yang sama dengan Beranda (`BerandaService`): penjualan dan jumlah transaksi per tanggal, barang masuk dan jumlah nota, daftar perlu dipesan, dan "Paling sering dibeli" (di Rekap jendelanya satu hari, tiga barang teratas, bilah penuh = nilai terbesar). Barang yang sudah dihapus tidak tampil di "Paling sering dibeli", sama dengan Beranda keputusan 3.
- **Perlu dipesan, DIPUTUSKAN (disetujui pengguna, 29 November 2026):** selalu mengikuti sisa stok saat ini, juga ketika tanggal lampau dipilih, karena tombol "Buat pesan" dipakai untuk memesan sekarang. Untuk tanggal lampau kartu dan halaman cetak menulis "Mengikuti sisa stok saat ini."
- **Tombol "Buat pesan" disembunyikan bila semua stok aman, DIPUTUSKAN (disetujui pengguna, 29 November 2026),** sama dengan Beranda; kartu menampilkan "Semua stok aman".
- Selisih uang boleh negatif (barang masuk lebih besar dari penjualan) dan tampil dengan tanda minus. Kalimat "Belum dikurangi sewa, listrik, gaji" tampil di semua ukuran layar, termasuk HP (desain HP menulis "sebelum biaya").
- Di HP tombol tanggal tetap tampil di bawah judul supaya tanggal bisa diganti; "Unduh rekap" hanya di laptop dan tablet, sesuai desain.
