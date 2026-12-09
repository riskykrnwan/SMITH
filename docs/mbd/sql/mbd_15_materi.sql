-- =====================================================================
-- MBD : 15 MATERI DALAM SATU BERKAS (ringkas, berurutan 1 sampai 15)
-- Syarat : db_smith.sql sudah dijalankan. Berkas ini hanya membuat objek
--          berawalan "demo_" / "latihan", lalu membersihkannya di bagian akhir,
--          jadi isi db_smith tidak berubah.
-- Cara   : sorot satu blok lalu tekan F9. Atau jalankan semuanya (File > Run SQL file).
-- =====================================================================

-- =====================================================================
-- 1. DATABASE DAN TABLE (termasuk PRIMARY KEY dan FOREIGN KEY)
-- =====================================================================
DROP DATABASE IF EXISTS latihan_mbd;
CREATE DATABASE latihan_mbd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE latihan_mbd;

CREATE TABLE kategori (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,        -- primary key
  nama VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE barang (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kategori_id INT UNSIGNED NOT NULL,
  nama        VARCHAR(100) NOT NULL,
  harga       INT UNSIGNED NOT NULL DEFAULT 0,
  stok        INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_barang_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id)  -- foreign key
);

SHOW TABLES;
DESCRIBE barang;

-- =====================================================================
-- 2. DDL : CREATE, ALTER, RENAME, TRUNCATE, DROP
-- =====================================================================
ALTER TABLE barang ADD COLUMN satuan VARCHAR(20) NULL AFTER nama;          -- tambah kolom
ALTER TABLE barang MODIFY COLUMN nama VARCHAR(150) NOT NULL;              -- ubah tipe kolom
ALTER TABLE barang RENAME COLUMN satuan TO satuan_jual;                   -- ganti nama kolom
ALTER TABLE barang ADD CONSTRAINT chk_harga CHECK (harga >= 0);           -- tambah constraint
ALTER TABLE barang DROP COLUMN satuan_jual;                               -- hapus kolom
CREATE TABLE sementara (id INT);
RENAME TABLE sementara TO sementara_baru;                                 -- ganti nama tabel
DROP TABLE sementara_baru;                                                -- hapus tabel
SHOW CREATE TABLE barang;

-- =====================================================================
-- 3. DML : INSERT, UPDATE, DELETE
-- =====================================================================
INSERT INTO kategori (nama) VALUES ('Telur'), ('Minyak'), ('Mi');
INSERT INTO barang (kategori_id, nama, harga, stok) VALUES
  (1, 'Telur ayam', 54000, 40),
  (2, 'Minyak goreng 1 L', 19000, 100),
  (3, 'Mi instan goreng', 3800, 200);

UPDATE barang SET harga = 19500 WHERE nama = 'Minyak goreng 1 L';
DELETE FROM barang WHERE nama = 'Mi instan goreng';
SELECT * FROM barang;

-- =====================================================================
-- 4. SELECT : WHERE, BETWEEN, LIKE, IN, ORDER BY, LIMIT, DISTINCT, subquery
-- =====================================================================
USE db_smith;
SELECT nama, harga_jual FROM barang WHERE harga_jual > 15000 ORDER BY harga_jual DESC;
SELECT id, waktu, total FROM penjualan WHERE total BETWEEN 500000 AND 900000 AND status = 'tersimpan' LIMIT 5;
SELECT nama FROM barang WHERE nama LIKE '%renteng%';
SELECT DISTINCT metode_bayar FROM penjualan;
SELECT nama, harga_jual FROM barang WHERE harga_jual > (SELECT AVG(harga_jual) FROM barang);   -- subquery

-- =====================================================================
-- 5. JOIN : INNER JOIN dan LEFT JOIN
-- =====================================================================
SELECT p.id, p.waktu, u.nama AS kasir, p.total
  FROM penjualan p
  JOIN pengguna u ON u.id = p.dicatat_oleh
 ORDER BY p.id DESC LIMIT 5;                                   -- INNER JOIN

SELECT b.nama, k.nama AS kategori, s.nama AS satuan_jual
  FROM barang b
  JOIN kategori k ON k.id = b.kategori_id
  JOIN satuan   s ON s.id = b.satuan_jual_id;                  -- gabung 3 tabel

SELECT b.nama, COUNT(ip.id) AS kali_terjual
  FROM barang b
  LEFT JOIN item_penjualan ip ON ip.barang_id = b.id
 GROUP BY b.id, b.nama ORDER BY kali_terjual;                  -- LEFT JOIN: barang tanpa penjualan tetap tampil

