# Database WarungKita

Rancangan database untuk Laravel + MySQL. 18 tabel (15 awal, ditambah `kiriman`, `item_kiriman`, dan `pemberitahuan` pada 2 Desember 2026). Sumber ERD: `database/erd.svg` (dan `erd.png`). Bentuk lain dari skema yang sama: `database/smith.dbml` (tempel ke dbdiagram.io) dan diagram Mermaid di bawah. **Catatan 2 Desember 2026:** `erd.svg` dan `erd.png` belum memuat `pengguna.pemasok_id` dan `pemasok.jadwal_kirim` (peran pemasok); `smith.dbml`, Mermaid, dan tabel di bawah sudah. Buat ulang gambarnya dari `smith.dbml`. Gambar itu juga belum memuat `kiriman`, `item_kiriman`, `pemberitahuan`, `pemasok.kabari_otomatis`, dan `barang.status_diberitahukan` (kiriman dari pemasok dan pemberitahuan stok, 2 Desember 2026).

Aturan baca: bagian **"saran"** dan **"keputusan terbuka"** tidak digambar di desain. Selebihnya diturunkan dari desain dan `data-contoh.md`. Bila ragu, tanyakan ke pengguna sebelum mengarang aturan.

## ERD

![ERD WarungKita](database/erd.png)

`erd.svg` dan `erd.png` diperbarui tahap 9 untuk kolom `toko.panduan_selesai_pada` (SVG disunting langsung, PNG dirender dengan Playwright dan font Plus Jakarta Sans lokal).

Tiga belas tabel memiliki `toko_id` (multi-toko): semua kecuali `toko`, `item_nota_masuk`, `item_penjualan`, `item_pesanan`, dan `item_kiriman`. Tabel item mengikuti induknya. `dicatat_oleh`, `dibatalkan_oleh`, `ditangani_oleh`, `dibuat_oleh`, `diubah_oleh`, `dikirim_oleh`, `diproses_oleh`, dan `pengguna_id` menunjuk ke `pengguna.id`. `riwayat_stok.sumber_tipe` dan `sumber_id` menunjuk polimorfik ke `item_penjualan`, `item_nota_masuk`, atau `penyesuaian`.

## Ringkasan tabel

| Tabel | Fungsi | Layar yang memakai |
|---|---|---|
| `toko` | Profil dan paket toko | Pengaturan, Panduan awal, semua (induk data) |
| `pengguna` | Akun pemilik, pekerja, dan pemasok | Masuk, Daftar, Pengaturan, Panduan awal, Pemasok |
| `kategori` | Kategori barang | Data barang, Catat jual (chip) |
| `satuan` | Satuan beli dan jual | Tambah barang, Barang masuk, Panduan awal |
| `pemasok` | Pemasok | Pemasok, Barang masuk, Pesan ke pemasok, halaman pemasok |
| `barang` | Data barang dan sisa stok | Hampir semua layar |
| `nota_masuk`, `item_nota_masuk` | Barang masuk dari pemasok | Barang masuk, Beranda, Rekap |
| `penjualan`, `item_penjualan` | Catat jual | Catat jual, Beranda, Rekap |
| `penyesuaian` | Retur, rusak, hitung ulang | Retur dan penyesuaian |
| `riwayat_stok` | Buku besar stok | Riwayat, Sisa stok |
| `pesanan`, `item_pesanan` | Pesanan online dari pelanggan | Halaman toko publik, Pesanan masuk |
| `pengetahuan` | SOP dan FAQ toko | Catatan toko |
| `kiriman`, `item_kiriman` | Kiriman yang dibuat pemasok lewat akunnya, lalu diterima atau ditolak toko | Kirim barang, Riwayat kiriman (pemasok), Kiriman masuk |
| `pemberitahuan` | Pemberitahuan tersimpan per penerima (stok menipis dan habis, kiriman) | Lonceng di header, Pemberitahuan |

## Spesifikasi tabel

### `toko`

Satu baris per toko. Induk semua data (multi-toko).

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `nama` | varchar(120) |  | Nama toko, mis. Toko Berkah Jaya |
| `jenis` | varchar(60) |  | Kebutuhan harian, Kelontong, Sembako, Grosir kecil, Minimarket, atau teks bebas ("Jenis lain") |
| `lokasi` | varchar(255) null |  |  |
| `no_whatsapp` | varchar(20) null |  | Nomor WhatsApp toko (angka, awalan 0) untuk tombol "Hubungi toko" di halaman pelanggan. Diisi pemilik di Pengaturan. Kosong = tombol tidak tampil. Ditambahkan tahap 5e |
| `jam_buka` | time |  | Bawaan 07:00 |
| `jam_tutup` | time |  | Bawaan 21:00. Dipakai menutup rekap harian |
| `paket` | enum |  | uji_coba (bawaan), gratis, toko, pendampingan |
| `uji_coba_sampai` | date null |  |  |
| `slug` | varchar(60) |  | Alamat halaman toko publik, mis. berkah-jaya (Tugas 10). Huruf kecil dan tanda hubung |
| `terima_pesanan_online` | boolean |  | Bawaan false. Bila true, halaman toko publik menerima pesanan |
| `panduan_selesai_pada` | timestamp null |  | Ditambahkan tahap 8. Kapan Panduan awal selesai. Kosong = pemilik diarahkan ke Panduan awal setelah masuk; terisi = ke Beranda dan panduan tidak muncul lagi. Satu kolom cukup: langkah yang dibuka dibaca dari alamat, langkah 1 dibaca dari `jenis` (kosong = belum diisi). Migrasi mengisi toko lama yang jenisnya sudah ada |
| `created_at`, `updated_at` | timestamp | | |

Unik: `(slug)`.

### `pengguna`

Akun masuk. Pemilik mendaftar sendiri, pekerja dan pemasok dibuat pemilik.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `pemasok_id` | bigint null | FK, unik | pemasok.id. Hanya untuk peran pemasok; satu pemasok paling banyak satu akun (2 Desember 2026, `layar/pemasok-masuk.md`) |
| `nama` | varchar(120) |  | Nama tampil, mis. Pemilik toko. Akun pemasok memakai nama pemasoknya |
| `nama_pengguna` | varchar(50) |  | Untuk masuk, mis. kasir1. Unik global; pekerja disimpan sebagai nama.kode-toko (lihat Keputusan 1) |
| `no_hp` | varchar(20) null |  | Untuk masuk dan pemulihan akun (pemilik) |
| `kata_sandi` | varchar(255) |  | Hash, minimal 8 karakter saat dibuat |
| `peran` | enum |  | pemilik, pekerja, atau pemasok (2 Desember 2026). Menentukan akses |
| `jabatan` | varchar(40) null |  | Kasir, Pelayan, atau teks bebas. Tidak mengubah hak akses |
| `status` | enum |  | aktif (bawaan) atau nonaktif |
| `remember_token` | varchar(100) null |  |  |
| `created_at`, `updated_at` | timestamp | | |

