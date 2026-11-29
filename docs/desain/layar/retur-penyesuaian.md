# Retur dan penyesuaian (pemilik)

Screenshot: `ReturLaptop.png`, `ReturTablet.png`, `ReturHP.png`.
Judul "Retur dan penyesuaian", subjudul "Untuk barang rusak, kedaluwarsa, dikembalikan, atau hasil hitung ulang."

## Susunan

- **Laptop dan tablet:** dua kolom. Kiri kartu **Catat penyesuaian**, kanan kartu **Terakhir dicatat**.
- **HP:** satu kolom. Tiga tab segmen bertumpuk vertikal (penuh lebar).

Kartu Catat penyesuaian:
1. Tab segmen: **Retur ke pemasok**, **Rusak atau kedaluwarsa**, **Hitung ulang**.
2. **Barang**: combobox tanpa tambah ("Cari barang").
3. **Jumlah dikembalikan (botol)**: input angka rata kanan, label memuat satuan jual barang terpilih. Label tab lain tidak digambar; sarankan "Jumlah rusak (botol)" dan "Jumlah hasil hitung (botol)".
4. **Keterangan**: textarea, placeholder "Contoh: botol bocor".
5. Kotak info hijau yang menghitung akibatnya: "Stok minyak goreng berubah dari 36 botol menjadi 35 botol."
6. Tombol hijau "Simpan penyesuaian".

Kartu Terakhir dicatat: dua baris. "Retur minyak goreng / Kemarin, botol bocor" dengan pil "−1 botol"; "Hitung ulang mi instan / Senin, hitung gudang mingguan" dengan pil "+5 bungkus" (hijau). Pil menyesuaikan lebar teks; jaga supaya tidak membulat menjadi lingkaran besar bila teks panjang (cacat kecil di screenshot).

## Perilaku (saran logika; desain hanya menggambar tampilan)

- Setiap penyesuaian menambah satu kejadian di Riwayat barang (Retur, Rusak atau kedaluwarsa, Hitung ulang) atas nama pemilik, dan mengubah sisa stok.
- Retur dan Rusak mengurangi stok. Hitung ulang mengganti stok dengan angka yang dihitung dan mencatat selisihnya (contoh di desain: "+5 bungkus").
- Stok tidak boleh menjadi negatif.

## Catatan penerapan (tahap 7, DIPUTUSKAN, saran Claude, disetujui pengguna tahap 8)

1. **Label jumlah**: "Jumlah dikembalikan", "Jumlah rusak", "Jumlah hasil hitung", ditambah satuan jual barang terpilih. Contoh keterangan per tab: "Contoh: botol bocor", "Contoh: sudah lewat tanggal", "Contoh: hitung gudang mingguan" (dua terakhir dari sumber canvas).
2. **Jumlah**: koma atau titik, paling banyak 3 angka desimal (diminta pengguna tahap 7). Retur dan rusak harus lebih dari 0 dan ditolak bila melebihi stok; hasil hitung boleh 0.
3. **Kotak info** dihitung di peramban: "Stok X berubah dari A menjadi B." (hitung ulang ditambah "(selisih +N)"), atau peringatan merah bila retur atau rusak melebihi stok. Server tetap memeriksa ulang.
4. **Terakhir dicatat**: 5 penyesuaian terbaru (termasuk stok awal data contoh yang dicatat sebagai hitung ulang). Waktu: "Hari ini 10.42", "Kemarin", nama hari dalam enam hari terakhir, selain itu tanggal. Pil merah untuk minus, hijau untuk plus (diminta pengguna tahap 7; Riwayat tetap memakai pil abu untuk minus). Judul baris menaut ke Riwayat barang.