-- =====================================================================
-- 6. AGREGASI : COUNT, SUM, AVG, MIN, MAX, GROUP BY, HAVING
-- =====================================================================
SELECT COUNT(*) AS transaksi, SUM(total) AS omzet, AVG(total) AS rata2, MIN(total) AS terkecil, MAX(total) AS terbesar
  FROM penjualan WHERE status = 'tersimpan';

SELECT metode_bayar, COUNT(*) AS transaksi, SUM(total) AS omzet
  FROM penjualan WHERE status = 'tersimpan'
 GROUP BY metode_bayar;

SELECT DATE(waktu) AS tanggal, SUM(total) AS omzet
  FROM penjualan WHERE status = 'tersimpan'
 GROUP BY DATE(waktu)
HAVING SUM(total) > 10000000;                                  -- HAVING: hari dengan omzet di atas Rp10 juta

-- =====================================================================
-- 7. VIEW
-- =====================================================================
CREATE OR REPLACE VIEW demo_v_omzet_harian AS
SELECT DATE(waktu) AS tanggal, COUNT(*) AS transaksi, SUM(total) AS omzet
  FROM penjualan WHERE status = 'tersimpan'
 GROUP BY DATE(waktu);

SELECT * FROM demo_v_omzet_harian ORDER BY tanggal;
SELECT * FROM v_stok_menipis;                                   -- view bawaan db_smith

-- =====================================================================
-- 8. INDEX
-- =====================================================================
EXPLAIN SELECT * FROM penjualan WHERE metode_bayar = 'qris';    -- sebelum: type ALL
CREATE INDEX idx_demo_metode ON penjualan (metode_bayar);
EXPLAIN SELECT * FROM penjualan WHERE metode_bayar = 'qris';    -- sesudah: key = idx_demo_metode
SHOW INDEX FROM penjualan;
DROP INDEX idx_demo_metode ON penjualan;

-- =====================================================================
-- 9. STORED PROCEDURE
-- =====================================================================
DROP PROCEDURE IF EXISTS demo_sp_barang_terlaris;
DELIMITER //
CREATE PROCEDURE demo_sp_barang_terlaris(IN p_jumlah INT)
BEGIN
  SELECT b.nama, SUM(ip.jumlah) AS terjual, SUM(ip.subtotal) AS omzet
    FROM item_penjualan ip
    JOIN penjualan p ON p.id = ip.penjualan_id AND p.status = 'tersimpan'
    JOIN barang b    ON b.id = ip.barang_id
   GROUP BY b.id, b.nama
   ORDER BY omzet DESC
   LIMIT p_jumlah;
END//
DELIMITER ;
CALL demo_sp_barang_terlaris(3);

-- =====================================================================
-- 10. FUNCTION
-- =====================================================================
DROP FUNCTION IF EXISTS demo_fn_diskon;
DELIMITER //
CREATE FUNCTION demo_fn_diskon(p_total BIGINT, p_persen INT)
RETURNS BIGINT
DETERMINISTIC
BEGIN
  RETURN p_total - (p_total * p_persen / 100);
END//
DELIMITER ;
SELECT demo_fn_diskon(200000, 10) AS total_setelah_diskon;            -- 180000
SELECT fn_status_stok(0, 3, 12) AS stok_0, fn_status_stok(100, 3, 12) AS stok_100;   -- function bawaan db_smith

-- =====================================================================
-- 11. TRIGGER
-- =====================================================================
CREATE TABLE IF NOT EXISTS demo_log_harga (
  id INT AUTO_INCREMENT PRIMARY KEY,
  barang_id BIGINT UNSIGNED, harga_lama BIGINT, harga_baru BIGINT, waktu DATETIME DEFAULT CURRENT_TIMESTAMP
);
DROP TRIGGER IF EXISTS demo_trg_harga_au;
DELIMITER //
CREATE TRIGGER demo_trg_harga_au
AFTER UPDATE ON barang
FOR EACH ROW
BEGIN
  IF NEW.harga_jual <> OLD.harga_jual THEN
    INSERT INTO demo_log_harga (barang_id, harga_lama, harga_baru) VALUES (OLD.id, OLD.harga_jual, NEW.harga_jual);
  END IF;
END//
DELIMITER ;
START TRANSACTION;
  UPDATE barang SET harga_jual = harga_jual + 500 WHERE id = 3;
  SELECT * FROM demo_log_harga;                                        -- 1 baris tercatat otomatis
