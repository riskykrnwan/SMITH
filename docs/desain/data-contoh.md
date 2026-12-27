# Data contoh

Semua data di bawah adalah **data contoh** yang dipakai di desain dan di screenshot. Bukan data lapangan. Pakai untuk seeder (`DatabaseSeeder`) supaya tampilan Laravel bisa dicocokkan dengan screenshot, dan tampilkan sebagai "contoh" bila dipakai di demo. Jangan menambah barang, harga, atau nama toko nyata ke berkas ini.

Tanggal contoh: **Senin, 7 Des 2026**. Jam contoh penjualan terakhir: 10.42.

## Toko

| Kolom | Nilai |
|---|---|
| Nama toko | Toko Berkah Jaya |
| Jenis | Kebutuhan harian |
| Lokasi | Pasar Sentral, Blok B no. 12 |
| Jam buka | 07.00 sampai 21.00 |

## Pengguna

| Nama pengguna | Peran | Keterangan |
|---|---|---|
| Pemilik toko | Pemilik | avatar berinisial P di top bar |
| kasir1 | Kasir (pekerja) | status Aktif, avatar berinisial K |
| pelayan1 | Pelayan (pekerja) | status Aktif |

## Pemasok

| Nama | WhatsApp | Barang yang dipasok |
|---|---|---|
| Agen Sembako Maju | 08xx xxxx xxxx | Beras, minyak goreng, gula pasir, mi instan |
| Distributor Minuman | 08xx xxxx xxxx | Air mineral |

Desain menyamarkan nomor. Seeder memakai nomor contoh berformat sah yang jelas bukan nomor nyata (tahap 9): Agen Sembako Maju `081200000001`, Distributor Minuman `081200000002`, supaya tombol "Kirim lewat WhatsApp" tampil saat demo.

## Barang

| Barang | Kategori | Dibeli per | Isi | Dijual per | Harga jual | Batas pesan | Sisa (satuan beli) | Setara (satuan jual) | Status |
|---|---|---|---|---|---|---|---|---|---|
| Beras | Sembako | karung | 25 kg | kg | Rp14.000 | 2 karung | 1 karung | 25 kg | Menipis |
| Minyak goreng | Sembako | karton | 12 botol | botol | Rp18.000 | 5 karton | 3 karton | 36 botol | Menipis |
| Gula pasir | Sembako | bal | 20 bungkus | bungkus | Rp17.000 | 2 bal | 4 bal | 80 bungkus | Aman |
| Mi instan | Makanan | dus | 40 bungkus | bungkus | Rp3.500 | 3 dus | 6 dus | 240 bungkus | Aman |
| Air mineral | Minuman | dus | 24 botol | botol | Rp4.000 | 3 dus | 0 dus | 0 botol | Habis |

Pemasok per barang: beras, minyak goreng, gula pasir, mi instan dari Agen Sembako Maju; air mineral dari Distributor Minuman. Ikon barang: `aset/barang-beras.svg`, `barang-minyak.svg`, `barang-gula.svg`, `barang-mi.svg`, `barang-air.svg`.

Harga beli yang muncul di desain (hanya di layar Barang masuk): minyak goreng Rp195.000 per karton, air mineral Rp35.000 per dus. Harga beli barang lain tidak ada di desain; jangan diisi dengan angka karangan.

## Daftar pilihan awal

- **Satuan beli:** karton, dus, bal, karung, sak, papan, renteng, pak, lusin, kodi, slop, ikat
- **Satuan jual:** botol, bungkus, sachet, butir, pcs, kg, gram, liter, papan, renteng, pak
- **Kategori (18, tahap 9):** Sembako, Telur dan bahan segar, Makanan, Makanan ringan, Permen dan cokelat, Roti dan kue, Makanan beku, Minuman, Kopi dan teh, Susu, Bumbu dan saus, Sabun dan kebersihan, Kebersihan rumah, Bayi dan kewanitaan, Obat dan kesehatan, Rumah tangga, Gas dan galon, Kemasan. Setiap kategori punya ikon otomatis (`App\Support\GambarBarang`: nama barang, lalu kategori, lalu kata kunci sinonim, lalu ikon paket; ikon baru di `public/aset/kategori-*.svg`). Toko yang sudah ada tidak diubah; kategori lama tetap dipakai dan tetap mendapat ikon lewat nama atau sinonim.
- **Jenis toko (panduan awal):** Kebutuhan harian, Kelontong, Sembako, Grosir kecil, Minimarket, dan "Jenis lain" yang diketik pengguna

