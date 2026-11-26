# Sisa stok (pemilik dan pekerja)

Screenshot: `StokLaptop.png`, `StokTablet.png`, `StokHP.png`, `StokPekerjaHP.png`.
Judul "Sisa stok", subjudul "Dihitung otomatis dari penjualan, barang masuk, dan penyesuaian."

## Susunan

1. Aksi kepala (laptop, tablet, hanya pemilik): tombol gelap "Buat pesan ke pemasok" (`chat-circle-text`) menuju Pesan ke pemasok.
2. Kartu **Kondisi stok hari ini**: "5 barang", kapsul "3 perlu dipesan / Air mineral, minyak goreng, beras" dengan tiga ikon barang, bilah tiga segmen, legenda (Aman 2 barang, Menipis 2 barang, Habis 1 barang). Lihat `komponen.md`, `x-stock-condition`. Angka dihitung dari data.
3. Kartu **Semua barang** dengan tab segmen "Semua 5" dan "Perlu dipesan 3".
   - Laptop dan tablet: tabel dengan kolom Barang (ikon, nama, kategori), Sisa (tebal, satuan beli), Setara (abu, satuan jual), Batas pesan, Status (badge), dan tautan "Riwayat".
   - HP: daftar baris. Kiri: ikon, nama, "0 botol, batas 3 dus". Kanan: sisa tebal ("0 dus") dan badge. Ketuk baris membuka Riwayat.

Urutan baris di desain: Air mineral (Habis), Minyak goreng, Beras (Menipis), Gula pasir, Mi instan (Aman), yaitu yang paling mendesak dulu. Pakai urutan itu sebagai bawaan.

## Perilaku

- Tab "Perlu dipesan" hanya menampilkan barang yang sisanya kurang dari batas pesan (termasuk yang habis).
- Tautan Riwayat membuka `riwayat.md`.
- Lencana di menu "Sisa stok" sama dengan jumlah di tab "Perlu dipesan" (hanya pemilik).

## Pekerja

Layar sama, tanpa tombol "Buat pesan ke pemasok" dan tanpa lencana. Pekerja boleh membuka Riwayat.
