# Barang masuk (pemilik)

Screenshot: `BarangMasukLaptop.png`, `BarangMasukTablet.png`, `BarangMasukHP.png`, `PemasokBaruHP.png` (pemasok baru diketik).
Judul "Barang masuk", subjudul "Salin isi nota pemasok. Satuan beli diubah ke satuan jual otomatis."

## Susunan

- **Laptop dan tablet:** dua kolom. Kiri: kartu **Nota pemasok** (Pemasok, Nomor nota, Tanggal sejajar tiga kolom) dan kartu **Barang di nota** dengan tombol "Tambah baris". Kanan: kartu **Ringkasan** (daftar "Minyak goreng, 5 karton — Rp975.000", garis putus, "Total" `Rp1.150.000` 26px/800, tombol hijau "Simpan barang masuk").
- **HP:** satu kolom. Nota pemasok bertumpuk (Pemasok, Nomor nota, Tanggal), lalu Barang di nota, lalu Ringkasan di bawah.

## Baris barang

Setiap baris adalah kotak abu `#F3F5F1` radius 16px:
- Laptop: empat kolom (Barang 2fr, Jumlah 1fr, Satuan 1,1fr, Harga per {satuan} 1,3fr).
- Tablet dan HP: Barang selebar penuh, lalu Jumlah dan Satuan berdampingan, lalu Harga per {satuan}.
- Di dasar kotak: teks hijau dengan ikon plus "Stok bertambah 5 karton, setara 60 botol" di kiri dan "Subtotal Rp975.000" tebal di kanan.
- Label kolom harga mengikuti satuan terpilih ("Harga per karton", "Harga per dus").

## Perilaku

- **Pemasok**, **Satuan**: combobox yang bisa tumbuh (lihat `komponen.md`). Mengetik pemasok baru ("Toko Sinar") memunculkan "Tambah pemasok \"Toko Sinar\"". Setelah ditambah, keterangan: "Pemasok baru ditambahkan. Nomor WhatsApp-nya bisa dilengkapi di halaman Pemasok."
- **Barang**: pilihan dari Data barang. Satuan bawaan = satuan beli barang itu; pengguna boleh menggantinya.
- Mengubah barang atau satuan memperbarui kalimat "Stok bertambah ..." memakai isi per satuan beli.
- "Tambah baris" menambah kotak barang. Setiap baris punya aksi hapus (tidak digambar di desain; tambahkan).
- Nomor nota boleh kosong (placeholder "Boleh dikosongkan"). Tanggal berformat `dd/mm/yyyy`, bawaan hari ini.
- "Simpan barang masuk" menambah stok, mencatat nota, dan menambah kejadian "Masuk dari {pemasok}" di Riwayat barang.

Catatan data: lihat `data-contoh.md` bagian Barang masuk tentang ketidakkonsistenan pemasok di nota contoh.