Unik: `(nama_pengguna)`; `(no_hp)`; `(pemasok_id)`.

### `kategori`

Kategori barang, bisa bertambah lewat combobox.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `nama` | varchar(60) |  | Sembako, Makanan, Minuman, ... |
| `created_at`, `updated_at` | timestamp | | |

Unik: `(toko_id, nama)`.

### `satuan`

Satuan beli dan jual, bisa bertambah lewat combobox.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `nama` | varchar(30) |  | Huruf kecil: karton, dus, botol, kg, ... |
| `jenis` | enum |  | beli, jual, atau keduanya. Menentukan daftar "sering dipakai" |
| `created_at`, `updated_at` | timestamp | | |

Unik: `(toko_id, nama)`.

### `pemasok`

Pemasok barang.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `nama` | varchar(120) |  |  |
| `no_whatsapp` | varchar(20) null |  | Kosong bila pemasok ditambah lewat combobox. Bisa diubah pemasok sendiri di Profil pemasok |
| `jadwal_kirim` | varchar(120) null |  | Teks bebas, mis. Senin dan Kamis pagi. Diisi pemasok di Profil pemasok atau pemilik di Ubah pemasok (2 Desember 2026) |
| `kabari_otomatis` | boolean |  | "Kabari otomatis saat stok menipis" di halaman Pemasok. Bawaan false. Hanya pemilik yang mengubah (2 Desember 2026, `layar/pemberitahuan.md`) |
| `deleted_at` | timestamp null |  | Soft delete: riwayat nota tetap utuh |
| `created_at`, `updated_at` | timestamp | | |

### `barang`

Data barang. Stok disimpan dalam satuan jual.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `kategori_id` | bigint | FK | kategori.id |
| `pemasok_id` | bigint null | FK | pemasok.id. Satu pemasok utama per barang |
| `satuan_beli_id` | bigint | FK | satuan.id (karton, dus, bal, karung) |
| `satuan_jual_id` | bigint | FK | satuan.id (botol, kg, bungkus) |
| `nama` | varchar(120) |  |  |
| `kode_barcode` | varchar(50) null |  | Opsional |
| `isi_per_satuan_beli` | decimal(12,3) |  | Mis. 12 botol per karton, 25 kg per karung |
| `harga_jual` | unsigned bigint |  | Rupiah per satuan jual |
| `batas_pesan` | decimal(12,3) |  | Dalam satuan beli ("Pesan ulang kalau sisa") |
| `stok_jual` | decimal(12,3) |  | CACHE sisa stok dalam satuan jual. Boleh negatif (lihat Keputusan 3). Hanya diubah oleh layanan stok |
| `status_diberitahukan` | varchar(10) null |  | Status stok terakhir yang sudah diberitahukan: `menipis`, `habis`, atau null (aman). Hanya diubah `StokService` saat baris barang terkunci, supaya pemberitahuan stok tidak dobel. Migrasi mengisi barang lama dengan statusnya saat itu (2 Desember 2026) |
| `tampil_di_kasir` | boolean |  | Bawaan true |
| `tampil_online` | boolean |  | Bawaan false. Bila true dan stok ada, barang tampil di halaman toko publik (Tugas 10) |
| `foto_path` | varchar(255) null |  | Kosong = ikon otomatis dari kategori |
| `deleted_at` | timestamp null |  | Soft delete |
| `created_at`, `updated_at` | timestamp | | |

Unik: `(toko_id, kode_barcode)`.

### `nota_masuk`

Nota pemasok (kepala).

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `pemasok_id` | bigint | FK | pemasok.id |
| `dicatat_oleh` | bigint | FK | pengguna.id |
| `nomor_nota` | varchar(60) null |  | Boleh dikosongkan |
| `tanggal` | date |  |  |
| `total` | unsigned bigint |  | Jumlah semua subtotal item |
| `created_at`, `updated_at` | timestamp | | |

### `item_nota_masuk`

Baris barang di nota.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `nota_masuk_id` | bigint | FK | nota_masuk.id |
| `barang_id` | bigint | FK | barang.id |
| `satuan_id` | bigint | FK | satuan.id, satuan yang diketik di nota |
| `jumlah` | decimal(12,3) |  | Dalam satuan_id (mis. 5 karton) |
| `harga_satuan` | unsigned bigint |  | Rupiah per satuan_id |
| `jumlah_jual` | decimal(12,3) |  | Hasil konversi ke satuan jual (5 karton x 12 = 60 botol) |
| `subtotal` | unsigned bigint |  | jumlah x harga_satuan |

### `penjualan`

Satu transaksi Catat jual (kepala).

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `dicatat_oleh` | bigint | FK | pengguna.id |
| `waktu` | datetime |  |  |
| `total` | unsigned bigint |  |  |
| `metode_bayar` | enum null |  | tunai, qris, atau transfer, dari dialog Bayar di Catat jual dan Tandai selesai di Pesanan online. Null = penjualan sebelum tahap 6 ("Belum tercatat", tampil "–"). Ditambahkan tahap 6 |
| `uang_diterima` | unsigned bigint null |  | Tunai: uang dari pembeli, harus >= total (diperiksa server terhadap total dari database). QRIS dan transfer: sama dengan total. Kembalian = uang_diterima − total, tidak disimpan. Ditambahkan tahap 6 |
| `status` | enum |  | tersimpan (bawaan) atau dibatalkan |
| `dibatalkan_pada` | datetime null |  |  |
| `dibatalkan_oleh` | bigint null | FK | pengguna.id |
| `created_at`, `updated_at` | timestamp | | |

### `item_penjualan`

Barang yang dibeli dalam satu penjualan.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `penjualan_id` | bigint | FK | penjualan.id |
| `barang_id` | bigint | FK | barang.id |
| `jumlah` | decimal(12,3) |  | Dalam satuan jual |
| `harga_satuan` | unsigned bigint |  | SNAPSHOT harga saat dijual, tidak ikut berubah |
| `subtotal` | unsigned bigint |  |  |

### `penyesuaian`

Retur, rusak atau kedaluwarsa, hitung ulang.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `barang_id` | bigint | FK | barang.id |
| `dicatat_oleh` | bigint | FK | pengguna.id |
| `jenis` | enum |  | retur, rusak, hitung_ulang |
| `jumlah` | decimal(12,3) |  | Angka yang diketik (satuan jual). Untuk hitung_ulang = jumlah hasil hitung |
| `perubahan` | decimal(12,3) |  | Selisih bertanda terhadap stok (mis. -1, +5) |
| `keterangan` | varchar(255) null |  | Mis. botol bocor |
| `waktu` | datetime |  |  |
| `created_at`, `updated_at` | timestamp | | |

### `riwayat_stok`

