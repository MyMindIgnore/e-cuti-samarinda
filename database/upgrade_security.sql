-- e-CUTI: rate-limit login. Aman dijalankan ulang.
-- Tabel hanya menyimpan hash kombinasi IP+username dan waktu; tidak menyimpan alamat IP/nama pengguna mentah.
CREATE TABLE IF NOT EXISTS login_attempts (
  id          BIGINT AUTO_INCREMENT PRIMARY KEY,
  keyHash     CHAR(64) NOT NULL,
  attemptedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_key_time (keyHash, attemptedAt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
