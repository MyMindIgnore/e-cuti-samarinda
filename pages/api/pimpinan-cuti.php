<?php
/**
 * API daftar pengajuan cuti untuk pimpinan yang login.
 * Ketua (berjabatan "Ketua") melihat SEMUA pengajuan;
 * atasan langsung hanya melihat pengajuan yang memilihnya.
 * GET — daftar + filter status/q, page/limit; menyertakan status TTD ATASAN & KETUA.
 */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
if (!in_array($user['role'], ['PIMPINAN', 'PEJABAT'], true) || empty($user['pimpinanId'])) jsonError('Akses ditolak. Hanya pimpinan atau pejabat terkait.', 403);
if (!kolomAda('pimpinan', 'userId')) jsonError('Fitur pimpinan belum tersedia (migrasi database belum dijalankan).', 503);

$pim = ambilPimpinan((int)$user['pimpinanId']);
if (!$pim || !(int)($pim['aktif'] ?? 1)) jsonError('Akun pimpinan tidak aktif.', 403);
$isKetua = pimpinanAdalahKetua($pim);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET') jsonError('Metode tidak didukung.', 405);

$status = q('status'); $qq = q('q');
$page = max(1, (int)(q('page', '1')));
$limit = min(100, max(1, (int)(q('limit', '20'))));

$where = []; $params = [];
if (!$isKetua) {
    $where[] = 'r.pimpinanId=?';
    $params[] = (int)$user['pimpinanId'];
}
if ($status !== '') { $where[] = 'r.status=?'; $params[] = $status; }
if ($qq !== '') {
    $where[] = '(r.nomorPengajuan LIKE ? OR e.nama LIKE ? OR e.nip LIKE ?)';
    $params[] = "%$qq%"; $params[] = "%$qq%"; $params[] = "%$qq%";
}
$w = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$ttdJoin = '';
$ttdSelect = 'NULL AS ttdAtasan, NULL AS ttdKetua';
if (tabelSignaturesAda()) {
    $ttdJoin = "LEFT JOIN signatures sAt ON sAt.leaveRequestId=r.id AND sAt.peran='ATASAN'
                LEFT JOIN signatures sKt ON sKt.leaveRequestId=r.id AND sKt.peran='KETUA'";
    $ttdSelect = 'sAt.id AS ttdAtasan, sKt.id AS ttdKetua';
}

$base = "FROM leave_requests r JOIN employees e ON e.id=r.employeeId JOIN leave_types t ON t.id=r.leaveTypeId $ttdJoin $w";
$st = pdo()->prepare("SELECT COUNT(*) $base");
$st->execute($params);
$total = (int)$st->fetchColumn();

$st = pdo()->prepare("SELECT r.*, e.id AS empId, e.nama AS empNama, e.nip AS empNip, e.jabatan AS empJabatan, e.unitKerja AS empUnit,
                             t.id AS typeId, t.nama AS typeNama, $ttdSelect
                      $base ORDER BY r.createdAt DESC LIMIT ? OFFSET ?");
$params[] = $limit; $params[] = ($page - 1) * $limit;
$st->execute($params);
$rows = $st->fetchAll();
$data = [];
foreach ($rows as $r) {
    $d = $r;
    $d['employee'] = ['id' => (int)$r['empId'], 'nama' => $r['empNama'], 'nip' => $r['empNip'], 'jabatan' => $r['empJabatan'], 'unitKerja' => $r['empUnit']];
    $d['leaveType'] = ['id' => (int)$r['typeId'], 'nama' => $r['typeNama']];
    $data[] = $d;
}
json(['data' => $data, 'total' => $total, 'page' => $page, 'limit' => $limit, 'isKetua' => $isKetua]);
