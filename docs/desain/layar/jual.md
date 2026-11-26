# Catat jual (pemilik dan pekerja)

Screenshot: `JualLaptop.png`, `JualTablet.png`, `JualHP.png`, `JualPekerjaHP.png`, `JualBerhasilLaptop.png`, `JualBerhasilHP.png`.
Judul "Catat penjualan", subjudul "Pilih barang yang dibeli, atur jumlahnya, lalu simpan." Layar utama pekerja dan layar yang paling sering dipakai.

## Susunan

**Laptop dan tablet:** dua kolom. Kiri: kartu putih berisi kolom cari ("Cari barang atau scan barcode", ikon `magnifying-glass` dan `barcode`), chip kategori (Semua, Sembako, Makanan, Minuman), dan grid kartu barang (otomatis, lebar minimal 150px). Kanan: panel **Pesanan** (344px di laptop, 320px di tablet).

**HP:** satu kolom. Kolom cari, chip kategori (bisa digulir mendatar), grid dua kolom kartu barang (lebar minimal 140px), lalu kartu **Pesanan** penuh lebar di bawah grid (kepala dan baris dengan penghitung, tanpa total dan tombol simpan). Total dan tombol dipindah ke **bilah bawah yang menempel di dasar layar** (di luar area gulir): latar putih, garis atas `#E6E9E4`, padding `10px 16px 14px`. Kiri "3 barang" 14px abu di atas total "Rp46.000" 21px/800, kanan tombol hijau "Simpan penjualan" (tinggi 52px, mengisi sisa lebar).

## Kartu barang

Lihat `komponen.md`. Menampilkan ikon, nama, harga per satuan jual, dan sisa stok dengan titik warna. Mengetuk kartu menambah 1 ke pesanan, kartu berubah jadi terpilih dengan lingkaran kuning berisi jumlah.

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
