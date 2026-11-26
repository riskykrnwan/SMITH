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

- Kartu **Pesanan online** (`shopping-bag`, sakelar di kanan): penjelasan singkat; "Alamat halaman toko" = awalan abu `smith.id/toko/` + slug yang bisa diubah, tombol "Salin" (`copy`) dan "Bagikan" (`whatsapp-logo`); bantuan "Huruf kecil dan tanda hubung. Mengubah alamat membuat tautan lama tidak berlaku." Slug unik; validasi `^[a-z0-9-]{3,60}$`.
- Kartu **Barang yang tampil di halaman toko**: tabel Barang, Sisa, sakelar "Tampil online" (`barang.tampil_online`). Barang dengan sisa 0 tetap bisa disetel tetapi tidak tampil ("0 botol, tidak tampil"). Catatan: "Barang dengan sisa 0 otomatis disembunyikan dan muncul lagi setelah barang masuk."
- Saran: sakelar "Tampil online" juga ada di form Tambah/ubah barang.
