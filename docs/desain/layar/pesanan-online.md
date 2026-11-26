# Pesanan online (pemilik dan pekerja)

Layar baru untuk tugas MIS 10. Tidak ada di desain awal; digambar dengan kerangka dan token yang sama.

Screenshot (folder `screenshot/baru/`): `PesananLaptop.png`, `PesananTablet.png`, `PesananHP.png`, `PesananDetailHP.png`. Papan digambar setinggi isi (bukan terpotong 800px).

Judul "Pesanan online", subjudul "Pesanan pelanggan dari halaman toko. Stok berkurang saat pesanan selesai." Menu: grup Harian, di bawah Catat jual, ikon `shopping-bag`, lencana jumlah pesanan berstatus Baru (contoh 2). Rute saran: `/pesanan` dan `/pesanan/{pesanan}`.

## Susunan

**Laptop dan tablet**
1. Kepala: judul, subjudul, tombol putih "Salin tautan toko" (`link`) di kanan.
2. Segmented di atas panel (latar putih, pilihan aktif daun): Baru 2, Diproses 1, Siap 1, Selesai, Dibatalkan. Angka hanya untuk status yang berjalan.
3. Dua kolom: daftar pesanan (laptop 340px, tablet 300px) dan kartu detail.
   - Kartu daftar: nama pelanggan tebal, badge status di kanan; baris kode dan "Masuk 10.48"; badge cara terima (`truck` Antar, `storefront` Ambil di toko), jumlah barang, total. Kartu terpilih bertepi hijau 2px dan latar `#F4F8F4`.
   - Di bawah daftar: alamat halaman toko (`smith.id/toko/berkah-jaya`, tidak boleh patah baris).
4. Kartu detail (padding 24px): kode dan waktu, nama pelanggan 20px, badge status; empat bilah langkah Baru, Diproses, Siap, Selesai (bilah aktif hijau); kisi info dua kolom (Pelanggan, Nomor HP, Cara terima dan alamat, Catatan pelanggan) dengan ikon duotone; daftar barang (ikon barang, nama, jumlah x harga, subtotal); total 24px/800 dengan label "Total, dibayar saat diterima"; kotak info "Stok belum berkurang. Saat pesanan ditandai Selesai, pesanan dicatat sebagai penjualan dan stok berkurang otomatis."; tombol: utama mengikuti status (lihat Perilaku), "Hubungi" (`whatsapp-logo`, putih), "Batalkan" (teks merah, tepi netral).

**HP**
1. Judul, subjudul, segmented (bisa digeser), daftar kartu, catatan alamat halaman toko.
2. Ketuk kartu membuka `PesananDetailHP`: tombol kembali "Pesanan online", judul = kode, kartu detail satu kolom, bilah bawah berisi tombol utama lebar penuh lalu "Hubungi" dan "Batalkan" berdampingan.

## Perilaku

- Tombol utama per status: Baru → "Proses pesanan"; Diproses → "Tandai siap"; Siap → "Tandai selesai"; Selesai dan Dibatalkan → tidak ada tombol, tampilkan tautan "Lihat penjualan" (Selesai).
- "Tandai selesai" menjalankan alur Selesai di `database.md` (pesanan menjadi penjualan, stok berkurang lewat `StokService`). Bila stok kurang, tampilkan peringatan yang sama dengan Catat jual (Keputusan 3) sebelum lanjut.
- "Batalkan" membuka dialog konfirmasi dengan alasan singkat (boleh kosong). Tidak menyentuh stok.
- "Hubungi" membuka `https://wa.me/<nomor>` dengan pesan terisi, mis. "Halo Ibu Rina, pesanan PSN-7F3K di Toko Berkah Jaya sedang kami siapkan." Pesan baru terkirim setelah pengguna menekan kirim di WhatsApp.
- "Salin tautan toko" menyalin alamat halaman toko dan menampilkan toast "Tautan disalin".
- Pemilik dan pekerja sama-sama boleh membuka dan memproses (Keputusan 11, mengikuti saran). Semua perubahan status mengisi `ditangani_oleh`.
- Daftar diurutkan dari yang terbaru. Saran: muat ulang daftar setiap 30 detik atau saat tab kembali aktif supaya pesanan baru terlihat tanpa refresh.

## Keadaan kosong

"Belum ada pesanan baru. Bagikan tautan toko ke pelanggan lewat WhatsApp." dengan tombol "Salin tautan toko".

## Data

`pesanan`, `item_pesanan`, `barang`. Contoh di `data-contoh.md` bagian Pesanan online.
