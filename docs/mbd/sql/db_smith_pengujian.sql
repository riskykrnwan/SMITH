-- =====================================================================
-- db_smith : SKRIP PENGUJIAN
-- Jalankan setelah db_smith.sql selesai. Sorot satu blok lalu tekan F9 (atau Ctrl+Enter)
-- untuk mengambil tangkapan layar tiap hasil. Teks "Diharapkan" menjelaskan hasil yang benar.
-- Bagian 12 berisi pernyataan yang SENGAJA GAGAL, jalankan satu per satu.
-- =====================================================================
USE db_smith;

-- =====================================================================
-- 1. MATERI 3. DML : INSERT, UPDATE, DELETE
-- =====================================================================
-- INSERT: kategori baru
INSERT INTO kategori (toko_id, nama, created_at, updated_at)
VALUES (1, 'Percobaan', NOW(), NOW());
SELECT * FROM kategori WHERE nama = 'Percobaan';

-- UPDATE: mengganti nama kategori
UPDATE kategori SET nama = 'Perlengkapan dapur', updated_at = NOW() WHERE nama = 'Percobaan';
SELECT * FROM kategori WHERE nama = 'Perlengkapan dapur';

-- DELETE: menghapus kategori yang belum dipakai barang
DELETE FROM kategori WHERE nama = 'Perlengkapan dapur';
SELECT COUNT(*) AS sisa_kategori_percobaan FROM kategori WHERE nama = 'Perlengkapan dapur';   -- Diharapkan: 0

-- =====================================================================
-- 2. MATERI 4. SELECT : WHERE, BETWEEN, ORDER BY, LIKE, IN, LIMIT, DISTINCT, subquery
-- =====================================================================
-- Barang berharga di atas Rp15.000, termahal dulu
SELECT nama, harga_jual FROM barang WHERE harga_jual > 15000 ORDER BY harga_jual DESC;

-- Penjualan 1 sampai 3 Desember dengan total Rp500.000 sampai Rp900.000
SELECT id, waktu, total, metode_bayar
  FROM penjualan
 WHERE waktu BETWEEN '2026-12-01 00:00:00' AND '2026-12-03 23:59:59'
   AND total BETWEEN 500000 AND 900000
   AND status = 'tersimpan'
 ORDER BY total DESC;

-- Pencarian nama barang, pilihan metode, dan nilai unik
SELECT nama, harga_jual FROM barang WHERE nama LIKE '%renteng%';
SELECT id, waktu, total, metode_bayar FROM penjualan WHERE metode_bayar IN ('qris', 'transfer') ORDER BY waktu DESC LIMIT 10;
SELECT DISTINCT metode_bayar FROM penjualan;

-- Subquery: barang yang harganya di atas rata-rata harga semua barang
SELECT nama, harga_jual FROM barang WHERE harga_jual > (SELECT AVG(harga_jual) FROM barang) ORDER BY harga_jual DESC;

-- Pencarian teks pada catatan toko (indeks FULLTEXT)
SELECT judul, kategori FROM pengetahuan WHERE MATCH(judul, isi) AGAINST('pembatalan penjualan' IN NATURAL LANGUAGE MODE);

-- =====================================================================
-- 3. MATERI 5. JOIN : INNER JOIN dan LEFT JOIN
-- =====================================================================
-- INNER JOIN: penjualan beserta nama kasir
SELECT p.id, p.waktu, u.nama AS kasir, p.total
  FROM penjualan p
  INNER JOIN pengguna u ON u.id = p.dicatat_oleh
 ORDER BY p.waktu DESC LIMIT 10;

-- Beberapa tabel: isi penjualan lengkap dengan barang, kategori, dan satuan
SELECT p.id AS penjualan, b.nama AS barang, k.nama AS kategori, ip.jumlah, s.nama AS satuan, ip.harga_satuan, ip.subtotal
  FROM item_penjualan ip
  INNER JOIN penjualan p ON p.id = ip.penjualan_id
  INNER JOIN barang b    ON b.id = ip.barang_id
  INNER JOIN kategori k  ON k.id = b.kategori_id
  INNER JOIN satuan s    ON s.id = b.satuan_jual_id
 WHERE p.id = 1;

