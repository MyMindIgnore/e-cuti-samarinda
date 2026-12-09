<?php
/** API jadwal cuti yang disetujui. Filter: jenis, employeeId, limit (maks 100). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

requireApiUser();
$jenis = q('jenis'); $employeeId = q('employeeId');
$limit = min(100, max(1, (int)(q('limit', '100'))));

$where = ["r.status='DISETUJUI'"]; $params = [];
if ($jenis !== '') { $where[] = 'r.leaveTypeId=?'; $params[] = (int)$jenis; }
if ($employeeId !== '') { $where[] = 'r.employeeId=?'; $params[] = (int)$employeeId; }
$w = 'WHERE ' . implode(' AND ', $where);

$st = pdo()->prepare("SELECT r.id, r.tanggalMulai, r.tanggalSelesai, r.alasan,
                             e.id AS empId, e.nama AS empNama, t.id AS typeId, t.nama AS typeNama
                      FROM leave_requests r JOIN employees e ON e.id=r.employeeId JOIN leave_types t ON t.id=r.leaveTypeId
                      $w ORDER BY r.tanggalMulai ASC LIMIT ?");
$params[] = $limit;
$st->execute($params);
$data = [];
foreach ($st->fetchAll() as $r) {
    $data[] = [
        'id' => (int)$r['id'], 'tanggalMulai' => $r['tanggalMulai'], 'tanggalSelesai' => $r['tanggalSelesai'],
        'alasan' => $r['alasan'],
        'employee' => ['id' => (int)$r['empId'], 'nama' => $r['empNama']],
        'leaveType' => ['id' => (int)$r['typeId'], 'nama' => $r['typeNama']],
    ];
}
json(['data' => $data, 'total' => count($data)]);
