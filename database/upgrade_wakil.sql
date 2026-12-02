-- ============================================================
-- e-CUTI PA Samarinda — Migrasi slot Wakil Ketua + jenis PIMPINAN/PEJABAT
-- Jalankan pada database yang sudah ada (aman diulang):
--   mysql -u root ecuti < database/upgrade_wakil.sql
-- Database baru cukup memakai database/schema.sql (sudah mencakup ini).
-- Hasil akhir: 10 slot urut —
--   PIMPINAN  urutan 1..4  : Ketua, Wakil Ketua (KOSONG), Panitera, Sekretaris
--   PEJABAT   urutan 5..10 : Panitera Muda Hukum s/d Kasubbag Perencanaan dan IT
-- ============================================================

-- 1. Kolom jenis kelompok slot
ALTER TABLE `pimpinan`
  ADD COLUMN IF NOT EXISTS `jenis` VARCHAR(20) NOT NULL DEFAULT 'PIMPINAN'
  COMMENT 'PIMPINAN (Ketua, Wakil Ketua, Panitera, Sekretaris) | PEJABAT (Panitera Muda s/d Kasubbag)'
  AFTER `jabatan`;

-- 2. Bebaskan urutan 2 untuk Wakil Ketua: geser slot lama (urutan >= 2) ke ruang +100.
--    Hanya bila slot Wakil Ketua belum ada (dilewati pada pengulangan).
SET @wakil_ada := (SELECT COUNT(*) FROM `pimpinan` WHERE `urutan` = 2 AND `jabatan` = 'Wakil Ketua');
SET @sql := IF(@wakil_ada = 0,
  'UPDATE `pimpinan` SET `urutan` = `urutan` + 100 WHERE `urutan` >= 2', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. Petakan slot lama ke urutan baru berdasarkan jabatan (hanya baris bergeser; aman diulang).
UPDATE `pimpinan` SET `urutan` = 3  WHERE `jabatan` = 'Panitera' AND `urutan` >= 100 ORDER BY `urutan` ASC LIMIT 1;
UPDATE `pimpinan` SET `urutan` = 4  WHERE `jabatan` = 'Sekretaris' AND `urutan` >= 100 ORDER BY `urutan` ASC LIMIT 1;
UPDATE `pimpinan` SET `urutan` = 5  WHERE `jabatan` = 'Panitera Muda Hukum' AND `urutan` >= 100 ORDER BY `urutan` ASC LIMIT 1;
UPDATE `pimpinan` SET `urutan` = 6  WHERE `jabatan` = 'Panitera Muda Permohonan' AND `urutan` >= 100 ORDER BY `urutan` ASC LIMIT 1;
UPDATE `pimpinan` SET `urutan` = 7  WHERE `jabatan` = 'Panitera Muda Gugatan' AND `urutan` >= 100 ORDER BY `urutan` ASC LIMIT 1;
UPDATE `pimpinan` SET `urutan` = 8  WHERE `jabatan` = 'Kasubbag Organisasi dan Tata Laksana' AND `urutan` >= 100 ORDER BY `urutan` ASC LIMIT 1;
UPDATE `pimpinan` SET `urutan` = 9  WHERE `jabatan` = 'Kasubbag Umum dan Keuangan' AND `urutan` >= 100 ORDER BY `urutan` ASC LIMIT 1;
UPDATE `pimpinan` SET `urutan` = 10 WHERE `jabatan` = 'Kasubbag Perencanaan dan IT' AND `urutan` >= 100 ORDER BY `urutan` ASC LIMIT 1;
-- Baris bergeser lain yang tak terpetakan (jabatan berbeda) dikembalikan ke urutan lama + 1.
UPDATE `pimpinan` SET `urutan` = `urutan` - 100 + 1 WHERE `urutan` > 100;

-- 4. Sisipkan slot Wakil Ketua KOSONG di urutan 2 (tanpa nama/NIP/akun; hanya bila belum ada).
INSERT INTO `pimpinan` (`nama`, `nip`, `userId`, `jabatan`, `jenis`, `urutan`, `aktif`, `createdAt`, `updatedAt`)
SELECT '', NULL, NULL, 'Wakil Ketua', 'PIMPINAN', 2, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `pimpinan` WHERE `urutan` = 2);

-- 5. Tetapkan jenis: PIMPINAN = urutan 1..4, PEJABAT = urutan 5 ke atas.
UPDATE `pimpinan` SET `jenis` = 'PIMPINAN' WHERE `urutan` BETWEEN 1 AND 4;
UPDATE `pimpinan` SET `jenis` = 'PEJABAT' WHERE `urutan` >= 5;