Buku besar stok. Satu baris per kejadian. Sumber layar Riwayat.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `barang_id` | bigint | FK | barang.id |
| `pengguna_id` | bigint | FK | pengguna.id (kolom "Oleh") |
| `waktu` | datetime |  |  |
| `jenis` | enum |  | masuk, terjual, batal_jual, retur, rusak, hitung_ulang |
| `perubahan` | decimal(12,3) |  | Bertanda, dalam satuan jual |
| `sisa_setelah` | decimal(12,3) |  | Stok setelah kejadian ini |
| `sumber_tipe` | varchar(40) null |  | Polimorfik: item_penjualan, item_nota_masuk, penyesuaian |
| `sumber_id` | bigint null |  | Id baris sumber |
| `keterangan` | varchar(255) null |  |  |
| `created_at` | timestamp |  |  |

### `pesanan`

Pesanan online dari pelanggan lewat halaman toko publik (Tugas 10). Pelanggan tidak punya akun.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `kode` | varchar(20) |  | Kode acak sulit ditebak, mis. PSN-7F3K. Dipakai pelanggan bersama no_hp untuk melihat status |
| `nama_pelanggan` | varchar(120) |  |  |
| `no_hp` | varchar(20) |  | Data pribadi pelanggan. Hanya terlihat oleh pengguna toko ini |
| `cara_terima` | enum |  | ambil atau antar |
| `alamat_antar` | varchar(255) null |  | Wajib bila cara_terima = antar |
| `catatan` | varchar(255) null |  | Dari pelanggan |
| `status` | enum |  | baru (bawaan), diproses, siap, selesai, dibatalkan |
| `total` | unsigned bigint |  | Dihitung dari item saat pesanan dikirim |
| `penjualan_id` | bigint null | FK | penjualan.id. Terisi saat status menjadi selesai |
| `ditangani_oleh` | bigint null | FK | pengguna.id. Yang terakhir mengubah status |
| `alasan_batal` | varchar(255) null |  | Alasan singkat dari dialog "Batalkan" di Pesanan online. Boleh kosong. Diisi hanya saat status menjadi dibatalkan (Keputusan 15) |
| `created_at`, `updated_at` | timestamp | | |

Unik: `(toko_id, kode)`.

### `item_pesanan`

Barang dalam satu pesanan online.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `pesanan_id` | bigint | FK | pesanan.id |
| `barang_id` | bigint | FK | barang.id |
| `jumlah` | decimal(12,3) |  | Dalam satuan jual |
| `harga_satuan` | unsigned bigint |  | SNAPSHOT harga saat dipesan |
| `subtotal` | unsigned bigint |  |  |

### `pengetahuan`

Catatan toko: SOP dan FAQ yang bisa dicari (Tugas 11).

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id |
| `jenis` | enum |  | sop atau faq |
| `kategori` | varchar(40) |  | Pengelompokan bebas, mis. Stok, Pemasok, Kasir, Pelanggan |
| `judul` | varchar(160) |  |  |
| `isi` | text |  | Isi panduan. Pencarian memakai judul dan isi (indeks fulltext) |
| `terkait_layar` | varchar(40) null |  | Kunci layar, mis. barang-masuk. Layar itu menampilkan tautan Lihat panduan |
| `dibuat_oleh` | bigint | FK | pengguna.id |
| `diubah_oleh` | bigint null | FK | pengguna.id |
| `created_at`, `updated_at` | timestamp | | |

### `kiriman`

Kiriman yang dibuat pemasok lewat akunnya (`layar/kirim-barang.md`), diterima atau ditolak toko di Kiriman masuk (`layar/kiriman-masuk.md`). 2 Desember 2026.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id. Selalu toko akun pemasok yang mengirim, tidak dari isian |
| `pemasok_id` | bigint | FK | pemasok.id. Selalu pemasok akun yang mengirim |
| `dikirim_oleh` | bigint | FK | pengguna.id (akun pemasok) |
| `nomor_surat_jalan` | varchar(60) |  | Wajib. Menjadi `nota_masuk.nomor_nota` saat diterima |
| `tanggal_kirim` | date |  | Wajib, tidak setelah hari ini |
| `catatan` | varchar(500) null |  |  |
| `status` | varchar(20) |  | `dikirim` (awal), `diterima`, `sebagian` (diterima sebagian), `ditolak`, `dibatalkan`. Hanya `dikirim` yang bisa diubah, dibatalkan, diterima, atau ditolak |
| `alasan_tolak` | varchar(255) null |  | Wajib saat ditolak. "Semua jumlah diterima 0." bila diterima dengan semua jumlah 0 |
| `diproses_oleh` | bigint null | FK | pengguna.id: yang menerima atau menolak (atau akun pemasok yang membatalkan) |
| `diproses_pada` | timestamp null |  |  |
| `nota_masuk_id` | bigint null, unik | FK | nota_masuk.id: nota yang dibuat dari kiriman ini saat diterima. Unik, jadi satu kiriman paling banyak satu nota |
| `created_at`, `updated_at` | timestamp | | |

Indeks: `(toko_id, status)`, `(pemasok_id, tanggal_kirim)`.

### `item_kiriman`

Baris kiriman. Jumlah dan harga selalu dalam satuan beli barang.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `kiriman_id` | bigint | FK | kiriman.id (hapus ikut induk; kiriman sendiri tidak pernah dihapus, baris diganti saat pemasok mengubah kiriman) |
| `barang_id` | bigint | FK | barang.id. Harus barang yang `pemasok_id`-nya pemasok pengirim |
| `jumlah` | decimal(12,3) |  | Dikirim, satuan beli, lebih dari 0 |
| `harga_pemasok` | unsigned bigint |  | Harga per satuan beli yang ditulis pemasok |
| `jumlah_diterima` | decimal(12,3) null |  | Diisi saat diterima: 0 sampai `jumlah` |
| `harga_dipakai` | unsigned bigint null |  | Harga yang dipakai di nota: sama dengan `harga_pemasok`, atau koreksi pemilik |
| `created_at`, `updated_at` | timestamp | | |

Unik: `(kiriman_id, barang_id)`.

### `pemberitahuan`

Pemberitahuan tersimpan untuk satu penerima (`layar/pemberitahuan.md`). Bukan notifikasi bawaan Laravel. 2 Desember 2026.

| Kolom | Tipe | Kunci | Catatan |
|---|---|---|---|
| `id` | bigint | PK |  |
| `toko_id` | bigint | FK | toko.id. Ikut global scope toko |
| `pengguna_id` | bigint | FK | pengguna.id: penerima. Hanya penerima yang bisa melihat dan menandai dibaca |
| `jenis` | varchar(30) |  | `stok_menipis`, `stok_habis`, `kiriman_baru`, `kiriman_diterima`, `kiriman_sebagian`, `kiriman_ditolak` |
| `judul` | varchar(150) |  | Teks saat dibuat, mis. nama toko (untuk pemasok) atau "Stok menipis" |
| `isi` | varchar(500) |  | Teks saat dibuat, mis. "Minyak goreng menipis, sisa 6 botol (0,5 karton). Disarankan kirim 5 karton (batas pesan toko)." |
| `barang_id` | bigint null | FK | barang.id (pemberitahuan stok) |
| `kiriman_id` | bigint null | FK | kiriman.id (pemberitahuan kiriman) |
| `dibaca_pada` | timestamp null |  | Null = belum dibaca (angka di lonceng) |
| `created_at`, `updated_at` | timestamp | | |

