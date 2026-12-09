# Kiriman masuk (pemilik dan pekerja)

Tidak ada screenshot. Daftar memakai kartu Pesanan online (`s-pesanan-kartu`), detail memakai ringkasan dan tabel Riwayat serta baris isian Kirim barang. Permintaan pengguna, 2 Desember 2026 (DIPUTUSKAN).

Rute di grup `peran:pemilik,pekerja`, `KirimanMasukController`. Pemasok ditolak 403.

| Layar | Rute |
|---|---|
| Daftar | `GET /kiriman-masuk` (tab Menunggu), `GET /kiriman-masuk?status=selesai` (tab Sudah diproses) |
| Detail | `GET /kiriman-masuk/{kiriman}` |
| Terima | `POST /kiriman-masuk/{kiriman}/terima` |
| Tolak | `POST /kiriman-masuk/{kiriman}/tolak` (dialog, alasan wajib) |

## Menu

- Pemilik, grup Harian: Beranda, Catat jual, Pesanan online, Sisa stok, **Kiriman masuk** (`truck-trailer`), Barang masuk, Pesan ke pemasok, Rekap.
- Pekerja: Catat jual, Pesanan online, Sisa stok, **Kiriman masuk**, Catatan toko.
- Lencana kuning = jumlah kiriman berstatus Dikirim ("Kiriman masuk, 2 menunggu diterima"). Lonceng juga menampilkan "2 kiriman menunggu diterima".

## Daftar

- Judul "Kiriman masuk", subjudul "Barang yang dikirim pemasok lewat akunnya. Stok bertambah setelah kiriman diterima."
- Tab segmen putih: **Menunggu** (dengan angka) dan **Sudah diproses** (Diterima, Diterima sebagian, Ditolak, Dibatalkan). 10 per halaman.
- Kartu: nama pemasok dan badge status; "Surat jalan SJ-0412" dan "Dikirim 1 Des 2026"; ringkas barang "Minyak goreng 2 karton, beras 1 karung, dan 2 lainnya"; total rupiah **hanya untuk pemilik**.

## Detail, berstatus Dikirim

- Judul "Surat jalan {nomor}", subjudul "Dari {pemasok}, dikirim {tanggal}." Ringkasan: pemasok, badge, catatan pemasok; Total hanya pemilik.
- Kartu **Periksa barang**: tiap baris barang, "Dikirim 2 karton, setara 24 botol", isian **Diterima** (akhiran satuan beli, terisi jumlah dikirim, boleh 0 sampai jumlah dikirim, 3 desimal).
- Pemilik saja: "Harga dari pemasok Rp195.000 per karton" dan isian **Harga per karton** (terisi harga pemasok) untuk koreksi.
- Tombol **Terima** (`check`, "Menerima…") dan **Tolak** (bahaya, dialog "Tolak surat jalan …?" dengan isian Alasan wajib; "Stok tidak berubah. Pemasok dikabari beserta alasannya.").

## Terima (satu transaksi, `StokService::terimaKiriman`)

1. Kunci baris kiriman dan pastikan masih Dikirim. Klik ganda atau dua orang menekan bersamaan: permintaan kedua ditolak ("Kiriman ini sudah diterima. Tidak bisa diproses lagi."), stok tidak bertambah dua kali.
2. Buat nota barang masuk: nomor nota = nomor surat jalan, pemasok = pengirim, dicatat oleh = yang menerima, tanggal = hari diterima, jumlah diterima dalam satuan beli, harga akhir.
3. Stok bertambah lewat `StokService` (jumlah × isi per satuan beli, mis. 2 karton = 24 botol). Riwayat barang: "Kiriman SJ-0412 dari Agen Sembako Maju, diterima oleh kasir1".
4. Status **Diterima** (semua penuh) atau **Diterima sebagian** (ada yang kurang). Semua jumlah 0 = **Ditolak** ("Semua jumlah diterima 0."), stok dan nota tidak dibuat.
5. Pemasok dikabari (pemberitahuan).

Koreksi harga hanya pemilik: harga dari pemasok (`harga_pemasok`) dan harga yang dipakai toko (`harga_dipakai`) sama-sama tersimpan. Pekerja yang mengirim harga ditolak di server.

## Detail, sudah diproses

- Kotak: Diterima/Diterima sebagian ("Stok sudah bertambah sesuai jumlah yang diterima." dan, untuk pemilik, tautan "Lihat nota barang masuk"), Ditolak (alasan), Dibatalkan pemasok.
- Baris "Diterima oleh kasir1, 2 Des 2026, 10.42".
- Tabel Barang, Dikirim, Diterima ("1 dari 2 karton"); pemilik juga Harga beli (dengan "Dari pemasok Rp195.000" bila dikoreksi) dan Subtotal.

## Pekerja dan harga

Data tampilan pekerja tidak memuat harga beli, total, atau tautan nota sama sekali, jadi tidak terkirim ke peramban (diperiksa `KirimanTest::test_pekerja_tidak_menerima_harga_beli`). Pemberitahuan kiriman baru juga tanpa harga.

## Rekap

Nota dari kiriman yang diterima adalah nota barang masuk biasa, jadi ikut Barang masuk di Rekap dan Beranda pada hari diterima.

Uji: `tests/Feature/KirimanTest.php`.