Daftar ini adalah isi awal. Pengguna dapat menambah lewat combobox, dan tambahan disimpan per toko.

## Catat jual (keadaan di screenshot)

Pesanan contoh: Beras 2 kg (Rp28.000) + Minyak goreng 1 botol (Rp18.000) = **Rp46.000**. Label "3 barang" di panel pesanan menjumlahkan semua satuan yang dipesan (2 + 1). Setelah disimpan: "Rp46.000, 3 barang. Stok sudah dikurangi."

## Beranda

- Penjualan hari ini Rp2.350.000, +6% dari kemarin
- Barang masuk Rp1.150.000, 2 nota dari 2 pemasok
- Perlu dipesan: 3 barang, 1 habis (air mineral)
- Penjualan 7 hari terakhir (Sel 1 Des sampai Sen 7 Des): 1.900.000 • 2.100.000 • 2.000.000 • 1.750.000 • 2.450.000 • 2.200.000 • 2.350.000. Sumbu y 0 sampai 3 jt.
- Stok menipis: Air mineral (Habis, batas pesan 3 dus), Minyak goreng (3 karton, batas 5), Beras (1 karung, batas 2)
- Penjualan terakhir:

| Waktu | Barang | Dicatat oleh | Total | Status |
|---|---|---|---|---|
| 10.42 | Beras 2 kg, minyak goreng 1 botol | kasir1 | Rp46.000 | Tersimpan |
| 10.31 | Mi instan 5 bungkus | pelayan1 | Rp17.500 | Tersimpan |
| 10.18 | Air mineral 2 botol | kasir1 | Rp8.000 | Dibatalkan |
| 10.05 | Gula pasir 1 bungkus | pelayan1 | Rp17.000 | Tersimpan |

## Rekap harian

- Penjualan Rp2.350.000 (62 transaksi), Barang masuk Rp1.150.000 (2 nota pemasok), Selisih uang Rp1.200.000 ("Belum dikurangi sewa, listrik, gaji")
- Paling sering dibeli: Mi instan 24 transaksi, Air mineral 18, Beras 15
- Perlu dipesan: Air mineral (Habis), Minyak goreng (Sisa 3 karton), Beras (Sisa 1 karung)

## Riwayat Minyak goreng

| Waktu | Kejadian | Oleh | Perubahan | Sisa (botol) |
|---|---|---|---|---|
| Hari ini 10.42 | Terjual | kasir1 | −1 botol | 36 |
| Hari ini 08.15 | Terjual | pelayan1 | −2 botol | 37 |
| Kemarin 19.30 | Retur, botol bocor | pemilik | −1 botol | 39 |
| Kemarin | Terjual, 14 transaksi | kasir1 | −20 botol | 40 |
| Kemarin 08.10 | Masuk dari Agen Sembako Maju | pemilik | +5 karton | 60 |

## Barang masuk (nota contoh)

Pemasok Agen Sembako Maju, tanggal 07/12/2026, nomor nota boleh kosong.
- Minyak goreng, 5 karton @ Rp195.000 = Rp975.000 (stok bertambah 5 karton, setara 60 botol)
- Air mineral, 5 dus @ Rp35.000 = Rp175.000 (stok bertambah 5 dus, setara 120 botol)
- Total Rp1.150.000

Catatan ketidakkonsistenan di desain: nota contoh ini menempatkan air mineral di bawah Agen Sembako Maju, padahal tabel Pemasok menyebut Distributor Minuman sebagai pemasok air mineral. Untuk seeder, pakai dua nota (satu per pemasok) supaya cocok dengan "2 nota dari 2 pemasok" di Beranda.

## Pesan ke pemasok

