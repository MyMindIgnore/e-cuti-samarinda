-- e-CUTI PA Samarinda — Pisahkan role login PIMPINAN dan PEJABAT
-- Jalankan setelah upgrade_ttd.sql dan upgrade_wakil.sql:
-- C:\xampp\php\php.exe atau mysql -u root ecuti < database\upgrade_role_pejabat.sql
--
-- Dampak:
-- 1. Slot urutan 1..4 tetap role PIMPINAN.
-- 2. Slot urutan 5..10 menjadi role PEJABAT.
-- 3. Setiap PEJABAT dibuatkan profil employees dan jatah cuti default tahun berjalan.
-- 4. Data pengajuan, tanda tangan, dan user tidak dihapus.

START TRANSACTION;

-- Sinkronkan role akun berdasarkan jenis slot. Slot kosong dinonaktifkan.
UPDATE users u
JOIN pimpinan p ON p.userId = u.id
SET u.role = CASE WHEN p.jenis = 'PEJABAT' THEN 'PEJABAT' ELSE 'PIMPINAN' END,
    u.status = CASE WHEN TRIM(COALESCE(p.nama, '')) = '' THEN 0 ELSE 1 END;

-- Profil employee untuk pejabat yang belum memilikinya.
INSERT INTO employees (userId, nip, nama, pangkat, golongan, jabatan, unitKerja, createdAt, updatedAt)
SELECT p.userId,
       CASE WHEN TRIM(COALESCE(p.nip, '')) = '' THEN CONCAT('PEJABAT-', p.id) ELSE p.nip END,
       p.nama,
       '-',
       '-',
       CASE WHEN TRIM(COALESCE(p.jabatan, '')) = '' THEN '-' ELSE p.jabatan END,
       '-',
       NOW(),
       NOW()
FROM pimpinan p
LEFT JOIN employees e ON e.userId = p.userId
WHERE p.jenis = 'PEJABAT'
  AND p.userId IS NOT NULL
  AND TRIM(COALESCE(p.nama, '')) <> ''
  AND e.id IS NULL;

-- Perbarui profil employee pejabat jika data admin di halaman Pimpinan & Atasan berubah.
UPDATE employees e
JOIN pimpinan p ON p.userId = e.userId
SET e.nip = CASE WHEN TRIM(COALESCE(p.nip, '')) = '' THEN CONCAT('PEJABAT-', p.id) ELSE p.nip END,
    e.nama = p.nama,
    e.jabatan = CASE WHEN TRIM(COALESCE(p.jabatan, '')) = '' THEN '-' ELSE p.jabatan END,
    e.updatedAt = NOW()
WHERE p.jenis = 'PEJABAT'
  AND TRIM(COALESCE(p.nama, '')) <> '';

-- Buat entitlement default untuk pejabat pada tahun berjalan.
INSERT INTO leave_entitlements (employeeId, leaveTypeId, tahun, hakCuti, createdAt, updatedAt)
SELECT e.id, lt.id, YEAR(CURDATE()), lt.hakDefault, NOW(), NOW()
FROM employees e
JOIN users u ON u.id = e.userId AND u.role = 'PEJABAT' AND u.status = 1
CROSS JOIN leave_types lt
WHERE lt.aktif = 1
ON DUPLICATE KEY UPDATE hakCuti = hakCuti;

COMMIT;