-- LEFT JOIN: pemasok dan jumlah kiriman yang pernah dibuatnya (0 bila belum pernah)
SELECT pm.nama AS pemasok, COUNT(ki.id) AS jumlah_kiriman
  FROM pemasok pm
  LEFT JOIN kiriman ki ON ki.pemasok_id = pm.id
 GROUP BY pm.id, pm.nama;

-- LEFT JOIN: barang yang belum pernah terjual
SELECT b.nama
  FROM barang b
  LEFT JOIN item_penjualan ip ON ip.barang_id = b.id
 WHERE ip.id IS NULL;   -- Diharapkan: kosong, semua barang pernah terjual

-- =====================================================================
-- 4. MATERI 6. AGREGASI : SUM, AVG, COUNT, MIN, MAX, GROUP BY, HAVING
-- =====================================================================
-- Ringkasan seluruh penjualan yang tidak dibatalkan
SELECT COUNT(*) AS jumlah_transaksi, SUM(total) AS total_penjualan, ROUND(AVG(total)) AS rata_rata,
       MIN(total) AS terkecil, MAX(total) AS terbesar
  FROM penjualan WHERE status = 'tersimpan';

-- Per kasir
SELECT u.nama AS kasir, COUNT(*) AS jumlah_transaksi, SUM(p.total) AS total_penjualan, ROUND(AVG(p.total)) AS rata_rata
  FROM penjualan p JOIN pengguna u ON u.id = p.dicatat_oleh
 WHERE p.status = 'tersimpan'
 GROUP BY u.id, u.nama;

-- Jam paling ramai
SELECT HOUR(waktu) AS jam, COUNT(*) AS jumlah_transaksi, SUM(total) AS total_penjualan
  FROM penjualan WHERE status = 'tersimpan'
 GROUP BY HOUR(waktu) ORDER BY jumlah_transaksi DESC;

-- HAVING: barang yang terjual lebih dari 100 satuan (penjualan yang dibatalkan tidak dihitung)
SELECT b.nama, SUM(ip.jumlah) AS terjual
  FROM item_penjualan ip
  JOIN penjualan p ON p.id = ip.penjualan_id AND p.status = 'tersimpan'
  JOIN barang b    ON b.id = ip.barang_id
 GROUP BY b.id, b.nama
HAVING SUM(ip.jumlah) > 100
 ORDER BY terjual DESC;

-- =====================================================================
-- 5. MATERI 7. VIEW : tujuh laporan
-- =====================================================================
SELECT * FROM v_laporan_penjualan ORDER BY waktu DESC LIMIT 10;      -- Laporan 1
SELECT * FROM v_rekap_harian ORDER BY tanggal;                        -- Laporan 2
SELECT * FROM v_barang_terlaris ORDER BY omzet DESC LIMIT 10;         -- Laporan 3
SELECT * FROM v_stok_menipis ORDER BY status_stok DESC, nama;         -- Laporan 4
SELECT * FROM v_belanja_pemasok ORDER BY total_belanja DESC;          -- Laporan 5
SELECT * FROM v_penjualan_per_metode;                                 -- Laporan 6
SELECT * FROM v_estimasi_laba_barang ORDER BY estimasi_laba_kotor DESC; -- Laporan 7
SELECT * FROM v_kiriman_pemasok ORDER BY id_kiriman;                  -- tambahan

-- =====================================================================
-- 6. MATERI 8. INDEX : sebelum dan sesudah indeks
-- =====================================================================
SHOW INDEX FROM penjualan;

-- Tanpa indeks: lihat kolom type = ALL dan rows besar
DROP INDEX idx_penjualan_status_waktu ON penjualan;
EXPLAIN SELECT id, waktu, total FROM penjualan WHERE status = 'dibatalkan' AND waktu BETWEEN '2026-11-29' AND '2026-12-06';

