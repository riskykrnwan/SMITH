# Pemberitahuan dan lonceng

Tidak ada screenshot. Lonceng di header (`00-kerangka.md`) dan halaman daftar `/pemberitahuan`. Permintaan pengguna, 2 Desember 2026 (DIPUTUSKAN). Tidak ada WhatsApp otomatis.

## Penyimpanan

Tabel `pemberitahuan` (`database.md`): satu baris per penerima, punya `toko_id` dan ikut TokoScope, dibaca selalu lewat `Pemberitahuan::untuk($pengguna)`. Notifikasi bawaan Laravel tidak dipakai. Judul dan isi disimpan sebagai teks saat dibuat; tujuan tautan dihitung saat ditampilkan.

## Lonceng

- Angka kuning = pemberitahuan tersimpan yang belum dibaca (99+ bila lebih). Bila tidak ada yang belum dibaca tetapi ada hitungan, titik kuning seperti sebelumnya.
- Isi dropdown (lebar maks 360px, bisa digulir):
  1. Hitungan langsung (seperti sebelumnya, tidak disimpan): "2 kiriman menunggu diterima" (pemilik, pekerja), "1 pesanan online baru", "3 barang perlu dipesan" (pemilik).
  2. Lima pemberitahuan tersimpan terbaru: ikon, judul tebal, isi, waktu ("10.42" atau "7 Des, 10.42"). Yang belum dibaca berlatar krem dan ditulis ", belum dibaca".
  3. Kaki: "Lihat semua" dan, bila ada yang belum dibaca, "Tandai semua sudah dibaca".
- Membuka satu pemberitahuan adalah form POST (`/pemberitahuan/{id}/buka`) yang menandainya dibaca lalu membuka tujuannya.
- Pemasok kini juga punya lonceng berisi pemberitahuan tersimpan (tanpa hitungan).

## Halaman Pemberitahuan

`/pemberitahuan`, semua peran. Judul "Pemberitahuan", subjudul "2 belum dibaca." atau "Semua sudah dibaca."; tombol "Tandai semua sudah dibaca". Daftar terbaru dulu, 20 per halaman; yang belum dibaca berlatar krem dengan badge "Baru".

## Jenis, penerima, dan tujuan

| Jenis | Penerima | Contoh isi | Tujuan |
|---|---|---|---|
| Stok menipis | Pemilik | "Stok menipis": "Minyak goreng menipis, sisa 6 botol (0,5 karton). Agen Sembako Maju sudah dikabari." | Pesan ke pemasok |
| Stok menipis | Pemasok langganan (Kabari otomatis menyala, akun aktif) | "{toko}": "Minyak goreng menipis, sisa 6 botol (0,5 karton). Disarankan kirim 5 karton (batas pesan toko)." | Kirim barang dengan barang dan saran terisi |
| Stok habis | Sama dengan menipis | "Minyak goreng habis." (+ dikabari / saran) | Sama |
| Kiriman baru | Pemilik dan pekerja aktif | "Kiriman baru dari Agen Sembako Maju": "Surat jalan SJ-0412, 2 barang. Periksa barangnya, lalu terima atau tolak di Kiriman masuk." Tanpa harga | Detail Kiriman masuk |
| Kiriman diterima / diterima sebagian / ditolak | Akun pemasok pengirim | "Surat jalan SJ-0412 diterima sebagian: Minyak goreng 1 dari 2 karton." "… ditolak. Alasan: …" "Harga 1 barang dikoreksi toko." | Detail kiriman pemasok |

Pekerja tidak menerima pemberitahuan stok. Barang tanpa pemasok langganan: hanya pemilik.

## Pemicu stok (di `StokService`, saat baris barang terkunci)

- Setiap perubahan stok menghitung status sesudahnya (Aman, Menipis, Habis) dan membandingkannya dengan `barang.status_diberitahukan`.
- Stok **turun** ke status yang lebih buruk dari yang tercatat (Aman ke Menipis, Aman atau Menipis ke Habis): satu pemberitahuan. Yang diperiksa: penjualan, pesanan online selesai, retur, rusak, hitung ulang yang mengurangi.
- Penjualan yang tidak mengubah status: tidak ada pemberitahuan. Karena baris barang terkunci, penjualan bersamaan diperiksa berurutan dan tidak dobel.
- Status tercatat selalu disamakan dengan status sekarang. Stok naik ke Aman: siklus mulai dari awal. Habis naik ke Menipis lalu habis lagi: "habis" diberitahukan lagi. Barang baru yang stok awalnya sudah di bawah batas tidak diberitahukan saat penjualan pertama.
- Sisa ditulis dalam satuan jual lalu satuan beli: "6 botol (0,5 karton)", "36 botol (3 karton)", "40 botol (3 karton 4 botol)", "5 botol (kurang dari 1 karton)".
- Saran kirim = batas pesan barang dalam satuan beli (1 bila batas pesan 0), sama dengan Pesan ke pemasok (`database.md` Keputusan 18).

## Kabari otomatis (halaman Pemasok)

Kolom **Kabari otomatis** di tabel Pemasok (HP: di bawah baris akun): sakelar per pemasok, bawaan mati, hanya pemilik (`PUT /pemasok/{pemasok}/kabari`). Teks di sebelahnya: "Mati", "Nyala", atau "Nyala, perlu akun aktif". Menyalakan untuk pemasok tanpa akun aktif menampilkan "Pemberitahuan baru sampai setelah pemasok punya akun masuk yang aktif."

## Batas akses

Hanya penerima yang melihat dan menandai dibaca; pemberitahuan orang lain atau toko lain menjawab 404. "Tandai semua sudah dibaca" hanya mengubah milik pengguna itu.

Uji: `tests/Feature/PemberitahuanStokTest.php`, `tests/Feature/KirimanTest.php`.
