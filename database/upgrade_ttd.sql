-- ============================================================
-- e-CUTI PA Samarinda — Migrasi Tanda Tangan Digital Pimpinan
-- Jalankan SEKALI pada database yang sudah ada (aman diulang):
--   mysql -u root ecuti < database/upgrade_ttd.sql
-- Database baru cukup memakai database/schema.sql (sudah mencakup ini).
-- ============================================================

-- 1. Kolom akun login di tabel pimpinan
ALTER TABLE `pimpinan`
  ADD COLUMN IF NOT EXISTS `userId` INT NULL AFTER `nip`;

-- 2. Kolom relasi atasan yang dipilih pegawai di tabel leave_requests
ALTER TABLE `leave_requests`
  ADD COLUMN IF NOT EXISTS `pimpinanId` INT NULL AFTER `atasanJabatan`;

-- 3. Tabel tanda tangan digital
CREATE TABLE IF NOT EXISTS `signatures` (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  leaveRequestId INT NOT NULL,
  pimpinanId     INT NOT NULL,
  peran          VARCHAR(20) NOT NULL COMMENT 'ATASAN | KETUA',
  imagePath      VARCHAR(255) NOT NULL,
  createdAt      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sign (leaveRequestId, peran),
  INDEX idx_sig_pimpinan (pimpinanId),
  CONSTRAINT fk_sig_request FOREIGN KEY (leaveRequestId) REFERENCES leave_requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_sig_pimpinan FOREIGN KEY (pimpinanId) REFERENCES pimpinan (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Index + FK tambahan (dibuat hanya bila belum ada)
SET @ada_idx_lr := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'leave_requests' AND INDEX_NAME = 'idx_lr_pimpinan');
SET @sql := IF(@ada_idx_lr = 0,
  'ALTER TABLE `leave_requests` ADD INDEX idx_lr_pimpinan (pimpinanId)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ada_fk_lr := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'leave_requests' AND CONSTRAINT_NAME = 'fk_lr_pimpinan');
SET @sql := IF(@ada_fk_lr = 0,
  'ALTER TABLE `leave_requests` ADD CONSTRAINT fk_lr_pimpinan FOREIGN KEY (pimpinanId) REFERENCES pimpinan (id) ON DELETE SET NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ada_uq_pu := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pimpinan' AND INDEX_NAME = 'uq_pimpinan_user');
SET @sql := IF(@ada_uq_pu = 0,
  'ALTER TABLE `pimpinan` ADD UNIQUE KEY uq_pimpinan_user (userId)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ada_fk_pu := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'pimpinan' AND CONSTRAINT_NAME = 'fk_pimpinan_user');
SET @sql := IF(@ada_fk_pu = 0,
  'ALTER TABLE `pimpinan` ADD CONSTRAINT fk_pimpinan_user FOREIGN KEY (userId) REFERENCES users (id) ON DELETE SET NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5. Atasan langsung default per pegawai (dipakai pre-isi form ajukan cuti)
ALTER TABLE `employees`
  ADD COLUMN IF NOT EXISTS `atasanPimpinanId` INT NULL AFTER `alamat`;

SET @ada_idx_emp := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND INDEX_NAME = 'idx_emp_atasan');
SET @sql := IF(@ada_idx_emp = 0,
  'ALTER TABLE `employees` ADD INDEX idx_emp_atasan (atasanPimpinanId)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ada_fk_emp := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND CONSTRAINT_NAME = 'fk_emp_atasan');
SET @sql := IF(@ada_fk_emp = 0,
  'ALTER TABLE `employees` ADD CONSTRAINT fk_emp_atasan FOREIGN KEY (atasanPimpinanId) REFERENCES pimpinan (id) ON DELETE SET NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 6. Backfill (aman diulang): atasan default Fandi -> Hesty (slot urutan 5, Panitera Muda Hukum),
--    lalu pengajuan lama tanpa pimpinan diisi dari atasan default pegawainya.
UPDATE `employees` e
  JOIN (SELECT id FROM `pimpinan` WHERE urutan = 5 LIMIT 1) p
  SET e.atasanPimpinanId = p.id
  WHERE e.atasanPimpinanId IS NULL AND e.nama LIKE 'Fandi%';

UPDATE `leave_requests` r
  JOIN `employees` e ON e.id = r.employeeId
  JOIN `pimpinan` p ON p.id = e.atasanPimpinanId
  SET r.pimpinanId = p.id,
      r.atasanNama = p.nama,
      r.atasanNip = p.nip,
      r.atasanJabatan = p.jabatan
  WHERE r.pimpinanId IS NULL AND e.atasanPimpinanId IS NOT NULL;

-- 7. TTD pegawai: pimpinanId boleh NULL (peran PEGAWAI tidak terikat pimpinan)
ALTER TABLE `signatures`
  MODIFY COLUMN `pimpinanId` INT NULL;