Indeks: `(pengguna_id, dibaca_pada)`, `(toko_id, created_at)`. Tautan tujuan tidak disimpan; dihitung dari `jenis`, `barang_id`, `kiriman_id`, dan peran penerima saat ditampilkan.

## Diagram Mermaid

Dirender otomatis di GitHub dan VS Code (ekstensi Markdown Preview Mermaid). Tipe disederhanakan.

```mermaid
erDiagram
  toko ||--o{ pengguna : "punya"
  kategori ||--o{ barang : "mengelompokkan"
  satuan ||--o{ barang : "satuan beli dan jual"
  pemasok ||--o{ barang : "memasok"
  pemasok ||--o{ nota_masuk : "menerbitkan"
  pemasok ||--o| pengguna : "punya akun"
  nota_masuk ||--o{ item_nota_masuk : "berisi"
  barang ||--o{ item_nota_masuk : "masuk sebagai"
  penjualan ||--o{ item_penjualan : "berisi"
  barang ||--o{ item_penjualan : "terjual sebagai"
  barang ||--o{ penyesuaian : "disesuaikan"
  barang ||--o{ riwayat_stok : "tercatat di"
  penjualan ||--o| pesanan : "berasal dari"
  pesanan ||--o{ item_pesanan : "berisi"
  barang ||--o{ item_pesanan : "dipesan sebagai"
  pemasok ||--o{ kiriman : "mengirim"
  kiriman ||--o{ item_kiriman : "berisi"
  barang ||--o{ item_kiriman : "dikirim sebagai"
  kiriman |o--o| nota_masuk : "menjadi saat diterima"
  pengguna ||--o{ pemberitahuan : "menerima"
  toko {
    bigint id PK
    varchar nama
    varchar jenis
    varchar lokasi
    varchar no_whatsapp
    time jam_buka
    time jam_tutup
    enum paket
    date uji_coba_sampai
    varchar slug
    boolean terima_pesanan_online
    timestamp panduan_selesai_pada
  }
  pengguna {
    bigint id PK
    bigint toko_id FK
    bigint pemasok_id FK
    varchar nama
    varchar nama_pengguna
    varchar no_hp
    varchar kata_sandi
    enum peran
    varchar jabatan
    enum status
    varchar remember_token
  }
  kategori {
    bigint id PK
    bigint toko_id FK
    varchar nama
  }
  satuan {
    bigint id PK
    bigint toko_id FK
    varchar nama
    enum jenis
  }
  pemasok {
    bigint id PK
    bigint toko_id FK
    varchar nama
    varchar no_whatsapp
    varchar jadwal_kirim
    boolean kabari_otomatis
    timestamp deleted_at
  }
  barang {
    bigint id PK
    bigint toko_id FK
    bigint kategori_id FK
    bigint pemasok_id FK
    bigint satuan_beli_id FK
    bigint satuan_jual_id FK
    varchar nama
    varchar kode_barcode
    decimal isi_per_satuan_beli
    ubigint harga_jual
    decimal batas_pesan
    decimal stok_jual
    boolean tampil_di_kasir
    boolean tampil_online
    varchar foto_path
    timestamp deleted_at
  }
  nota_masuk {
    bigint id PK
    bigint toko_id FK
    bigint pemasok_id FK
    bigint dicatat_oleh FK
    varchar nomor_nota
    date tanggal
    ubigint total
  }
  item_nota_masuk {
    bigint id PK
    bigint nota_masuk_id FK
    bigint barang_id FK
    bigint satuan_id FK
    decimal jumlah
    ubigint harga_satuan
    decimal jumlah_jual
    ubigint subtotal
  }
  penjualan {
    bigint id PK
    bigint toko_id FK
    bigint dicatat_oleh FK
    datetime waktu
    ubigint total
    enum metode_bayar
    ubigint uang_diterima
    enum status
    datetime dibatalkan_pada
    bigint dibatalkan_oleh FK
  }
  item_penjualan {
    bigint id PK
    bigint penjualan_id FK
    bigint barang_id FK
    decimal jumlah
    ubigint harga_satuan
    ubigint subtotal
  }
  penyesuaian {
    bigint id PK
    bigint toko_id FK
    bigint barang_id FK
    bigint dicatat_oleh FK
    enum jenis
    decimal jumlah
    decimal perubahan
    varchar keterangan
    datetime waktu
  }
  riwayat_stok {
    bigint id PK
    bigint toko_id FK
    bigint barang_id FK
    bigint pengguna_id FK
    datetime waktu
    enum jenis
    decimal perubahan
    decimal sisa_setelah
    varchar sumber_tipe
    bigint sumber_id
    varchar keterangan
    timestamp created_at
  }
  pesanan {
    bigint id PK
    bigint toko_id FK
    varchar kode
    varchar nama_pelanggan
    varchar no_hp
    enum cara_terima
    varchar alamat_antar
    varchar catatan
    enum status
    ubigint total
    bigint penjualan_id FK
    bigint ditangani_oleh FK
    varchar alasan_batal
  }
  item_pesanan {
    bigint id PK
    bigint pesanan_id FK
    bigint barang_id FK
    decimal jumlah
    ubigint harga_satuan
    ubigint subtotal
  }
  pengetahuan {
    bigint id PK
    bigint toko_id FK
    enum jenis
    varchar kategori
    varchar judul
    text isi
    varchar terkait_layar
    bigint dibuat_oleh FK
    bigint diubah_oleh FK
  }
  kiriman {
    bigint id PK
    bigint toko_id FK
    bigint pemasok_id FK
    bigint dikirim_oleh FK
    varchar nomor_surat_jalan
    date tanggal_kirim
    varchar catatan
    varchar status
    varchar alasan_tolak
    bigint diproses_oleh FK
    timestamp diproses_pada
    bigint nota_masuk_id FK
  }
  item_kiriman {
    bigint id PK
    bigint kiriman_id FK
    bigint barang_id FK
    decimal jumlah
    ubigint harga_pemasok
    decimal jumlah_diterima
    ubigint harga_dipakai
  }
  pemberitahuan {
    bigint id PK
    bigint toko_id FK
    bigint pengguna_id FK
    varchar jenis
    varchar judul
    varchar isi
    bigint barang_id FK
    bigint kiriman_id FK
    timestamp dibaca_pada
  }
```

## Aturan integritas

