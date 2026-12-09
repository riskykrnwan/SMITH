-- =====================================================================
-- db_smith : Tugas Besar Manajemen Basis Data
-- Pengembangan database SMITH (Sistem Manajemen Informasi Toko Harian)
-- Studi kasus : Toko Harian Mutia, Pasar Tuah Sarumpun KM 4, Perawang, Kab. Siak, Riau
-- DBMS        : MySQL 8.0 (diuji pada 8.0.46), klien HeidiSQL
--
-- CARA MENJALANKAN
--   HeidiSQL > File > Run SQL file... > pilih file ini > tunggu sampai selesai.
--   Akun yang dipakai harus punya hak membuat database, user, trigger, dan event
--   (misalnya root pada Laragon). Proses memakan waktu sekitar satu menit
--   karena sekitar 430 transaksi penjualan dicatat lewat procedure dan trigger.
--
-- CATATAN DATA
--   Seluruh isi tabel adalah DATA CONTOH hasil simulasi untuk keperluan tugas,
--   bukan catatan penjualan asli Toko Harian Mutia. Nama pemasok, pelanggan, dan
--   nomor telepon adalah rekaan. Barang, kebiasaan jualan, dan jam buka
--   (04.30 sampai 16.00) mengacu pada hasil wawancara dan observasi di toko.
--   Waktu transaksi memakai SET TIMESTAMP agar data tampak terjadi 29 Nov sampai 5 Des 2026.
--
-- DAFTAR ISI (materi yang diterapkan)
--   1 Database & Table .... bagian 1          9 Stored Procedure ... bagian 5
--   2 DDL ................. bagian 2         10 Function ........... bagian 4
--   3 DML ................. bagian 6         11 Trigger ............ bagian 6
--   4-6 SELECT/JOIN/Agregasi: file pengujian  12 Event ............. bagian 9
--   7 View ................ bagian 7         13 Transaction ........ bagian 5 dan pengujian
--   8 Index ............... bagian 8         14 Hak Akses .......... bagian 10
--   Primary & Foreign Key . bagian 1         15 Backup & Restore ... bagian 11 dan pengujian
-- =====================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- BAGIAN 1. MATERI 1. DATABASE & TABLE  (termasuk Primary Key dan Foreign Key)
-- Struktur 18 tabel aplikasi SMITH disalin dari export HeidiSQL (tanpa data).
-- Tujuh tabel bawaan Laravel (cache, cache_locks, failed_jobs, job_batches, jobs, migrations, sessions) tidak dibawa karena
-- hanya dipakai framework aplikasi, bukan bagian dari kasus toko.
-- =====================================================================
DROP DATABASE IF EXISTS db_smith;
CREATE DATABASE db_smith CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_smith;

-- Tabel toko: data toko dan pengaturannya
CREATE TABLE `toko` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lokasi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_whatsapp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jam_buka` time NOT NULL DEFAULT '07:00:00',
  `jam_tutup` time NOT NULL DEFAULT '21:00:00',
  `paket` enum('uji_coba','gratis','toko','pendampingan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'uji_coba',
  `uji_coba_sampai` date DEFAULT NULL,
  `slug` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `terima_pesanan_online` tinyint(1) NOT NULL DEFAULT '0',
  `panduan_selesai_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `toko_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel pemasok: pemasok langganan toko
CREATE TABLE `pemasok` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_whatsapp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jadwal_kirim` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kabari_otomatis` tinyint(1) NOT NULL DEFAULT '0',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pemasok_toko_id_foreign` (`toko_id`),
  CONSTRAINT `pemasok_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel pengguna: akun pemilik, pekerja, dan pemasok
CREATE TABLE `pengguna` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `pemasok_id` bigint unsigned DEFAULT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_pengguna` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kata_sandi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `peran` enum('pemilik','pekerja','pemasok') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pengguna_nama_pengguna_unique` (`nama_pengguna`),
  UNIQUE KEY `pengguna_no_hp_unique` (`no_hp`),
  UNIQUE KEY `pengguna_pemasok_id_unique` (`pemasok_id`),
  KEY `pengguna_toko_id_foreign` (`toko_id`),
  CONSTRAINT `pengguna_pemasok_id_foreign` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pengguna_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel kategori: pengelompokan barang
CREATE TABLE `kategori` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `nama` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kategori_toko_id_nama_unique` (`toko_id`,`nama`),
  CONSTRAINT `kategori_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel satuan: satuan beli dan satuan jual
CREATE TABLE `satuan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `nama` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` enum('beli','jual','keduanya') COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `satuan_toko_id_nama_unique` (`toko_id`,`nama`),
  CONSTRAINT `satuan_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel barang: barang dagangan, harga, batas pesan, dan sisa stok
CREATE TABLE `barang` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `kategori_id` bigint unsigned NOT NULL,
  `pemasok_id` bigint unsigned DEFAULT NULL,
  `satuan_beli_id` bigint unsigned NOT NULL,
  `satuan_jual_id` bigint unsigned NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_barcode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `isi_per_satuan_beli` decimal(12,3) NOT NULL,
  `harga_jual` bigint unsigned NOT NULL,
  `batas_pesan` decimal(12,3) NOT NULL,
  `stok_jual` decimal(12,3) NOT NULL DEFAULT '0.000',
  `status_diberitahukan` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tampil_di_kasir` tinyint(1) NOT NULL DEFAULT '1',
  `tampil_online` tinyint(1) NOT NULL DEFAULT '0',
  `foto_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `barang_toko_id_kode_barcode_unique` (`toko_id`,`kode_barcode`),
  KEY `barang_kategori_id_foreign` (`kategori_id`),
  KEY `barang_pemasok_id_foreign` (`pemasok_id`),
  KEY `barang_satuan_beli_id_foreign` (`satuan_beli_id`),
  KEY `barang_satuan_jual_id_foreign` (`satuan_jual_id`),
  KEY `barang_toko_id_nama_index` (`toko_id`,`nama`),
  CONSTRAINT `barang_kategori_id_foreign` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `barang_pemasok_id_foreign` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `barang_satuan_beli_id_foreign` FOREIGN KEY (`satuan_beli_id`) REFERENCES `satuan` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `barang_satuan_jual_id_foreign` FOREIGN KEY (`satuan_jual_id`) REFERENCES `satuan` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `barang_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel nota_masuk: nota barang masuk dari pemasok
CREATE TABLE `nota_masuk` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `pemasok_id` bigint unsigned NOT NULL,
  `dicatat_oleh` bigint unsigned NOT NULL,
  `nomor_nota` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal` date NOT NULL,
  `total` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nota_masuk_pemasok_id_foreign` (`pemasok_id`),
  KEY `nota_masuk_dicatat_oleh_foreign` (`dicatat_oleh`),
  KEY `nota_masuk_toko_id_tanggal_index` (`toko_id`,`tanggal`),
  CONSTRAINT `nota_masuk_dicatat_oleh_foreign` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `nota_masuk_pemasok_id_foreign` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `nota_masuk_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel item_nota_masuk: isi nota barang masuk
CREATE TABLE `item_nota_masuk` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nota_masuk_id` bigint unsigned NOT NULL,
  `barang_id` bigint unsigned NOT NULL,
  `satuan_id` bigint unsigned NOT NULL,
  `jumlah` decimal(12,3) NOT NULL,
  `harga_satuan` bigint unsigned NOT NULL,
  `jumlah_jual` decimal(12,3) NOT NULL,
  `subtotal` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `item_nota_masuk_nota_masuk_id_foreign` (`nota_masuk_id`),
  KEY `item_nota_masuk_barang_id_foreign` (`barang_id`),
  KEY `item_nota_masuk_satuan_id_foreign` (`satuan_id`),
  CONSTRAINT `item_nota_masuk_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `item_nota_masuk_nota_masuk_id_foreign` FOREIGN KEY (`nota_masuk_id`) REFERENCES `nota_masuk` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `item_nota_masuk_satuan_id_foreign` FOREIGN KEY (`satuan_id`) REFERENCES `satuan` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel kiriman: kiriman yang dibuat pemasok untuk toko