ROLLBACK;                                                              -- harga barang dikembalikan

-- =====================================================================
-- 12. EVENT
-- =====================================================================
SET GLOBAL event_scheduler = ON;
SELECT @@event_scheduler AS penjadwal_event;
CREATE TABLE IF NOT EXISTS demo_jejak_event (waktu DATETIME);
DROP EVENT IF EXISTS demo_ev_catat;
CREATE EVENT demo_ev_catat
ON SCHEDULE AT CURRENT_TIMESTAMP + INTERVAL 5 SECOND
ON COMPLETION NOT PRESERVE
DO INSERT INTO demo_jejak_event VALUES (NOW());
SELECT SLEEP(7);
SELECT * FROM demo_jejak_event;                                        -- 1 baris dibuat event
SHOW EVENTS FROM db_smith;                                             -- demo_ev_catat sudah hilang, ev_rekap_harian tetap ada

-- =====================================================================
-- 13. TRANSACTION : COMMIT, ROLLBACK, SAVEPOINT
-- =====================================================================
START TRANSACTION;
  UPDATE pemasok SET jadwal_kirim = 'Setiap hari' WHERE id = 3;
  SAVEPOINT titik_1;
  UPDATE pemasok SET jadwal_kirim = 'Setiap hari' WHERE id = 4;
  ROLLBACK TO SAVEPOINT titik_1;                                       -- hanya update ke-2 yang dibatalkan
  SELECT id, nama, jadwal_kirim FROM pemasok;
ROLLBACK;                                                              -- ganti COMMIT bila ingin menyimpan
SELECT id, nama, jadwal_kirim FROM pemasok;                            -- kembali seperti semula

-- =====================================================================
-- 14. HAK AKSES : CREATE USER, GRANT, REVOKE
-- =====================================================================
DROP USER IF EXISTS 'demo_user'@'localhost';
CREATE USER 'demo_user'@'localhost' IDENTIFIED BY 'Demo#12345';
GRANT SELECT ON db_smith.barang TO 'demo_user'@'localhost';
GRANT SELECT, INSERT ON db_smith.kategori TO 'demo_user'@'localhost';
SHOW GRANTS FOR 'demo_user'@'localhost';
REVOKE INSERT ON db_smith.kategori FROM 'demo_user'@'localhost';
SHOW GRANTS FOR 'demo_user'@'localhost';
-- Uji: login sebagai demo_user, SELECT dari barang berhasil, DELETE dari penjualan ditolak (error 1142).

-- =====================================================================
-- 15. BACKUP DAN RESTORE
-- =====================================================================
-- (a) Backup tingkat tabel dengan SQL
CREATE TABLE demo_backup_pemasok AS SELECT * FROM pemasok;
SELECT COUNT(*) AS baris_backup FROM demo_backup_pemasok;
-- (b) Restore tingkat tabel: contoh data hilang lalu dipulihkan
START TRANSACTION;
  DELETE FROM demo_backup_pemasok WHERE id = 4;                        -- simulasi data hilang di tabel salinan
  INSERT INTO demo_backup_pemasok SELECT * FROM pemasok WHERE id = 4;  -- dipulihkan dari tabel asli
  SELECT COUNT(*) AS baris_setelah_restore FROM demo_backup_pemasok;   -- kembali penuh
COMMIT;
-- (c) Backup dan restore seluruh database dijalankan dari terminal, bukan dari editor SQL:
--     mysqldump -u root -p --routines --triggers --events --single-transaction db_smith > db_smith_backup.sql
--     mysql -u root -p -e "CREATE DATABASE db_smith_pulih CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
--     mysql -u root -p db_smith_pulih < db_smith_backup.sql
--     Di HeidiSQL: klik kanan database > Export database as SQL, lalu File > Run SQL file pada database tujuan.

-- =====================================================================
-- BERSIHKAN OBJEK DEMO (db_smith kembali seperti semula)
-- =====================================================================
DROP TRIGGER IF EXISTS demo_trg_harga_au;
DROP FUNCTION IF EXISTS demo_fn_diskon;
DROP PROCEDURE IF EXISTS demo_sp_barang_terlaris;
DROP VIEW IF EXISTS demo_v_omzet_harian;
DROP TABLE IF EXISTS demo_log_harga, demo_jejak_event, demo_backup_pemasok;
DROP USER IF EXISTS 'demo_user'@'localhost';
DROP DATABASE IF EXISTS latihan_mbd;