- Semua kunci asing memakai `restrict` saat hapus. Data yang punya riwayat tidak dihapus keras: `barang` dan `pemasok` memakai soft delete (`deleted_at`), `penjualan` dibatalkan (status), bukan dihapus.
- Setiap tabel dengan `toko_id` diberi global scope yang membatasi ke toko pengguna yang masuk. Tabel anak (`item_penjualan`, `item_nota_masuk`) mengikuti induknya. Semua rute dan kebijakan (policy) memeriksa `toko_id`, jadi pengguna toko A tidak bisa melihat toko B.
- Uang disimpan sebagai bilangan bulat rupiah (`unsigned bigint`). Jumlah barang memakai `decimal(12,3)` supaya kg pecahan mungkin (lihat keputusan terbuka).
- `harga_satuan` di `item_penjualan` dan `item_nota_masuk` adalah snapshot saat transaksi. Mengubah `barang.harga_jual` tidak mengubah penjualan lama.
- `barang.stok_jual` adalah cache. Nilainya harus selalu sama dengan `sisa_setelah` pada baris `riwayat_stok` terbaru barang itu. Hanya satu kelas layanan (mis. `StokService`) yang boleh mengubahnya, dan selalu bersama penulisan `riwayat_stok` dalam satu transaksi database.
- Nama tabel memakai bahasa Indonesia. Laravel menebak nama tabel dari nama model berbahasa Inggris, jadi setiap model wajib mendeklarasikan `protected $table`. Model `Pengguna` memakai tabel `pengguna` dan didaftarkan sebagai model autentikasi di `config/auth.php`.

Indeks yang disarankan: `riwayat_stok (barang_id, waktu)` dan `(toko_id, waktu)`; `penjualan (toko_id, waktu)`; `nota_masuk (toko_id, tanggal)`; `item_penjualan (barang_id)`; `barang (toko_id, nama)`.

## Alur transaksi (saran logika dari desain)

Semua alur berjalan dalam satu `DB::transaction`. Baris `barang` dikunci (`lockForUpdate`) sebelum stok diubah supaya dua pekerja yang menjual barang yang sama tidak saling menimpa.

**Simpan penjualan** (Catat jual)
1. Buat `penjualan` (status `tersimpan`, `dicatat_oleh` = pengguna yang masuk, `waktu` = sekarang).
2. Untuk tiap barang di pesanan: buat `item_penjualan` dengan `harga_satuan` = `barang.harga_jual` saat itu; kurangi `barang.stok_jual` sebesar `jumlah`; tulis `riwayat_stok` (`jenis` = `terjual`, `perubahan` = −jumlah, `sisa_setelah`, sumber = item itu).
3. Isi `penjualan.total`, `metode_bayar`, dan `uang_diterima` (tahap 6). Tunai ditolak bila `uang_diterima` < total yang dihitung dari harga database; QRIS dan transfer: `uang_diterima` = total. Dialog "Penjualan disimpan" tampil dengan metode dan kembalian.

**Batalkan penjualan** ("Batalkan penjualan ini")
1. Ubah `penjualan.status` jadi `dibatalkan`, isi `dibatalkan_pada` dan `dibatalkan_oleh`. Baris tidak dihapus. Hanya boleh sekali.
2. Untuk tiap item: tambahkan kembali `jumlah` ke `stok_jual`; tulis `riwayat_stok` (`jenis` = `batal_jual`, `perubahan` = +jumlah).

**Simpan barang masuk** (Barang masuk)
1. Buat `nota_masuk` dan `item_nota_masuk`. `jumlah_jual` = `jumlah` dikali `isi_per_satuan_beli` bila `satuan_id` = `barang.satuan_beli_id`; = `jumlah` bila `satuan_id` = `barang.satuan_jual_id`. Satuan lain ditolak (tidak bisa dikonversi).
2. Tambahkan `jumlah_jual` ke `stok_jual`; tulis `riwayat_stok` (`jenis` = `masuk`, sumber = `item_nota_masuk`).
3. Contoh dari desain: 5 karton minyak goreng (isi 12) menjadi +60 botol.

**Simpan penyesuaian** (Retur dan penyesuaian)
- `retur` dan `rusak`: `perubahan` = −`jumlah`.
- `hitung_ulang`: `perubahan` = `jumlah` − `stok_jual` saat ini (jumlah adalah hasil hitung sebenarnya).
- Tulis `riwayat_stok` dengan `jenis` yang sama. `retur` dan `rusak` ditolak bila melebihi stok. Penjualan boleh membuat stok negatif (lihat keputusan 3).

**Kirim pesanan online** (halaman toko publik, pelanggan tanpa login)
1. Halaman `/toko/{slug}` hanya aktif bila `toko.terima_pesanan_online` = true. Barang yang tampil: `tampil_online` = true dan `stok_jual` > 0.
2. Validasi di server: nama dan nomor HP wajib, jumlah lebih dari 0, `alamat_antar` wajib bila `cara_terima` = antar, barang harus milik toko itu dan sedang tampil. Batasi jumlah kiriman per alamat IP (rate limit) agar tidak dibanjiri pesanan palsu.
2. Buat `pesanan` (status `baru`, `kode` acak) dan `item_pesanan` dengan `harga_satuan` = `barang.harga_jual` saat itu. **Stok tidak berkurang** pada tahap ini (tidak ada reservasi).
3. Pelanggan melihat halaman status lewat `kode` + `no_hp`. Pembayaran dilakukan saat ambil atau antar (tidak ada pembayaran online).

**Proses pesanan** (menu Pesanan masuk)
- Urutan status: `baru` → `diproses` → `siap` → `selesai`. `dibatalkan` boleh dari `baru`, `diproses`, atau `siap`, dan tidak menyentuh stok. Isi `ditangani_oleh` setiap status berubah.
- **Selesai** menjalankan alur Simpan penjualan: buat `penjualan` (`dicatat_oleh` = pengguna yang menyelesaikan) dan `item_penjualan` dari `item_pesanan` dengan harga snapshot pesanan, isi `pesanan.penjualan_id`, lalu `StokService` mengurangi stok dan menulis `riwayat_stok` (`terjual`). Bila stok kurang, tampil peringatan seperti di Catat jual (Keputusan 3). Dengan begitu pesanan online muncul di Beranda, Rekap, dan Riwayat tanpa kode tambahan.

**Kirim barang** (pemasok, `layar/kirim-barang.md`). Tidak mengubah stok.
1. Toko dan pemasok diambil dari akun pemasok yang masuk (aktif), tidak dari isian. Setiap barang harus barang yang `pemasok_id`-nya pemasok itu, di toko itu.
2. Buat `kiriman` (status `dikirim`) dan `item_kiriman` (jumlah dan harga per satuan beli), lalu `pemberitahuan` `kiriman_baru` untuk pemilik dan pekerja aktif toko itu (tanpa harga).
3. Selama `dikirim`, pemasok boleh mengubah (baris diganti) atau membatalkan (`dibatalkan`). Baris kiriman dikunci dan statusnya diperiksa di dalam transaksi.

