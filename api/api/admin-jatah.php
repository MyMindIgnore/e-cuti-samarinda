<?php
/**
 * API Jatah cuti (admin).
 * GET  — ?tahun=&employeeId= : tanpa employeeId = rekap semua (cuti tahunan); dengan = rincian per jenis
 * POST — set hak cuti {employeeId, leaveTypeId, tahun, hakCuti}
 */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
requireApiAdmin($user);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = pdo();

if ($method === 'GET') {
    $tahun = (int)(q('tahun') ?: date('Y'));
    $employeeId = q('employeeId');

    if ($employeeId === '') {
        $pegawai = $pdo->query('SELECT e.*, u.status AS akunStatus FROM employees e JOIN users u ON u.id=e.userId ORDER BY e.nama ASC')->fetchAll();
        $ctId = $pdo->query("SELECT id FROM leave_types WHERE nama='Cuti Tahunan' LIMIT 1")->fetchColumn() ?: 0;
        $data = [];
        foreach ($pegawai as $p) {
            $j = $ctId ? hitungJatah((int)$p['id'], (int)$ctId, $tahun) : ['hak' => 0, 'terpakai' => 0, 'sedangDiajukan' => 0, 'sisa' => 0];
            $data[] = array_merge([
                'employeeId' => (int)$p['id'], 'nama' => $p['nama'], 'nip' => $p['nip'],
                'jabatan' => $p['jabatan'], 'unitKerja' => $p['unitKerja'], 'statusAkun' => (bool)$p['akunStatus'],
            ], $j);
        }
        json(['data' => $data, 'tahun' => $tahun]);
    }

    $st = $pdo->prepare('SELECT * FROM employees WHERE id=?');
    $st->execute([(int)$employeeId]);
    $emp = $st->fetch();
    json(['data' => ringkasanJatahPegawai((int)$employeeId, $tahun), 'tahun' => $tahun, 'pegawai' => $emp ?: null]);
}

if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $d = ['employeeId' => (int)($body['employeeId'] ?? 0), 'leaveTypeId' => (int)($body['leaveTypeId'] ?? 0),
          'tahun' => (int)($body['tahun'] ?? 0), 'hakCuti' => (int)($body['hakCuti'] ?? -1)];
    $err = validasiJatah($d);
    if ($err) jsonError($err[0]);
    $st = $pdo->prepare('SELECT * FROM employees WHERE id=?');
    $st->execute([$d['employeeId']]);
    $emp = $st->fetch();
    if (!$emp) jsonError('Pegawai tidak ditemukan.', 404);
    $st = $pdo->prepare('SELECT * FROM leave_types WHERE id=?');
    $st->execute([$d['leaveTypeId']]);
    $lt = $st->fetch();
    if (!$lt) jsonError('Jenis cuti tidak ditemukan.', 404);
    $pdo->prepare('INSERT INTO leave_entitlements (employeeId, leaveTypeId, tahun, hakCuti) VALUES (?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE hakCuti=VALUES(hakCuti)')
        ->execute([$d['employeeId'], $d['leaveTypeId'], $d['tahun'], $d['hakCuti']]);
    catatAudit((int)$user['id'], 'SET_JATAH_CUTI', "Menetapkan hak {$lt['nama']} {$d['tahun']} untuk {$emp['nama']}: {$d['hakCuti']} hari");
    json(['message' => 'Jatah cuti berhasil disimpan.']);
}

jsonError('Metode tidak didukung.', 405);
