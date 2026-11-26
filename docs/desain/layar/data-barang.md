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