Agen Sembako Maju (2 barang): Beras 3 karung (sisa 1, batas 2 karung), Minyak goreng 5 karton (sisa 3, batas 5 karton). Distributor Minuman (1 barang): Air mineral 5 dus (Habis, batas 3 dus).

Isi pesan contoh:

```
Halo Agen Sembako Maju, pesanan Toko Berkah Jaya:
- Beras 3 karung
- Minyak goreng 5 karton
Terima kasih.
```

Catatan di layar: "Tombol membuka WhatsApp dengan pesan yang sudah terisi. Pesan baru terkirim setelah pemilik menekan kirim."

## Retur dan penyesuaian

Terakhir dicatat: Retur minyak goreng, kemarin, botol bocor (−1 botol). Hitung ulang mi instan, Senin, hitung gudang mingguan (+5 bungkus).

## Pesanan online (layar baru, tugas MIS 10)

Alamat halaman toko: `warungkita.id/toko/berkah-jaya` (slug `berkah-jaya`). Semua barang `tampil_online` = true; air mineral tidak tampil karena stok 0.

| Kode | Pelanggan | Nomor HP | Cara terima | Barang | Total | Status | Masuk |
|---|---|---|---|---|---|---|---|
| PSN-7F3K | Ibu Rina | 08xx xxxx 4410 | Antar, Pasar Sentral, Blok C no. 3. Catatan "Antar sebelum jam 12, ya." | Beras 5 kg, minyak goreng 2 botol, gula pasir 1 bungkus | Rp123.000 | Baru | 10.48 |
| PSN-2M9Q | Pak Dedi | 08xx xxxx xxxx | Ambil di toko | Mi instan 6 bungkus, gula pasir 1 bungkus | Rp38.000 | Baru | 10.21 |
| PSN-4T8H | (contoh) | 08xx xxxx xxxx | Ambil di toko | Mi instan, gula pasir | Rp38.000 | Selesai, jadi penjualan 09.55 oleh kasir1 | |

Ringkasan di Beranda: Baru 2, Diproses 1, Siap 1; penjualan online 7 hari Rp312.000 (2% dari total). Pesanan Diproses dan Siap tidak digambar rinci; isi seeder dengan pesanan contoh lain yang barangnya ada di daftar.

## Beranda dasbor (tambahan, tugas MIS 12)

Paling sering dibeli 1 sampai 7 Des (transaksi): Mi instan 152, Air mineral 118, Beras 97, Minyak goreng 84, Gula pasir 61.

Analisis 7 hari:

| Barang | Terjual 7 hari | Rata-rata per hari | Sisa | Cukup untuk | Saran |
|---|---|---|---|---|---|
| Air mineral | 168 botol | 24 botol | 0 botol | 0 hari | Pesan sekarang |
| Beras | 84 kg | 12 kg | 25 kg | 2 hari | Pesan sekarang |
| Minyak goreng | 70 botol | 10 botol | 36 botol | 3 hari | Pesan minggu ini |
| Gula pasir | 63 bungkus | 9 bungkus | 80 bungkus | 8 hari | Aman |
| Mi instan | 210 bungkus | 30 bungkus | 240 bungkus | 8 hari | Aman |

Angka ini contoh untuk tampilan. Di aplikasi semuanya dihitung dari penjualan di database; seeder perlu membuat penjualan 7 hari yang menghasilkan angka serupa.

## Catatan toko (tugas MIS 11)

| Jenis | Kategori | Judul | Terkait layar |
|---|---|---|---|
| SOP | Stok | Menerima barang dari pemasok | barang-masuk |
| SOP | Stok | Hitung ulang stok mingguan | penyesuaian |
| SOP | Pemasok | Retur barang rusak ke pemasok | penyesuaian |
| SOP | Pesanan online | Memproses pesanan online | pesanan |
| Tanya jawab | Kasir | Pembeli minta barang yang tercatat habis | jual |
| Tanya jawab | Kasir | Salah mencatat penjualan | jual |

Isi lengkap contoh hanya untuk "Menerima barang dari pemasok" (lihat `layar/catatan-toko.md` dan papan `CatatanLaptop`). Isi catatan lain ditulis pemilik; untuk seeder cukup satu atau dua kalimat yang jelas bertanda contoh.