**Terima kiriman** (Kiriman masuk, pemilik atau pekerja). Satu transaksi, lewat `StokService::terimaKiriman`:
1. Kunci baris `kiriman` (`lockForUpdate`) dan pastikan statusnya masih `dikirim`. Permintaan kedua (klik ganda atau dua orang bersamaan) membaca status yang sudah berubah dan ditolak, jadi stok tidak bertambah dua kali.
2. Isi `jumlah_diterima` (0 sampai `jumlah`) dan `harga_dipakai` per baris. Hanya pemilik yang boleh mengirim harga koreksi; pekerja selalu memakai `harga_pemasok` (permintaan pekerja yang memuat harga ditolak).
3. Bila semua jumlah diterima 0: status `ditolak` ("Semua jumlah diterima 0."), stok dan nota tidak dibuat.
4. Selain itu jalankan alur Simpan barang masuk untuk baris yang diterima: `nota_masuk` (`nomor_nota` = nomor surat jalan, `pemasok_id` = pengirim, `dicatat_oleh` = penerima, `tanggal` = hari diterima), `item_nota_masuk` dalam satuan beli, `stok_jual` bertambah `jumlah_diterima` × `isi_per_satuan_beli`, `riwayat_stok` `masuk` dengan `pengguna_id` = penerima dan keterangan "Kiriman SJ-1 dari Agen X, diterima oleh kasir1".
5. Status `diterima` (semua penuh) atau `sebagian` (ada yang kurang), isi `nota_masuk_id`, `diproses_oleh`, `diproses_pada`, lalu `pemberitahuan` untuk akun pemasok pengirim.

**Tolak kiriman**: alasan wajib, kunci dan pemeriksaan status sama dengan Terima, stok tidak berubah, status `ditolak`, pemasok dikabari.

**Pemberitahuan stok** (setiap perubahan stok di `StokService`, saat baris barang terkunci)
1. Hitung status sesudah perubahan (Aman, Menipis, Habis). Bila stok **turun** dan status itu lebih buruk dari `barang.status_diberitahukan` (urutan aman < menipis < habis), buat `pemberitahuan` `stok_menipis` atau `stok_habis`. Yang diperiksa: penjualan, pesanan online selesai, retur, rusak, dan hitung ulang yang mengurangi stok.
2. `status_diberitahukan` selalu disamakan dengan status sekarang. Penjualan yang tidak mengubah status tidak membuat pemberitahuan; stok yang naik (barang masuk, batal jual, hitung ulang) memulai siklus dari keadaan barunya, jadi Habis yang naik ke Menipis lalu habis lagi diberitahukan lagi.
3. Penerima: semua pemilik aktif toko itu, dan akun pemasok langganan barang itu bila `pemasok.kabari_otomatis` = true dan akunnya aktif. Pemilik mendapat "Agen X sudah dikabari" bila pemasok ikut dikabari. Barang tanpa pemasok: hanya pemilik. Pekerja tidak. Tidak ada WhatsApp otomatis.

**Catatan toko** (SOP dan FAQ)
- Pemilik membuat, mengubah, dan menghapus `pengetahuan`; pekerja hanya membaca. Isi `dibuat_oleh` saat dibuat dan `diubah_oleh` saat diubah.
- Pencarian dan penyaringan memakai `jenis`, `kategori`, serta kata kunci pada `judul` dan `isi`.

## Perhitungan untuk layar

- **Sisa (satuan beli)** = `stok_jual` ÷ `isi_per_satuan_beli`. **Setara** = `stok_jual` (satuan jual). Contoh: minyak goreng 36 botol ÷ 12 = 3 karton.
- **Status**: `Habis` bila `stok_jual` = 0; `Menipis` bila sisa (satuan beli) kurang dari `batas_pesan`; selain itu `Aman`.
- **Perlu dipesan** = barang dengan status `Menipis` atau `Habis`. Lencana menu "Sisa stok" dan kartu "Perlu dipesan" memakai hitungan ini.
- **Pesan ke pemasok**: barang yang perlu dipesan, dikelompokkan menurut `pemasok_id`. Barang tanpa pemasok masuk kelompok "Tanpa pemasok".
- **Penjualan hari ini** = jumlah `penjualan.total` berstatus `tersimpan` pada hari itu. **Barang masuk** = jumlah `nota_masuk.total` hari itu. **Selisih uang** = penjualan − barang masuk (bukan laba; teks "belum dikurangi sewa, listrik, gaji" wajib tampil).
- **Rekap per periode** (`layar/rekap.md`): angka yang sama untuk harian, mingguan (Senin sampai Minggu), bulanan, dan tahunan, dihitung dengan SUM, COUNT, dan GROUP BY di database. Pesanan online selesai menurut `penjualan.waktu`, dibatalkan menurut `pesanan.updated_at`. Laba kotor tidak dihitung (Keputusan 8).
- **Rincian per metode bayar** (Beranda, Rekap, tahap 6) = jumlah `penjualan.total` dan banyak transaksi berstatus `tersimpan` pada hari itu (Rekap: pada periode itu), dikelompokkan menurut `metode_bayar` (Tunai, QRIS, Transfer; null = "Belum tercatat"). Jumlah semua kelompok = Penjualan hari itu.
- **Kembalian** = `uang_diterima` − `total` (hanya tunai; tidak disimpan).
- **Grafik 7 hari** = penjualan `tersimpan` dikelompokkan per tanggal, tujuh hari terakhir.
- **Paling sering dibeli** = jumlah penjualan `tersimpan` yang memuat barang itu, hari terpilih.
- **Riwayat satu barang** = `riwayat_stok` barang itu, terbaru dulu, dengan nama pengguna dari `pengguna_id`.
- **Saran jumlah kirim** (pemberitahuan stok untuk pemasok, form Kirim barang) = `batas_pesan` dalam satuan beli (1 bila batas pesan 0), ditulis "Disarankan kirim 5 karton (batas pesan toko)" (Keputusan 18).
- **Sisa di pemberitahuan** = satuan jual lalu satuan beli: "6 botol (0,5 karton)", "36 botol (3 karton)", "40 botol (3 karton 4 botol)", "5 botol (kurang dari 1 karton)".
- **Lencana Kiriman masuk** = kiriman berstatus `dikirim`. **Angka lonceng** = `pemberitahuan` milik pengguna dengan `dibaca_pada` null.

## Peta layar ke tabel