CREATE TABLE `kiriman` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `pemasok_id` bigint unsigned NOT NULL,
  `dikirim_oleh` bigint unsigned NOT NULL,
  `nomor_surat_jalan` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_kirim` date NOT NULL,
  `catatan` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dikirim',
  `alasan_tolak` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `diproses_oleh` bigint unsigned DEFAULT NULL,
  `diproses_pada` timestamp NULL DEFAULT NULL,
  `nota_masuk_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kiriman_nota_masuk_id_unique` (`nota_masuk_id`),
  KEY `kiriman_dikirim_oleh_foreign` (`dikirim_oleh`),
  KEY `kiriman_diproses_oleh_foreign` (`diproses_oleh`),
  KEY `kiriman_toko_id_status_index` (`toko_id`,`status`),
  KEY `kiriman_pemasok_id_tanggal_kirim_index` (`pemasok_id`,`tanggal_kirim`),
  CONSTRAINT `kiriman_dikirim_oleh_foreign` FOREIGN KEY (`dikirim_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `kiriman_diproses_oleh_foreign` FOREIGN KEY (`diproses_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `kiriman_nota_masuk_id_foreign` FOREIGN KEY (`nota_masuk_id`) REFERENCES `nota_masuk` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `kiriman_pemasok_id_foreign` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `kiriman_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel item_kiriman: isi kiriman
CREATE TABLE `item_kiriman` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kiriman_id` bigint unsigned NOT NULL,
  `barang_id` bigint unsigned NOT NULL,
  `jumlah` decimal(12,3) NOT NULL,
  `harga_pemasok` bigint unsigned NOT NULL,
  `jumlah_diterima` decimal(12,3) DEFAULT NULL,
  `harga_dipakai` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_kiriman_kiriman_id_barang_id_unique` (`kiriman_id`,`barang_id`),
  KEY `item_kiriman_barang_id_foreign` (`barang_id`),
  CONSTRAINT `item_kiriman_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `item_kiriman_kiriman_id_foreign` FOREIGN KEY (`kiriman_id`) REFERENCES `kiriman` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel penjualan: transaksi penjualan di kasir
CREATE TABLE `penjualan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `dicatat_oleh` bigint unsigned NOT NULL,
  `waktu` datetime NOT NULL,
  `total` bigint unsigned NOT NULL,
  `metode_bayar` enum('tunai','qris','transfer') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uang_diterima` bigint unsigned DEFAULT NULL,
  `status` enum('tersimpan','dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tersimpan',
  `dibatalkan_pada` datetime DEFAULT NULL,
  `dibatalkan_oleh` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `penjualan_dicatat_oleh_foreign` (`dicatat_oleh`),
  KEY `penjualan_dibatalkan_oleh_foreign` (`dibatalkan_oleh`),
  KEY `penjualan_toko_id_waktu_index` (`toko_id`,`waktu`),
  CONSTRAINT `penjualan_dibatalkan_oleh_foreign` FOREIGN KEY (`dibatalkan_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `penjualan_dicatat_oleh_foreign` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `penjualan_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel item_penjualan: isi transaksi penjualan
CREATE TABLE `item_penjualan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `penjualan_id` bigint unsigned NOT NULL,
  `barang_id` bigint unsigned NOT NULL,
  `jumlah` decimal(12,3) NOT NULL,
  `harga_satuan` bigint unsigned NOT NULL,
  `subtotal` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `item_penjualan_penjualan_id_foreign` (`penjualan_id`),
  KEY `item_penjualan_barang_id_foreign` (`barang_id`),
  CONSTRAINT `item_penjualan_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `item_penjualan_penjualan_id_foreign` FOREIGN KEY (`penjualan_id`) REFERENCES `penjualan` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel pesanan: pesanan online dari pelanggan tanpa akun
CREATE TABLE `pesanan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `kode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_pelanggan` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cara_terima` enum('ambil','antar') COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat_antar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('baru','diproses','siap','selesai','dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'baru',
  `total` bigint unsigned NOT NULL,
  `penjualan_id` bigint unsigned DEFAULT NULL,
  `ditangani_oleh` bigint unsigned DEFAULT NULL,
  `alasan_batal` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pesanan_toko_id_kode_unique` (`toko_id`,`kode`),
  KEY `pesanan_penjualan_id_foreign` (`penjualan_id`),
  KEY `pesanan_ditangani_oleh_foreign` (`ditangani_oleh`),
  CONSTRAINT `pesanan_ditangani_oleh_foreign` FOREIGN KEY (`ditangani_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pesanan_penjualan_id_foreign` FOREIGN KEY (`penjualan_id`) REFERENCES `penjualan` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pesanan_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel item_pesanan: isi pesanan online
CREATE TABLE `item_pesanan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pesanan_id` bigint unsigned NOT NULL,
  `barang_id` bigint unsigned NOT NULL,
  `jumlah` decimal(12,3) NOT NULL,
  `harga_satuan` bigint unsigned NOT NULL,
  `subtotal` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `item_pesanan_pesanan_id_foreign` (`pesanan_id`),
  KEY `item_pesanan_barang_id_foreign` (`barang_id`),
  CONSTRAINT `item_pesanan_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `item_pesanan_pesanan_id_foreign` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel penyesuaian: retur, barang rusak, dan hitung ulang stok
CREATE TABLE `penyesuaian` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `barang_id` bigint unsigned NOT NULL,
  `dicatat_oleh` bigint unsigned NOT NULL,
  `jenis` enum('retur','rusak','hitung_ulang') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` decimal(12,3) NOT NULL,
  `perubahan` decimal(12,3) NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `waktu` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `penyesuaian_toko_id_foreign` (`toko_id`),
  KEY `penyesuaian_barang_id_foreign` (`barang_id`),
  KEY `penyesuaian_dicatat_oleh_foreign` (`dicatat_oleh`),
  CONSTRAINT `penyesuaian_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `penyesuaian_dicatat_oleh_foreign` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `penyesuaian_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel riwayat_stok: jejak setiap perubahan stok
CREATE TABLE `riwayat_stok` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `barang_id` bigint unsigned NOT NULL,
  `pengguna_id` bigint unsigned NOT NULL,
  `waktu` datetime NOT NULL,
  `jenis` enum('masuk','terjual','batal_jual','retur','rusak','hitung_ulang') COLLATE utf8mb4_unicode_ci NOT NULL,
  `perubahan` decimal(12,3) NOT NULL,
  `sisa_setelah` decimal(12,3) NOT NULL,
  `sumber_tipe` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sumber_id` bigint unsigned DEFAULT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `riwayat_stok_pengguna_id_foreign` (`pengguna_id`),
  KEY `riwayat_stok_barang_id_waktu_index` (`barang_id`,`waktu`),
  KEY `riwayat_stok_toko_id_waktu_index` (`toko_id`,`waktu`),
  CONSTRAINT `riwayat_stok_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `riwayat_stok_pengguna_id_foreign` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `riwayat_stok_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel pemberitahuan: pemberitahuan untuk pengguna
CREATE TABLE `pemberitahuan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `pengguna_id` bigint unsigned NOT NULL,
  `jenis` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `isi` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `barang_id` bigint unsigned DEFAULT NULL,
  `kiriman_id` bigint unsigned DEFAULT NULL,
  `dibaca_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pemberitahuan_barang_id_foreign` (`barang_id`),
  KEY `pemberitahuan_kiriman_id_foreign` (`kiriman_id`),
  KEY `pemberitahuan_pengguna_id_dibaca_pada_index` (`pengguna_id`,`dibaca_pada`),
  KEY `pemberitahuan_toko_id_created_at_index` (`toko_id`,`created_at`),
  CONSTRAINT `pemberitahuan_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pemberitahuan_kiriman_id_foreign` FOREIGN KEY (`kiriman_id`) REFERENCES `kiriman` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pemberitahuan_pengguna_id_foreign` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pemberitahuan_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel pengetahuan: SOP dan FAQ toko
CREATE TABLE `pengetahuan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `toko_id` bigint unsigned NOT NULL,
  `jenis` enum('sop','faq') COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `isi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `terkait_layar` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_oleh` bigint unsigned NOT NULL,
  `diubah_oleh` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pengetahuan_toko_id_foreign` (`toko_id`),
  KEY `pengetahuan_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `pengetahuan_diubah_oleh_foreign` (`diubah_oleh`),
  FULLTEXT KEY `pengetahuan_judul_isi_fulltext` (`judul`,`isi`),
  CONSTRAINT `pengetahuan_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pengetahuan_diubah_oleh_foreign` FOREIGN KEY (`diubah_oleh`) REFERENCES `pengguna` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pengetahuan_toko_id_foreign` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- BAGIAN 2. DDL
-- =====================================================================
-- =====================================================================
-- MATERI 2. DDL  (CREATE, ALTER, DROP)
-- Pengembangan terhadap database SMITH: dua tabel baru dan satu kolom baru.
-- =====================================================================

-- CREATE: tabel penampung hasil rekap harian (diisi oleh Event, materi 12)
CREATE TABLE rekap_harian (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  toko_id             BIGINT UNSIGNED NOT NULL,
  tanggal             DATE NOT NULL,
  jumlah_transaksi    INT UNSIGNED NOT NULL DEFAULT 0,
  total_penjualan     BIGINT UNSIGNED NOT NULL DEFAULT 0,
  rata_rata_transaksi BIGINT UNSIGNED NOT NULL DEFAULT 0,
  total_barang_masuk  BIGINT UNSIGNED NOT NULL DEFAULT 0,
  selisih_uang        BIGINT NOT NULL DEFAULT 0 COMMENT 'penjualan dikurangi barang masuk, bukan laba',
  dibuat_pada         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rekap_toko_tanggal (toko_id, tanggal),
  CONSTRAINT fk_rekap_toko FOREIGN KEY (toko_id) REFERENCES toko (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE: tabel jejak perubahan harga jual (diisi oleh Trigger, materi 11)
CREATE TABLE log_perubahan_harga (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  barang_id   BIGINT UNSIGNED NOT NULL,
  harga_lama  BIGINT UNSIGNED NOT NULL,
  harga_baru  BIGINT UNSIGNED NOT NULL,
  diubah_oleh VARCHAR(100) NOT NULL COMMENT 'akun MySQL yang melakukan perubahan',
  diubah_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_log_harga_barang (barang_id, diubah_pada),
  CONSTRAINT fk_log_harga_barang FOREIGN KEY (barang_id) REFERENCES barang (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ALTER: SMITH belum mencatat harga pokok per barang, sehingga laba tidak bisa dihitung.
-- Kolom ini diisi otomatis dari nota barang masuk (trigger trg_item_nota_masuk_ai).
ALTER TABLE barang
  ADD COLUMN harga_beli_terakhir BIGINT UNSIGNED NULL
  COMMENT 'harga beli terakhir per satuan jual' AFTER harga_jual;

-- ALTER: aturan data, harga jual harus lebih dari nol
ALTER TABLE barang
  ADD CONSTRAINT chk_barang_harga_jual CHECK (harga_jual > 0);

-- CREATE, ALTER, DROP pada tabel latihan (contoh ketiga perintah DDL secara berurutan)
CREATE TABLE catatan_latihan (
  id   INT NOT NULL PRIMARY KEY,
  isi  VARCHAR(50)
);
ALTER TABLE catatan_latihan ADD COLUMN dibuat DATE;
ALTER TABLE catatan_latihan RENAME COLUMN isi TO catatan;
ALTER TABLE catatan_latihan MODIFY catatan VARCHAR(100) NOT NULL;
ALTER TABLE catatan_latihan DROP COLUMN dibuat;
DROP TABLE catatan_latihan;


-- =====================================================================
-- BAGIAN 4. FUNCTION
-- =====================================================================
-- =====================================================================
-- MATERI 10. FUNCTION
-- DETERMINISTIC dan READS SQL DATA wajib ditulis karena binary log MySQL 8 aktif.
-- =====================================================================
DELIMITER //

-- Mengubah jumlah satuan beli menjadi satuan jual. Contoh: 5 karton x isi 12 = 60 botol.
CREATE FUNCTION fn_konversi_satuan(p_jumlah_beli DECIMAL(12,3), p_isi DECIMAL(12,3))
RETURNS DECIMAL(12,3)
DETERMINISTIC
BEGIN
  RETURN p_jumlah_beli * p_isi;
END//

-- Status stok mengikuti aturan SMITH:
-- Habis    : stok jual 0 atau kurang
-- Menipis  : sisa (satuan beli) kurang dari batas pesan
-- Aman     : selain itu
CREATE FUNCTION fn_status_stok(p_stok DECIMAL(12,3), p_batas_pesan DECIMAL(12,3), p_isi DECIMAL(12,3))
RETURNS VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
DETERMINISTIC
BEGIN
  IF p_stok <= 0 THEN
    RETURN 'Habis';
  ELSEIF p_stok < p_batas_pesan * p_isi THEN
    RETURN 'Menipis';
  END IF;
  RETURN 'Aman';
END//

-- Kembalian untuk pembayaran tunai.
CREATE FUNCTION fn_kembalian(p_uang_diterima BIGINT UNSIGNED, p_total BIGINT UNSIGNED)
RETURNS BIGINT
DETERMINISTIC
BEGIN
  RETURN CAST(IFNULL(p_uang_diterima, p_total) AS SIGNED) - CAST(p_total AS SIGNED);
END//

-- Total penjualan (status tersimpan) pada satu tanggal.
CREATE FUNCTION fn_total_penjualan(p_toko_id BIGINT UNSIGNED, p_tanggal DATE)
RETURNS BIGINT UNSIGNED
READS SQL DATA
BEGIN
  DECLARE v_total BIGINT UNSIGNED;
  SELECT COALESCE(SUM(total), 0) INTO v_total
    FROM penjualan
   WHERE toko_id = p_toko_id
     AND status = 'tersimpan'
     AND waktu >= p_tanggal
     AND waktu <  p_tanggal + INTERVAL 1 DAY;
  RETURN v_total;
END//

-- Total nilai barang masuk (nota pemasok) pada satu tanggal.
CREATE FUNCTION fn_total_barang_masuk(p_toko_id BIGINT UNSIGNED, p_tanggal DATE)
RETURNS BIGINT UNSIGNED
READS SQL DATA
BEGIN
  DECLARE v_total BIGINT UNSIGNED;
  SELECT COALESCE(SUM(total), 0) INTO v_total
    FROM nota_masuk
   WHERE toko_id = p_toko_id AND tanggal = p_tanggal;
  RETURN v_total;
END//

-- Selisih uang = penjualan dikurangi barang masuk. Ini bukan laba:
-- belum dikurangi sewa, listrik, dan gaji (aturan SMITH).
CREATE FUNCTION fn_selisih_uang(p_toko_id BIGINT UNSIGNED, p_tanggal DATE)
RETURNS BIGINT
READS SQL DATA
BEGIN
  RETURN CAST(fn_total_penjualan(p_toko_id, p_tanggal) AS SIGNED)
       - CAST(fn_total_barang_masuk(p_toko_id, p_tanggal) AS SIGNED);
END//

DELIMITER ;


-- =====================================================================
-- BAGIAN 5. STORED PROCEDURE DAN TRANSACTION
-- =====================================================================
-- =====================================================================
-- MATERI 9. STORED PROCEDURE  (sekaligus MATERI 13. TRANSACTION)
-- Procedure yang mengubah data memakai START TRANSACTION, COMMIT, dan ROLLBACK.
-- =====================================================================
DELIMITER //

-- ---------------------------------------------------------------------
-- 1. Mencatat satu penjualan beserta semua barangnya.
--    p_items berisi daftar barang dalam format JSON, contoh:
--    '[{"barang_id":1,"jumlah":2},{"barang_id":3,"jumlah":6}]'
--    Stok berkurang otomatis lewat trigger. Bila satu barang gagal
--    (stok kurang, barang tidak ada), seluruh penjualan dibatalkan (ROLLBACK).
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_catat_penjualan(
  IN  p_toko_id       BIGINT UNSIGNED,
  IN  p_kasir_id      BIGINT UNSIGNED,
  IN  p_metode        ENUM('tunai','qris','transfer'),
  IN  p_uang_diterima BIGINT UNSIGNED,
  IN  p_items         JSON,
  OUT p_penjualan_id  BIGINT UNSIGNED
)
BEGIN
  DECLARE v_i      INT DEFAULT 0;
  DECLARE v_n      INT DEFAULT 0;
  DECLARE v_barang BIGINT UNSIGNED;
  DECLARE v_jumlah DECIMAL(12,3);
  DECLARE v_harga  BIGINT UNSIGNED;
  DECLARE v_total  BIGINT UNSIGNED DEFAULT 0;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF p_items IS NULL OR JSON_LENGTH(p_items) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Daftar barang kosong';
  END IF;
  SET v_n = JSON_LENGTH(p_items);

  START TRANSACTION;

  INSERT INTO penjualan (toko_id, dicatat_oleh, waktu, total, metode_bayar, uang_diterima, status, created_at, updated_at)
  VALUES (p_toko_id, p_kasir_id, NOW(), 0, p_metode, NULL, 'tersimpan', NOW(), NOW());
  SET p_penjualan_id = LAST_INSERT_ID();

  WHILE v_i < v_n DO
    SET v_barang = JSON_UNQUOTE(JSON_EXTRACT(p_items, CONCAT('$[', v_i, '].barang_id')));
    SET v_jumlah = JSON_UNQUOTE(JSON_EXTRACT(p_items, CONCAT('$[', v_i, '].jumlah')));

    IF v_jumlah IS NULL OR v_jumlah <= 0 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah barang harus lebih dari 0';
    END IF;

    SET v_harga = NULL;
    SELECT harga_jual INTO v_harga
      FROM barang
     WHERE id = v_barang AND toko_id = p_toko_id AND deleted_at IS NULL;
    IF v_harga IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang tidak ditemukan di toko ini';
    END IF;

    -- trigger trg_item_penjualan_bi memeriksa stok, trg_item_penjualan_ai mengurangi stok
    INSERT INTO item_penjualan (penjualan_id, barang_id, jumlah, harga_satuan, subtotal)
    VALUES (p_penjualan_id, v_barang, v_jumlah, v_harga, ROUND(v_jumlah * v_harga));

    SET v_total = v_total + ROUND(v_jumlah * v_harga);
    SET v_i = v_i + 1;
  END WHILE;

  IF p_metode = 'tunai' AND (p_uang_diterima IS NULL OR p_uang_diterima < v_total) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Uang yang diterima kurang dari total';
  END IF;

  UPDATE penjualan
     SET total = v_total,
         uang_diterima = IF(p_metode = 'tunai', p_uang_diterima, v_total)
   WHERE id = p_penjualan_id;

  COMMIT;
END//

-- ---------------------------------------------------------------------
-- 2. Membatalkan penjualan. Aturan SMITH:
--    pemilik boleh membatalkan penjualan apa pun,
--    pekerja hanya penjualan miliknya sendiri dan pada hari yang sama.
--    Stok dikembalikan oleh trigger trg_penjualan_au.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_batalkan_penjualan(
  IN p_penjualan_id BIGINT UNSIGNED,
  IN p_pengguna_id  BIGINT UNSIGNED
)
BEGIN
  DECLARE v_peran    VARCHAR(10);
  DECLARE v_pencatat BIGINT UNSIGNED;
  DECLARE v_waktu    DATETIME;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  SELECT peran INTO v_peran FROM pengguna WHERE id = p_pengguna_id AND status = 'aktif';
  SELECT dicatat_oleh, waktu INTO v_pencatat, v_waktu FROM penjualan WHERE id = p_penjualan_id;

  IF v_peran IS NULL OR v_pencatat IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengguna atau penjualan tidak ditemukan';
  END IF;
  IF v_peran = 'pemasok' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Akun pemasok tidak boleh membatalkan penjualan';
  END IF;
  IF v_peran = 'pekerja' AND (v_pencatat <> p_pengguna_id OR DATE(v_waktu) <> CURDATE()) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pekerja hanya boleh membatalkan penjualannya sendiri pada hari yang sama';
  END IF;

  START TRANSACTION;
  UPDATE penjualan
     SET status = 'dibatalkan', dibatalkan_pada = NOW(), dibatalkan_oleh = p_pengguna_id, updated_at = NOW()
   WHERE id = p_penjualan_id;
  COMMIT;
END//

-- ---------------------------------------------------------------------
-- 3. Memproses kiriman dari pemasok.
--    p_tolak = 0 : terima. Jumlah diterima diambil dari item_kiriman.jumlah_diterima
--                  bila sudah diisi (terima sebagian), atau sama dengan jumlah dikirim.
--                  Nota barang masuk dibuat dan stok bertambah lewat trigger.
--    p_tolak = 1 : tolak seluruh kiriman dengan alasan p_alasan.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_terima_kiriman(
  IN p_kiriman_id  BIGINT UNSIGNED,
  IN p_pengguna_id BIGINT UNSIGNED,
  IN p_tolak       TINYINT,
  IN p_alasan      VARCHAR(255)
)
BEGIN
  DECLARE v_selesai  INT DEFAULT 0;
  DECLARE v_toko     BIGINT UNSIGNED;
  DECLARE v_pemasok  BIGINT UNSIGNED;
  DECLARE v_status   VARCHAR(20);
  DECLARE v_surat    VARCHAR(60);
  DECLARE v_nota     BIGINT UNSIGNED;
  DECLARE v_barang   BIGINT UNSIGNED;
  DECLARE v_jumlah   DECIMAL(12,3);
  DECLARE v_diterima DECIMAL(12,3);
  DECLARE v_harga    BIGINT UNSIGNED;
  DECLARE v_satuan   BIGINT UNSIGNED;
  DECLARE v_penuh    TINYINT DEFAULT 1;
  DECLARE v_total    BIGINT UNSIGNED DEFAULT 0;
  DECLARE v_hasil    VARCHAR(20);

  DECLARE cur CURSOR FOR
    SELECT barang_id, jumlah, COALESCE(jumlah_diterima, jumlah), COALESCE(harga_dipakai, harga_pemasok)
      FROM item_kiriman
     WHERE kiriman_id = p_kiriman_id;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_selesai = 1;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT toko_id, pemasok_id, status, nomor_surat_jalan
    INTO v_toko, v_pemasok, v_status, v_surat
    FROM kiriman WHERE id = p_kiriman_id FOR UPDATE;
  SET v_selesai = 0;

  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kiriman tidak ditemukan';
  END IF;
  IF v_status <> 'dikirim' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kiriman ini sudah diproses';
  END IF;

  IF p_tolak = 1 THEN
    SET v_hasil = 'ditolak';
    UPDATE kiriman
       SET status = 'ditolak', alasan_tolak = p_alasan,
           diproses_oleh = p_pengguna_id, diproses_pada = NOW(), updated_at = NOW()
     WHERE id = p_kiriman_id;
  ELSE
    INSERT INTO nota_masuk (toko_id, pemasok_id, dicatat_oleh, nomor_nota, tanggal, total, created_at, updated_at)
    VALUES (v_toko, v_pemasok, p_pengguna_id, v_surat, CURDATE(), 0, NOW(), NOW());
    SET v_nota = LAST_INSERT_ID();

    OPEN cur;
    baca: LOOP
      FETCH cur INTO v_barang, v_jumlah, v_diterima, v_harga;
      IF v_selesai = 1 THEN
        LEAVE baca;
      END IF;
      IF v_diterima < v_jumlah THEN
        SET v_penuh = 0;
      END IF;
      IF v_diterima > 0 THEN
        SELECT satuan_beli_id INTO v_satuan FROM barang WHERE id = v_barang;
        -- jumlah_jual dan subtotal dihitung oleh trigger trg_item_nota_masuk_bi
        INSERT INTO item_nota_masuk (nota_masuk_id, barang_id, satuan_id, jumlah, harga_satuan, jumlah_jual, subtotal)
        VALUES (v_nota, v_barang, v_satuan, v_diterima, v_harga, 0, 0);
        SET v_total = v_total + ROUND(v_diterima * v_harga);
      END IF;
    END LOOP;
    CLOSE cur;

    UPDATE item_kiriman
       SET jumlah_diterima = COALESCE(jumlah_diterima, jumlah),
           harga_dipakai   = COALESCE(harga_dipakai, harga_pemasok),
           updated_at      = NOW()
     WHERE kiriman_id = p_kiriman_id;

    UPDATE nota_masuk SET total = v_total WHERE id = v_nota;

    SET v_hasil = IF(v_penuh = 1, 'diterima', 'sebagian');
    UPDATE kiriman
       SET status = v_hasil, nota_masuk_id = v_nota,
           diproses_oleh = p_pengguna_id, diproses_pada = NOW(), updated_at = NOW()
     WHERE id = p_kiriman_id;
  END IF;

  -- kabari akun pemasok yang mengirim
  INSERT INTO pemberitahuan (toko_id, pengguna_id, jenis, judul, isi, kiriman_id, created_at, updated_at)
  SELECT v_toko, u.id, 'kiriman_diproses',
         CONCAT('Kiriman ', v_surat, ' ', v_hasil),
         IF(v_hasil = 'ditolak', CONCAT('Alasan: ', COALESCE(p_alasan, '-')),
            IF(v_hasil = 'sebagian', 'Sebagian barang diterima, sisanya tidak dicatat.', 'Semua barang diterima.')),
         p_kiriman_id, NOW(), NOW()
    FROM pengguna u
   WHERE u.pemasok_id = v_pemasok AND u.status = 'aktif';

  COMMIT;
END//

-- ---------------------------------------------------------------------
-- 4. Rekap penjualan per hari untuk rentang tanggal. Hari tanpa transaksi tetap
--    tampil (0). Memakai CTE rekursif untuk membentuk deretan tanggal.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_rekap_periode(
  IN p_toko_id BIGINT UNSIGNED,
  IN p_awal    DATE,
  IN p_akhir   DATE
)
BEGIN
  IF p_akhir < p_awal THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tanggal akhir lebih kecil dari tanggal awal';
  END IF;

  WITH RECURSIVE d (tgl) AS (
    SELECT p_awal
    UNION ALL
    SELECT tgl + INTERVAL 1 DAY FROM d WHERE tgl < p_akhir
  )
  SELECT d.tgl                                  AS tanggal,
         ELT(DAYOFWEEK(d.tgl), 'Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') AS hari,
         COUNT(p.id)                            AS jumlah_transaksi,
         COALESCE(SUM(p.total), 0)              AS total_penjualan,
         COALESCE(ROUND(AVG(p.total)), 0)       AS rata_rata,
         fn_total_barang_masuk(p_toko_id, d.tgl) AS barang_masuk,
         fn_selisih_uang(p_toko_id, d.tgl)       AS selisih_uang
    FROM d
    LEFT JOIN penjualan p
           ON p.toko_id = p_toko_id
          AND p.status  = 'tersimpan'
          AND p.waktu  >= d.tgl
          AND p.waktu  <  d.tgl + INTERVAL 1 DAY
   GROUP BY d.tgl
   ORDER BY d.tgl;
END//

-- ---------------------------------------------------------------------
-- 5. Menyimpan rekap satu tanggal ke tabel rekap_harian untuk semua toko.
--    Dipanggil oleh event ev_rekap_harian setiap malam.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_simpan_rekap(IN p_tanggal DATE)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  DELETE FROM rekap_harian WHERE tanggal = p_tanggal;

  INSERT INTO rekap_harian
         (toko_id, tanggal, jumlah_transaksi, total_penjualan, rata_rata_transaksi, total_barang_masuk, selisih_uang)
  SELECT t.id, p_tanggal,
         (SELECT COUNT(*) FROM penjualan p
           WHERE p.toko_id = t.id AND p.status = 'tersimpan'
             AND p.waktu >= p_tanggal AND p.waktu < p_tanggal + INTERVAL 1 DAY),
         fn_total_penjualan(t.id, p_tanggal),
         0,
         fn_total_barang_masuk(t.id, p_tanggal),
         fn_selisih_uang(t.id, p_tanggal)
    FROM toko t;

  UPDATE rekap_harian
     SET rata_rata_transaksi = IF(jumlah_transaksi > 0, ROUND(total_penjualan / jumlah_transaksi), 0)
   WHERE tanggal = p_tanggal;

  COMMIT;
END//

DELIMITER ;


-- =====================================================================
-- BAGIAN 6a. TRIGGER (dibuat sebelum data contoh agar stok dan riwayat terisi otomatis)
-- =====================================================================
-- =====================================================================
-- MATERI 11. TRIGGER
-- Di SMITH, stok hanya diubah oleh StokService. Di db_smith pekerjaan itu dipindahkan
-- ke trigger supaya stok dan riwayat_stok selalu konsisten, siapa pun yang menulis datanya.
-- =====================================================================
DELIMITER //

-- ---------------------------------------------------------------------
-- A. PENJUALAN
-- ---------------------------------------------------------------------

-- Menolak penjualan bila stok tidak cukup.
-- (SMITH versi aplikasi masih mengizinkan stok minus dengan peringatan;
--  di level database dipilih menolak, sesuai catatan pada contoh tugas.)
CREATE TRIGGER trg_item_penjualan_bi
BEFORE INSERT ON item_penjualan
FOR EACH ROW
BEGIN
  DECLARE v_stok  DECIMAL(12,3);
  DECLARE v_nama  VARCHAR(120);
  DECLARE v_pesan VARCHAR(255);

  SELECT stok_jual, nama INTO v_stok, v_nama FROM barang WHERE id = NEW.barang_id;
  IF v_stok < NEW.jumlah THEN
    SET v_pesan = CONCAT('Stok tidak cukup untuk ', v_nama, ' (sisa ', v_stok, ')');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;
END//

-- Mengurangi stok dan mencatat riwayat_stok (jenis terjual).
CREATE TRIGGER trg_item_penjualan_ai
AFTER INSERT ON item_penjualan
FOR EACH ROW
BEGIN
  DECLARE v_toko  BIGINT UNSIGNED;
  DECLARE v_user  BIGINT UNSIGNED;
  DECLARE v_waktu DATETIME;
  DECLARE v_sisa  DECIMAL(12,3);

  SELECT toko_id, dicatat_oleh, waktu INTO v_toko, v_user, v_waktu
    FROM penjualan WHERE id = NEW.penjualan_id;

  UPDATE barang SET stok_jual = stok_jual - NEW.jumlah, updated_at = NOW()
   WHERE id = NEW.barang_id;
  SELECT stok_jual INTO v_sisa FROM barang WHERE id = NEW.barang_id;

  INSERT INTO riwayat_stok
         (toko_id, barang_id, pengguna_id, waktu, jenis, perubahan, sisa_setelah, sumber_tipe, sumber_id, keterangan, created_at)
  VALUES (v_toko, NEW.barang_id, v_user, v_waktu, 'terjual', -NEW.jumlah, v_sisa,
          'item_penjualan', NEW.id, CONCAT('Penjualan #', NEW.penjualan_id), NOW());
END//

-- Penjualan yang sudah dibatalkan tidak boleh diubah lagi ("hanya boleh sekali").
CREATE TRIGGER trg_penjualan_bu
BEFORE UPDATE ON penjualan
FOR EACH ROW
BEGIN
  IF OLD.status = 'dibatalkan' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Penjualan yang sudah dibatalkan tidak bisa diubah lagi';
  END IF;
END//

-- Saat status berubah menjadi dibatalkan: kembalikan stok semua item, tulis riwayat batal_jual.
CREATE TRIGGER trg_penjualan_au
AFTER UPDATE ON penjualan
FOR EACH ROW
BEGIN
  IF OLD.status = 'tersimpan' AND NEW.status = 'dibatalkan' THEN
    UPDATE barang b
      JOIN item_penjualan ip ON ip.barang_id = b.id
       SET b.stok_jual = b.stok_jual + ip.jumlah, b.updated_at = NOW()
     WHERE ip.penjualan_id = NEW.id;

    INSERT INTO riwayat_stok
           (toko_id, barang_id, pengguna_id, waktu, jenis, perubahan, sisa_setelah, sumber_tipe, sumber_id, keterangan, created_at)
    SELECT NEW.toko_id, ip.barang_id, NEW.dibatalkan_oleh, NEW.dibatalkan_pada, 'batal_jual',
           ip.jumlah, b.stok_jual, 'item_penjualan', ip.id,
           CONCAT('Pembatalan penjualan #', NEW.id), NOW()
      FROM item_penjualan ip
      JOIN barang b ON b.id = ip.barang_id
     WHERE ip.penjualan_id = NEW.id;
  END IF;
END//

-- Penjualan tidak pernah dihapus, hanya dibatalkan (aturan SMITH).
CREATE TRIGGER trg_penjualan_bd
BEFORE DELETE ON penjualan
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Penjualan tidak boleh dihapus. Ubah statusnya menjadi dibatalkan.';
END//

-- ---------------------------------------------------------------------
-- B. BARANG MASUK
-- ---------------------------------------------------------------------

-- Menghitung jumlah_jual dan subtotal otomatis. Satuan selain satuan beli/jual barang ditolak.
CREATE TRIGGER trg_item_nota_masuk_bi
BEFORE INSERT ON item_nota_masuk
FOR EACH ROW
BEGIN
  DECLARE v_beli BIGINT UNSIGNED;
  DECLARE v_jual BIGINT UNSIGNED;
  DECLARE v_isi  DECIMAL(12,3);

  SELECT satuan_beli_id, satuan_jual_id, isi_per_satuan_beli INTO v_beli, v_jual, v_isi
    FROM barang WHERE id = NEW.barang_id;

  IF NEW.satuan_id = v_beli THEN
    SET NEW.jumlah_jual = fn_konversi_satuan(NEW.jumlah, v_isi);
  ELSEIF NEW.satuan_id = v_jual THEN
    SET NEW.jumlah_jual = NEW.jumlah;
  ELSE
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Satuan tidak bisa dikonversi ke satuan jual barang ini';
  END IF;
  SET NEW.subtotal = ROUND(NEW.jumlah * NEW.harga_satuan);
END//

-- Menambah stok, memperbarui harga beli terakhir, dan mencatat riwayat_stok (jenis masuk).
CREATE TRIGGER trg_item_nota_masuk_ai
AFTER INSERT ON item_nota_masuk
FOR EACH ROW
BEGIN
  DECLARE v_toko  BIGINT UNSIGNED;
  DECLARE v_user  BIGINT UNSIGNED;
  DECLARE v_waktu DATETIME;
  DECLARE v_sisa  DECIMAL(12,3);

  SELECT toko_id, dicatat_oleh, TIMESTAMP(tanggal, TIME(NOW())) INTO v_toko, v_user, v_waktu
    FROM nota_masuk WHERE id = NEW.nota_masuk_id;

  UPDATE barang
     SET stok_jual = stok_jual + NEW.jumlah_jual,
         harga_beli_terakhir = ROUND(NEW.subtotal / NEW.jumlah_jual),
         updated_at = NOW()
   WHERE id = NEW.barang_id;
  SELECT stok_jual INTO v_sisa FROM barang WHERE id = NEW.barang_id;

  INSERT INTO riwayat_stok
         (toko_id, barang_id, pengguna_id, waktu, jenis, perubahan, sisa_setelah, sumber_tipe, sumber_id, keterangan, created_at)
  VALUES (v_toko, NEW.barang_id, v_user, v_waktu, 'masuk', NEW.jumlah_jual, v_sisa,
          'item_nota_masuk', NEW.id, CONCAT('Nota masuk #', NEW.nota_masuk_id), NOW());
END//

-- ---------------------------------------------------------------------
-- C. PENYESUAIAN STOK (retur, rusak, hitung ulang)
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_penyesuaian_bi
BEFORE INSERT ON penyesuaian
FOR EACH ROW
BEGIN
  DECLARE v_stok DECIMAL(12,3);

  SELECT stok_jual INTO v_stok FROM barang WHERE id = NEW.barang_id;

  IF NEW.jenis = 'hitung_ulang' THEN
    SET NEW.perubahan = NEW.jumlah - v_stok;
  ELSE
    IF NEW.jumlah > v_stok THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Retur atau rusak tidak boleh melebihi stok yang tercatat';
    END IF;
    SET NEW.perubahan = -NEW.jumlah;
  END IF;
END//

CREATE TRIGGER trg_penyesuaian_ai
AFTER INSERT ON penyesuaian
FOR EACH ROW
BEGIN
  DECLARE v_sisa DECIMAL(12,3);

  UPDATE barang SET stok_jual = stok_jual + NEW.perubahan, updated_at = NOW()
   WHERE id = NEW.barang_id;
  SELECT stok_jual INTO v_sisa FROM barang WHERE id = NEW.barang_id;

  INSERT INTO riwayat_stok
         (toko_id, barang_id, pengguna_id, waktu, jenis, perubahan, sisa_setelah, sumber_tipe, sumber_id, keterangan, created_at)
  VALUES (NEW.toko_id, NEW.barang_id, NEW.dicatat_oleh, NEW.waktu, NEW.jenis, NEW.perubahan, v_sisa,
          'penyesuaian', NEW.id, NEW.keterangan, NOW());
END//

-- ---------------------------------------------------------------------
-- D. BARANG: pemberitahuan stok ke pemasok dan jejak perubahan harga
-- ---------------------------------------------------------------------

-- Saat stok melewati batas (Aman ke Menipis, atau Menipis ke Habis), kabari akun pemasok
-- barang itu, asal pemasok mengaktifkan kabari_otomatis. Satu status hanya dikabari sekali.
CREATE TRIGGER trg_barang_bu
BEFORE UPDATE ON barang
FOR EACH ROW
BEGIN
  DECLARE v_status VARCHAR(10);

  IF NEW.stok_jual <> OLD.stok_jual OR NEW.batas_pesan <> OLD.batas_pesan THEN
    SET v_status = fn_status_stok(NEW.stok_jual, NEW.batas_pesan, NEW.isi_per_satuan_beli);

    IF v_status = 'Aman' THEN
      SET NEW.status_diberitahukan = NULL;
    ELSEIF v_status <> IFNULL(OLD.status_diberitahukan, '') THEN
      SET NEW.status_diberitahukan = v_status;

      IF EXISTS (SELECT 1 FROM pemasok WHERE id = NEW.pemasok_id AND kabari_otomatis = 1) THEN
        INSERT INTO pemberitahuan (toko_id, pengguna_id, jenis, judul, isi, barang_id, created_at, updated_at)
        SELECT NEW.toko_id, u.id,
               IF(v_status = 'Habis', 'stok_habis', 'stok_menipis'),
               CONCAT(NEW.nama, ' ', LOWER(v_status)),
               CONCAT('Sisa stok ', TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM NEW.stok_jual)),
                      ' (batas pesan ', TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM NEW.batas_pesan)),
                      ' satuan beli).'),
               NEW.id, NOW(), NOW()
          FROM pengguna u
         WHERE u.pemasok_id = NEW.pemasok_id AND u.status = 'aktif';
      END IF;
    END IF;
  END IF;
END//

-- Mencatat setiap perubahan harga jual beserta akun yang mengubahnya.
CREATE TRIGGER trg_barang_au
AFTER UPDATE ON barang
FOR EACH ROW
BEGIN
  IF NEW.harga_jual <> OLD.harga_jual THEN
    INSERT INTO log_perubahan_harga (barang_id, harga_lama, harga_baru, diubah_oleh, diubah_pada)
    VALUES (NEW.id, OLD.harga_jual, NEW.harga_jual, USER(), NOW());
  END IF;
END//

-- ---------------------------------------------------------------------
-- E. KIRIMAN: beri tahu pemilik dan pekerja saat pemasok mengirim barang
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_kiriman_ai
AFTER INSERT ON kiriman
FOR EACH ROW
BEGIN
  INSERT INTO pemberitahuan (toko_id, pengguna_id, jenis, judul, isi, kiriman_id, created_at, updated_at)
  SELECT NEW.toko_id, u.id, 'kiriman_baru',
         CONCAT('Kiriman baru dari ', (SELECT nama FROM pemasok WHERE id = NEW.pemasok_id)),
         CONCAT('Surat jalan ', NEW.nomor_surat_jalan, ' menunggu diterima.'),
         NEW.id, NOW(), NOW()
    FROM pengguna u
   WHERE u.toko_id = NEW.toko_id AND u.peran IN ('pemilik','pekerja') AND u.status = 'aktif';
END//

DELIMITER ;


-- =====================================================================
-- BAGIAN 6b. MATERI 3. DML  (INSERT data master dan transaksi contoh)
-- Data master dimasukkan dengan INSERT biasa. Transaksi dimasukkan lewat procedure
-- dan trigger supaya stok, riwayat_stok, dan pemberitahuan terbentuk sama seperti
-- saat aplikasi berjalan. UPDATE dan DELETE ada di file pengujian.
-- =====================================================================
SET FOREIGN_KEY_CHECKS = 1;

-- Toko
INSERT INTO toko (id, nama, jenis, lokasi, no_whatsapp, jam_buka, jam_tutup, paket, uji_coba_sampai, slug, terima_pesanan_online, panduan_selesai_pada, created_at, updated_at)
VALUES (1, 'Toko Harian Mutia', 'Kebutuhan harian', 'Pasar Tuah Sarumpun KM 4, Perawang, Kabupaten Siak, Riau', NULL,
        '04:30:00', '16:00:00', 'uji_coba', '2026-12-31', 'mutia', 1, '2026-11-28 18:30:00', '2026-11-28 18:00:00', '2026-11-28 18:00:00');

-- Pemasok (nama dan nomor adalah rekaan)
INSERT INTO pemasok (id, toko_id, nama, no_whatsapp, jadwal_kirim, kabari_otomatis, deleted_at, created_at, updated_at) VALUES
  (1, 1, 'Agen Telur Siak', '081200000011', 'Selasa dan Jumat', 1, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (2, 1, 'UD Tepung Perawang', '081200000012', 'Rabu', 1, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (3, 1, 'Distributor Bumbu Riau', '081200000013', 'Selasa dan Jumat', 0, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (4, 1, 'Agen Sembako Tuah', '081200000014', 'Jumat', 0, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00');

-- Pengguna (kata sandi contoh seeder SMITH, disimpan sebagai hash bcrypt)
INSERT INTO pengguna (id, toko_id, pemasok_id, nama, nama_pengguna, no_hp, kata_sandi, peran, jabatan, status, remember_token, created_at, updated_at) VALUES
  (1, 1, NULL, 'Mutia', 'pemilik.mutia', '081200000001', '$2y$10$MsgrWsLoqjLtxUfHOd8CHen6W3oSZ9SAPRAQ7sbLt5D9ISOZmg6ea', 'pemilik', 'Pemilik', 'aktif', NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (2, 1, NULL, 'Kasir Satu', 'kasir1.mutia', '081200000002', '$2y$10$MsgrWsLoqjLtxUfHOd8CHen6W3oSZ9SAPRAQ7sbLt5D9ISOZmg6ea', 'pekerja', 'Kasir', 'aktif', NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (3, 1, NULL, 'Kasir Dua', 'kasir2.mutia', '081200000003', '$2y$10$MsgrWsLoqjLtxUfHOd8CHen6W3oSZ9SAPRAQ7sbLt5D9ISOZmg6ea', 'pekerja', 'Kasir', 'aktif', NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (4, 1, NULL, 'Petugas Gudang', 'gudang.mutia', '081200000004', '$2y$10$MsgrWsLoqjLtxUfHOd8CHen6W3oSZ9SAPRAQ7sbLt5D9ISOZmg6ea', 'pekerja', 'Gudang', 'aktif', NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (5, 1, 1, 'Agen Telur Siak', 'agen-telur.mutia', '081200000005', '$2y$10$MsgrWsLoqjLtxUfHOd8CHen6W3oSZ9SAPRAQ7sbLt5D9ISOZmg6ea', 'pemasok', NULL, 'aktif', NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (6, 1, 2, 'UD Tepung Perawang', 'ud-tepung.mutia', '081200000006', '$2y$10$MsgrWsLoqjLtxUfHOd8CHen6W3oSZ9SAPRAQ7sbLt5D9ISOZmg6ea', 'pemasok', NULL, 'aktif', NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00');

-- Kategori
INSERT INTO kategori (id, toko_id, nama, created_at, updated_at) VALUES
  (1, 1, 'Telur', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (2, 1, 'Tepung dan bumbu', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (3, 1, 'Minyak dan gula', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (4, 1, 'Beras dan sayur', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (5, 1, 'Mi dan minuman', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (6, 1, 'Kebersihan', '2026-11-28 18:00:00', '2026-11-28 18:00:00');

-- Satuan
INSERT INTO satuan (id, toko_id, nama, jenis, created_at, updated_at) VALUES
  (1, 1, 'papan', 'jual', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (2, 1, 'peti', 'beli', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (3, 1, 'kg', 'jual', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (4, 1, 'karung', 'beli', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (5, 1, 'botol', 'jual', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (6, 1, 'karton', 'beli', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (7, 1, 'renteng', 'jual', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (8, 1, 'dus', 'beli', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (9, 1, 'bungkus', 'jual', '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (10, 1, 'kaleng', 'jual', '2026-11-28 18:00:00', '2026-11-28 18:00:00');

-- Barang. stok_jual dimulai 0, stok awal masuk lewat penyesuaian hitung ulang di bawah.
INSERT INTO barang (id, toko_id, kategori_id, pemasok_id, satuan_beli_id, satuan_jual_id, nama, kode_barcode, isi_per_satuan_beli, harga_jual, harga_beli_terakhir, batas_pesan, stok_jual, status_diberitahukan, tampil_di_kasir, tampil_online, foto_path, deleted_at, created_at, updated_at) VALUES
  (1, 1, 1, 1, 2, 1, 'Telur ayam', NULL, 15, 58000, 54000, 4, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (2, 1, 2, 2, 4, 3, 'Tepung terigu', NULL, 25, 13500, 12200, 2, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (3, 1, 2, 3, 6, 5, 'Saus sambal 275 ml', NULL, 24, 10500, 8958, 3, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (4, 1, 2, 3, 6, 7, 'Royco ayam renteng', NULL, 24, 12500, 10625, 4, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (5, 1, 3, 3, 6, 5, 'Minyak goreng 1 L', NULL, 12, 19000, 17083, 3, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (6, 1, 3, 2, 4, 3, 'Gula pasir', NULL, 50, 17500, 15800, 1, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (7, 1, 4, 2, 4, 3, 'Beras medium', NULL, 25, 14000, 12600, 2, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (8, 1, 5, 4, 8, 9, 'Mi instan goreng', NULL, 40, 3800, 3200, 3, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (9, 1, 2, 3, 6, 5, 'Kecap manis 520 ml', NULL, 12, 14500, 11667, 2, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (10, 1, 5, 4, 8, 7, 'Kopi bubuk renteng', NULL, 12, 13500, 11250, 2, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (11, 1, 5, 4, 6, 10, 'Susu kental manis', NULL, 48, 13000, 10833, 1, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (12, 1, 6, 4, 6, 5, 'Sabun cuci piring 800 ml', NULL, 12, 15500, 12500, 1, 0, NULL, 1, 0, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (13, 1, 5, 4, 8, 5, 'Air mineral 600 ml', NULL, 24, 4000, 2583, 3, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (14, 1, 2, 3, 6, 9, 'Garam beryodium 250 g', NULL, 40, 3000, 2500, 1, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (15, 1, 4, 2, 4, 3, 'Bawang merah', NULL, 20, 38000, 35000, 1, 0, NULL, 1, 1, NULL, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00');

-- Catatan toko (SOP dan FAQ)
INSERT INTO pengetahuan (toko_id, jenis, kategori, judul, isi, terkait_layar, dibuat_oleh, diubah_oleh, created_at, updated_at) VALUES
  (1, 'sop', 'Toko', 'Jam buka dan tutup toko', 'Toko buka setiap hari pukul 04.30 sampai 16.00. Kasir pertama membuka kasir dan mengecek stok telur, tepung, dan saus sebelum pembeli datang.', NULL, 1, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (1, 'sop', 'Stok', 'Menerima kiriman dari pemasok', 'Cocokkan barang dengan surat jalan. Bila jumlah kurang atau barang rusak, isi jumlah yang benar-benar diterima lalu proses sebagai terima sebagian. Bila harga tidak sesuai kesepakatan, tolak kiriman dan tulis alasannya.', 'barang-masuk', 1, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (1, 'sop', 'Kasir', 'Membatalkan penjualan yang salah', 'Penjualan yang salah dibatalkan, bukan dihapus. Kasir hanya boleh membatalkan penjualannya sendiri pada hari yang sama. Pemilik boleh membatalkan penjualan mana pun. Stok kembali otomatis.', 'catat-jual', 1, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (1, 'sop', 'Stok', 'Menghitung ulang stok di akhir hari', 'Hitung fisik barang yang cepat habis: telur, tepung, saus, dan Royco renteng. Bila hasil hitung berbeda dengan catatan, masukkan sebagai hitung ulang dan beri keterangan.', 'sisa-stok', 1, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (1, 'faq', 'Pemasok', 'Apa arti status Menipis dan Habis?', 'Menipis berarti sisa stok kurang dari batas pesan barang itu. Habis berarti sisa stok nol. Pemasok yang mengaktifkan kabari otomatis menerima pemberitahuan saat status berubah.', 'sisa-stok', 1, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00'),
  (1, 'faq', 'Pelanggan', 'Bagaimana pelanggan memesan lewat halaman toko?', 'Pelanggan membuka halaman toko, memilih barang, mengisi nama dan nomor HP, lalu mengirim pesanan. Pembayaran dilakukan saat barang diambil atau diantar.', 'pesanan', 1, NULL, '2026-11-28 18:00:00', '2026-11-28 18:00:00');


-- ---------------------------------------------------------------------
-- Transaksi contoh 29 November sampai 5 Desember 2026 (simulasi).
-- Setiap SET TIMESTAMP membuat NOW() bernilai sebesar waktu kejadian,
-- jadi trigger, procedure, dan kolom created_at memakai waktu yang sama.
-- ---------------------------------------------------------------------
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-28 20:00:00');
-- Stok awal ditulis sebagai penyesuaian hitung ulang, sama seperti seeder SMITH.
INSERT INTO penyesuaian (toko_id, barang_id, dicatat_oleh, jenis, jumlah, perubahan, keterangan, waktu, created_at, updated_at) VALUES
  (1, 1, 4, 'hitung_ulang', 85, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 2, 4, 'hitung_ulang', 730, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 3, 4, 'hitung_ulang', 600, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 4, 4, 'hitung_ulang', 500, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 5, 4, 'hitung_ulang', 150, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 6, 4, 'hitung_ulang', 180, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 7, 4, 'hitung_ulang', 400, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 8, 4, 'hitung_ulang', 700, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 9, 4, 'hitung_ulang', 110, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 10, 4, 'hitung_ulang', 150, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 11, 4, 'hitung_ulang', 150, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 12, 4, 'hitung_ulang', 50, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 13, 4, 'hitung_ulang', 300, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 14, 4, 'hitung_ulang', 200, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW()),
  (1, 15, 4, 'hitung_ulang', 100, 0, 'Stok awal', '2026-11-28 20:00:00', NOW(), NOW());

-- ---- 2026-11-29 (Minggu) ----
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 04:44:15');
CALL sp_catat_penjualan(1, 2, 'tunai', 315000, '[{"barang_id":8,"jumlah":20},{"barang_id":2,"jumlah":3},{"barang_id":11,"jumlah":6},{"barang_id":1,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 04:45:41');
CALL sp_catat_penjualan(1, 2, 'tunai', 35000, '[{"barang_id":2,"jumlah":2},{"barang_id":13,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 05:20:00');
INSERT INTO pesanan (toko_id, kode, nama_pelanggan, no_hp, cara_terima, alamat_antar, catatan, status, total, created_at, updated_at)
VALUES (1, 'PSN-7F3K', 'Bu Rina', '081200000101', 'ambil', NULL, 'Diambil sebelum jam 9', 'baru', 362000, NOW(), NOW());
SET @p1 = LAST_INSERT_ID();
INSERT INTO item_pesanan (pesanan_id, barang_id, jumlah, harga_satuan, subtotal) VALUES
  (@p1, 1, 3, 58000, 174000),
  (@p1, 4, 10, 12500, 125000),
  (@p1, 3, 6, 10500, 63000);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 05:25:16');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":2,"jumlah":2},{"barang_id":5,"jumlah":1},{"barang_id":1,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 05:29:29');
CALL sp_catat_penjualan(1, 2, 'tunai', 55000, '[{"barang_id":2,"jumlah":1},{"barang_id":8,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 05:40:00');
UPDATE pesanan SET status = 'diproses', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p1;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 05:51:45');
CALL sp_catat_penjualan(1, 2, 'tunai', 120000, '[{"barang_id":15,"jumlah":1},{"barang_id":13,"jumlah":3},{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 05:54:46');
CALL sp_catat_penjualan(1, 2, 'tunai', 55000, '[{"barang_id":14,"jumlah":10},{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:01:27');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":12,"jumlah":1},{"barang_id":11,"jumlah":1},{"barang_id":2,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:02:46');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":15,"jumlah":1},{"barang_id":2,"jumlah":1},{"barang_id":14,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:05:00');
UPDATE pesanan SET status = 'siap', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p1;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:05:52');
CALL sp_catat_penjualan(1, 2, 'tunai', 95000, '[{"barang_id":5,"jumlah":1},{"barang_id":8,"jumlah":20}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:13:29');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":4,"jumlah":2},{"barang_id":8,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:14:35');
CALL sp_catat_penjualan(1, 2, 'tunai', 20000, '[{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:17:21');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":9,"jumlah":6},{"barang_id":6,"jumlah":2},{"barang_id":5,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:19:06');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":7,"jumlah":10},{"barang_id":2,"jumlah":2},{"barang_id":1,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:20:06');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":2,"jumlah":1},{"barang_id":13,"jumlah":2},{"barang_id":5,"jumlah":1},{"barang_id":9,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:28:11');
CALL sp_catat_penjualan(1, 2, 'tunai', 315000, '[{"barang_id":6,"jumlah":10},{"barang_id":7,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:40:03');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":3,"jumlah":3},{"barang_id":1,"jumlah":4}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 06:44:48');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":6,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 07:03:42');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":4,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 07:10:00');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":1,"jumlah":3},{"barang_id":4,"jumlah":10},{"barang_id":3,"jumlah":6}]', @pid);
UPDATE pesanan SET status = 'selesai', penjualan_id = @pid, ditangani_oleh = 2, updated_at = NOW() WHERE id = @p1;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 07:11:20');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":13,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 07:16:43');
CALL sp_catat_penjualan(1, 2, 'tunai', 200000, '[{"barang_id":5,"jumlah":3},{"barang_id":10,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 07:27:45');
CALL sp_catat_penjualan(1, 2, 'tunai', 42000, '[{"barang_id":7,"jumlah":2},{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 07:49:02');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":5,"jumlah":12},{"barang_id":2,"jumlah":5},{"barang_id":15,"jumlah":1},{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 07:55:08');
CALL sp_catat_penjualan(1, 2, 'tunai', 270000, '[{"barang_id":6,"jumlah":2},{"barang_id":5,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:01:50');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":10,"jumlah":5},{"barang_id":4,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:05:39');
CALL sp_catat_penjualan(1, 2, 'tunai', 450000, '[{"barang_id":2,"jumlah":25},{"barang_id":10,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:09:57');
CALL sp_catat_penjualan(1, 2, 'tunai', 330000, '[{"barang_id":1,"jumlah":5},{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:10:12');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":3,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:12:03');
CALL sp_catat_penjualan(1, 2, 'tunai', 260000, '[{"barang_id":8,"jumlah":5},{"barang_id":15,"jumlah":3},{"barang_id":3,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:17:00');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":7,"jumlah":10},{"barang_id":15,"jumlah":5},{"barang_id":9,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:31:58');
CALL sp_catat_penjualan(1, 2, 'tunai', 190000, '[{"barang_id":1,"jumlah":3},{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:46:00');
CALL sp_catat_penjualan(1, 2, 'tunai', 105000, '[{"barang_id":15,"jumlah":1},{"barang_id":6,"jumlah":1},{"barang_id":2,"jumlah":2},{"barang_id":5,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:49:06');
CALL sp_catat_penjualan(1, 2, 'tunai', 370000, '[{"barang_id":14,"jumlah":5},{"barang_id":8,"jumlah":2},{"barang_id":2,"jumlah":25}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:51:26');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":11,"jumlah":1},{"barang_id":3,"jumlah":24},{"barang_id":4,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:52:01');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":13,"jumlah":2},{"barang_id":3,"jumlah":3},{"barang_id":1,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:53:19');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":3,"jumlah":3},{"barang_id":7,"jumlah":25}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 08:56:30');
CALL sp_catat_penjualan(1, 2, 'tunai', 200000, '[{"barang_id":11,"jumlah":3},{"barang_id":4,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 09:08:17');
CALL sp_catat_penjualan(1, 2, 'tunai', 140000, '[{"barang_id":7,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 09:09:47');
CALL sp_catat_penjualan(1, 2, 'tunai', 150000, '[{"barang_id":2,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 09:24:50');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":4,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 09:30:18');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":11,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 09:40:39');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":3,"jumlah":6},{"barang_id":6,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 09:44:16');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":8,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 09:49:17');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":12,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 09:53:08');
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":3,"jumlah":3},{"barang_id":14,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 10:00:01');
CALL sp_catat_penjualan(1, 3, 'tunai', 80000, '[{"barang_id":14,"jumlah":3},{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 10:14:56');
CALL sp_catat_penjualan(1, 3, 'tunai', 130000, '[{"barang_id":1,"jumlah":1},{"barang_id":10,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 10:18:26');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":2,"jumlah":5},{"barang_id":9,"jumlah":2},{"barang_id":14,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 10:23:05');
CALL sp_catat_penjualan(1, 3, 'tunai', 50000, '[{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 10:24:07');
CALL sp_catat_penjualan(1, 3, 'tunai', 220000, '[{"barang_id":2,"jumlah":2},{"barang_id":15,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 10:36:14');
CALL sp_catat_penjualan(1, 3, 'tunai', 310000, '[{"barang_id":1,"jumlah":4},{"barang_id":11,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 10:41:48');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":4,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 10:45:01');
CALL sp_catat_penjualan(1, 3, 'tunai', 450000, '[{"barang_id":9,"jumlah":6},{"barang_id":2,"jumlah":25}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 10:58:59');
CALL sp_catat_penjualan(1, 3, 'tunai', 100000, '[{"barang_id":2,"jumlah":5},{"barang_id":9,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 11:08:23');
CALL sp_catat_penjualan(1, 3, 'tunai', 350000, '[{"barang_id":3,"jumlah":1},{"barang_id":2,"jumlah":25}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 11:23:30');
CALL sp_catat_penjualan(1, 3, 'tunai', 70000, '[{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 11:50:53');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":4,"jumlah":24},{"barang_id":2,"jumlah":5},{"barang_id":9,"jumlah":2},{"barang_id":8,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 11:52:36');
CALL sp_catat_penjualan(1, 3, 'tunai', 85000, '[{"barang_id":10,"jumlah":5},{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 11:55:47');
CALL sp_catat_penjualan(1, 3, 'tunai', 20000, '[{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 11:58:48');
CALL sp_catat_penjualan(1, 3, 'tunai', 200000, '[{"barang_id":3,"jumlah":12},{"barang_id":6,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 12:06:38');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":6,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 12:37:33');
CALL sp_catat_penjualan(1, 3, 'tunai', 200000, '[{"barang_id":1,"jumlah":3},{"barang_id":12,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 13:24:48');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":11,"jumlah":3},{"barang_id":3,"jumlah":1},{"barang_id":13,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 13:28:04');
CALL sp_catat_penjualan(1, 3, 'tunai', 15000, '[{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 13:53:37');
CALL sp_catat_penjualan(1, 3, 'tunai', 320000, '[{"barang_id":4,"jumlah":24},{"barang_id":12,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 14:31:42');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":7,"jumlah":10},{"barang_id":4,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 14:50:52');
CALL sp_catat_penjualan(1, 3, 'tunai', 260000, '[{"barang_id":3,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 15:49:41');
CALL sp_catat_penjualan(1, 3, 'tunai', 100000, '[{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 15:51:14');
CALL sp_catat_penjualan(1, 3, 'tunai', 130000, '[{"barang_id":3,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-29 21:00:00');
CALL sp_simpan_rekap('2026-11-29');  -- yang dikerjakan event ev_rekap_harian setiap malam

-- ---- 2026-11-30 (Senin) ----
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 05:06:42');
CALL sp_catat_penjualan(1, 2, 'tunai', 300000, '[{"barang_id":4,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 05:13:52');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":2,"jumlah":25},{"barang_id":8,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 05:25:32');
CALL sp_catat_penjualan(1, 2, 'tunai', 70000, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 05:25:58');
CALL sp_catat_penjualan(1, 2, 'tunai', 40000, '[{"barang_id":14,"jumlah":5},{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 05:45:00');
INSERT INTO pesanan (toko_id, kode, nama_pelanggan, no_hp, cara_terima, alamat_antar, catatan, status, total, created_at, updated_at)
VALUES (1, 'PSN-2M9X', 'Warung Bu Sari', '081200000102', 'antar', 'Jl. Pasar Tuah Sarumpun, Perawang', 'Antar ke warung', 'baru', 551500, NOW(), NOW());
SET @p2 = LAST_INSERT_ID();
INSERT INTO item_pesanan (pesanan_id, barang_id, jumlah, harga_satuan, subtotal) VALUES
  (@p2, 7, 25, 14000, 350000),
  (@p2, 6, 5, 17500, 87500),
  (@p2, 5, 6, 19000, 114000);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 05:48:16');
CALL sp_catat_penjualan(1, 2, 'tunai', 20000, '[{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 05:58:50');
CALL sp_catat_penjualan(1, 2, 'tunai', 145000, '[{"barang_id":1,"jumlah":1},{"barang_id":9,"jumlah":6}]', @pid);
SET @batal1 = @pid;  -- disimpan untuk contoh pembatalan di bawah
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:01:26');
CALL sp_catat_penjualan(1, 2, 'tunai', 120000, '[{"barang_id":5,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:04:23');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":6,"jumlah":5},{"barang_id":13,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:07:32');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":13,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:10:00');
UPDATE pesanan SET status = 'diproses', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p2;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:11:58');
CALL sp_catat_penjualan(1, 2, 'tunai', 189000, '[{"barang_id":3,"jumlah":12},{"barang_id":4,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:25:42');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":1,"jumlah":4}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:25:47');
CALL sp_catat_penjualan(1, 2, 'tunai', 80000, '[{"barang_id":15,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:28:17');
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":9,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:36:00');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":14,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:44:15');
CALL sp_catat_penjualan(1, 2, 'tunai', 55000, '[{"barang_id":13,"jumlah":6},{"barang_id":9,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:45:50');
CALL sp_batalkan_penjualan(@batal1, 2);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:50:00');
UPDATE pesanan SET status = 'siap', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p2;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:54:53');
CALL sp_catat_penjualan(1, 2, 'tunai', 65000, '[{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 06:55:19');
CALL sp_catat_penjualan(1, 2, 'tunai', 150000, '[{"barang_id":7,"jumlah":5},{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 07:01:46');
CALL sp_catat_penjualan(1, 2, 'tunai', 80000, '[{"barang_id":11,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 07:07:33');
CALL sp_catat_penjualan(1, 2, 'tunai', 10000, '[{"barang_id":14,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 07:15:24');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":14,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 07:17:18');
CALL sp_catat_penjualan(1, 2, 'tunai', 445000, '[{"barang_id":5,"jumlah":12},{"barang_id":15,"jumlah":2},{"barang_id":2,"jumlah":5},{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 07:17:28');
CALL sp_catat_penjualan(1, 2, 'tunai', 90000, '[{"barang_id":3,"jumlah":2},{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 07:22:39');
CALL sp_catat_penjualan(1, 2, 'tunai', 260000, '[{"barang_id":3,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 07:46:44');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":3,"jumlah":1},{"barang_id":12,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 07:47:34');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":8,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 07:55:43');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":1,"jumlah":2},{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:00:00');
CALL sp_catat_penjualan(1, 2, 'tunai', 560000, '[{"barang_id":7,"jumlah":25},{"barang_id":6,"jumlah":5},{"barang_id":5,"jumlah":6}]', @pid);
UPDATE pesanan SET status = 'selesai', penjualan_id = @pid, ditangani_oleh = 2, updated_at = NOW() WHERE id = @p2;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:02:32');
CALL sp_catat_penjualan(1, 2, 'tunai', 20000, '[{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:03:00');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":2,"jumlah":1},{"barang_id":9,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:05:50');
CALL sp_catat_penjualan(1, 2, 'tunai', 255000, '[{"barang_id":7,"jumlah":5},{"barang_id":6,"jumlah":5},{"barang_id":13,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:10:01');
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":11,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:11:11');
CALL sp_catat_penjualan(1, 2, 'tunai', 185000, '[{"barang_id":3,"jumlah":3},{"barang_id":11,"jumlah":6},{"barang_id":6,"jumlah":1},{"barang_id":1,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:14:13');
CALL sp_catat_penjualan(1, 2, 'tunai', 270000, '[{"barang_id":5,"jumlah":1},{"barang_id":1,"jumlah":2},{"barang_id":10,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:18:59');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:29:53');
CALL sp_catat_penjualan(1, 2, 'tunai', 480000, '[{"barang_id":15,"jumlah":2},{"barang_id":4,"jumlah":24},{"barang_id":12,"jumlah":1},{"barang_id":6,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:35:00');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:37:22');
CALL sp_catat_penjualan(1, 2, 'tunai', 240000, '[{"barang_id":15,"jumlah":3},{"barang_id":4,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:38:01');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":8,"jumlah":5},{"barang_id":3,"jumlah":1},{"barang_id":1,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 08:43:10');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":2,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 09:28:54');
CALL sp_catat_penjualan(1, 2, 'tunai', 120000, '[{"barang_id":10,"jumlah":5},{"barang_id":5,"jumlah":2},{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 09:35:16');
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":2,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 09:42:23');
CALL sp_catat_penjualan(1, 2, 'tunai', 80000, '[{"barang_id":3,"jumlah":3},{"barang_id":11,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 09:42:58');
CALL sp_catat_penjualan(1, 2, 'tunai', 195000, '[{"barang_id":1,"jumlah":3},{"barang_id":6,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 09:55:11');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":3,"jumlah":3},{"barang_id":4,"jumlah":5},{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 10:25:35');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":2,"jumlah":25},{"barang_id":6,"jumlah":5},{"barang_id":5,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 10:39:24');
CALL sp_catat_penjualan(1, 3, 'tunai', 800000, '[{"barang_id":4,"jumlah":48},{"barang_id":1,"jumlah":3},{"barang_id":13,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 10:54:17');
CALL sp_catat_penjualan(1, 3, 'tunai', 19000, '[{"barang_id":5,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 10:59:43');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":4,"jumlah":12},{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 11:01:13');
CALL sp_catat_penjualan(1, 3, 'tunai', 220000, '[{"barang_id":7,"jumlah":10},{"barang_id":15,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 11:14:51');
CALL sp_catat_penjualan(1, 3, 'tunai', 100000, '[{"barang_id":5,"jumlah":2},{"barang_id":8,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 11:18:36');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 11:19:36');
CALL sp_catat_penjualan(1, 3, 'tunai', 21000, '[{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 11:20:40');
CALL sp_catat_penjualan(1, 3, 'tunai', 35000, '[{"barang_id":12,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 11:30:44');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 11:44:23');
CALL sp_catat_penjualan(1, 3, 'tunai', 145000, '[{"barang_id":3,"jumlah":2},{"barang_id":1,"jumlah":2},{"barang_id":14,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 11:56:42');
CALL sp_catat_penjualan(1, 3, 'tunai', 78000, '[{"barang_id":11,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 12:39:26');
CALL sp_catat_penjualan(1, 3, 'tunai', 135000, '[{"barang_id":10,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 12:43:07');
CALL sp_catat_penjualan(1, 3, 'tunai', 50000, '[{"barang_id":9,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 12:55:34');
CALL sp_catat_penjualan(1, 3, 'tunai', 50000, '[{"barang_id":2,"jumlah":2},{"barang_id":8,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 12:55:41');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":2,"jumlah":5},{"barang_id":8,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 13:20:53');
CALL sp_catat_penjualan(1, 3, 'tunai', 120000, '[{"barang_id":1,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 13:23:56');
CALL sp_catat_penjualan(1, 3, 'tunai', 41000, '[{"barang_id":11,"jumlah":1},{"barang_id":7,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 13:57:04');
CALL sp_catat_penjualan(1, 3, 'tunai', 365000, '[{"barang_id":4,"jumlah":24},{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 14:03:35');
CALL sp_catat_penjualan(1, 3, 'tunai', 240000, '[{"barang_id":5,"jumlah":3},{"barang_id":3,"jumlah":1},{"barang_id":4,"jumlah":10},{"barang_id":2,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 14:16:24');
CALL sp_catat_penjualan(1, 3, 'tunai', 265000, '[{"barang_id":6,"jumlah":10},{"barang_id":9,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 14:16:31');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":2,"jumlah":10},{"barang_id":13,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 14:21:32');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":10,"jumlah":5},{"barang_id":2,"jumlah":1},{"barang_id":8,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 14:26:49');
CALL sp_catat_penjualan(1, 3, 'tunai', 30000, '[{"barang_id":9,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 14:37:57');
CALL sp_catat_penjualan(1, 3, 'tunai', 140000, '[{"barang_id":7,"jumlah":5},{"barang_id":12,"jumlah":2},{"barang_id":2,"jumlah":2},{"barang_id":14,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 14:41:55');
CALL sp_catat_penjualan(1, 3, 'tunai', 195000, '[{"barang_id":2,"jumlah":10},{"barang_id":1,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 15:01:05');
CALL sp_catat_penjualan(1, 3, 'tunai', 50000, '[{"barang_id":8,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 15:50:38');
CALL sp_catat_penjualan(1, 3, 'tunai', 200000, '[{"barang_id":10,"jumlah":5},{"barang_id":15,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 16:05:00');
INSERT INTO penyesuaian (toko_id, barang_id, dicatat_oleh, jenis, jumlah, perubahan, keterangan, waktu, created_at, updated_at)
VALUES (1, 1, 4, 'rusak', 3, 0, 'Telur pecah saat dibongkar', '2026-11-30 16:05:00', NOW(), NOW());
SET TIMESTAMP = UNIX_TIMESTAMP('2026-11-30 21:00:00');
CALL sp_simpan_rekap('2026-11-30');  -- yang dikerjakan event ev_rekap_harian setiap malam

-- ---- 2026-12-01 (Selasa) ----
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 05:24:15');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":7,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 05:43:44');
CALL sp_catat_penjualan(1, 2, 'tunai', 250000, '[{"barang_id":8,"jumlah":5},{"barang_id":15,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 05:50:00');
INSERT INTO kiriman (toko_id, pemasok_id, dikirim_oleh, nomor_surat_jalan, tanggal_kirim, catatan, status, created_at, updated_at)
VALUES (1, 1, 5, 'SJ-TLR-0112', '2026-12-01', 'Pesanan mingguan telur', 'dikirim', NOW(), NOW());
SET @k1 = LAST_INSERT_ID();
INSERT INTO item_kiriman (kiriman_id, barang_id, jumlah, harga_pemasok, created_at, updated_at) VALUES
  (@k1, 1, 10, 810000, NOW(), NOW());
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 05:59:02');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":3,"jumlah":24},{"barang_id":4,"jumlah":48},{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:00:00');
INSERT INTO pesanan (toko_id, kode, nama_pelanggan, no_hp, cara_terima, alamat_antar, catatan, status, total, created_at, updated_at)
VALUES (1, 'PSN-8Q4D', 'Katering Nur', '081200000103', 'ambil', NULL, NULL, 'baru', 383000, NOW(), NOW());
SET @p3 = LAST_INSERT_ID();
INSERT INTO item_pesanan (pesanan_id, barang_id, jumlah, harga_satuan, subtotal) VALUES
  (@p3, 8, 40, 3800, 152000),
  (@p3, 2, 10, 13500, 135000),
  (@p3, 13, 24, 4000, 96000);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:04:43');
CALL sp_catat_penjualan(1, 2, 'tunai', 140000, '[{"barang_id":2,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:05:30');
CALL sp_catat_penjualan(1, 2, 'tunai', 60000, '[{"barang_id":1,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:16:50');
CALL sp_catat_penjualan(1, 2, 'tunai', 300000, '[{"barang_id":5,"jumlah":12},{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:20:00');
UPDATE pesanan SET status = 'diproses', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p3;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:22:40');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:23:35');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:29:23');
CALL sp_catat_penjualan(1, 2, 'tunai', 270000, '[{"barang_id":8,"jumlah":20},{"barang_id":15,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:30:00');
CALL sp_terima_kiriman(@k1, 4, 0, NULL);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:40:00');
INSERT INTO nota_masuk (toko_id, pemasok_id, dicatat_oleh, nomor_nota, tanggal, total, created_at, updated_at)
VALUES (1, 3, 4, 'DBR-0112-01', '2026-12-01', 3730000, NOW(), NOW());
SET @nota = LAST_INSERT_ID();
-- jumlah_jual dan subtotal diisi trigger trg_item_nota_masuk_bi (nilai 0 hanya penampung)
INSERT INTO item_nota_masuk (nota_masuk_id, barang_id, satuan_id, jumlah, harga_satuan, jumlah_jual, subtotal) VALUES
  (@nota, 3, 6, 8, 215000, 0, 0),
  (@nota, 4, 6, 6, 255000, 0, 0),
  (@nota, 9, 6, 2, 140000, 0, 0),
  (@nota, 14, 6, 2, 100000, 0, 0);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 06:40:50');
CALL sp_catat_penjualan(1, 2, 'tunai', 550000, '[{"barang_id":2,"jumlah":5},{"barang_id":3,"jumlah":12},{"barang_id":13,"jumlah":12},{"barang_id":1,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 07:00:55');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":9,"jumlah":2},{"barang_id":2,"jumlah":25},{"barang_id":15,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 07:17:16');
CALL sp_catat_penjualan(1, 2, 'tunai', 70000, '[{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 07:30:00');
UPDATE pesanan SET status = 'siap', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p3;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 07:45:53');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 07:47:14');
CALL sp_catat_penjualan(1, 2, 'tunai', 80000, '[{"barang_id":10,"jumlah":3},{"barang_id":6,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 07:47:25');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":9,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 07:48:14');
CALL sp_catat_penjualan(1, 2, 'tunai', 95000, '[{"barang_id":7,"jumlah":5},{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 07:52:06');
CALL sp_catat_penjualan(1, 2, 'tunai', 40000, '[{"barang_id":15,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 07:53:40');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 07:56:54');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":8,"jumlah":10},{"barang_id":11,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 08:02:39');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 08:18:54');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":12,"jumlah":3},{"barang_id":2,"jumlah":3},{"barang_id":14,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 08:26:10');
CALL sp_catat_penjualan(1, 2, 'tunai', 130000, '[{"barang_id":2,"jumlah":5},{"barang_id":9,"jumlah":2},{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 08:28:55');
CALL sp_catat_penjualan(1, 2, 'tunai', 300000, '[{"barang_id":6,"jumlah":10},{"barang_id":4,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 08:49:12');
CALL sp_catat_penjualan(1, 2, 'tunai', 360000, '[{"barang_id":2,"jumlah":10},{"barang_id":10,"jumlah":10},{"barang_id":6,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 08:54:42');
CALL sp_catat_penjualan(1, 2, 'tunai', 70000, '[{"barang_id":5,"jumlah":1},{"barang_id":9,"jumlah":1},{"barang_id":14,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 08:57:52');
CALL sp_catat_penjualan(1, 2, 'tunai', 300000, '[{"barang_id":6,"jumlah":1},{"barang_id":1,"jumlah":4},{"barang_id":10,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 08:58:02');
CALL sp_catat_penjualan(1, 2, 'tunai', 120000, '[{"barang_id":1,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 08:58:09');
CALL sp_catat_penjualan(1, 2, 'tunai', 70000, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 08:58:25');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":12,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 09:15:00');
CALL sp_catat_penjualan(1, 2, 'tunai', 385000, '[{"barang_id":8,"jumlah":40},{"barang_id":2,"jumlah":10},{"barang_id":13,"jumlah":24}]', @pid);
UPDATE pesanan SET status = 'selesai', penjualan_id = @pid, ditangani_oleh = 2, updated_at = NOW() WHERE id = @p3;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 09:18:18');
CALL sp_catat_penjualan(1, 2, 'tunai', 370000, '[{"barang_id":7,"jumlah":25},{"barang_id":9,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 09:21:24');
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":12,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 09:23:57');
CALL sp_catat_penjualan(1, 2, 'tunai', 150000, '[{"barang_id":2,"jumlah":3},{"barang_id":10,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 09:27:42');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":8,"jumlah":20}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 09:36:38');
CALL sp_catat_penjualan(1, 2, 'tunai', 40000, '[{"barang_id":4,"jumlah":2},{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 09:42:34');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":5,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 09:47:18');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":2,"jumlah":1},{"barang_id":15,"jumlah":5},{"barang_id":7,"jumlah":2},{"barang_id":4,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 09:48:04');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":5,"jumlah":1},{"barang_id":4,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 10:02:44');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":10,"jumlah":10},{"barang_id":3,"jumlah":3},{"barang_id":13,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 10:20:40');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":1,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 10:43:58');
CALL sp_catat_penjualan(1, 3, 'tunai', 490000, '[{"barang_id":13,"jumlah":24},{"barang_id":8,"jumlah":20},{"barang_id":3,"jumlah":24},{"barang_id":1,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 11:18:42');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":3,"jumlah":12},{"barang_id":5,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 11:26:16');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":1,"jumlah":3},{"barang_id":8,"jumlah":5},{"barang_id":4,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 11:40:47');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":13,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 11:42:20');
CALL sp_catat_penjualan(1, 3, 'tunai', 300000, '[{"barang_id":14,"jumlah":10},{"barang_id":1,"jumlah":4},{"barang_id":2,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 11:42:38');
CALL sp_catat_penjualan(1, 3, 'tunai', 200000, '[{"barang_id":11,"jumlah":6},{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 11:42:53');
CALL sp_catat_penjualan(1, 3, 'tunai', 185000, '[{"barang_id":3,"jumlah":6},{"barang_id":14,"jumlah":2},{"barang_id":1,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 11:57:24');
CALL sp_catat_penjualan(1, 3, 'tunai', 50000, '[{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 12:11:18');
CALL sp_catat_penjualan(1, 3, 'tunai', 15000, '[{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 12:23:43');
CALL sp_catat_penjualan(1, 3, 'tunai', 100000, '[{"barang_id":8,"jumlah":5},{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 12:30:27');
CALL sp_catat_penjualan(1, 3, 'tunai', 300000, '[{"barang_id":2,"jumlah":1},{"barang_id":15,"jumlah":1},{"barang_id":6,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 13:17:15');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":3,"jumlah":1}]', @pid);
SET @batal2 = @pid;  -- disimpan untuk contoh pembatalan di bawah
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 13:38:29');
CALL sp_catat_penjualan(1, 3, 'tunai', 170000, '[{"barang_id":4,"jumlah":10},{"barang_id":13,"jumlah":6},{"barang_id":6,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 13:45:03');
CALL sp_catat_penjualan(1, 3, 'tunai', 15000, '[{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 13:50:15');
CALL sp_batalkan_penjualan(@batal2, 3);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 14:18:29');
CALL sp_catat_penjualan(1, 3, 'tunai', 138000, '[{"barang_id":7,"jumlah":5},{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 14:25:57');
CALL sp_catat_penjualan(1, 3, 'tunai', 30000, '[{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 14:34:08');
CALL sp_catat_penjualan(1, 3, 'tunai', 245000, '[{"barang_id":7,"jumlah":5},{"barang_id":6,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 15:47:42');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":5,"jumlah":2},{"barang_id":4,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 15:55:00');
INSERT INTO penyesuaian (toko_id, barang_id, dicatat_oleh, jenis, jumlah, perubahan, keterangan, waktu, created_at, updated_at)
VALUES (1, 3, 4, 'rusak', 2, 0, 'Botol saus bocor', '2026-12-01 15:55:00', NOW(), NOW());
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-01 21:00:00');
CALL sp_simpan_rekap('2026-12-01');  -- yang dikerjakan event ev_rekap_harian setiap malam

-- ---- 2026-12-02 (Rabu) ----
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 04:49:42');
CALL sp_catat_penjualan(1, 2, 'tunai', 200000, '[{"barang_id":9,"jumlah":1},{"barang_id":8,"jumlah":2},{"barang_id":1,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 04:50:00');
UPDATE barang SET harga_jual = 19500, updated_at = NOW() WHERE id = 5;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 05:05:13');
CALL sp_catat_penjualan(1, 2, 'tunai', 80000, '[{"barang_id":8,"jumlah":20}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 05:16:58');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":7,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 05:35:23');
CALL sp_catat_penjualan(1, 2, 'tunai', 305000, '[{"barang_id":1,"jumlah":4},{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 05:39:47');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":14,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 05:44:54');
CALL sp_catat_penjualan(1, 2, 'tunai', 350000, '[{"barang_id":2,"jumlah":2},{"barang_id":6,"jumlah":5},{"barang_id":1,"jumlah":4}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 05:46:04');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":6,"jumlah":10},{"barang_id":1,"jumlah":2},{"barang_id":5,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 05:52:43');
CALL sp_catat_penjualan(1, 2, 'tunai', 181000, '[{"barang_id":4,"jumlah":12},{"barang_id":12,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 05:59:32');
CALL sp_catat_penjualan(1, 2, 'tunai', 119000, '[{"barang_id":2,"jumlah":3},{"barang_id":11,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 06:09:57');
CALL sp_catat_penjualan(1, 2, 'tunai', 200000, '[{"barang_id":2,"jumlah":3},{"barang_id":8,"jumlah":10},{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 06:10:00');
INSERT INTO kiriman (toko_id, pemasok_id, dikirim_oleh, nomor_surat_jalan, tanggal_kirim, catatan, status, created_at, updated_at)
VALUES (1, 2, 6, 'SJ-TPG-0212', '2026-12-02', 'Tepung, gula, beras, bawang', 'dikirim', NOW(), NOW());
SET @k2 = LAST_INSERT_ID();
INSERT INTO item_kiriman (kiriman_id, barang_id, jumlah, harga_pemasok, created_at, updated_at) VALUES
  (@k2, 2, 10, 305000, NOW(), NOW()),
  (@k2, 6, 2, 790000, NOW(), NOW()),
  (@k2, 7, 4, 315000, NOW(), NOW()),
  (@k2, 15, 2, 700000, NOW(), NOW());
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 06:25:23');
CALL sp_catat_penjualan(1, 2, 'tunai', 135000, '[{"barang_id":2,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 06:41:28');
CALL sp_catat_penjualan(1, 2, 'tunai', 20000, '[{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 06:50:30');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":11,"jumlah":6},{"barang_id":5,"jumlah":2},{"barang_id":12,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 06:50:37');
CALL sp_catat_penjualan(1, 2, 'tunai', 140000, '[{"barang_id":11,"jumlah":1},{"barang_id":2,"jumlah":5},{"barang_id":1,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 07:05:00');
UPDATE item_kiriman SET jumlah_diterima = 1 WHERE kiriman_id = @k2 AND barang_id = 6;  -- terima sebagian
CALL sp_terima_kiriman(@k2, 1, 0, NULL);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 07:07:05');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":2,"jumlah":3},{"barang_id":8,"jumlah":20},{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 07:08:46');
CALL sp_catat_penjualan(1, 2, 'tunai', 720000, '[{"barang_id":13,"jumlah":3},{"barang_id":1,"jumlah":10},{"barang_id":4,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 07:36:00');
CALL sp_catat_penjualan(1, 2, 'tunai', 125000, '[{"barang_id":4,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 07:36:38');
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":9,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 07:42:39');
CALL sp_catat_penjualan(1, 2, 'tunai', 500000, '[{"barang_id":2,"jumlah":25},{"barang_id":11,"jumlah":1},{"barang_id":4,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 07:43:54');
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":12,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 07:45:34');
CALL sp_catat_penjualan(1, 2, 'tunai', 70000, '[{"barang_id":6,"jumlah":2},{"barang_id":2,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 07:48:59');
CALL sp_catat_penjualan(1, 2, 'tunai', 300000, '[{"barang_id":10,"jumlah":5},{"barang_id":2,"jumlah":5},{"barang_id":3,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 08:00:04');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":2,"jumlah":10},{"barang_id":3,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 08:03:22');
CALL sp_catat_penjualan(1, 2, 'tunai', 68000, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 08:05:00');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":15,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 08:08:22');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":2,"jumlah":10},{"barang_id":3,"jumlah":1},{"barang_id":5,"jumlah":6},{"barang_id":4,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 08:23:26');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":3,"jumlah":24},{"barang_id":10,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 08:23:28');
CALL sp_catat_penjualan(1, 2, 'tunai', 252000, '[{"barang_id":2,"jumlah":10},{"barang_id":5,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 08:38:47');
CALL sp_catat_penjualan(1, 2, 'tunai', 150000, '[{"barang_id":3,"jumlah":1},{"barang_id":11,"jumlah":1},{"barang_id":1,"jumlah":1},{"barang_id":15,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 08:53:32');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":10,"jumlah":5},{"barang_id":8,"jumlah":40},{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 09:10:02');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":2,"jumlah":10},{"barang_id":6,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 09:30:00');
INSERT INTO pesanan (toko_id, kode, nama_pelanggan, no_hp, cara_terima, alamat_antar, catatan, status, total, created_at, updated_at)
VALUES (1, 'PSN-5T1B', 'Pak Ahmad', '081200000104', 'ambil', NULL, NULL, 'baru', 155000, NOW(), NOW());
SET @p4 = LAST_INSERT_ID();
INSERT INTO item_pesanan (pesanan_id, barang_id, jumlah, harga_satuan, subtotal) VALUES
  (@p4, 1, 2, 58000, 116000),
  (@p4, 5, 2, 19500, 39000);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 09:45:00');
UPDATE pesanan SET status = 'dibatalkan', alasan_batal = 'Pelanggan membatalkan lewat WhatsApp', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p4;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 09:47:27');
CALL sp_catat_penjualan(1, 2, 'tunai', 275000, '[{"barang_id":1,"jumlah":2},{"barang_id":4,"jumlah":10},{"barang_id":14,"jumlah":5},{"barang_id":9,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 10:10:01');
CALL sp_catat_penjualan(1, 3, 'tunai', 605000, '[{"barang_id":13,"jumlah":6},{"barang_id":3,"jumlah":24},{"barang_id":4,"jumlah":24},{"barang_id":9,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 10:14:13');
CALL sp_catat_penjualan(1, 3, 'tunai', 150000, '[{"barang_id":15,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 10:21:08');
CALL sp_catat_penjualan(1, 3, 'tunai', 90000, '[{"barang_id":3,"jumlah":6},{"barang_id":2,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 10:43:56');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":3,"jumlah":24},{"barang_id":2,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 11:56:10');
CALL sp_catat_penjualan(1, 3, 'tunai', 90000, '[{"barang_id":15,"jumlah":2},{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 11:57:52');
CALL sp_catat_penjualan(1, 3, 'tunai', 350000, '[{"barang_id":13,"jumlah":24},{"barang_id":5,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 11:58:03');
CALL sp_catat_penjualan(1, 3, 'tunai', 35000, '[{"barang_id":6,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 12:05:03');
CALL sp_catat_penjualan(1, 3, 'tunai', 185000, '[{"barang_id":2,"jumlah":1},{"barang_id":7,"jumlah":10},{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 12:32:18');
CALL sp_catat_penjualan(1, 3, 'tunai', 100000, '[{"barang_id":15,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 12:48:21');
CALL sp_catat_penjualan(1, 3, 'tunai', 450000, '[{"barang_id":14,"jumlah":10},{"barang_id":10,"jumlah":5},{"barang_id":1,"jumlah":4},{"barang_id":5,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 13:14:49');
CALL sp_catat_penjualan(1, 3, 'tunai', 105000, '[{"barang_id":2,"jumlah":5},{"barang_id":6,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 13:18:55');
CALL sp_catat_penjualan(1, 3, 'tunai', 100000, '[{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 14:56:48');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":5,"jumlah":1},{"barang_id":4,"jumlah":24},{"barang_id":13,"jumlah":12},{"barang_id":7,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 15:04:18');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":3,"jumlah":6},{"barang_id":8,"jumlah":20},{"barang_id":2,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 15:21:58');
CALL sp_catat_penjualan(1, 3, 'tunai', 440000, '[{"barang_id":6,"jumlah":1},{"barang_id":7,"jumlah":10},{"barang_id":3,"jumlah":24},{"barang_id":9,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 15:44:10');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":8,"jumlah":40},{"barang_id":14,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 15:50:00');
INSERT INTO penyesuaian (toko_id, barang_id, dicatat_oleh, jenis, jumlah, perubahan, keterangan, waktu, created_at, updated_at)
VALUES (1, 9, 4, 'retur', 3, 0, 'Kemasan penyok, dikembalikan ke distributor', '2026-12-02 15:50:00', NOW(), NOW());
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-02 21:00:00');
CALL sp_simpan_rekap('2026-12-02');  -- yang dikerjakan event ev_rekap_harian setiap malam

-- ---- 2026-12-03 (Kamis) ----
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 04:42:10');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":3,"jumlah":3},{"barang_id":10,"jumlah":3},{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 04:45:00');
UPDATE barang SET harga_jual = 14000, updated_at = NOW() WHERE id = 2;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 05:08:14');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":6,"jumlah":1},{"barang_id":8,"jumlah":20}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 05:47:12');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 05:52:15');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":2,"jumlah":1},{"barang_id":5,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 05:53:32');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":5,"jumlah":2},{"barang_id":14,"jumlah":5},{"barang_id":3,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 05:55:58');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":12,"jumlah":1},{"barang_id":10,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 06:06:15');
CALL sp_catat_penjualan(1, 2, 'tunai', 35000, '[{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 06:08:46');
CALL sp_catat_penjualan(1, 2, 'tunai', 20000, '[{"barang_id":5,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 06:14:39');
CALL sp_catat_penjualan(1, 2, 'tunai', 300000, '[{"barang_id":2,"jumlah":2},{"barang_id":3,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 06:24:03');
CALL sp_catat_penjualan(1, 2, 'tunai', 640000, '[{"barang_id":6,"jumlah":2},{"barang_id":4,"jumlah":48}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 06:49:07');
CALL sp_catat_penjualan(1, 2, 'tunai', 200000, '[{"barang_id":8,"jumlah":40}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 07:15:55');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":7,"jumlah":10},{"barang_id":3,"jumlah":6},{"barang_id":14,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 07:42:57');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":14,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 07:53:06');
CALL sp_catat_penjualan(1, 2, 'tunai', 230000, '[{"barang_id":4,"jumlah":10},{"barang_id":9,"jumlah":6},{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 07:53:50');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":3,"jumlah":2},{"barang_id":1,"jumlah":1},{"barang_id":2,"jumlah":10},{"barang_id":7,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 08:13:13');
CALL sp_catat_penjualan(1, 2, 'tunai', 350000, '[{"barang_id":2,"jumlah":25}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 08:20:00');
INSERT INTO pesanan (toko_id, kode, nama_pelanggan, no_hp, cara_terima, alamat_antar, catatan, status, total, created_at, updated_at)
VALUES (1, 'PSN-9H6W', 'Bu Dewi', '081200000105', 'antar', 'Perumahan Perawang Indah Blok C', 'Antar sore', 'baru', 138000, NOW(), NOW());
SET @p5 = LAST_INSERT_ID();
INSERT INTO item_pesanan (pesanan_id, barang_id, jumlah, harga_satuan, subtotal) VALUES
  (@p5, 10, 5, 13500, 67500),
  (@p5, 11, 3, 13000, 39000),
  (@p5, 3, 3, 10500, 31500);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 08:27:13');
CALL sp_catat_penjualan(1, 2, 'tunai', 600000, '[{"barang_id":7,"jumlah":10},{"barang_id":11,"jumlah":2},{"barang_id":1,"jumlah":2},{"barang_id":4,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 08:40:00');
UPDATE pesanan SET status = 'diproses', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p5;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 08:41:44');
CALL sp_catat_penjualan(1, 2, 'tunai', 245000, '[{"barang_id":4,"jumlah":10},{"barang_id":1,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 08:48:45');
CALL sp_catat_penjualan(1, 2, 'tunai', 140000, '[{"barang_id":2,"jumlah":5},{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 08:59:01');
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":12,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 09:10:49');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":7,"jumlah":10},{"barang_id":12,"jumlah":6},{"barang_id":2,"jumlah":25}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 09:13:16');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":14,"jumlah":2},{"barang_id":1,"jumlah":3},{"barang_id":11,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 09:22:43');
CALL sp_catat_penjualan(1, 2, 'tunai', 45000, '[{"barang_id":2,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 09:44:46');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":11,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 09:50:44');
CALL sp_catat_penjualan(1, 2, 'tunai', 270000, '[{"barang_id":2,"jumlah":2},{"barang_id":3,"jumlah":2},{"barang_id":11,"jumlah":6},{"barang_id":10,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 09:54:58');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":6,"jumlah":5},{"barang_id":4,"jumlah":2},{"barang_id":1,"jumlah":4}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 10:00:00');
CALL sp_catat_penjualan(1, 2, 'tunai', 140000, '[{"barang_id":10,"jumlah":5},{"barang_id":11,"jumlah":3},{"barang_id":3,"jumlah":3}]', @pid);
UPDATE pesanan SET status = 'selesai', penjualan_id = @pid, ditangani_oleh = 2, updated_at = NOW() WHERE id = @p5;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 10:05:20');
CALL sp_catat_penjualan(1, 3, 'tunai', 78000, '[{"barang_id":5,"jumlah":4}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 10:07:44');
CALL sp_catat_penjualan(1, 3, 'tunai', 186000, '[{"barang_id":2,"jumlah":5},{"barang_id":1,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 10:20:23');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":15,"jumlah":2},{"barang_id":9,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 11:13:54');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":8,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 11:33:26');
CALL sp_catat_penjualan(1, 3, 'tunai', 90000, '[{"barang_id":3,"jumlah":2},{"barang_id":1,"jumlah":1},{"barang_id":14,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 11:40:47');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":7,"jumlah":10},{"barang_id":13,"jumlah":6},{"barang_id":15,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 11:52:26');
CALL sp_catat_penjualan(1, 3, 'tunai', 45000, '[{"barang_id":13,"jumlah":6},{"barang_id":3,"jumlah":1},{"barang_id":8,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 12:06:00');
CALL sp_catat_penjualan(1, 3, 'tunai', 160000, '[{"barang_id":3,"jumlah":1},{"barang_id":2,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 12:11:23');
CALL sp_catat_penjualan(1, 3, 'tunai', 100000, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 12:19:09');
CALL sp_catat_penjualan(1, 3, 'tunai', 70000, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 12:29:59');
CALL sp_catat_penjualan(1, 3, 'tunai', 160000, '[{"barang_id":8,"jumlah":40}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 12:34:30');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":6,"jumlah":2},{"barang_id":15,"jumlah":3},{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 12:50:30');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":3,"jumlah":3},{"barang_id":1,"jumlah":1},{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 12:57:58');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 13:02:28');
CALL sp_catat_penjualan(1, 3, 'tunai', 200000, '[{"barang_id":8,"jumlah":10},{"barang_id":15,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 13:04:00');
CALL sp_catat_penjualan(1, 3, 'tunai', 200000, '[{"barang_id":3,"jumlah":3},{"barang_id":6,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 13:43:07');
CALL sp_catat_penjualan(1, 3, 'tunai', 125000, '[{"barang_id":6,"jumlah":2},{"barang_id":9,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 13:44:26');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":11,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 13:48:11');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":2,"jumlah":10},{"barang_id":3,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 14:17:08');
CALL sp_catat_penjualan(1, 3, 'tunai', 158000, '[{"barang_id":1,"jumlah":2},{"barang_id":6,"jumlah":1},{"barang_id":13,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 14:28:04');
CALL sp_catat_penjualan(1, 3, 'tunai', 200000, '[{"barang_id":10,"jumlah":2},{"barang_id":9,"jumlah":6},{"barang_id":11,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 14:44:11');
CALL sp_catat_penjualan(1, 3, 'tunai', 400000, '[{"barang_id":4,"jumlah":2},{"barang_id":3,"jumlah":24},{"barang_id":13,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 15:08:23');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":9,"jumlah":3},{"barang_id":10,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 15:37:40');
CALL sp_catat_penjualan(1, 3, 'tunai', 40000, '[{"barang_id":15,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 15:38:31');
CALL sp_catat_penjualan(1, 3, 'tunai', 300000, '[{"barang_id":4,"jumlah":10},{"barang_id":3,"jumlah":12},{"barang_id":8,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 15:58:00');
INSERT INTO penyesuaian (toko_id, barang_id, dicatat_oleh, jenis, jumlah, perubahan, keterangan, waktu, created_at, updated_at)
VALUES (1, 2, 4, 'hitung_ulang', 361, 0, 'Hitung fisik gudang', '2026-12-03 15:58:00', NOW(), NOW());
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-03 21:00:00');
CALL sp_simpan_rekap('2026-12-03');  -- yang dikerjakan event ev_rekap_harian setiap malam

-- ---- 2026-12-04 (Jumat) ----
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 05:14:12');
CALL sp_catat_penjualan(1, 2, 'tunai', 160000, '[{"barang_id":13,"jumlah":3},{"barang_id":7,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 05:19:55');
CALL sp_catat_penjualan(1, 2, 'tunai', 177000, '[{"barang_id":3,"jumlah":6},{"barang_id":6,"jumlah":5},{"barang_id":11,"jumlah":2}]', @pid);
SET @batal3 = @pid;  -- disimpan untuk contoh pembatalan di bawah
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 05:21:50');
CALL sp_catat_penjualan(1, 2, 'tunai', 47000, '[{"barang_id":12,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 05:29:37');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":4,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 05:30:33');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":6,"jumlah":5},{"barang_id":3,"jumlah":2},{"barang_id":4,"jumlah":11}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 05:31:33');
CALL sp_catat_penjualan(1, 2, 'tunai', 220000, '[{"barang_id":3,"jumlah":12},{"barang_id":9,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 05:37:29');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":1,"jumlah":2},{"barang_id":8,"jumlah":10},{"barang_id":2,"jumlah":25}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 05:48:55');
CALL sp_batalkan_penjualan(@batal3, 2);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 05:52:39');
CALL sp_catat_penjualan(1, 2, 'tunai', 170000, '[{"barang_id":2,"jumlah":1},{"barang_id":8,"jumlah":40}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 05:57:16');
CALL sp_catat_penjualan(1, 2, 'tunai', 190000, '[{"barang_id":2,"jumlah":1},{"barang_id":6,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:01:36');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":15,"jumlah":3},{"barang_id":8,"jumlah":2},{"barang_id":6,"jumlah":2}]', @pid);
SET @batal4 = @pid;  -- disimpan untuk contoh pembatalan di bawah
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:02:05');
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":6,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:03:21');
CALL sp_catat_penjualan(1, 2, 'tunai', 70000, '[{"barang_id":10,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:25:00');
INSERT INTO nota_masuk (toko_id, pemasok_id, dicatat_oleh, nomor_nota, tanggal, total, created_at, updated_at)
VALUES (1, 3, 4, 'DBR-0412-01', '2026-12-04', 3640000, NOW(), NOW());
SET @nota = LAST_INSERT_ID();
-- jumlah_jual dan subtotal diisi trigger trg_item_nota_masuk_bi (nilai 0 hanya penampung)
INSERT INTO item_nota_masuk (nota_masuk_id, barang_id, satuan_id, jumlah, harga_satuan, jumlah_jual, subtotal) VALUES
  (@nota, 3, 6, 6, 215000, 0, 0),
  (@nota, 4, 6, 6, 255000, 0, 0),
  (@nota, 5, 6, 4, 205000, 0, 0);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:31:18');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":2,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:32:23');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":3,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:38:50');
CALL sp_catat_penjualan(1, 2, 'tunai', 130000, '[{"barang_id":1,"jumlah":1},{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:41:42');
CALL sp_catat_penjualan(1, 2, 'tunai', 12000, '[{"barang_id":13,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:50:00');
INSERT INTO nota_masuk (toko_id, pemasok_id, dicatat_oleh, nomor_nota, tanggal, total, created_at, updated_at)
VALUES (1, 4, 4, 'AST-0412-01', '2026-12-04', 3126000, NOW(), NOW());
SET @nota = LAST_INSERT_ID();
-- jumlah_jual dan subtotal diisi trigger trg_item_nota_masuk_bi (nilai 0 hanya penampung)
INSERT INTO item_nota_masuk (nota_masuk_id, barang_id, satuan_id, jumlah, harga_satuan, jumlah_jual, subtotal) VALUES
  (@nota, 8, 8, 8, 128000, 0, 0),
  (@nota, 10, 8, 4, 135000, 0, 0),
  (@nota, 11, 6, 2, 520000, 0, 0),
  (@nota, 12, 6, 1, 150000, 0, 0),
  (@nota, 13, 8, 6, 62000, 0, 0);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:52:01');
CALL sp_catat_penjualan(1, 2, 'tunai', 190000, '[{"barang_id":2,"jumlah":1},{"barang_id":13,"jumlah":12},{"barang_id":3,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 06:59:31');
CALL sp_catat_penjualan(1, 2, 'tunai', 10000, '[{"barang_id":8,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:04:40');
CALL sp_catat_penjualan(1, 2, 'tunai', 160000, '[{"barang_id":3,"jumlah":6},{"barang_id":2,"jumlah":5},{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:05:00');
INSERT INTO pesanan (toko_id, kode, nama_pelanggan, no_hp, cara_terima, alamat_antar, catatan, status, total, created_at, updated_at)
VALUES (1, 'PSN-3C7Z', 'Pak Joko', '081200000106', 'ambil', NULL, NULL, 'baru', 105000, NOW(), NOW());
SET @p6 = LAST_INSERT_ID();
INSERT INTO item_pesanan (pesanan_id, barang_id, jumlah, harga_satuan, subtotal) VALUES
  (@p6, 2, 5, 14000, 70000),
  (@p6, 6, 2, 17500, 35000);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:07:36');
CALL sp_batalkan_penjualan(@batal4, 2);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:09:33');
CALL sp_catat_penjualan(1, 2, 'tunai', 350000, '[{"barang_id":2,"jumlah":25}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:11:02');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:18:06');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:30:00');
UPDATE pesanan SET status = 'diproses', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p6;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:30:28');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":1,"jumlah":1},{"barang_id":5,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:32:01');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":2,"jumlah":1},{"barang_id":6,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:40:00');
INSERT INTO kiriman (toko_id, pemasok_id, dikirim_oleh, nomor_surat_jalan, tanggal_kirim, catatan, status, created_at, updated_at)
VALUES (1, 2, 6, 'SJ-TPG-0412', '2026-12-04', 'Tepung tambahan', 'dikirim', NOW(), NOW());
SET @k3 = LAST_INSERT_ID();
INSERT INTO item_kiriman (kiriman_id, barang_id, jumlah, harga_pemasok, created_at, updated_at) VALUES
  (@k3, 2, 10, 325000, NOW(), NOW());
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 07:50:27');
CALL sp_catat_penjualan(1, 2, 'tunai', 400000, '[{"barang_id":2,"jumlah":25},{"barang_id":8,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:02:33');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:10:00');
UPDATE pesanan SET status = 'siap', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p6;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:11:11');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":2,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:16:16');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":2,"jumlah":3},{"barang_id":11,"jumlah":1},{"barang_id":14,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:20:00');
CALL sp_terima_kiriman(@k3, 1, 1, 'Harga per karung tidak sesuai kesepakatan');
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:21:36');
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":2,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:24:04');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":10,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:28:56');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":11,"jumlah":1},{"barang_id":10,"jumlah":3},{"barang_id":7,"jumlah":5},{"barang_id":5,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:36:58');
CALL sp_catat_penjualan(1, 2, 'tunai', 310000, '[{"barang_id":8,"jumlah":20},{"barang_id":5,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:48:11');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":14,"jumlah":10},{"barang_id":5,"jumlah":12},{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 08:57:43');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":4,"jumlah":2},{"barang_id":13,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 09:04:29');
CALL sp_catat_penjualan(1, 2, 'tunai', 183000, '[{"barang_id":7,"jumlah":2},{"barang_id":1,"jumlah":2},{"barang_id":5,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 09:06:15');
CALL sp_catat_penjualan(1, 2, 'tunai', 31000, '[{"barang_id":12,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 09:08:18');
CALL sp_catat_penjualan(1, 2, 'tunai', 210000, '[{"barang_id":7,"jumlah":10},{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 09:11:14');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":8,"jumlah":40}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 09:34:25');
CALL sp_catat_penjualan(1, 2, 'tunai', 175000, '[{"barang_id":4,"jumlah":10},{"barang_id":3,"jumlah":2},{"barang_id":7,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 09:56:49');
CALL sp_catat_penjualan(1, 2, 'tunai', 169000, '[{"barang_id":4,"jumlah":2},{"barang_id":10,"jumlah":5},{"barang_id":8,"jumlah":20}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 09:58:05');
CALL sp_catat_penjualan(1, 2, 'tunai', 30000, '[{"barang_id":13,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 10:06:43');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 10:26:45');
CALL sp_catat_penjualan(1, 3, 'tunai', 270000, '[{"barang_id":4,"jumlah":5},{"barang_id":15,"jumlah":2},{"barang_id":3,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 10:35:20');
CALL sp_catat_penjualan(1, 3, 'tunai', 65000, '[{"barang_id":14,"jumlah":5},{"barang_id":9,"jumlah":2},{"barang_id":6,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 10:40:08');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 10:41:32');
CALL sp_catat_penjualan(1, 3, 'tunai', 300000, '[{"barang_id":1,"jumlah":5},{"barang_id":14,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 10:47:17');
CALL sp_catat_penjualan(1, 3, 'tunai', 70000, '[{"barang_id":10,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 10:50:50');
CALL sp_catat_penjualan(1, 3, 'tunai', 80000, '[{"barang_id":15,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 11:11:22');
CALL sp_catat_penjualan(1, 3, 'tunai', 155000, '[{"barang_id":15,"jumlah":1},{"barang_id":5,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 11:18:21');
CALL sp_catat_penjualan(1, 3, 'tunai', 50000, '[{"barang_id":2,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 11:20:37');
CALL sp_catat_penjualan(1, 3, 'tunai', 200000, '[{"barang_id":4,"jumlah":10},{"barang_id":11,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 11:46:29');
CALL sp_catat_penjualan(1, 3, 'tunai', 220000, '[{"barang_id":2,"jumlah":2},{"barang_id":12,"jumlah":1},{"barang_id":1,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 12:00:57');
CALL sp_catat_penjualan(1, 3, 'tunai', 700000, '[{"barang_id":4,"jumlah":24},{"barang_id":1,"jumlah":2},{"barang_id":3,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 12:45:40');
CALL sp_catat_penjualan(1, 3, 'tunai', 175000, '[{"barang_id":7,"jumlah":10},{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 12:51:48');
CALL sp_catat_penjualan(1, 3, 'tunai', 50000, '[{"barang_id":9,"jumlah":1},{"barang_id":12,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 12:58:06');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":9,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 13:33:24');
CALL sp_catat_penjualan(1, 3, 'tunai', 100000, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 13:46:18');
CALL sp_catat_penjualan(1, 3, 'tunai', 505000, '[{"barang_id":14,"jumlah":2},{"barang_id":1,"jumlah":4},{"barang_id":3,"jumlah":12},{"barang_id":2,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 15:04:11');
CALL sp_catat_penjualan(1, 3, 'tunai', 100000, '[{"barang_id":9,"jumlah":3},{"barang_id":7,"jumlah":2},{"barang_id":2,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 15:18:26');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":7,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 15:31:57');
CALL sp_catat_penjualan(1, 3, 'tunai', 280000, '[{"barang_id":15,"jumlah":3},{"barang_id":13,"jumlah":24},{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 15:40:33');
CALL sp_catat_penjualan(1, 3, 'tunai', 120000, '[{"barang_id":1,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 15:58:00');
INSERT INTO penyesuaian (toko_id, barang_id, dicatat_oleh, jenis, jumlah, perubahan, keterangan, waktu, created_at, updated_at)
VALUES (1, 7, 4, 'hitung_ulang', 161, 0, 'Hitung fisik gudang', '2026-12-04 15:58:00', NOW(), NOW());
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-04 21:00:00');
CALL sp_simpan_rekap('2026-12-04');  -- yang dikerjakan event ev_rekap_harian setiap malam

-- ---- 2026-12-05 (Sabtu) ----
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 04:36:07');
CALL sp_catat_penjualan(1, 2, 'tunai', 550000, '[{"barang_id":5,"jumlah":2},{"barang_id":2,"jumlah":25},{"barang_id":8,"jumlah":40}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 04:51:33');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":6,"jumlah":2},{"barang_id":14,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 05:12:44');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":2,"jumlah":3},{"barang_id":4,"jumlah":48},{"barang_id":8,"jumlah":40}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 05:15:39');
CALL sp_catat_penjualan(1, 2, 'tunai', 40000, '[{"barang_id":7,"jumlah":2},{"barang_id":13,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 05:19:39');
CALL sp_catat_penjualan(1, 2, 'tunai', 70000, '[{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 05:30:00');
INSERT INTO pesanan (toko_id, kode, nama_pelanggan, no_hp, cara_terima, alamat_antar, catatan, status, total, created_at, updated_at)
VALUES (1, 'PSN-6L2R', 'Warung Makan Sederhana', '081200000107', 'antar', 'Jl. Pasar Tuah Sarumpun No. 3', 'Butuh sebelum jam 10', 'baru', 430500, NOW(), NOW());
SET @p7 = LAST_INSERT_ID();
INSERT INTO item_pesanan (pesanan_id, barang_id, jumlah, harga_satuan, subtotal) VALUES
  (@p7, 1, 4, 58000, 232000),
  (@p7, 7, 10, 14000, 140000),
  (@p7, 5, 3, 19500, 58500);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 05:32:30');
CALL sp_catat_penjualan(1, 2, 'tunai', 350000, '[{"barang_id":2,"jumlah":25}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 05:44:35');
CALL sp_catat_penjualan(1, 2, 'tunai', 190000, '[{"barang_id":4,"jumlah":12},{"barang_id":6,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 05:50:00');
INSERT INTO kiriman (toko_id, pemasok_id, dikirim_oleh, nomor_surat_jalan, tanggal_kirim, catatan, status, created_at, updated_at)
VALUES (1, 1, 5, 'SJ-TLR-0512', '2026-12-05', 'Telur untuk akhir pekan', 'dikirim', NOW(), NOW());
SET @k4 = LAST_INSERT_ID();
INSERT INTO item_kiriman (kiriman_id, barang_id, jumlah, harga_pemasok, created_at, updated_at) VALUES
  (@k4, 1, 10, 810000, NOW(), NOW());
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 05:50:00');
UPDATE pesanan SET status = 'diproses', ditangani_oleh = 2, updated_at = NOW() WHERE id = @p7;
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 06:16:50');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":3,"jumlah":24},{"barang_id":2,"jumlah":2},{"barang_id":9,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 06:19:41');
CALL sp_catat_penjualan(1, 2, 'tunai', 270000, '[{"barang_id":4,"jumlah":5},{"barang_id":3,"jumlah":3},{"barang_id":1,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 06:39:54');
CALL sp_catat_penjualan(1, 2, 'tunai', 475000, '[{"barang_id":2,"jumlah":5},{"barang_id":15,"jumlah":1},{"barang_id":1,"jumlah":5},{"barang_id":8,"jumlah":20}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 06:42:31');
CALL sp_catat_penjualan(1, 2, 'tunai', 200000, '[{"barang_id":1,"jumlah":2},{"barang_id":11,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 06:58:33');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":5,"jumlah":2},{"barang_id":13,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 07:02:11');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":10,"jumlah":5},{"barang_id":2,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 07:06:58');
CALL sp_catat_penjualan(1, 2, 'tunai', 250000, '[{"barang_id":3,"jumlah":3},{"barang_id":2,"jumlah":5},{"barang_id":15,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 07:13:04');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":9,"jumlah":1},{"barang_id":11,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 07:16:43');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":9,"jumlah":2},{"barang_id":12,"jumlah":3},{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 07:33:58');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":2,"jumlah":1},{"barang_id":6,"jumlah":10},{"barang_id":10,"jumlah":3},{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 07:34:00');
CALL sp_catat_penjualan(1, 2, 'tunai', 40000, '[{"barang_id":4,"jumlah":2},{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 08:14:54');
CALL sp_catat_penjualan(1, 2, 'tunai', 240000, '[{"barang_id":1,"jumlah":4}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 08:15:48');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":5,"jumlah":3},{"barang_id":13,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 08:31:17');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 08:31:58');
CALL sp_catat_penjualan(1, 2, 'tunai', 70000, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 08:33:17');
CALL sp_catat_penjualan(1, 2, 'tunai', 95000, '[{"barang_id":12,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 08:36:58');
CALL sp_catat_penjualan(1, 2, 'tunai', 200000, '[{"barang_id":1,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 08:57:02');
CALL sp_catat_penjualan(1, 2, 'tunai', 45000, '[{"barang_id":11,"jumlah":1},{"barang_id":14,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 09:16:42');
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":6,"jumlah":5},{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 09:29:32');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":7,"jumlah":5},{"barang_id":2,"jumlah":2},{"barang_id":6,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 09:50:05');
CALL sp_catat_penjualan(1, 2, 'transfer', NULL, '[{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 09:58:32');
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":7,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 10:11:08');
CALL sp_catat_penjualan(1, 3, 'tunai', 30000, '[{"barang_id":14,"jumlah":2},{"barang_id":5,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 10:18:25');
CALL sp_catat_penjualan(1, 3, 'tunai', 35000, '[{"barang_id":3,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 10:25:23');
CALL sp_catat_penjualan(1, 3, 'tunai', 170000, '[{"barang_id":15,"jumlah":2},{"barang_id":10,"jumlah":2},{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 10:50:30');
CALL sp_catat_penjualan(1, 3, 'tunai', 130000, '[{"barang_id":3,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 11:10:06');
CALL sp_catat_penjualan(1, 3, 'tunai', 30000, '[{"barang_id":11,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 11:11:59');
CALL sp_catat_penjualan(1, 3, 'tunai', 235000, '[{"barang_id":1,"jumlah":4}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 11:15:00');
INSERT INTO pesanan (toko_id, kode, nama_pelanggan, no_hp, cara_terima, alamat_antar, catatan, status, total, created_at, updated_at)
VALUES (1, 'PSN-4N8V', 'Bu Yanti', '081200000108', 'ambil', NULL, NULL, 'baru', 53000, NOW(), NOW());
SET @p8 = LAST_INSERT_ID();
INSERT INTO item_pesanan (pesanan_id, barang_id, jumlah, harga_satuan, subtotal) VALUES
  (@p8, 8, 10, 3800, 38000),
  (@p8, 14, 5, 3000, 15000);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 11:22:04');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":1,"jumlah":2},{"barang_id":2,"jumlah":5},{"barang_id":15,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 11:26:13');
CALL sp_catat_penjualan(1, 3, 'tunai', 270000, '[{"barang_id":1,"jumlah":1},{"barang_id":2,"jumlah":3},{"barang_id":11,"jumlah":2},{"barang_id":10,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 11:32:09');
CALL sp_catat_penjualan(1, 3, 'tunai', 70000, '[{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 11:32:24');
CALL sp_catat_penjualan(1, 3, 'tunai', 80000, '[{"barang_id":15,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 11:34:33');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":2,"jumlah":25},{"barang_id":12,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 11:48:51');
CALL sp_catat_penjualan(1, 3, 'tunai', 20000, '[{"barang_id":14,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 12:09:18');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":8,"jumlah":10}]', @pid);
SET @batal5 = @pid;  -- disimpan untuk contoh pembatalan di bawah
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 12:18:43');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":2,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 12:33:31');
CALL sp_catat_penjualan(1, 3, 'tunai', 650000, '[{"barang_id":1,"jumlah":10},{"barang_id":10,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 12:34:07');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":3,"jumlah":24}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 12:43:10');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":4,"jumlah":10},{"barang_id":6,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 12:43:30');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":11,"jumlah":6},{"barang_id":13,"jumlah":2},{"barang_id":8,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 12:44:33');
CALL sp_catat_penjualan(1, 3, 'tunai', 180000, '[{"barang_id":10,"jumlah":5},{"barang_id":2,"jumlah":3},{"barang_id":7,"jumlah":5}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 12:49:43');
CALL sp_catat_penjualan(1, 3, 'tunai', 100000, '[{"barang_id":5,"jumlah":3}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 12:50:03');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":15,"jumlah":5},{"barang_id":3,"jumlah":1}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 13:06:10');
CALL sp_catat_penjualan(1, 3, 'tunai', 250000, '[{"barang_id":9,"jumlah":3},{"barang_id":4,"jumlah":14}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 13:06:18');
CALL sp_batalkan_penjualan(@batal5, 3);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 13:15:55');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":3,"jumlah":12},{"barang_id":8,"jumlah":20}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 13:32:09');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":3,"jumlah":24},{"barang_id":8,"jumlah":10}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 14:28:30');
CALL sp_catat_penjualan(1, 3, 'tunai', 550000, '[{"barang_id":2,"jumlah":25},{"barang_id":6,"jumlah":10},{"barang_id":3,"jumlah":2}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 14:33:11');
CALL sp_catat_penjualan(1, 3, 'transfer', NULL, '[{"barang_id":11,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 14:57:47');
CALL sp_catat_penjualan(1, 3, 'tunai', 200000, '[{"barang_id":14,"jumlah":10},{"barang_id":8,"jumlah":5},{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 15:27:52');
CALL sp_catat_penjualan(1, 3, 'qris', NULL, '[{"barang_id":3,"jumlah":2},{"barang_id":1,"jumlah":5},{"barang_id":13,"jumlah":12}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 15:29:41');
CALL sp_catat_penjualan(1, 3, 'tunai', 380000, '[{"barang_id":2,"jumlah":25},{"barang_id":13,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 15:48:20');
CALL sp_catat_penjualan(1, 3, 'tunai', 135000, '[{"barang_id":15,"jumlah":1},{"barang_id":12,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 15:49:27');
CALL sp_catat_penjualan(1, 3, 'tunai', 270000, '[{"barang_id":2,"jumlah":1},{"barang_id":1,"jumlah":3},{"barang_id":9,"jumlah":1},{"barang_id":3,"jumlah":6}]', @pid);
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 15:50:00');
INSERT INTO penyesuaian (toko_id, barang_id, dicatat_oleh, jenis, jumlah, perubahan, keterangan, waktu, created_at, updated_at)
VALUES (1, 13, 4, 'rusak', 6, 0, 'Kemasan air rusak', '2026-12-05 15:50:00', NOW(), NOW());
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-05 21:00:00');
CALL sp_simpan_rekap('2026-12-05');  -- yang dikerjakan event ev_rekap_harian setiap malam

SET TIMESTAMP = DEFAULT;


-- =====================================================================
-- BAGIAN 7. VIEW
-- =====================================================================
-- =====================================================================
-- MATERI 7. VIEW  (laporan yang sering diminta pemilik toko)
-- =====================================================================

-- Laporan 1. Daftar penjualan lengkap dengan kasir, metode bayar, dan kembalian.
CREATE VIEW v_laporan_penjualan AS
SELECT p.id            AS id_penjualan,
       p.waktu,
       t.nama          AS toko,
       u.nama          AS kasir,
       p.metode_bayar,
       COUNT(ip.id)    AS jumlah_jenis_barang,
       p.total,
       p.uang_diterima,
       IF(p.metode_bayar = 'tunai', fn_kembalian(p.uang_diterima, p.total), 0) AS kembalian,
       p.status
  FROM penjualan p
  JOIN toko t     ON t.id = p.toko_id
  JOIN pengguna u ON u.id = p.dicatat_oleh
  LEFT JOIN item_penjualan ip ON ip.penjualan_id = p.id
 GROUP BY p.id, p.waktu, t.nama, u.nama, p.metode_bayar, p.total, p.uang_diterima, p.status;

-- Laporan 2. Rekap penjualan per hari: jumlah transaksi, total, rata-rata, transaksi terbesar.
CREATE VIEW v_rekap_harian AS
SELECT p.toko_id,
       DATE(p.waktu)                  AS tanggal,
       COUNT(*)                       AS jumlah_transaksi,
       SUM(p.total)                   AS total_penjualan,
       ROUND(AVG(p.total))            AS rata_rata_transaksi,
       MAX(p.total)                   AS transaksi_terbesar
  FROM penjualan p
 WHERE p.status = 'tersimpan'
 GROUP BY p.toko_id, DATE(p.waktu);

-- Laporan 3. Barang paling laris (hanya penjualan yang tidak dibatalkan).
CREATE VIEW v_barang_terlaris AS
SELECT b.id                           AS id_barang,
       b.nama,
       k.nama                         AS kategori,
       s.nama                         AS satuan_jual,
       SUM(ip.jumlah)                 AS jumlah_terjual,
       COUNT(DISTINCT ip.penjualan_id) AS kali_dibeli,
       SUM(ip.subtotal)               AS omzet
  FROM item_penjualan ip
  JOIN penjualan p ON p.id = ip.penjualan_id AND p.status = 'tersimpan'
  JOIN barang b    ON b.id = ip.barang_id
  JOIN kategori k  ON k.id = b.kategori_id
  JOIN satuan s    ON s.id = b.satuan_jual_id
 GROUP BY b.id, b.nama, k.nama, s.nama;

-- Sisa stok semua barang beserta statusnya (tanpa harga beli).
CREATE VIEW v_stok_barang AS
SELECT b.id                           AS id_barang,
       b.toko_id,
       b.nama,
       k.nama                         AS kategori,
       b.stok_jual,
       sj.nama                        AS satuan_jual,
       ROUND(b.stok_jual / b.isi_per_satuan_beli, 1) AS sisa_satuan_beli,
       sb.nama                        AS satuan_beli,
       b.batas_pesan,
       -- COLLATE eksplisit agar kolom ini bisa dibandingkan dengan teks dari sesi mana pun
       fn_status_stok(b.stok_jual, b.batas_pesan, b.isi_per_satuan_beli) COLLATE utf8mb4_unicode_ci AS status_stok,
       b.harga_jual,
       pm.nama                        AS pemasok
  FROM barang b
  JOIN kategori k ON k.id = b.kategori_id
  JOIN satuan sj  ON sj.id = b.satuan_jual_id
  JOIN satuan sb  ON sb.id = b.satuan_beli_id
  LEFT JOIN pemasok pm ON pm.id = b.pemasok_id
 WHERE b.deleted_at IS NULL;

-- Laporan 4. Barang yang perlu dipesan (status Menipis atau Habis).
CREATE VIEW v_stok_menipis AS
SELECT id_barang, toko_id, nama, kategori, stok_jual, satuan_jual,
       sisa_satuan_beli, satuan_beli, batas_pesan, status_stok, pemasok
  FROM v_stok_barang
 WHERE status_stok IN ('Menipis', 'Habis');

-- Laporan 5. Belanja ke setiap pemasok.
CREATE VIEW v_belanja_pemasok AS
SELECT pm.id                          AS id_pemasok,
       pm.nama                        AS pemasok,
       COUNT(nm.id)                   AS jumlah_nota,
       COALESCE(SUM(nm.total), 0)     AS total_belanja,
       MAX(nm.tanggal)                AS nota_terakhir
  FROM pemasok pm
  LEFT JOIN nota_masuk nm ON nm.pemasok_id = pm.id
 WHERE pm.deleted_at IS NULL
 GROUP BY pm.id, pm.nama;

-- Laporan 6. Penjualan menurut metode pembayaran.
CREATE VIEW v_penjualan_per_metode AS
SELECT p.toko_id,
       p.metode_bayar,
       COUNT(*)                       AS jumlah_transaksi,
       SUM(p.total)                   AS total_penjualan,
       ROUND(AVG(p.total))            AS rata_rata_transaksi,
       ROUND(100 * SUM(p.total) / (SELECT SUM(total) FROM penjualan WHERE status = 'tersimpan'), 1) AS persen_omzet
  FROM penjualan p
 WHERE p.status = 'tersimpan'
 GROUP BY p.toko_id, p.metode_bayar;

-- Laporan 7. Estimasi laba kotor per barang, dihitung dari harga beli terakhir
-- (kolom tambahan hasil pengembangan). Hanya perkiraan, bukan laba bersih.
CREATE VIEW v_estimasi_laba_barang AS
SELECT b.id                           AS id_barang,
       b.nama,
       SUM(ip.jumlah)                 AS jumlah_terjual,
       SUM(ip.subtotal)               AS omzet,
       ROUND(SUM(ip.jumlah * b.harga_beli_terakhir)) AS estimasi_modal,
       SUM(ip.subtotal) - ROUND(SUM(ip.jumlah * b.harga_beli_terakhir)) AS estimasi_laba_kotor
  FROM item_penjualan ip
  JOIN penjualan p ON p.id = ip.penjualan_id AND p.status = 'tersimpan'
  JOIN barang b    ON b.id = ip.barang_id
 GROUP BY b.id, b.nama, b.harga_beli_terakhir;

-- Kiriman dari pemasok beserta status dan nilainya.
CREATE VIEW v_kiriman_pemasok AS
SELECT ki.id                          AS id_kiriman,
       ki.nomor_surat_jalan,
       pm.nama                        AS pemasok,
       ki.tanggal_kirim,
       ki.status,
       COUNT(ik.id)                   AS jumlah_jenis_barang,
       SUM(ik.jumlah * ik.harga_pemasok) AS nilai_kiriman,
       ki.alasan_tolak
  FROM kiriman ki
  JOIN pemasok pm ON pm.id = ki.pemasok_id
  JOIN item_kiriman ik ON ik.kiriman_id = ki.id
 GROUP BY ki.id, ki.nomor_surat_jalan, pm.nama, ki.tanggal_kirim, ki.status, ki.alasan_tolak;


-- =====================================================================
-- BAGIAN 8. INDEX
-- =====================================================================
-- =====================================================================
-- MATERI 8. INDEX
-- Indeks bawaan SMITH (primary key, foreign key, toko_id+waktu, toko_id+nama, fulltext pengetahuan)
-- sudah ada. Indeks di bawah ditambahkan untuk kebutuhan pencarian baru.
-- =====================================================================

-- Mencari penjualan yang dibatalkan, atau penjualan menurut status dalam rentang waktu.
CREATE INDEX idx_penjualan_status_waktu ON penjualan (status, waktu);

-- Pelanggan mengecek pesanannya lewat nomor HP, sebelumnya tanpa indeks.
CREATE INDEX idx_pesanan_no_hp ON pesanan (no_hp);

-- Laporan pergerakan stok menurut jenis (terjual, masuk, rusak, dan seterusnya).
CREATE INDEX idx_riwayat_jenis_waktu ON riwayat_stok (jenis, waktu);

-- Belanja per pemasok menurut tanggal nota.
CREATE INDEX idx_nota_masuk_pemasok_tanggal ON nota_masuk (pemasok_id, tanggal);

-- Daftar kiriman yang menunggu diterima.
CREATE INDEX idx_kiriman_status_tanggal ON kiriman (status, tanggal_kirim);


-- =====================================================================
-- BAGIAN 9. EVENT
-- =====================================================================
-- =====================================================================
-- MATERI 12. EVENT  (proses terjadwal)
-- Penjadwal event harus aktif. Pada MySQL 8 nilai bawaannya ON.
-- =====================================================================
SET GLOBAL event_scheduler = ON;

DELIMITER //

-- Setiap hari pukul 21.00 (toko tutup 16.00): simpan rekap penjualan hari itu ke rekap_harian.
-- Bila file ini dijalankan setelah pukul 21.00, jadwal pertama jatuh besok malam.
CREATE EVENT ev_rekap_harian
ON SCHEDULE EVERY 1 DAY
STARTS (TIMESTAMP(CURRENT_DATE, '21:00:00') + INTERVAL IF(CURRENT_TIME() > '21:00:00', 1, 0) DAY)
COMMENT 'Rekap penjualan harian pukul 21.00'
DO
BEGIN
  CALL sp_simpan_rekap(CURRENT_DATE);
END//

-- Setiap minggu: hapus pemberitahuan yang sudah dibaca lebih dari 30 hari.
CREATE EVENT ev_bersihkan_pemberitahuan
ON SCHEDULE EVERY 1 WEEK
STARTS (TIMESTAMP(CURRENT_DATE, '22:00:00') + INTERVAL IF(CURRENT_TIME() > '22:00:00', 1, 0) DAY)
COMMENT 'Membersihkan pemberitahuan lama yang sudah dibaca'
DO
BEGIN
  DELETE FROM pemberitahuan
   WHERE dibaca_pada IS NOT NULL
     AND dibaca_pada < NOW() - INTERVAL 30 DAY;
END//

DELIMITER ;


-- =====================================================================
-- BAGIAN 10. HAK AKSES
-- =====================================================================
-- =====================================================================
-- MATERI 14. HAK AKSES PENGGUNA  (CREATE USER dan GRANT)
-- Kata sandi di bawah hanya contoh untuk tugas. Ganti bila dipakai sungguhan.
-- Trigger dan procedure berjalan dengan hak pembuatnya (DEFINER), sehingga kasir
-- tidak perlu hak UPDATE pada tabel barang agar stok tetap berkurang.
-- =====================================================================
DROP USER IF EXISTS 'pemilik_smith'@'localhost';
DROP USER IF EXISTS 'kasir_smith'@'localhost';
DROP USER IF EXISTS 'pemasok_smith'@'localhost';

CREATE USER 'pemilik_smith'@'localhost' IDENTIFIED BY 'Pemilik#Smith2026';
CREATE USER 'kasir_smith'@'localhost'   IDENTIFIED BY 'Kasir#Smith2026';
CREATE USER 'pemasok_smith'@'localhost' IDENTIFIED BY 'Pemasok#Smith2026';

-- Pemilik: mengelola isi data dan menjalankan procedure, tetapi tidak boleh mengubah struktur.
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW
   ON db_smith.* TO 'pemilik_smith'@'localhost';

-- Kasir: melihat sisa stok (tanpa harga beli), mencatat penjualan, membaca pesanan online dan catatan toko.
GRANT SELECT ON db_smith.v_stok_barang  TO 'kasir_smith'@'localhost';
GRANT SELECT ON db_smith.pesanan        TO 'kasir_smith'@'localhost';
GRANT SELECT ON db_smith.item_pesanan   TO 'kasir_smith'@'localhost';
GRANT SELECT ON db_smith.pengetahuan    TO 'kasir_smith'@'localhost';
GRANT SELECT, INSERT ON db_smith.penjualan      TO 'kasir_smith'@'localhost';
GRANT SELECT, INSERT ON db_smith.item_penjualan TO 'kasir_smith'@'localhost';
GRANT EXECUTE ON PROCEDURE db_smith.sp_catat_penjualan    TO 'kasir_smith'@'localhost';
GRANT EXECUTE ON PROCEDURE db_smith.sp_batalkan_penjualan TO 'kasir_smith'@'localhost';

-- Pemasok: melihat barang yang perlu dipesan, membuat kiriman, dan menandai pemberitahuan sudah dibaca.
GRANT SELECT ON db_smith.v_stok_menipis TO 'pemasok_smith'@'localhost';
GRANT SELECT ON db_smith.v_kiriman_pemasok TO 'pemasok_smith'@'localhost';
GRANT SELECT, INSERT ON db_smith.kiriman      TO 'pemasok_smith'@'localhost';
GRANT SELECT, INSERT ON db_smith.item_kiriman TO 'pemasok_smith'@'localhost';
GRANT SELECT ON db_smith.pemberitahuan        TO 'pemasok_smith'@'localhost';
GRANT UPDATE (dibaca_pada) ON db_smith.pemberitahuan TO 'pemasok_smith'@'localhost';

FLUSH PRIVILEGES;

-- Melihat hak setiap akun:
-- SHOW GRANTS FOR 'kasir_smith'@'localhost';


-- =====================================================================
-- BAGIAN 11. MATERI 15. BACKUP DAN RESTORE
-- Dikerjakan lewat HeidiSQL, langkahnya ada di laporan dan file pengujian.
-- Perintah setara di terminal:
--   mysqldump -u root -p --routines --triggers --events db_smith > db_smith_backup.sql
--   mysql -u root -p -e "CREATE DATABASE db_smith_pulih"
--   mysql -u root -p db_smith_pulih < db_smith_backup.sql
-- =====================================================================

-- Ringkasan isi database setelah file ini selesai dijalankan
SELECT 'toko' AS tabel, COUNT(*) AS jumlah_baris FROM toko
UNION ALL SELECT 'pemasok', COUNT(*) FROM pemasok
UNION ALL SELECT 'pengguna', COUNT(*) FROM pengguna
UNION ALL SELECT 'barang', COUNT(*) FROM barang
UNION ALL SELECT 'penjualan', COUNT(*) FROM penjualan
UNION ALL SELECT 'item_penjualan', COUNT(*) FROM item_penjualan
UNION ALL SELECT 'nota_masuk', COUNT(*) FROM nota_masuk
UNION ALL SELECT 'kiriman', COUNT(*) FROM kiriman
UNION ALL SELECT 'pesanan', COUNT(*) FROM pesanan
UNION ALL SELECT 'riwayat_stok', COUNT(*) FROM riwayat_stok
UNION ALL SELECT 'pemberitahuan', COUNT(*) FROM pemberitahuan
UNION ALL SELECT 'rekap_harian', COUNT(*) FROM rekap_harian;
