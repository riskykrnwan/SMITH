# Barang masuk (pemilik)

Screenshot: `BarangMasukLaptop.png`, `BarangMasukTablet.png`, `BarangMasukHP.png`, `PemasokBaruHP.png` (pemasok baru diketik).
Judul "Barang masuk", subjudul "Salin isi nota pemasok. Satuan beli diubah ke satuan jual otomatis."

## Susunan

- **Laptop dan tablet:** dua kolom. Kiri: kartu **Nota pemasok** (Pemasok, Nomor nota, Tanggal sejajar tiga kolom) dan kartu **Barang di nota** dengan tombol "Tambah baris". Kanan: kartu **Ringkasan** (daftar "Minyak goreng, 5 karton — Rp975.000", garis putus, "Total" `Rp1.150.000` 24px/800, tombol hijau "Simpan barang masuk"; lihat keputusan 2).
- **HP:** satu kolom. Nota pemasok bertumpuk (Pemasok, Nomor nota, Tanggal), lalu Barang di nota, lalu Ringkasan di bawah.

## Baris barang

Setiap baris adalah kotak abu `#F3F5F1` radius 16px:
- Laptop: empat kolom (Barang 2fr, Jumlah 1fr, Satuan 1,1fr, Harga per {satuan} 1,3fr).
- Tablet dan HP: Barang selebar penuh, lalu Jumlah dan Satuan berdampingan, lalu Harga per {satuan}.
- Di dasar kotak: teks hijau dengan ikon plus "Stok bertambah 5 karton, setara 60 botol" di kiri dan "Subtotal Rp975.000" tebal di kanan.
- Label kolom harga mengikuti satuan terpilih ("Harga per karton", "Harga per dus").

## Perilaku

- **Pemasok**: combobox yang bisa tumbuh (lihat `komponen.md`). Mengetik pemasok baru ("Toko Sinar") memunculkan "Tambah pemasok \"Toko Sinar\"". Setelah ditambah, keterangan: "Pemasok baru ditambahkan. Nomor WhatsApp-nya bisa dilengkapi di halaman Pemasok."
- **Barang**: pilihan dari Data barang, tanpa opsi "Barang baru" (keputusan 4).
- **Satuan**: combobox tanpa "Tambah satuan". Pilihannya hanya satuan beli dan satuan jual barang di baris itu (keputusan 1). Satuan bawaan = satuan beli barang itu; pengguna boleh menggantinya ke satuan jual. Sebelum barang dipilih, daftar berisi "Pilih barang dulu."
- Mengubah barang atau satuan memperbarui kalimat "Stok bertambah ..." memakai isi per satuan beli.
- "Tambah baris" menambah kotak barang. Setiap baris punya aksi hapus (tidak digambar di desain; tambahkan).
- Nomor nota boleh kosong (placeholder "Boleh dikosongkan"). Tanggal berformat `dd/mm/yyyy`, bawaan hari ini, tidak boleh setelah hari ini (keputusan 3).
- "Simpan barang masuk" menambah stok, mencatat nota, dan menambah kejadian "Masuk dari {pemasok}" di Riwayat barang.

Catatan data: lihat `data-contoh.md` bagian Barang masuk tentang ketidakkonsistenan pemasok di nota contoh.

## Halaman nota (baca saja)

Saran Claude, belum dikonfirmasi. Ditambahkan sebagai tujuan hasil "Nota barang masuk" di pencarian header, karena sebelumnya nota yang sudah disimpan tidak punya halaman. Tidak ada di desain visual.

`/barang-masuk/{nota}`, khusus pemilik karena memuat harga beli (middleware peran dan `NotaMasukPolicy`; nota toko lain 404). Isi: "Nota {nomor}" atau "Nota tanpa nomor", pemasok, tanggal, pencatat, Total, dan tabel barang (Jumlah, Harga beli, Subtotal). Nota tidak bisa diubah atau dihapus di sini (`database.md` Keputusan 9 masih terbuka). Gaya memakai komponen dan kelas halaman Riwayat.

## Keputusan

Diputuskan pemilik proyek, 27 November 2026.

1. **Pilihan satuan per baris.** Combobox Satuan di setiap baris hanya berisi satuan beli dan satuan jual barang di baris itu, tanpa "Tambah satuan". Saat barang berganti, pilihannya diganti dan satuan bawaan kembali ke satuan beli barang baru. Server tetap memvalidasi: satuan selain satuan beli atau satuan jual barang itu ditolak dengan pesan "Satuan {x} tidak bisa diubah ke {satuan jual}. Pilih {satuan beli} atau {satuan jual}." Satuan baru hanya dibuat dari Data barang, karena hanya di sana isi per satuan beli diketahui.
2. **Ukuran Total di Ringkasan 24px/800**, mengikuti screenshot dan sumber canvas. Angka 26px di versi awal spesifikasi ini tidak dipakai. Panel Catat jual tetap 26px.
3. **Tanggal setelah hari ini ditolak** dengan pesan "Tanggal nota tidak boleh setelah hari ini." Tanggal lampau boleh.
4. **Kolom Barang tanpa "Barang baru".** Barang yang belum ada ditambahkan dulu lewat Data barang (satuan dan isi per satuan beli perlu diisi di sana).