| Layar | Baca | Tulis |
|---|---|---|
| Masuk, Daftar | `pengguna` | `toko`, `pengguna` (daftar) |
| Panduan awal | `toko`, `barang`, `kategori`, `satuan`, `pengguna` | `toko` (termasuk `panduan_selesai_pada`), `barang`, `kategori`, `satuan`, `pengguna`; stok awal lewat `penyesuaian` hitung ulang dan `riwayat_stok` |
| Beranda | `penjualan`, `item_penjualan`, `nota_masuk`, `barang` | |
| Catat jual | `barang`, `kategori` | `penjualan`, `item_penjualan`, `riwayat_stok`, `barang.stok_jual` |
| Sisa stok | `barang`, `kategori`, `satuan` | |
| Riwayat | `riwayat_stok`, `barang`, `pengguna` | |
| Barang masuk | `pemasok`, `barang`, `satuan` | `pemasok` (lewat combobox; satuan hanya dipilih dari satuan beli dan jual barang, lihat layar/barang-masuk.md keputusan 1), `nota_masuk`, `item_nota_masuk`, `riwayat_stok`, `barang.stok_jual` |
| Nota barang masuk (baca saja) | `nota_masuk`, `item_nota_masuk`, `pemasok`, `barang`, `satuan`, `pengguna` | |
| Pencarian di header | `barang`, `satuan`, `pesanan`; pemilik juga `nota_masuk`, `pemasok` | |
| Pesan ke pemasok | `barang`, `pemasok` | |
| Akun masuk pemasok (pemilik) | `pemasok`, `pengguna` | `pengguna` (peran pemasok) |
| Sisa stok pemasok | `barang`, `satuan`, `kategori`, `toko` (difilter `barang.pemasok_id`) | |
| Riwayat kiriman pemasok | `kiriman`, `item_kiriman`, `nota_masuk`, `item_nota_masuk`, `barang`, `satuan` (difilter `pemasok_id`; nota yang punya kiriman tidak ditampilkan dua kali) | |
| Kirim barang, Ubah kiriman (pemasok) | `barang`, `satuan`, `kiriman`, `item_kiriman`, `item_nota_masuk` (harga terakhir pemasok ini) | `kiriman`, `item_kiriman`, `pemberitahuan` |
| Kiriman masuk (pemilik, pekerja) | `kiriman`, `item_kiriman`, `barang`, `satuan`, `pemasok`, `pengguna` | saat Terima: `kiriman`, `item_kiriman`, `nota_masuk`, `item_nota_masuk`, `riwayat_stok`, `barang.stok_jual`, `pemberitahuan`; saat Tolak: `kiriman`, `pemberitahuan` |
| Pemberitahuan, lonceng (semua peran) | `pemberitahuan`, `kiriman`, `pesanan`, `barang` | `pemberitahuan.dibaca_pada` |
| Profil pemasok | `pemasok` | `pemasok.no_whatsapp`, `pemasok.jadwal_kirim` |
| Rekap (harian sampai tahunan) | `penjualan`, `item_penjualan`, `nota_masuk`, `barang`, `pesanan` | |
| Data barang, Tambah barang | `barang`, `kategori`, `satuan`, `pemasok` | `barang`, `kategori`, `satuan`, `pemasok` |
| Retur dan penyesuaian | `penyesuaian`, `barang` | `penyesuaian`, `riwayat_stok`, `barang.stok_jual` |
| Pemasok | `pemasok`, `barang`, `pengguna` | `pemasok` (termasuk `kabari_otomatis`) |
| Pengaturan | `toko`, `pengguna` | `toko`, `pengguna` |
| Halaman toko publik (pelanggan) | `toko`, `barang` | `pesanan`, `item_pesanan` |
| Pesanan masuk | `pesanan`, `item_pesanan`, `barang` | `pesanan`, lalu `penjualan`, `item_penjualan`, `riwayat_stok`, `barang.stok_jual` saat Selesai |
| Catatan toko | `pengetahuan` | `pengetahuan` (pemilik) |
| Beranda (dasbor) | `penjualan`, `item_penjualan`, `nota_masuk`, `pesanan`, `barang` | |

Layar baru (halaman toko publik, Pesanan masuk, Catatan toko) berasal dari tugas MIS 10 dan 11 dan belum ada di desain visual awal. Lonceng memakai tabel `pemberitahuan` (2 Desember 2026) ditambah hitungan langsung (pesanan baru, perlu dipesan, kiriman menunggu). Tidak ada tabel untuk pencarian di header (membaca tabel yang ada, lihat `layar/00-kerangka.md`), "Minta dibantu" di Panduan awal (hanya tautan WhatsApp), dan pembatasan fitur per paket. Selain pencarian, semuanya belum dirancang di desain.

## Seeder

Isi dari `data-contoh.md`: satu `toko` (Toko Berkah Jaya, `paket` = `uji_coba`), tiga `pengguna` (pemilik, kasir1, pelayan1), dua `pemasok`, daftar awal `kategori` dan `satuan`, lima `barang` dengan stok awal sesuai tabel (setiap stok awal ditulis sebagai satu baris `riwayat_stok` jenis `hitung_ulang` supaya `stok_jual` dan riwayat konsisten), dua `nota_masuk`, dan beberapa `penjualan` contoh. Seeder diberi label "data contoh" dan hanya dijalankan di lingkungan lokal atau demo.

Kata sandi akun contoh dibaca dari `WARUNGKITA_DEMO_PASSWORD` lewat `config('warungkita.demo_password')`, paling sedikit 12 karakter. Di `local` dan `testing` boleh kosong (seeder memakai kata sandi contoh bawaan, `docs/demo.md`); di lingkungan lain wajib, dan bila kosong atau terlalu pendek `DataContohSeeder` berhenti sebelum membuat akun atau data apa pun. Di `production` `DatabaseSeeder` tidak menjalankan data contoh.

## Keputusan (yang bertanda DIPUTUSKAN sudah final; sisanya masih terbuka, tanyakan ke pengguna, jangan dikarang)

1. **Nama pengguna pekerja. DIPUTUSKAN (saran Claude, disetujui pengguna).** Form masuk tidak diubah. Pemilik mengetik nama pendek (mis. `kasir1`), sistem menyimpan `kasir1.<kode-toko>` supaya unik global dan menampilkannya ke pemilik saat akun dibuat. Pekerja boleh juga masuk dengan nomor HP bila diisi. Alternatif bila nanti merepotkan: tambah kolom kode toko di form masuk.
   - **Kode toko = `toko.slug`. DIPUTUSKAN (pengguna, tahap 2).** Contoh: `kasir1.berkah-jaya`. Tidak ada kolom kode baru. Nama pendek yang diketik pemilik: 3–30 karakter, huruf kecil, angka, titik, strip (diubah pengguna 2 Desember 2026; sebelumnya garis bawah, bukan strip). Akhiran `.<slug>` selalu ditambahkan sistem. Nama pendek bisa diubah pemilik di Pengaturan (`layar/pengaturan.md` "Ubah akun").
   - **Nama pengguna pemilik. DIPUTUSKAN (pengguna, tahap 2).** Form Daftar tidak punya isian nama pengguna, jadi sistem membuat `pemilik.<slug>` (mis. `pemilik.berkah-jaya`). Pemilik masuk dengan nomor WhatsApp atau nama pengguna itu. Kolom `nama_pengguna` tetap wajib dan unik.
