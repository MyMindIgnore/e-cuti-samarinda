<?php
/**
 * API Data pegawai (admin).
 * GET  — daftar (q, status=aktif|nonaktif, page, limit) + ringkasan cuti tahunan
 * POST — tambah pegawai (otomatis user + entitlement tahunan)
 */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
requireApiAdmin($user);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = pdo();

// ---------------- GET ----------------
if ($method === 'GET') {
    $qq = q('q'); $status = q('status');
    $page = max(1, (int)(q('page', '1')));
    $limit = min(100, max(1, (int)(q('limit', '20'))));
    $tahun = (int)date('Y');

    $where = ["u.role='PEGAWAI'"]; $params = [];
    if ($qq !== '') {
        $where[] = '(e.nama LIKE ? OR e.nip LIKE ? OR e.jabatan LIKE ?)';
        $params[] = "%$qq%"; $params[] = "%$qq%"; $params[] = "%$qq%";
    }
    if ($status === 'aktif') $where[] = 'u.status=1';
    if ($status === 'nonaktif') $where[] = 'u.status=0';
    $w = 'WHERE ' . implode(' AND ', $where);

    $st = $pdo->prepare("SELECT COUNT(*) FROM employees e JOIN users u ON u.id=e.userId $w");
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $st = $pdo->prepare("SELECT e.*, u.id AS uid, u.username, u.status AS akunStatus, u.createdAt AS dibuat
                         FROM employees e JOIN users u ON u.id=e.userId $w
                         ORDER BY e.nama ASC LIMIT ? OFFSET ?");
    $params[] = $limit; $params[] = ($page - 1) * $limit;
    $st->execute($params);
    $rows = $st->fetchAll();

    $stCt = $pdo->prepare('SELECT id FROM leave_types WHERE nama=? LIMIT 1');
    $stCt->execute(['Cuti Tahunan']);
    $ctId = $stCt->fetchColumn() ?: 0;

    $data = [];
    foreach ($rows as $r) {
        $hak = 0; $terpakai = 0;
        if ($ctId) {
            $st = $pdo->prepare('SELECT hakCuti FROM leave_entitlements WHERE employeeId=? AND leaveTypeId=? AND tahun=?');
            $st->execute([(int)$r['id'], (int)$ctId, $tahun]);
            $hak = (int)($st->fetchColumn() ?: 0);
            $st = $pdo->prepare("SELECT COALESCE(SUM(jumlahHari),0) FROM leave_requests
                                 WHERE employeeId=? AND leaveTypeId=? AND status='DISETUJUI' AND tanggalMulai>=? AND tanggalMulai<?");
            $st->execute([(int)$r['id'], (int)$ctId, "$tahun-01-01", ($tahun + 1) . '-01-01']);
            $terpakai = (int)$st->fetchColumn();
        }
        $data[] = [
            'id' => (int)$r['id'], 'userId' => (int)$r['uid'], 'username' => $r['username'],
            'statusAkun' => (bool)$r['akunStatus'], 'nip' => $r['nip'], 'nama' => $r['nama'],
            'pangkat' => $r['pangkat'], 'golongan' => $r['golongan'], 'jabatan' => $r['jabatan'],
            'unitKerja' => $r['unitKerja'], 'hakCuti' => $hak, 'terpakai' => $terpakai,
            'sisa' => max(0, $hak - $terpakai), 'dibuat' => $r['dibuat'],
        ];
    }
    json(['data' => $data, 'total' => $total, 'page' => $page, 'limit' => $limit]);
}

// ---------------- POST ----------------
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $d = [
        'username' => trim((string)($body['username'] ?? '')), 'password' => (string)($body['password'] ?? (APP_ENV === 'production' ? '' : 'pegawai123')),
        'nip' => trim((string)($body['nip'] ?? '')), 'nama' => trim((string)($body['nama'] ?? '')),
        'pangkat' => trim((string)($body['pangkat'] ?? '-')) ?: '-',
        'golongan' => trim((string)($body['golongan'] ?? '-')) ?: '-',
        'jabatan' => trim((string)($body['jabatan'] ?? '-')) ?: '-',
        'unitKerja' => trim((string)($body['unitKerja'] ?? '-')) ?: '-',
        'nomorTelepon' => trim((string)($body['nomorTelepon'] ?? '')),
        'alamat' => trim((string)($body['alamat'] ?? '')),
        'hakCuti' => (int)($body['hakCuti'] ?? 12), 'tahun' => (int)($body['tahun'] ?? (int)date('Y')),
    ];
    $err = validasiPegawai($d);
    if ($err) jsonError($err[0]);
    if (APP_ENV === 'production' && !passwordLayakProduction($d['password'])) jsonError('Password akun baru production minimal 12 karakter dan harus memuat huruf besar, huruf kecil, angka, serta simbol.');

    $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username=?');
    $st->execute([$d['username']]);
    if ((int)$st->fetchColumn() > 0) jsonError('Username sudah digunakan.');
    $st = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE nip=?');
    $st->execute([$d['nip']]);
    if ((int)$st->fetchColumn() > 0) jsonError('NIP sudah terdaftar.');

    $pdo->beginTransaction();
    $st = $pdo->prepare('INSERT INTO users (username, passwordHash, role, status) VALUES (?, ?, ?, 1)');
    $st->execute([$d['username'], password_hash($d['password'], PASSWORD_BCRYPT, ['cost' => 10]), 'PEGAWAI']);
    $userId = (int)$pdo->lastInsertId();
    $st = $pdo->prepare('INSERT INTO employees (userId, nip, nama, pangkat, golongan, jabatan, unitKerja, nomorTelepon, alamat)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $st->execute([$userId, $d['nip'], $d['nama'], $d['pangkat'], $d['golongan'], $d['jabatan'], $d['unitKerja'],
                  $d['nomorTelepon'] !== '' ? $d['nomorTelepon'] : null, $d['alamat'] !== '' ? $d['alamat'] : null]);
    $employeeId = (int)$pdo->lastInsertId();
    $st = $pdo->prepare('SELECT id FROM leave_types WHERE nama=? LIMIT 1');
    $st->execute(['Cuti Tahunan']);
    if ($ctId = $st->fetchColumn()) {
        $pdo->prepare('INSERT INTO leave_entitlements (employeeId, leaveTypeId, tahun, hakCuti) VALUES (?, ?, ?, ?)
                       ON DUPLICATE KEY UPDATE hakCuti=VALUES(hakCuti)')
            ->execute([$employeeId, $ctId, $d['tahun'], $d['hakCuti']]);
    }
    catatAudit((int)$user['id'], 'TAMBAH_PEGAWAI', "Menambahkan pegawai {$d['nama']} (NIP: {$d['nip']})");
    $pdo->commit();
    json(['message' => 'Data pegawai berhasil ditambahkan.', 'data' => ['id' => $employeeId, 'userId' => $userId]], 201);
}

jsonError('Metode tidak didukung.', 405);
