# MBD: Database `db_smith`

Tugas Besar Manajemen Basis Data. Pengembangan database untuk SMITH (Sistem Manajemen Informasi Toko Harian).
Studi kasus: Toko Harian Mutia, Pasar Tuah Sarumpun KM 4, Perawang, Kab. Siak, Riau.

DBMS: MySQL 8.0, klien HeidiSQL (Laragon).

## Isi folder

```
mbd/
├── README.md
├── sql/
│   ├── db_smith.sql              database lengkap: tabel, view, index, function, procedure, trigger, event, user + data contoh
│   ├── db_smith_pengujian.sql    skrip uji per materi (untuk screenshot Lampiran A)
│   └── mbd_15_materi.sql         versi ringkas 15 materi, berurutan 1 sampai 15
└── gambar/
    ├── ERD_db_smith_modern.png   ERD (16 tabel, 22 relasi)
    ├── ERD_db_smith_modern.drawio  sumber ERD, bisa diedit di draw.io
    └── Alur_proses_db_smith.png  flowchart alur proses sistem
```

## Cara menjalankan

1. Nyalakan MySQL di Laragon, buka HeidiSQL, masuk sebagai `root`.
2. **File > Run SQL file...** pilih `sql/db_smith.sql`. Tunggu sekitar satu menit sampai selesai.
   File ini membuat database `db_smith` dari nol (aman diulang, database lama ditimpa).
3. Untuk pengujian: buka `sql/db_smith_pengujian.sql`, sorot satu blok, tekan **F9**.
4. Untuk versi ringkas 15 materi: jalankan `sql/mbd_15_materi.sql` setelah langkah 2.
   File ini hanya membuat objek berawalan `demo_` / `latihan` dan membersihkannya lagi.

## Ringkasan isi `db_smith`

- 20 tabel, 9 view, 5 index tambahan, 6 function, 5 stored procedure, 12 trigger, 2 event
- 3 user MySQL untuk latihan hak akses: `pemilik_smith`, `kasir_smith`, `pemasok_smith`
  (password di file SQL hanya password latihan untuk localhost, bukan password sungguhan)
- Data adalah **simulasi** (29 Nov sampai 5 Des 2026), bukan catatan asli toko

## Catatan kerja bareng

- Jangan commit file `.env` atau password asli.
- Perubahan pada file `.sql` sebaiknya lewat branch dan pull request, supaya tidak saling menimpa.
- Laporan (Bab I sampai VI) dikerjakan di dokumen terpisah, bukan di repo ini.
