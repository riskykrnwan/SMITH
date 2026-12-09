# Pemasok (pemilik)

Screenshot: `PemasokLaptop.png`, `PemasokTablet.png`, `PemasokHP.png`.
Judul "Pemasok", subjudul "Dipakai saat mencatat barang masuk dan mengirim pesan."

- Kartu tunggal. Kepala: "2 pemasok" (jumlah dinamis) dan tombol hijau "Tambah pemasok" (`plus`).
- Laptop dan tablet: tabel Nama (avatar huruf awal + nama tebal), WhatsApp, Barang yang dipasok (daftar nama barang dipisah koma), tautan "Ubah".
- HP: daftar baris: avatar, nama tebal, nomor WhatsApp, daftar barang (dapat membungkus), tautan "Ubah" di kanan.
- Avatar: lingkaran 40px berhuruf awal. Warna bergantian `#E7F0E8` (hijau muda) dan `#FBE3A6` (kuning muda).
- Form tambah dan ubah (dialog atau halaman) tidak digambar. Saran kolom: Nama pemasok dan Nomor WhatsApp. Barang yang dipasok diturunkan dari kolom Pemasok di Data barang, bukan diisi di sini.
- Pemasok yang ditambah lewat combobox di Barang masuk muncul di sini dengan nomor WhatsApp kosong; saran: beri petunjuk "Lengkapi nomor" bila kosong, karena tombol Kirim lewat WhatsApp butuh nomor.

## Catatan penerapan (tahap 7, DIPUTUSKAN, saran Claude, disetujui pengguna tahap 8)

1. **Form tambah dan ubah** berupa halaman (`/pemasok/tambah`, `/pemasok/{id}/ubah`), seperti Tambah akun pekerja. Nama wajib, maks 120, unik per toko tanpa beda huruf besar-kecil (pemasok terhapus tidak dihitung). Nomor WhatsApp opsional, aturan sama dengan nomor HP pekerja (`App\Rules\NomorHp`), disimpan hanya angka dengan awalan 62 diubah ke 0.
2. **Hapus pemasok** dari halaman Ubah dengan dialog konfirmasi. Soft delete; nota masuk lama tetap menunjuk pemasoknya; barang yang memakainya menjadi tanpa pemasok tetap (`barang.pemasok_id` = null) dalam transaksi yang sama.
3. **Urutan**: pemasok urut nama; barang yang dipasok urut barang dibuat (seperti desain), hanya nama pertama berhuruf kapital.
4. **Nomor yang bukan angka** (mis. `08xx xxxx xxxx` di data contoh) ditampilkan apa adanya, tetapi dianggap belum bisa dipakai untuk WhatsApp.

## Akun masuk dan jadwal kirim (2 Desember 2026)

Permintaan pengguna; rinci di `pemasok-masuk.md`.

- Kolom baru **Akun masuk**: badge "Aktif" atau "Nonaktif", atau teks "Belum ada akun", dengan tautan "Atur akun" atau "Buat akun masuk" ke `/pemasok/{pemasok}/akun`. HP: baris yang sama di bawah daftar barang.
- Di bawah nomor WhatsApp: "Kirim {jadwal kirim}" bila jadwal diisi pemasok atau pemilik.
- Form Ubah pemasok punya kolom opsional **Jadwal kirim** (saran: pemilik juga boleh mengisinya).
- Hapus pemasok juga menonaktifkan akun masuknya dan mengeluarkannya dari semua perangkat.

## Kabari otomatis (2 Desember 2026, DIPUTUSKAN)

Permintaan pengguna; rinci di `pemberitahuan.md`.

- Kolom baru **Kabari otomatis** (laptop dan tablet; HP: di bawah baris akun): sakelar per pemasok "Kabari {nama} otomatis saat stok menipis", dengan teks "Mati", "Nyala", atau "Nyala, perlu akun aktif". Bawaan mati (`pemasok.kabari_otomatis`).
- Hanya pemilik (`PUT /pemasok/{pemasok}/kabari`, `KabariOtomatisRequest`); pekerja dan pemasok 403, pemasok toko lain 404. Kolom ini tidak ikut form Ubah pemasok.
- Pemasok dikabari hanya bila sakelar menyala **dan** akun masuknya aktif. Pemilik selalu dikabari, dengan "Agen X sudah dikabari" bila pemasok ikut dikabari.
