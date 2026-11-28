# Data barang dan Tambah barang (pemilik)

Screenshot: `BarangLaptop.png`, `BarangTablet.png`, `BarangHP.png`, `TambahBarangLaptop.png`, `TambahBarangTablet.png`, `TambahBarangHP.png`, `TambahSatuanLaptop.png`.

## Data barang (daftar)

Judul "Data barang", subjudul "Satuan, harga jual, dan batas pesan ulang setiap barang."

- Kartu tunggal. Atas: kolom cari "Cari barang" (mengisi sisa lebar), tombol sekunder "Impor dari Excel" (HP: "Impor"), tombol hijau "Tambah barang" (`plus`). Di HP kolom cari satu baris, kedua tombol berdampingan di bawahnya, masing-masing selebar setengah.
- Laptop dan tablet: tabel Barang (ikon, nama, kategori), Dibeli per ("karung, isi 25 kg"), Harga jual (`Rp14.000 / kg` tebal), Batas pesan ("2 karung"), tautan "Ubah".
- HP: daftar baris. Kiri: ikon, nama, "Dibeli per karung, isi 25 kg". Kanan: harga jual tebal. Ketuk baris membuka form ubah.
- "Impor dari Excel" membuka dialog unggah (berkas `.xlsx` dengan kolom contoh yang bisa diunduh). Dialog tidak digambar di desain.

## Tambah barang / Ubah barang (form)

Tombol kembali "Data barang", judul "Tambah barang", subjudul "Diisi sekali, dipakai di semua pencatatan." Desain hanya menggambar mode tambah. Mode ubah memakai form yang sama, terisi data barang (judul "Ubah barang" adalah saran).

**Laptop:** dua kolom. Kiri dua kartu, kanan kartu pratinjau. **Tablet:** sama. **HP:** satu kolom, pratinjau di bawah.

Kartu **Informasi barang** (dua kolom di laptop):
- Nama barang (input), Kategori (combobox bisa tumbuh), Pemasok (combobox bisa tumbuh), Kode barcode "(opsional)" dengan placeholder "Ketik atau scan".

Kartu **Satuan** (tiga kolom di laptop):
- **Dibeli per** (combobox, bawaan "dus"), keterangan "Satuan saat barang datang dari pemasok."
- **Isi satu dus** (angka, rata kanan; label mengikuti satuan beli terpilih)
- **Dijual per** (combobox, bawaan "botol"), keterangan "Satuan saat barang dijual ke pembeli."
- Kotak info hijau: "1 dus berisi 24 botol. Barang masuk dicatat per dus, penjualan per botol, dan stok tampil dalam keduanya." Kalimat mengikuti isian secara langsung.

Kartu **Harga dan stok** (di bawah kartu Satuan; terpotong di screenshot karena halaman bergulir, lihat `sumber-canvas/App.src.html`, cari "Harga dan stok"):
- **Harga jual per botol** (input rupiah, rata kanan; label mengikuti satuan jual). Contoh `Rp4.000`.
- **Pesan ulang kalau sisa** (jumlah + satuan beli). Contoh `3 dus`. Ini batas pesan: barang "menipis" bila sisanya kurang dari angka ini.
- Kotak centang **Tampilkan di halaman Catat jual** (20px, aksen hijau, bawaan tercentang).
- Baris tombol rata kanan: **Batal** (sekunder, kembali ke Data barang) dan **Simpan barang** (hijau).

Kartu **Tampil di Catat jual** (pratinjau langsung): kartu barang bergaya Catat jual dengan nama, `Rp4.000 / botol`, dan keterangan "Stok diisi saat barang masuk". Teks bantu: "Gambar barang dipilih otomatis dari kategori. Bisa diganti dengan foto barang." Pratinjau ikut berubah saat form diisi.

## Perilaku combobox

`TambahSatuanLaptop.png` menunjukkan mengetik "sisir" di Dibeli per: daftar menampilkan "Belum ada di daftar." dan baris "Tambah satuan \"sisir\"". Detail di `komponen.md`.

## Validasi

Saran, tidak digambar di desain: nama, kategori, satuan beli, isi per satuan, satuan jual, dan harga jual wajib. Isi per satuan harus bilangan bulat positif. Pesan galat muncul di bawah kolom yang salah (merah `#B3261E`), menyebut apa yang kurang ("Isi nama barang.").

## Sisa pekerjaan

- **Impor dari Excel belum dibangun.** Tombol "Impor dari Excel" (HP: "Impor") belum ditampilkan di Data barang. Tanpa tombol itu, "Tambah barang" mengisi sisa baris alat di laptop dan tablet, dan selebar penuh di HP. Yang perlu diputuskan sebelum membangunnya: kolom berkas contoh, perlakuan baris yang namanya atau barcodenya sudah ada, dan apakah impor boleh membuat kategori, pemasok, dan satuan baru. Dialog unggahnya juga belum digambar di desain.

## Catatan penerapan (tahap 5)

Pilihan berikut tidak ada di desain. Semuanya DIPUTUSKAN (saran Claude, disetujui pengguna, 28 November 2026):

1. **DIPUTUSKAN.** **Tanpa isian stok awal.** Desain tidak punya isian stok; pratinjau menulis "Stok diisi saat barang masuk". Barang baru mulai dengan stok 0 tanpa baris `riwayat_stok`. Stok diisi lewat Barang masuk atau Retur dan penyesuaian (hitung ulang), keduanya lewat `StokService`.
2. **DIPUTUSKAN.** **Satuan jual terkunci setelah ada riwayat stok.** Di form Ubah, "Dijual per" tidak bisa diganti bila barang sudah punya baris `riwayat_stok`, karena `stok_jual` dan riwayat tersimpan dalam satuan jual. Keterangan: "Tidak bisa diganti karena barang ini sudah punya riwayat stok." Server juga mengabaikan satuan jual yang dikirim. Satuan beli, isi, harga, dan batas pesan tetap bisa diubah dan tidak menyentuh stok.
3. **DIPUTUSKAN.** **Hapus barang** ada di form Ubah (tombol "Hapus barang" di kiri baris tombol, HP paling bawah) dengan dialog konfirmasi. Penghapusan memakai soft delete; riwayat stok, penjualan, dan nota tetap utuh. Hapus ditolak bila barang masih ada di pesanan online Baru, Diproses, atau Siap, karena pesanan itu tidak bisa ditandai selesai tanpa barangnya.
4. **DIPUTUSKAN.** **Kode barcode unik per toko termasuk barang yang sudah dihapus**, mengikuti indeks unik `(toko_id, kode_barcode)` di database.
5. **DIPUTUSKAN.** **Isi per satuan beli** boleh pecahan sampai 3 desimal (mis. 1,5), bukan hanya bilangan bulat seperti saran di bagian Validasi, mengikuti kolom `decimal(12,3)`. Satuan beli dan satuan jual boleh sama hanya bila isinya 1.
6. **DIPUTUSKAN.** **Satuan yang sudah ada dipakai di peran lain** (mis. "kg" yang tadinya satuan jual dipakai sebagai satuan beli) menjadi berjenis `keduanya`, supaya muncul di daftar "Satuan yang sering dipakai" kedua kolom.
7. **DIPUTUSKAN.** Kolom "Pesan ulang kalau sisa" diberi keterangan "Barang tampil menipis bila sisanya kurang dari angka ini." dan satuan beli tampil di sisi kanan kolom.