-- Dengan indeks: lihat kolom key berisi idx_penjualan_status_waktu dan rows kecil
CREATE INDEX idx_penjualan_status_waktu ON penjualan (status, waktu);
EXPLAIN SELECT id, waktu, total FROM penjualan WHERE status = 'dibatalkan' AND waktu BETWEEN '2026-11-29' AND '2026-12-06';

-- =====================================================================
-- 7. MATERI 10. FUNCTION
-- =====================================================================
SELECT fn_konversi_satuan(5, 12)               AS lima_karton_jadi_botol;      -- 60
SELECT fn_status_stok(0, 3, 12)                AS stok_0,
       fn_status_stok(20, 3, 12)               AS stok_20_batas_36,
       fn_status_stok(36, 3, 12)               AS stok_36_batas_36,
       fn_status_stok(100, 3, 12)              AS stok_100;                   -- Habis, Menipis, Aman, Aman
SELECT fn_kembalian(100000, 87500)             AS kembalian;                   -- 12500
SELECT fn_total_penjualan(1, '2026-12-01')     AS penjualan_1_des,
       fn_total_barang_masuk(1, '2026-12-01')  AS barang_masuk_1_des,
       fn_selisih_uang(1, '2026-12-01')        AS selisih_uang_1_des;

-- =====================================================================
-- 8. MATERI 9. STORED PROCEDURE
-- =====================================================================
-- Rekap periode (hari tanpa transaksi tetap tampil)
CALL sp_rekap_periode(1, '2026-11-29', '2026-12-08');

-- Mencatat penjualan: 10 bungkus mi dan 3 botol air, bayar tunai Rp50.000
SELECT stok_jual AS stok_mi_sebelum FROM barang WHERE id = 8;
CALL sp_catat_penjualan(1, 2, 'tunai', 50000, '[{"barang_id":8,"jumlah":10},{"barang_id":13,"jumlah":3}]', @uji1);
SELECT @uji1 AS id_penjualan_baru;
SELECT * FROM v_laporan_penjualan WHERE id_penjualan = @uji1;
SELECT stok_jual AS stok_mi_sesudah FROM barang WHERE id = 8;                  -- turun 10
SELECT waktu, jenis, perubahan, sisa_setelah, keterangan FROM riwayat_stok WHERE keterangan = CONCAT('Penjualan #', @uji1);

-- =====================================================================
-- 9. MATERI 11. TRIGGER
-- =====================================================================
-- (a) Pembatalan mengembalikan stok
CALL sp_batalkan_penjualan(@uji1, 2);
SELECT id, status, dibatalkan_pada FROM penjualan WHERE id = @uji1;            -- dibatalkan
SELECT stok_jual AS stok_mi_setelah_batal FROM barang WHERE id = 8;            -- kembali seperti semula
SELECT jenis, perubahan, sisa_setelah, keterangan FROM riwayat_stok WHERE keterangan = CONCAT('Pembatalan penjualan #', @uji1);

-- (b) Barang masuk: jumlah_jual, subtotal, stok, dan harga beli terakhir terisi otomatis
SELECT stok_jual, harga_beli_terakhir FROM barang WHERE id = 3;                -- saus sebelum
INSERT INTO nota_masuk (toko_id, pemasok_id, dicatat_oleh, nomor_nota, tanggal, total, created_at, updated_at)
VALUES (1, 3, 4, 'UJI-001', CURDATE(), 215000, NOW(), NOW());
SET @nota_uji = LAST_INSERT_ID();
INSERT INTO item_nota_masuk (nota_masuk_id, barang_id, satuan_id, jumlah, harga_satuan, jumlah_jual, subtotal)
VALUES (@nota_uji, 3, 6, 1, 215000, 0, 0);                                      -- 1 karton saus
SELECT * FROM item_nota_masuk WHERE nota_masuk_id = @nota_uji;                  -- jumlah_jual 24, subtotal 215000
SELECT stok_jual, harga_beli_terakhir FROM barang WHERE id = 3;                -- stok naik 24

