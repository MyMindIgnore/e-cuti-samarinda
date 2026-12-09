<?php
/** API statistik dashboard pegawai yang login. */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
if (!$user['employeeId']) jsonError('Akun admin tidak memiliki dashboard pegawai.', 400);

$empId = (int)$user['employeeId'];
$tahun = (int)date('Y');
$pdo = pdo();

$st = $pdo->prepare('SELECT * FROM employees WHERE id=?');
$st->execute([$empId]);
$employee = $st->fetch();

$count = function (string $statuses) use ($pdo, $empId): int {
    $list = explode(',', $statuses);
    $in = "'" . implode("','", $list) . "'";
    return (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE employeeId=$empId AND status IN ($in)")->fetchColumn();
};

$st = $pdo->prepare('SELECT r.*, t.nama AS jenisNama FROM leave_requests r JOIN leave_types t ON t.id=r.leaveTypeId
                     WHERE r.employeeId=? ORDER BY r.createdAt DESC LIMIT 5');
$st->execute([$empId]);
$terakhir = $st->fetchAll();

$jatah = ['hak' => 0, 'terpakai' => 0, 'sedangDiajukan' => 0, 'sisa' => 0];
$st = $pdo->prepare('SELECT id FROM leave_types WHERE nama=? LIMIT 1');
$st->execute(['Cuti Tahunan']);
if ($ctId = $st->fetchColumn()) {
    $jatah = hitungJatah($empId, (int)$ctId, $tahun);
}

json(['data' => [
    'employee' => $employee,
    'jatah' => $jatah,
    'tahun' => $tahun,
    'diproses' => $count('MENUNGGU_VERIFIKASI,SEDANG_DIVERIFIKASI'),
    'disetujui' => $count('DISETUJUI'),
    'ditolak' => $count('DITOLAK'),
    'perluPerbaikan' => $count('PERLU_PERBAIKAN'),
    'terakhir' => $terakhir,
]]);
