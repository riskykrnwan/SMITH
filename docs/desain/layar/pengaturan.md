# Pengaturan (pemilik)

Screenshot: `PengaturanLaptop.png`, `PengaturanTablet.png`, `PengaturanHP.png`.
Judul "Pengaturan", subjudul "Profil toko, akun pekerja, dan paket langganan."

## Susunan

Laptop dan tablet: dua kolom (kiri Profil toko dan Akun pekerja, kanan Paket). HP: satu kolom, urutan Profil toko, Akun pekerja, Paket.

- **Profil toko**: tombol "Ubah" di kepala. Baris label-nilai dipisah garis tipis: Nama toko (Toko Berkah Jaya), Lokasi (Pasar Sentral, Blok B no. 12), Jam buka (07.00 sampai 21.00). Nilai rata kanan, tebal.
- **Akun pekerja**: tombol sekunder "Tambah akun" di kepala. Keterangan: "Pekerja hanya bisa membuka Catat jual dan Sisa stok." Tabel Nama pengguna (tebal), Peran (Kasir, Pelayan), Status (badge hijau "Aktif"), tautan "Ubah". Contoh: kasir1, pelayan1.
- **Paket**: badge kuning "Masa uji coba". Teks "Semua fitur terbuka selama uji coba. Setelah itu, toko memilih salah satu paket." Tiga kotak abu: **Gratis** (Satu akun, jumlah barang dan rekap dibatasi), **Toko** (Semua fitur dan beberapa akun pekerja), **Pendampingan** (Kami isi data barang dan melatih pekerja). Catatan "Harga diumumkan setelah masa uji coba." dan tombol sekunder "Tanya lewat WhatsApp".

## Perilaku

- "Tambah akun" membuat nama pengguna dan kata sandi untuk pekerja (pemilik yang membuatnya). "Ubah" pada akun: ganti kata sandi, ubah peran, nonaktifkan.
- "Ubah" pada Profil toko mengubah nama, lokasi, dan jam buka. Jam buka dipakai menentukan kapan rekap harian ditutup.
- Kartu "Masa uji coba" di sidebar laptop menuju bagian Paket di halaman ini.

## Catatan untuk HP

Pada `PengaturanHP.png` tabel Akun pekerja terpotong di tepi kanan (kolom "Ubah" tidak terlihat). Di implementasi, ubah jadi daftar baris di HP (nama, peran, badge status, tautan Ubah) seperti halaman Pemasok.

## Tambahan: pesanan online (tugas MIS 10)

Screenshot: `screenshot/baru/PengaturanOnlineLaptop.png` (hanya kartu baru; letakkan di bawah kartu yang sudah ada).

- Kartu **Pesanan online** (`shopping-bag`, sakelar di kanan): penjelasan singkat; "Alamat halaman toko" = awalan abu `warungkita.id/toko/` + slug yang bisa diubah, tombol "Salin" (`copy`) dan "Bagikan" (`whatsapp-logo`); bantuan "Huruf kecil dan tanda hubung. Mengubah alamat membuat tautan lama tidak berlaku." Slug unik; validasi `^[a-z0-9-]{3,60}$`.
- Kartu **Barang yang tampil di halaman toko**: tabel Barang, Sisa, sakelar "Tampil online" (`barang.tampil_online`). Barang dengan sisa 0 tetap bisa disetel tetapi tidak tampil ("0 botol, tidak tampil"). Catatan: "Barang dengan sisa 0 otomatis disembunyikan dan muncul lagi setelah barang masuk."
- Saran: sakelar "Tampil online" juga ada di form Tambah/ubah barang.

## Penerapan (tahap 5e)

Permintaan pengguna untuk tahap ini, yang menggantikan sebagian isi di atas:

- **Profil toko** juga berisi **Nomor WhatsApp toko** (kolom baru `toko.no_whatsapp`, database.md). "Hubungi toko" di halaman pelanggan memakai nomor ini; bila kosong tombolnya tidak tampil.
- **Alamat halaman toko (slug) tidak bisa diubah** di Pengaturan, karena tautan toko sudah tersebar. Ini menggantikan isian slug yang bisa diubah di bagian "Tambahan: pesanan online".
- **Kartu Pesanan online** berisi sakelar terima pesanan online, alamat halaman toko sebenarnya dengan tombol Salin dan Bagikan, dan jumlah barang yang tampil online dengan tautan ke Data barang. Tabel "Barang yang tampil di halaman toko" tidak dibuat; centang "Tampilkan di toko online" ada di form barang.
- **Keterangan Akun pekerja** mengikuti Keputusan 11: "Pekerja hanya bisa membuka Catat jual, Pesanan online, Sisa stok, dan Catatan toko."
- **Tombol "Tanya lewat WhatsApp"** di kartu Paket disembunyikan sampai nomor admin WarungKita ditentukan.

## Catatan penerapan (tahap 5e, saran Claude, perlu dikonfirmasi pengguna)