-- (c) Penyesuaian stok: barang rusak
INSERT INTO penyesuaian (toko_id, barang_id, dicatat_oleh, jenis, jumlah, perubahan, keterangan, waktu, created_at, updated_at)
VALUES (1, 14, 4, 'rusak', 2, 0, 'Kemasan sobek', NOW(), NOW(), NOW());
SELECT jenis, jumlah, perubahan FROM penyesuaian WHERE barang_id = 14 ORDER BY id DESC LIMIT 1;   -- perubahan -2
SELECT jenis, perubahan, sisa_setelah FROM riwayat_stok WHERE barang_id = 14 ORDER BY id DESC LIMIT 1;

-- (d) Jejak perubahan harga
UPDATE barang SET harga_jual = 11000 WHERE id = 3;
UPDATE barang SET harga_jual = 10500 WHERE id = 3;
SELECT * FROM log_perubahan_harga WHERE barang_id = 3 ORDER BY id;

-- (e) Pemberitahuan otomatis ke pemasok: jual 25 kg bawang merah, sisa turun di bawah batas pesan
SELECT nama, stok_jual, status_stok FROM v_stok_barang WHERE id_barang = 15;     -- Aman
CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":15,"jumlah":25}]', @uji2);
SELECT nama, stok_jual, status_stok FROM v_stok_barang WHERE id_barang = 15;     -- Menipis
SELECT p.id, u.nama_pengguna, p.jenis, p.judul, p.isi
  FROM pemberitahuan p JOIN pengguna u ON u.id = p.pengguna_id
 ORDER BY p.id DESC LIMIT 1;                                                      -- ke akun ud-tepung.mutia

-- (f) Kiriman baru dari pemasok memberi tahu pemilik dan pekerja
INSERT INTO kiriman (toko_id, pemasok_id, dikirim_oleh, nomor_surat_jalan, tanggal_kirim, catatan, status, created_at, updated_at)
VALUES (1, 2, 6, 'SJ-UJI-01', CURDATE(), 'Uji kiriman', 'dikirim', NOW(), NOW());
SET @kir_uji = LAST_INSERT_ID();
INSERT INTO item_kiriman (kiriman_id, barang_id, jumlah, harga_pemasok, created_at, updated_at)
VALUES (@kir_uji, 15, 2, 700000, NOW(), NOW());
SELECT u.nama_pengguna, p.jenis, p.judul FROM pemberitahuan p JOIN pengguna u ON u.id = p.pengguna_id WHERE p.kiriman_id = @kir_uji;
-- Diproses oleh gudang: nota dibuat dan stok bawang naik 40 kg
CALL sp_terima_kiriman(@kir_uji, 4, 0, NULL);
SELECT id, status, nota_masuk_id, diproses_pada FROM kiriman WHERE id = @kir_uji;
SELECT nama, stok_jual, status_stok FROM v_stok_barang WHERE id_barang = 15;     -- kembali Aman

-- =====================================================================
-- 10. MATERI 13. TRANSACTION : COMMIT, ROLLBACK, SAVEPOINT
-- =====================================================================
-- ROLLBACK: penjualan dibatalkan sebelum disimpan permanen, stok kembali
SELECT stok_jual AS stok_gula_awal FROM barang WHERE id = 6;
START TRANSACTION;
  INSERT INTO penjualan (toko_id, dicatat_oleh, waktu, total, metode_bayar, uang_diterima, status, created_at, updated_at)
  VALUES (1, 2, NOW(), 87500, 'tunai', 100000, 'tersimpan', NOW(), NOW());
  INSERT INTO item_penjualan (penjualan_id, barang_id, jumlah, harga_satuan, subtotal)
  VALUES (LAST_INSERT_ID(), 6, 5, 17500, 87500);
  SELECT stok_jual AS stok_gula_di_dalam_transaksi FROM barang WHERE id = 6;     -- turun 5
