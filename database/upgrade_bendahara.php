<?php
/**
 * Upgrade one-time: reserve PIMPINAN slot 5 for Bendahara and move six PEJABAT slots to 6..11.
 * Run with PHP CLI only after a verified backup and after leave_requests has been reset.
 * Existing khairul password hash is preserved; this script never prints or resets credentials.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../src/bootstrap.php';
$pdo = \App\pdo();
$count = static fn(string $sql): int => (int)$pdo->query($sql)->fetchColumn();

$khairulStmt = $pdo->prepare("SELECT u.id,u.role,u.status,e.id AS employeeId,e.nip FROM users u LEFT JOIN employees e ON e.userId=u.id WHERE u.username='khairul'");
$khairulStmt->execute();
$khairul = $khairulStmt->fetch(PDO::FETCH_ASSOC);
if (!$khairul) {
    fwrite(STDERR, "GAGAL: akun username khairul tidak ditemukan. Tidak ada perubahan.\n");
    exit(2);
}

$already = $pdo->prepare("SELECT COUNT(*) FROM pimpinan WHERE userId=? AND nama='Muhammad Khairul Anwar' AND jabatan='Bendahara' AND jenis='PIMPINAN' AND urutan=5");
$already->execute([(int)$khairul['id']]);
if ((int)$already->fetchColumn() === 1 && $khairul['role'] === 'PIMPINAN' && empty($khairul['employeeId'])
    && $count('SELECT COUNT(*) FROM pimpinan') === 11
    && $count("SELECT COUNT(*) FROM pimpinan WHERE jenis='PIMPINAN'") === 5
    && $count("SELECT COUNT(*) FROM pimpinan WHERE jenis='PEJABAT'") === 6) {
    echo "SUDAH_DIPERBARUI: slot Bendahara dan rentang role sudah sesuai; tidak ada perubahan.\n";
    exit(0);
}

if ($count('SELECT COUNT(*) FROM leave_requests') !== 0) {
    fwrite(STDERR, "GAGAL: masih ada pengajuan cuti. Backup dan reset data pengajuan terlebih dahulu; migrasi dibatalkan.\n");
    exit(3);
}
if ($count('SELECT COUNT(*) FROM pimpinan') !== 10
    || $count("SELECT COUNT(*) FROM pimpinan WHERE urutan BETWEEN 1 AND 4 AND jenis='PIMPINAN'") !== 4
    || $count("SELECT COUNT(*) FROM pimpinan WHERE urutan BETWEEN 5 AND 10 AND jenis='PEJABAT'") !== 6
    || $khairul['role'] !== 'PEGAWAI' || empty($khairul['employeeId'])) {
    fwrite(STDERR, "GAGAL: skema/role tidak cocok dengan prasyarat migrasi. Tidak ada perubahan.\n");
    exit(4);
}

$dup = $pdo->prepare('SELECT COUNT(*) FROM pimpinan WHERE nip=?');
$dup->execute([$khairul['nip']]);
if ((int)$dup->fetchColumn() !== 0) {
    fwrite(STDERR, "GAGAL: NIP akun khairul sudah terpakai pada data pimpinan. Tidak ada perubahan.\n");
    exit(5);
}

fwrite(STDOUT, "Migrasi akan: mengubah role khairul ke PIMPINAN, menghapus profil pegawainya, menambah slot Bendahara 5, dan menggeser PEJABAT ke 6–11. Password hash akun dipertahankan.\nKetik MIGRASI-BENDAHARA untuk melanjutkan: ");
$confirm = trim((string)fgets(STDIN));
if ($confirm !== 'MIGRASI-BENDAHARA') {
    fwrite(STDOUT, "Dibatalkan; tidak ada perubahan.\n");
    exit(0);
}

$pdo->beginTransaction();
try {
    // Move out of the unique-key range before shifting to avoid duplicate urutan values.
    $pdo->exec('UPDATE pimpinan SET urutan=urutan+100 WHERE urutan BETWEEN 5 AND 10');
    $pdo->exec("UPDATE pimpinan SET urutan=urutan-99,jenis='PEJABAT' WHERE urutan BETWEEN 105 AND 110");
    $updateUser = $pdo->prepare("UPDATE users SET role='PIMPINAN',status=1 WHERE id=?");
    $updateUser->execute([(int)$khairul['id']]);
    $insertSlot = $pdo->prepare('INSERT INTO pimpinan (nama,nip,jabatan,jenis,urutan,aktif,userId,createdAt,updatedAt) VALUES (?,?,?,?,5,1,?,NOW(),NOW())');
    $insertSlot->execute(['Muhammad Khairul Anwar', $khairul['nip'], 'Bendahara', 'PIMPINAN', (int)$khairul['id']]);
    $deleteEmployee = $pdo->prepare('DELETE FROM employees WHERE userId=?');
    $deleteEmployee->execute([(int)$khairul['id']]);
    if ($deleteEmployee->rowCount() !== 1) throw new RuntimeException('Profil pegawai khairul tidak terhapus tepat satu baris.');
    $audit = $pdo->prepare("INSERT INTO audit_logs (userId,action,description,createdAt) VALUES (1,'UBAH_PIMPINAN','Migrasi menambahkan Bendahara Muhammad Khairul Anwar pada slot PIMPINAN 5; akun khairul dikonversi dan profil pegawai dihapus',NOW())");
    $audit->execute();

    if ($count('SELECT COUNT(*) FROM pimpinan') !== 11
        || $count("SELECT COUNT(*) FROM pimpinan WHERE jenis='PIMPINAN'") !== 5
        || $count("SELECT COUNT(*) FROM pimpinan WHERE jenis='PEJABAT'") !== 6
        || $count("SELECT COUNT(*) FROM pimpinan WHERE urutan BETWEEN 1 AND 11") !== 11
        || $count("SELECT COUNT(*) FROM users WHERE username='khairul' AND role='PIMPINAN' AND status=1") !== 1
        || $count("SELECT COUNT(*) FROM employees WHERE userId=".(int)$khairul['id']) !== 0) {
        throw new RuntimeException('Validasi hasil migrasi gagal.');
    }
    $pdo->commit();
    echo "BERHASIL: slot PIMPINAN 1–5, PEJABAT 6–11; akun khairul dipertahankan tanpa profil pegawai.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'ROLLBACK: '.$e->getMessage()."\n");
    exit(6);
}
