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
   - Di bawah daftar: alamat halaman toko (`warungkita.id/toko/berkah-jaya`, tidak boleh patah baris).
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

## Catatan penerapan (tahap 5c, saran Claude)

Butir bertanda DIPUTUSKAN sudah disetujui pengguna; sisanya saran yang belum dikonfirmasi.

1. **Satu tampilan untuk dua alamat.** `/pesanan?status=...` menampilkan daftar status itu dan detail pesanan pertama (laptop dan tablet); di HP hanya daftar. `/pesanan/{id}` menampilkan pesanan itu terpilih; di HP menjadi layar anak (`PesananDetailHP`) dengan bilah bawah. Status bawaan: Baru. Daftar dibatasi 100 pesanan terbaru per status.
2. **Warna badge status:** Baru kuning, Diproses netral, Siap dan Selesai hijau, Dibatalkan netral.
3. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **"Lihat penjualan"** (Selesai) menuju Rekap tab Harian pada tanggal penjualan itu, hanya untuk pemilik, karena belum ada layar rincian satu penjualan. Pekerja melihat keterangan "Dicatat sebagai penjualan ... oleh ..." tanpa tautan.
4. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **"Hubungi"** memakai `https://wa.me/62...` dengan pesan sesuai status (Baru/Diproses: "sedang kami siapkan"; Siap: "sudah siap diambil" atau "sudah siap dan segera kami antar"; Selesai; Dibatalkan). Nomor yang tidak lengkap (mis. nomor contoh "08xx xxxx 4410") membuat tombol nonaktif.
5. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **Pemeriksaan pesanan baru** tiap 30 detik ke `GET /pesanan/cek` (JSON jumlah Baru dan id terbaru), hanya saat tab terlihat dan pengguna berinteraksi (memuat halaman, mengetuk, mengetik) dalam 30 menit terakhir. Setelah itu pemeriksaan berhenti supaya sesi tetap bisa berakhir; paling lama sesi bertahan 30 + 120 menit sejak interaksi terakhir. Pemeriksaan dicatat sebagai aktivitas untuk lembar "Sesi berakhir". Kabar "Ada pesanan baru" memuat daftar Baru.
6. **Dialog Batalkan:** "Batalkan pesanan PSN-...?", kolom "Alasan singkat (boleh kosong)" maks 255 karakter, tombol "Batalkan pesanan" dan "Kembali". Alasan tampil di detail pesanan yang dibatalkan, tidak di halaman pelanggan.
7. **Peringatan stok kurang** saat Tandai selesai memakai dialog "Tetap catat?" seperti Catat jual, dengan kalimat "dipesan" menggantikan "dijual".
8. **Alamat halaman toko** di bawah daftar dan tombol "Salin tautan toko" memakai alamat sebenarnya dari rute (`/toko/{slug}`), bukan `warungkita.id`. Bila toko belum menerima pesanan online, catatannya mengatakan begitu.