1. **Halaman terpisah untuk mengubah:** `/pengaturan/profil`, `/pengaturan/pekerja/tambah`, `/pengaturan/pekerja/{id}/ubah`, `/pengaturan/kata-sandi`. Sakelar pesanan online langsung menyimpan (form kecil `x-sakelar`, tetap berfungsi tanpa skrip).
2. **Urutan kartu:** kiri Profil toko, Akun pekerja, Pesanan online, Akun saya; kanan Paket (300px). HP: satu kolom, Paket paling bawah. Kartu "Masa uji coba" di sidebar menuju `#paket`.
3. **Kolom "Jabatan"**, bukan "Peran" seperti di desain, karena isinya jabatan (Kasir, Pelayan, teks bebas) yang tidak mengubah hak akses; peran (pemilik atau pekerja) tetap kolom terpisah. Jabatan wajib, dipilih atau diketik lewat combobox (huruf pertama kapital).
4. ~~Nama pendek tidak bisa diubah setelah akun dibuat.~~ Diganti oleh "Ubah akun" di bawah. Setelah akun dibuat, nama pengguna lengkap ditampilkan sekali di kartu Akun pekerja untuk diberikan ke pekerja.
5. **Nomor HP pekerja** opsional, unik di semua toko, dan bisa dipakai untuk masuk.
6. **Hanya akun berperan pekerja** yang bisa diubah di sini; akun pemilik (termasuk diri sendiri) dijawab 404 di rute pekerja.
7. **Keluar dari semua perangkat** saat kata sandi pekerja diganti atau akunnya dinonaktifkan: remember token diganti, baris sesinya dihapus (driver database), dan middleware `auth.session` menolak sesi serta cookie "tetap masuk" yang menyimpan hash kata sandi lama. Pemilik yang mengganti kata sandinya sendiri tetap masuk di perangkat itu; perangkat lain keluar. Pekerja yang dikeluarkan karena kata sandi diganti melihat halaman Masuk dengan lembar "Sesi berakhir".
8. **Jam buka dan jam tutup** dipakai untuk tanda Buka/Tutup di halaman toko (rekap tetap per tanggal kalender, rekap.md keputusan 1). Jam tutup harus berbeda dari jam buka; jam tutup lewat tengah malam boleh.
9. **Bagikan** membuka `https://wa.me/?text=` berisi nama toko dan alamat halaman toko (tanpa nomor tujuan; pemilik memilih kontak di WhatsApp).
10. **Jejak log** (tanpa kata sandi dan nomor HP): "Profil toko diubah" (nama kolom yang berubah), "Pesanan online diubah", "Akun pekerja dibuat", "Akun pekerja diubah" (kolom dan apakah kata sandi diganti), "Akun pekerja dinonaktifkan"/"diaktifkan", "Kata sandi pemilik diganti".

## Ubah akun

DIPUTUSKAN (pengguna, 2 Desember 2026), kecuali butir bertanda saran.

1. **Akun pemilik sendiri:** tombol "Ubah akun" di samping "Ganti kata sandi" pada kartu Akun saya membuka `/pengaturan/akun`. Yang bisa diubah: nama, nama pengguna (bagian depan), dan nomor HP.
2. **Kata sandi saat ini wajib** bila nama pengguna atau nomor HP berubah. Bila hanya nama yang berubah, tidak perlu. Nomor yang sama dalam format lain tidak dianggap berubah.
3. **Akun pekerja:** form Ubah akun pekerja punya kotak nama pengguna. Pemilik tidak perlu memasukkan kata sandinya. Akun pemilik tetap 404 di rute ini, jadi tidak bisa dipakai untuk melewati butir 2.
4. **Bagian toko tetap:** ditampilkan sebagai teks di kanan kotak (`x-field` akhiran). Server hanya menerima bagian depan (`nama_pendek`) dan selalu menambahkan slug toko sendiri (`AturanAkun`). Link `/toko/{slug}` tidak berubah.
5. **Aturan bagian depan:** wajib, huruf kecil, angka, titik, dan strip, 3 sampai 30 karakter (batas 30 dari panjang kolom). Nama pengguna lengkap harus unik. Aturan yang sama berlaku di Tambah akun dan Panduan awal. Saran: huruf besar diubah otomatis ke huruf kecil, dan nama lama bergaris bawah tetap bisa disimpan selama tidak diganti.
6. **Nomor HP pemilik** dirapikan seperti saat daftar (hanya angka, 62 jadi 0) dan unik di semua toko. Saran: nomor yang sudah ada tidak bisa dikosongkan.
7. **Setelah disimpan:** pesan "Akun diperbarui." dan pemilik tetap masuk. Saran: bila nama pengguna pekerja diganti, nama lengkap yang baru ditampilkan di kartu Akun pekerja. Pekerja yang sedang masuk tetap masuk.
8. **Pekerja** tidak bisa mengubah akun siapa pun, termasuk akunnya sendiri (403).
9. Log "Akun pemilik diubah" hanya memuat nama kolom yang berubah.
10. **Batas percobaan kata sandi:** 5 kali salah per menit, sama seperti layar Masuk, untuk Ubah akun dan Ganti kata sandi. Percobaan ke-6 ditolak walau kata sandinya benar, dengan pesan di bawah kolom: "Terlalu banyak percobaan kata sandi. Coba lagi dalam 58 detik." Saran: satu hitungan per akun untuk kedua form; isian kosong tidak dihitung; kata sandi yang benar menghapus hitungan; mengubah nama saja tetap bisa saat terkunci. Log: "Kata sandi saat ini salah" dan "Kata sandi saat ini terkunci", tanpa kata sandi.

## Sisa pekerjaan

- Tombol "Tanya lewat WhatsApp" di kartu Paket: menunggu nomor admin WarungKita.
- Halaman `/kebijakan` (kebijakan keamanan) belum dibangun.

