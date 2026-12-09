<?php
/** API statistik dashboard admin. */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
requireApiAdmin($user);

$pdo = pdo();
$tahun = (int)date('Y');
$awalBulan = date('Y-m-01');

$totalPegawai = (int)$pdo->query("SELECT COUNT(*) FROM employees e JOIN users u ON u.id=e.userId WHERE u.role='PEGAWAI' AND u.status=1")->fetchColumn();
$bulanIni = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE createdAt>=" . $pdo->quote($awalBulan . ' 00:00:00'))->fetchColumn();
$menunggu = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='MENUNGGU_VERIFIKASI'")->fetchColumn();
$disetujui = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='DISETUJUI'")->fetchColumn();
$ditolak = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='DITOLAK'")->fetchColumn();

$terbaru = $pdo->query('SELECT r.*, e.nama AS empNama, e.nip AS empNip, t.nama AS jenisNama
                        FROM leave_requests r JOIN employees e ON e.id=r.employeeId JOIN leave_types t ON t.id=r.leaveTypeId
                        ORDER BY r.createdAt DESC LIMIT 8')->fetchAll();

$perBulan = [];
for ($b = 1; $b <= 12; $b++) {
    $dari = sprintf('%04d-%02d-01 00:00:00', $tahun, $b);
    $sampai = $b === 12 ? ($tahun + 1) . '-01-01 00:00:00' : sprintf('%04d-%02d-01 00:00:00', $tahun, $b + 1);
    $c = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE createdAt>=" . $pdo->quote($dari) . " AND createdAt<" . $pdo->quote($sampai))->fetchColumn();
    $perBulan[] = ['bulan' => $b, 'total' => $c];
}

json(['data' => compact('totalPegawai', 'bulanIni', 'menunggu', 'disetujui', 'ditolak', 'terbaru', 'perBulan', 'tahun')]);
