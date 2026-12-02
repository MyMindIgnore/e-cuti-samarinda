-- ============================================================
-- e-CUTI PA Samarinda — Skema PostgreSQL (Neon DB)
-- Engine: PostgreSQL, charset utf8mb4
-- ============================================================

CREATE TABLE IF NOT EXISTS users (
  id           BIGSERIAL PRIMARY KEY,
  username     VARCHAR(191) NOT NULL UNIQUE,
  passwordHash VARCHAR(255) NOT NULL,
  role         VARCHAR(20)  NOT NULL DEFAULT 'PEGAWAI' COMMENT 'ADMIN | PEGAWAI | PIMPINAN | PEJABAT',
  status       SMALLINT NOT NULL DEFAULT 1,
  createdAt    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updatedAt    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS pimpinan (
  id           BIGSERIAL PRIMARY KEY,
  nama         VARCHAR(191) NOT NULL COMMENT 'Nama kosong ("") = slot belum terisi (mis. Wakil Ketua)',
  nip          VARCHAR(50) NULL,
  userId       BIGINT NULL,
  jabatan      VARCHAR(191) NULL,
  jenis        VARCHAR(20) NOT NULL DEFAULT 'PIMPINAN' COMMENT 'PIMPINAN (Ketua, Wakil Ketua, Panitera, Sekretaris) | PEJABAT (Panitera Muda s/d Kasubbag)',
  urutan       INT NOT NULL DEFAULT 0,
  aktif        SMALLINT NOT NULL DEFAULT 1,
  createdAt    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updatedAt    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pimpinan_urutan (urutan),
  UNIQUE KEY uq_pimpinan_user (userId),
  CONSTRAINT fk_pimpinan_user FOREIGN KEY (userId) REFERENCES users (id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS employees (
  id               BIGSERIAL PRIMARY KEY,
  userId           BIGINT NOT NULL UNIQUE,
  nip              VARCHAR(50)  NOT NULL UNIQUE,
  nama             VARCHAR(191) NOT NULL,
  pangkat          VARCHAR(191) NOT NULL DEFAULT '-',
  golongan         VARCHAR(191) NOT NULL DEFAULT '-',
  jabatan          VARCHAR(191) NOT NULL DEFAULT '-',
  unitKerja        VARCHAR(191) NOT NULL DEFAULT '-',
  nomorTelepon     VARCHAR(30)  NULL,
  alamat           VARCHAR(255) NULL,
  atasanPimpinanId BIGINT NULL COMMENT 'Atasan langsung default (dipakai pre-isi form ajukan cuti)',
  createdAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updatedAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_emp_atasan (atasanPimpinanId),
  CONSTRAINT fk_employees_user FOREIGN KEY (userId) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_emp_atasan FOREIGN KEY (atasanPimpinanId) REFERENCES pimpinan (id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS leave_types (
  id               BIGSERIAL PRIMARY KEY,
  nama             VARCHAR(191) NOT NULL UNIQUE,
  deskripsi        TEXT NULL,
  membutuhkanDokumen SMALLINT NOT NULL DEFAULT 0,
  hakDefault       INT NOT NULL DEFAULT 0,
  aktif            SMALLINT NOT NULL DEFAULT 1,
  createdAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updatedAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS leave_entitlements (
  id               BIGSERIAL PRIMARY KEY,
  employeeId       BIGINT NOT NULL,
  leaveTypeId      BIGINT NOT NULL,
  tahun            INT NOT NULL,
  hakCuti          INT NOT NULL DEFAULT 0,
  createdAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updatedAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_entitlement (employeeId, leaveTypeId, tahun),
  CONSTRAINT fk_ent_employee FOREIGN KEY (employeeId) REFERENCES employees (id) ON DELETE CASCADE,
  CONSTRAINT fk_ent_type FOREIGN KEY (leaveTypeId) REFERENCES leave_types (id) ON DELETE CASCADE
);


CREATE TABLE IF NOT EXISTS leave_requests (
  id               BIGSERIAL PRIMARY KEY,
  nomorPengajuan   VARCHAR(30) NOT NULL UNIQUE,
  employeeId       BIGINT NOT NULL,
  leaveTypeId      BIGINT NOT NULL,
  tanggalMulai     DATE NOT NULL,
  tanggalSelesai   DATE NOT NULL,
  jumlahHari       INT NOT NULL DEFAULT 0,
  alasan           TEXT NOT NULL,
  alamatCuti       VARCHAR(255) NOT NULL,
  nomorTelepon     VARCHAR(30)  NOT NULL,
  atasanNama       VARCHAR(191) NULL,
  atasanNip        VARCHAR(50) NULL,
  atasanJabatan    VARCHAR(191) NULL,
  pimpinanId       BIGINT NULL,
  status           VARCHAR(30)  NOT NULL DEFAULT 'MENUNGGU_VERIFIKASI',
  catatanAdmin     TEXT NULL,
  alasanPenolakan  TEXT NULL,
  createdAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updatedAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_lr_employee (employeeId),
  INDEX idx_lr_status (status),
  INDEX idx_lr_mulai (tanggalMulai),
  INDEX idx_lr_pimpinan (pimpinanId),
  CONSTRAINT fk_lr_employee FOREIGN KEY (employeeId) REFERENCES employees (id) ON DELETE CASCADE,
  CONSTRAINT fk_lr_pimpinan FOREIGN KEY (pimpinanId) REFERENCES pimpinan (id) ON DELETE SET NULL,
  CONSTRAINT fk_lr_type FOREIGN KEY (leaveTypeId) REFERENCES leave_types (id)
) ;

CREATE TABLE IF NOT EXISTS leave_documents (
  id               BIGSERIAL PRIMARY KEY,
  leaveRequestId   BIGINT NOT NULL,
  namaFile         VARCHAR(255) NOT NULL,
  filePath         VARCHAR(255) NOT NULL,
  tipeFile         VARCHAR(100) NOT NULL,
  ukuran           INT NOT NULL DEFAULT 0,
  createdAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_doc_request FOREIGN KEY (leaveRequestId) REFERENCES leave_requests (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS leave_status_histories (
  id               BIGSERIAL PRIMARY KEY,
  leaveRequestId   BIGINT NOT NULL,
  status           VARCHAR(30) NOT NULL,
  keterangan       TEXT NULL,
  userId           BIGINT NULL,
  createdAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_h_request (leaveRequestId),
  CONSTRAINT fk_h_request FOREIGN KEY (leaveRequestId) REFERENCES leave_requests (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS signatures (
  id               BIGSERIAL PRIMARY KEY,
  leaveRequestId   BIGINT NOT NULL,
  pimpinanId       BIGINT NULL COMMENT 'NULL untuk TTD pegawai (peran PEGAWAI)',
  peran            VARCHAR(20) NOT NULL COMMENT 'ATASAN | KETUA | PEGAWAI',
  imagePath        VARCHAR(255) NOT NULL,
  createdAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sign (leaveRequestId, peran),
  INDEX idx_sig_pimpinan (pimpinanId),
  CONSTRAINT fk_sig_request FOREIGN KEY (leaveRequestId) REFERENCES leave_requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_sig_pimpinan FOREIGN KEY (pimpinanId) REFERENCES pimpinan (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS notifications (
  id               BIGSERIAL PRIMARY KEY,
  userId           BIGINT NOT NULL,
  title            VARCHAR(191) NOT NULL,
  message          TEXT NOT NULL,
  isRead           SMALLINT NOT NULL DEFAULT 0,
  createdAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_n_user (userId, isRead),
  CONSTRAINT fk_n_user FOREIGN KEY (userId) REFERENCES users (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS audit_logs (
  id               BIGSERIAL PRIMARY KEY,
  userId           BIGINT NOT NULL,
  action           VARCHAR(50) NOT NULL,
  description      TEXT NOT NULL,
  createdAt        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_a_created (createdAt),
  INDEX idx_a_user (userId),
  CONSTRAINT fk_a_user FOREIGN KEY (userId) REFERENCES users (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS login_attempts (
  id               BIGSERIAL PRIMARY KEY,
  keyHash          CHAR(64) NOT NULL,
  attemptedAt      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_key_time (keyHash, attemptedAt)
);