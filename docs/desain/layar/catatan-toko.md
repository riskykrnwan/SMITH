# Catatan toko (SOP dan tanya jawab)

Layar baru untuk tugas MIS 11. Basis pengetahuan toko: langkah kerja (SOP) dan tanya jawab yang sering muncul.

Screenshot (`screenshot/baru/`): `CatatanLaptop.png`, `CatatanTablet.png`, `CatatanHP.png`, `CatatanPekerjaHP.png`, `CatatanBacaHP.png`, `CatatanTulisLaptop.png`.

Judul "Catatan toko", subjudul pemilik "SOP dan tanya jawab toko. Pemilik menulis, pekerja bisa membaca dan mencari."; subjudul pekerja di HP "SOP dan tanya jawab dari pemilik toko." Menu: grup Kelola toko, di bawah Data barang, ikon `book-open-text`. Pekerja juga melihat menu ini. Rute saran: `/catatan`, `/catatan/{id}`, `/catatan/tulis`, `/catatan/{id}/ubah`.

## Susunan

1. Kepala: tombol hijau "Tulis catatan" (`plus`) hanya untuk pemilik. Di HP tombol pindah ke dalam isi, lebar penuh, di bawah penyaring.
2. Penyaring: kolom cari putih "Cari catatan, mis. retur"; segmented Semua 6, SOP 4, Tanya jawab 2; chip kategori (Semua kategori, Stok, Pemasok, Kasir, Pesanan online). Kategori diambil dari data, bukan daftar tetap.
3. Laptop dan tablet: daftar (360px / 300px) dan panel baca. HP: daftar saja; ketuk membuka `CatatanBacaHP`.
   - Item daftar: ubin ikon (ikon mengikuti layar terkait; tanya jawab memakai `question`), judul tebal, badge jenis (SOP hijau, Tanya jawab kuning), kategori, "Diubah 3 Des".
   - Panel baca: badge jenis dan kategori, judul 22px, "Ditulis Pemilik toko. Diubah 3 Des 2026.", garis, paragraf pembuka, langkah bernomor (lingkaran daun 28px), kotak info "Terkait layar: Barang masuk, Retur dan penyesuaian." Tombol "Ubah" (putih, `pencil-simple`) hanya pemilik.
4. Tulis catatan (`CatatanTulisLaptop`): kartu form maksimal 760px. Jenis (segmented "SOP (langkah kerja)" / "Tanya jawab"), Kategori (combobox yang bisa tumbuh), Terkait layar (pilih, boleh kosong), Judul, Isi (textarea; "Tulis satu langkah per baris. Pekerja membaca catatan ini dari HP."), tombol Batal dan "Simpan catatan".

## Perilaku

- Pencarian di judul dan isi (indeks fulltext MySQL; untuk data kecil boleh `LIKE`). Hasil kosong: "Tidak ada catatan yang cocok dengan "<kata>". Coba kata lain atau lihat semua catatan."
- Isi disimpan sebagai teks biasa. Baris yang diawali angka ("1.") ditampilkan sebagai langkah bernomor. Tidak ada HTML dari pengguna yang dirender (cegah XSS).
- Pemilik: tambah, ubah, hapus (konfirmasi). Pekerja: baca dan cari saja; rute tulis, ubah, hapus ditolak 403.
- Saran (tidak digambar): bila catatan punya "Terkait layar", layar itu menampilkan tautan teks "Lihat panduan" di kepala halaman yang membuka catatan tersebut. Mulai dari Barang masuk dan Retur dan penyesuaian.

## Keadaan kosong

Pemilik: "Belum ada catatan. Tulis langkah kerja yang sering ditanyakan pekerja, mis. cara menerima barang dari pemasok." + "Tulis catatan". Pekerja: "Pemilik toko belum menulis catatan."

## Data

Tabel `pengetahuan` (lihat `database.md`). Contoh judul di `data-contoh.md` bagian Catatan toko.

## Catatan penerapan (tahap 5d, saran Claude)

Butir bertanda DIPUTUSKAN sudah disetujui pengguna; sisanya saran yang belum dikonfirmasi.

1. **Satu tampilan untuk dua alamat**, seperti Pesanan online: `/catatan` menampilkan daftar dan panel baca catatan pertama (laptop dan tablet; di HP hanya daftar), `/catatan/{id}` menampilkan catatan itu (di HP menjadi `CatatanBacaHP` dengan bilah "Ubah catatan" untuk pemilik). Saringan (`q`, `jenis`, `kategori`) ikut di tautan supaya daftar tidak berubah saat membuka catatan.
2. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **Urutan daftar** mengikuti urutan catatan ditulis (sama dengan desain). Chip kategori diambil dari data, urut kemunculan pertama. Angka di segmented mengikuti kata cari dan kategori yang sedang dipakai (ikut DIPUTUSKAN).
3. **Pencarian** memakai `LIKE` di judul dan isi (tidak peka huruf besar-kecil); `%`, `_`, dan `\` dari pengguna dibaca sebagai huruf biasa. Kata cari paling panjang 100 karakter.
4. **Langkah bernomor:** baris yang diawali angka diikuti titik atau tutup kurung ("1." atau "1)") menjadi langkah; nomornya mengikuti yang ditulis. Baris lain menjadi paragraf. Nama layar WarungKita di dalam teks (mis. "Barang masuk") ditebalkan seperti desain. Semua tetap teks biasa yang di-escape; tidak ada HTML dari pengguna yang dirender.
5. **Terkait layar** hanya satu layar per catatan (kolom `terkait_layar` varchar(40)). Desain menulis dua layar ("Barang masuk, Retur dan penyesuaian"); itu tidak didukung skema dan tidak diubah. Kotaknya berisi tautan ke layar itu; untuk pekerja, layar khusus pemilik tampil tanpa tautan dengan keterangan "(khusus pemilik)". Kalimat "Tombol Lihat panduan di layar itu membuka catatan ini" tidak ditampilkan karena tautan "Lihat panduan" di layar lain belum dibangun (saran di bagian Perilaku). Keterangan kolom di form: "Tautan ke layar itu tampil di bawah catatan."
6. **Ikon item:** tanya jawab `question`; SOP mengikuti ikon menu layar terkait, atau `book-open-text` bila tidak ada. Akibatnya "Hitung ulang stok mingguan" (terkait Retur dan penyesuaian) memakai ikon `arrow-counter-clockwise`, bukan `package` seperti di papan desain.
7. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **Kategori** bebas (kolom `pengetahuan.kategori`, maks 40). Combobox berisi kategori yang sudah dipakai di toko ini; kategori baru diawali huruf kapital, sisanya seperti diketik ("barang rusak" jadi "Barang rusak"). Kategori yang sudah ada dipakai ulang walau beda huruf besar-kecil ("kasir" jadi "Kasir").
8. DIPUTUSKAN (disetujui pengguna, 29 November 2026). **Hapus catatan** ada di form Ubah (tombol "Hapus catatan" di kiri baris tombol) dengan dialog konfirmasi, sama dengan Hapus barang. Penghapusan permanen (tabel `pengetahuan` tidak memakai soft delete).
9. **Ditulis dan diubah:** "Ditulis <penulis>. Diubah <tanggal>." Bila pengubah berbeda dari penulis: "Ditulis <penulis>. Diubah <pengubah>, <tanggal>."

