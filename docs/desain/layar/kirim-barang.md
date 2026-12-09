# Kirim barang (peran pemasok)

Tidak ada screenshot. Dibangun dengan token dan komponen yang ada: kartu form dan judul 17px seperti Barang masuk, ringkasan dan tabel seperti Riwayat dan nota. Permintaan pengguna, 2 Desember 2026 (DIPUTUSKAN).

Rute di grup `peran:pemasok`, `KirimBarangController`.

| Layar | Rute |
|---|---|
| Kirim barang (form) | `GET /pemasok-saya/kirim` (opsional `?barang={id}` dari pemberitahuan), `POST /pemasok-saya/kirim` |
| Detail kiriman | `GET /pemasok-saya/kirim/{kiriman}` |
| Ubah kiriman | `GET /pemasok-saya/kirim/{kiriman}/ubah`, `PUT /pemasok-saya/kirim/{kiriman}` |
| Batalkan | `POST /pemasok-saya/kirim/{kiriman}/batal` (dialog konfirmasi) |

## Menu

Menu pemasok menjadi empat: **Sisa stok**, **Kirim barang** (`paper-plane-tilt`), **Riwayat kiriman**, **Profil pemasok**. Tombol "Kirim barang" juga ada di Sisa stok pemasok dan Riwayat kiriman.

## Form

- Judul "Kirim barang", subjudul "Barang yang Anda kirim ke {toko}. Toko memeriksa barangnya, lalu menerima atau menolak."
- Kartu **Surat jalan**: Nomor surat jalan atau nota (wajib, maks 60), Tanggal kirim (wajib, dd/mm/yyyy, bawaan hari ini, tidak setelah hari ini), Catatan (opsional, maks 500). Laptop dan tablet: nomor dan tanggal sebaris, catatan selebar kartu. HP: bertumpuk.
- Kartu **Barang yang dikirim**: satu baris per barang yang pemasok langganannya (`barang.pemasok_id`) adalah pemasok ini, urut Habis, Menipis, Aman, lalu nama. Tiap baris: ubin barang, nama dan badge status, "Sisa 6 botol (0,5 karton)", "1 karton = 12 botol" dan, untuk Menipis atau Habis, "Saran 5 karton (batas pesan toko)". Isian **Jumlah** (akhiran satuan beli) dan **Harga per {satuan beli}**.
- Hanya baris dengan jumlah terisi yang dikirim. Jumlah lebih dari 0, paling banyak 3 desimal ("1,5" boleh). Harga wajib untuk baris itu, rupiah bulat 0 atau lebih ("Rp195.000" dirapikan).
- Harga terisi dari harga terakhir pemasok ini untuk barang itu (kiriman terakhirnya, atau nota barang masuk terakhir dalam satuan beli). Hanya harga pemasok ini sendiri.
- Dibuka dari pemberitahuan stok menipis (`?barang=`): baris barang itu ditandai (latar hijau pucat) dan jumlahnya terisi saran (batas pesan).
- Tombol "Kirim ke toko" (`paper-plane-tilt`). Setelah terkirim: detail kiriman dengan toast "Kiriman dikirim. Toko sudah dikabari dan akan memeriksa barangnya."

## Detail kiriman

- Judul "Surat jalan {nomor}", kembali ke Riwayat kiriman. Ringkasan: "Dikirim {tanggal}" dan badge status, catatan, Total.
- Kotak keterangan per status: Dikirim ("Menunggu diperiksa toko. Anda masih bisa mengubah atau membatalkan kiriman ini."), Diterima, Diterima sebagian, Ditolak (dengan alasan), Dibatalkan.
- Tabel Barang, Jumlah, Harga beli, Subtotal. Setelah diterima: jumlah diterima ("1 dari 2 karton" bila kurang) dan harga yang dipakai toko; bila dikoreksi, di bawahnya "Dikoreksi toko, dari Anda Rp195.000".
- Selama Dikirim: tombol **Ubah kiriman** dan **Batalkan kiriman** (dialog "Batalkan surat jalan …?"). Setelah diterima, ditolak, atau dibatalkan: terkunci, hanya baca.

## Status

| Status | Badge | Arti |
|---|---|---|
| Dikirim | warn | Menunggu toko. Bisa diubah dan dibatalkan pemasok |
| Diterima | ok | Semua jumlah diterima penuh, stok bertambah, nota dibuat |
| Diterima sebagian | ok | Ada jumlah yang kurang; stok bertambah sesuai yang diterima |
| Ditolak | bad | Alasan wajib; stok tidak berubah |
| Dibatalkan | netral | Dibatalkan pemasok; stok tidak berubah |

## Batas akses (server)

- Toko dan pemasok selalu dari akun yang masuk; `toko_id`, `pemasok_id`, dan `status` dari isian diabaikan.
- Barang pemasok lain atau toko lain ditolak ("Ada barang yang bukan barang yang Anda pasok ke toko ini."), diperiksa di `KirimBarangRequest` dan lagi di `KirimanService` dalam transaksi.
- Akun nonaktif tidak bisa mengirim (middleware `aktif` mengeluarkannya; `KirimanService` juga memeriksa).
- Kiriman pemasok lain: 404. Kiriman toko lain: 404 (global scope).
- Ubah dan batalkan memakai kunci baris dan pemeriksaan status di dalam transaksi, jadi tidak bisa bertabrakan dengan Terima atau Tolak.
- Pemasok tidak bisa menerima atau menolak kiriman (rute Kiriman masuk `peran:pemilik,pekerja`, 403).

Uji: `tests/Feature/KirimanTest.php`.