ROLLBACK;
SELECT stok_jual AS stok_gula_setelah_rollback FROM barang WHERE id = 6;         -- sama dengan awal

-- SAVEPOINT: dua perubahan, yang kedua dibatalkan sebagian
START TRANSACTION;
  UPDATE pemasok SET jadwal_kirim = 'Setiap hari' WHERE id = 3;
  SAVEPOINT setelah_pemasok_3;
  UPDATE pemasok SET jadwal_kirim = 'Setiap hari' WHERE id = 4;
  ROLLBACK TO SAVEPOINT setelah_pemasok_3;
COMMIT;
SELECT id, nama, jadwal_kirim FROM pemasok;                                       -- pemasok 3 berubah, pemasok 4 tidak
UPDATE pemasok SET jadwal_kirim = 'Selasa dan Jumat' WHERE id = 3;               -- kembalikan

-- =====================================================================
-- 11. MATERI 12. EVENT
-- =====================================================================
SHOW EVENTS FROM db_smith;
SELECT @@event_scheduler AS penjadwal_event;                                      -- ON

-- Event contoh yang berjalan 10 detik lagi lalu menghapus dirinya sendiri
DELETE FROM rekap_harian WHERE tanggal = CURDATE();
CREATE EVENT ev_uji_rekap
ON SCHEDULE AT CURRENT_TIMESTAMP + INTERVAL 10 SECOND
ON COMPLETION NOT PRESERVE
DO CALL sp_simpan_rekap(CURDATE());
SELECT SLEEP(13);
SELECT * FROM rekap_harian ORDER BY tanggal DESC LIMIT 3;                         -- baris untuk hari ini muncul
SHOW EVENTS FROM db_smith;                                                        -- ev_uji_rekap sudah hilang

-- =====================================================================
-- 12. UJI PENOLAKAN : setiap pernyataan di bawah DIHARAPKAN GAGAL
--     Jalankan satu per satu (sorot, lalu F9). Hasil error adalah bukti aturan berjalan.
-- =====================================================================
-- E1. Stok tidak cukup (Royco habis). Diharapkan: ERROR 1644 Stok tidak cukup untuk Royco ayam renteng
CALL sp_catat_penjualan(1, 2, 'tunai', 100000, '[{"barang_id":4,"jumlah":5}]', @e1);
SELECT COUNT(*) AS penjualan_tidak_bertambah FROM penjualan WHERE status = 'tersimpan';   -- ROLLBACK: tidak ada penjualan setengah jadi

-- E2. Uang tunai kurang. Diharapkan: ERROR 1644 Uang yang diterima kurang dari total
CALL sp_catat_penjualan(1, 2, 'tunai', 1000, '[{"barang_id":8,"jumlah":10}]', @e2);

-- E3. Membatalkan penjualan dua kali. Diharapkan: ERROR 1644 Penjualan yang sudah dibatalkan tidak bisa diubah lagi
CALL sp_batalkan_penjualan(@uji1, 2);

-- E4. Menghapus penjualan. Diharapkan: ERROR 1644 Penjualan tidak boleh dihapus
DELETE FROM penjualan WHERE id = 1;

-- E5. Kasir membatalkan penjualan milik kasir lain. Diharapkan: ERROR 1644 Pekerja hanya boleh membatalkan penjualannya sendiri...
SELECT id INTO @milik_kasir2 FROM penjualan WHERE dicatat_oleh = 3 AND status = 'tersimpan' LIMIT 1;
CALL sp_batalkan_penjualan(@milik_kasir2, 2);

-- E6. Satuan yang tidak bisa dikonversi (papan untuk saus). Diharapkan: ERROR 1644 Satuan tidak bisa dikonversi...
INSERT INTO item_nota_masuk (nota_masuk_id, barang_id, satuan_id, jumlah, harga_satuan, jumlah_jual, subtotal)
VALUES (@nota_uji, 3, 1, 1, 1000, 0, 0);