2. **Sisa yang tidak habis dibagi. DIPUTUSKAN (saran Claude, disetujui pengguna).** Kolom Sisa menampilkan bilangan bulat satuan beli plus sisa satuan jual, mis. "3 karton 4 botol"; kolom Setara tetap "40 botol". Status Menipis dihitung dari `stok_jual` dibanding `batas_pesan` × `isi_per_satuan_beli`, jadi tidak terpengaruh pembulatan tampilan.
3. **Menjual saat stok kurang. DIPUTUSKAN (saran Claude, disetujui pengguna).** Boleh, dengan peringatan "Stok tercatat X. Tetap catat?". Alasannya: stok sering terlambat dicatat, dan penjualan yang nyata tidak boleh hilang dari rekap. `stok_jual` boleh menjadi negatif (kolom sudah bertanda), ditampilkan sebagai Habis dan ditandai "perlu dicek"; koreksinya lewat penyesuaian hitung ulang atau barang masuk. Retur dan rusak tetap ditolak bila melebihi stok.
4. **Jumlah pecahan.** Skema mengizinkan 3 desimal (mis. 1,5 kg). Putuskan bila barang tertentu harus bilangan bulat.
5. **Pembatalan penjualan. DIPUTUSKAN (saran Claude, disetujui pengguna).** Pekerja hanya boleh membatalkan penjualan yang ia catat sendiri dan hanya pada hari yang sama. Pemilik boleh membatalkan penjualan mana pun kapan saja; rekap dihitung ulang dari data. Penjualan tidak pernah dihapus, hanya berstatus `dibatalkan`.
6. **"Terjual, 14 transaksi".** Contoh Riwayat menggabungkan penjualan hari lampau. Skema menyimpan per transaksi; tampilan boleh menggabungkan per hari untuk hari lampau.
7. **Pemasok per barang. SUDAH DIPUTUSKAN (pengguna: ada barang yang tetap, ada yang sering ganti pemasok).** `barang.pemasok_id` = pemasok langganan (boleh kosong), dipakai sebagai bawaan di Pesan ke pemasok dan Barang masuk. Pemasok yang sebenarnya dipakai dicatat per nota di `nota_masuk.pemasok_id`, jadi mengganti pemasok saat barang masuk cukup memilih pemasok lain di nota itu. Tidak perlu tabel `barang_pemasok`. Layar Pesan ke pemasok memakai pemasok langganan saja; memindahkan barang ke pemasok lain sebelum kirim tidak dibuat dulu (tidak ada di desain). Untuk mengganti, ubah pemasok di Data barang.
8. **Harga beli.** Desain hanya menampilkan harga beli di nota. Tidak ada `harga_beli` di `barang` dan tidak ada laba. Tambahkan bila nanti butuh laporan laba.
9. **Ubah atau hapus nota masuk dan penjualan lama.** Belum dirancang. Koreksi saat ini lewat penyesuaian.
10. **Batas paket.** "Gratis: jumlah barang dibatasi" belum punya angka. Jangan mengarang angkanya.
11. **Akses pekerja ke Pesanan online. DIPUTUSKAN (saran Claude, disetujui pengguna).** Pemilik dan pekerja boleh melihat dan memproses pesanan. Menu pekerja: Catat jual, Pesanan online, Sisa stok, Catatan toko.
12. **Reservasi stok untuk pesanan online. DIPUTUSKAN untuk MVP (saran Claude, disetujui pengguna).** Tidak ada reservasi; stok berkurang saat Selesai. Risiko dua pelanggan memesan barang terakhir yang sama ditangani lewat peringatan stok kurang saat Tandai selesai.
14. **Ambang saran di tabel analisis Beranda. DIPUTUSKAN (pengguna, tahap 5).** Ambang tetap 3 dan 7 hari untuk semua toko, tidak diatur per toko dan tidak mengikuti waktu kirim pemasok. Nilainya konstanta di satu tempat (`App\Support\SaranPesan`: `AMBANG_SEKARANG` = 3, `AMBANG_MINGGU_INI` = 7, jendela `HARI` = 7); kalimat rumus di bawah tabel ikut membaca konstanta itu. Tidak ada kolom baru.
13. **Ongkos kirim dan pembayaran online.** Tidak dirancang. Pembayaran saat ambil atau antar, dan tidak ada ongkos kirim.
15. **Alasan pembatalan pesanan online. DIPUTUSKAN (pengguna, tahap 2).** Kolom `pesanan.alasan_batal` varchar(255) null menyimpan alasan singkat dari dialog "Batalkan" di Pesanan online. Boleh kosong. Pembatalan tetap tidak menyentuh stok.
16. **Zona waktu. DIPUTUSKAN (pengguna, tahap 2).** Aplikasi memakai `Asia/Jakarta` (WIB). "Hari ini" di Beranda dan Rekap, dan batas "hari yang sama" untuk pembatalan oleh pekerja (Keputusan 5), dihitung dalam WIB.
17. **Seeder data contoh. DIPUTUSKAN (pengguna, tahap 2).** Angka di `data-contoh.md` tidak semuanya bisa cocok bersamaan. Seeder mengutamakan Sisa stok, Beranda, dan Rekap hari ini (penjualan, 4 penjualan terakhir, 2 nota hari ini, grafik 7 hari, paling sering dibeli, pesanan). Riwayat minyak goreng dan analisis 7 hari per barang hanya mendekati (barang masuk minyak goreng tercatat hari ini, bukan kemarin). Tanggal mengikuti hari seeder dijalankan.
18. **Saran jumlah kirim. DIPUTUSKAN (pengguna, 2 Desember 2026).** Sama dengan `barang.batas_pesan` dalam satuan beli (1 bila batas pesan 0), sama dengan jumlah awal di Pesan ke pemasok. Ditulis "Disarankan kirim X karton (batas pesan toko)". Tidak memakai rata-rata penjualan.
19. **Riwayat kiriman pemasok. DIPUTUSKAN (pengguna, 2 Desember 2026).** Satu daftar gabungan terbaru dulu: kiriman dari pemasok dengan statusnya, ditambah nota barang masuk yang dicatat pemilik sendiri berlabel "Dicatat toko". Kiriman yang sudah diterima tampil sekali saja (notanya tidak tampil lagi).
20. **Kiriman dan pemberitahuan. DIPUTUSKAN (pengguna, 2 Desember 2026).** Penurunan stok yang diperiksa: penjualan, pesanan online selesai, retur, rusak, dan hitung ulang yang mengurangi. Status terakhir disimpan di `barang.status_diberitahukan` dan diubah di dalam `StokService` saat baris terkunci; stok yang naik memperbaruinya. Teks sisa "6 botol (0,5 karton)". Nomor surat jalan dan tanggal kirim wajib. Jumlah kiriman pecahan sampai 3 desimal, sama dengan Barang masuk (Keputusan 4 tetap terbuka). Tabel `pemberitahuan` punya `toko_id` dan ikut TokoScope; notifikasi bawaan Laravel tidak dipakai. Lonceng lama tetap ada, ditambah pemberitahuan tersimpan dengan angka belum dibaca. Nota dari kiriman bertanggal hari diterima, jadi ikut Rekap dan Beranda pada hari itu.