-- E7. Retur melebihi stok. Diharapkan: ERROR 1644 Retur atau rusak tidak boleh melebihi stok yang tercatat
INSERT INTO penyesuaian (toko_id, barang_id, dicatat_oleh, jenis, jumlah, perubahan, keterangan, waktu, created_at, updated_at)
VALUES (1, 4, 4, 'retur', 10, 0, 'Uji', NOW(), NOW(), NOW());

-- E8. Harga jual nol. Diharapkan: ERROR 3819 Check constraint 'chk_barang_harga_jual' is violated
UPDATE barang SET harga_jual = 0 WHERE id = 1;

-- E9. Menghapus toko yang masih punya data. Diharapkan: ERROR 1451 Cannot delete or update a parent row (foreign key)
DELETE FROM toko WHERE id = 1;

-- =====================================================================
-- 13. MATERI 14. HAK AKSES
-- Lihat hak tiap akun, lalu uji dari sesi login berbeda (lihat bagian bawah).
-- =====================================================================
SHOW GRANTS FOR 'pemilik_smith'@'localhost';
SHOW GRANTS FOR 'kasir_smith'@'localhost';
SHOW GRANTS FOR 'pemasok_smith'@'localhost';

-- Cara uji: HeidiSQL > Session manager > New > isi User kasir_smith dan kata sandi dari db_smith.sql,
-- database db_smith > Open. Jalankan pernyataan berikut dan catat hasilnya:
--   SELECT nama, stok_jual, status_stok FROM v_stok_barang LIMIT 3;     -- BERHASIL
--   SELECT harga_beli_terakhir FROM barang;                              -- GAGAL: SELECT command denied
--   CALL sp_catat_penjualan(1, 2, 'qris', NULL, '[{"barang_id":8,"jumlah":1}]', @x);  -- BERHASIL
--   DELETE FROM penjualan WHERE id = 1;                                  -- GAGAL: DELETE command denied
--   UPDATE barang SET harga_jual = 1 WHERE id = 1;                       -- GAGAL: UPDATE command denied
--   DROP TABLE penjualan;                                                -- GAGAL: DROP command denied
-- Sebagai pemasok_smith:
--   SELECT * FROM v_stok_menipis;                                        -- BERHASIL
--   SELECT * FROM penjualan;                                             -- GAGAL: SELECT command denied

-- =====================================================================
-- 14. MATERI 15. BACKUP DAN RESTORE
-- Backup  : HeidiSQL > klik kanan db_smith > Export database as SQL.
--           Table(s)=Create, Data=Insert, Output=Single .sql file, nama db_smith_backup.sql.
--           Pada daftar objek, centang juga View, Stored routine, Trigger, dan Event.
-- Restore : buat database kosong db_smith_pulih, pilih database itu,
--           File > Run SQL file > db_smith_backup.sql (hapus baris CREATE DATABASE/USE db_smith
--           bila ada, atau cukup ganti nama database di baris itu menjadi db_smith_pulih).
-- Bukti   : bandingkan jumlah baris dan objek kedua database dengan kueri di bawah.
-- =====================================================================
-- (jalankan setelah db_smith_pulih ada)
-- SELECT (SELECT COUNT(*) FROM db_smith.penjualan) AS penjualan_asli, (SELECT COUNT(*) FROM db_smith_pulih.penjualan) AS penjualan_pulih;
-- SELECT table_schema, COUNT(*) AS jumlah_tabel_dan_view FROM information_schema.tables WHERE table_schema IN ('db_smith','db_smith_pulih') GROUP BY table_schema;
-- SELECT trigger_schema, COUNT(*) AS jumlah_trigger FROM information_schema.triggers WHERE trigger_schema IN ('db_smith','db_smith_pulih') GROUP BY trigger_schema;
-- SELECT routine_schema, COUNT(*) AS jumlah_routine FROM information_schema.routines WHERE routine_schema IN ('db_smith','db_smith_pulih') GROUP BY routine_schema;
