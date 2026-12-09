<?php
/**
 * API Daftar pimpinan / atasan langsung.
 * GET — daftar urut (boleh semua user login, dipakai dropdown form)
 * PUT — simpan nama + akun login 11 slot (admin saja, body: {items:[{id,nama,nip,jabatan,username,password?}]})
 *       Slot boleh dikosongkan (nama "") — mis. Wakil Ketua: tanpa akun, disembunyikan dari dropdown atasan.
 */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = pdo();

if (!kolomAda('pimpinan', 'userId')) {
    jsonError('Fitur akun pimpinan belum tersedia. Jalankan migrasi database/upgrade_ttd.sql terlebih dahulu.', 503);
}

// ---------------- GET ----------------
if ($method === 'GET') {
    $jenisAda = kolomAda('pimpinan', 'jenis');
    $rows = $pdo->query('SELECT p.id, p.nama, p.nip, p.jabatan, ' . ($jenisAda ? 'p.jenis, ' : '') . 'p.urutan, p.aktif, p.userId,
                                u.username, u.status AS userStatus
                         FROM pimpinan p LEFT JOIN users u ON u.id=p.userId
                         ORDER BY p.urutan ASC, p.id ASC')->fetchAll();
    foreach ($rows as &$r) {
        // Jenis diturunkan dari urutan bila kolom belum ada (kompatibilitas DB lama).
        if (empty($r['jenis'])) $r['jenis'] = ((int)($r['urutan'] ?? 99)) <= 5 ? 'PIMPINAN' : 'PEJABAT';
        $r['isKetua'] = strtolower(trim((string)($r['jabatan'] ?? ''))) === 'ketua';
        $r['isKosong'] = trim((string)($r['nama'] ?? '')) === '';
        if ($r['username'] === null) $r['username'] = '';
    }
    unset($r);
    json(['data' => $rows]);
}

// ---------------- PUT ----------------
if ($method === 'PUT') {
    requireApiAdmin($user);
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $items = $body['items'] ?? [];
    if (!is_array($items) || count($items) !== 11) jsonError('Data harus berisi tepat 11 pimpinan.');

    $seen = [];
    foreach ($items as $it) {
        $id = (int)($it['id'] ?? 0);
        $nama = trim((string)($it['nama'] ?? ''));
        $nip = trim((string)($it['nip'] ?? ''));
        $jabatan = trim((string)($it['jabatan'] ?? ''));
        $username = trim((string)($it['username'] ?? ''));
        $password = (string)($it['password'] ?? '');
        $kosong = ($nama === '');
        if ($id <= 0) jsonError('ID pimpinan tidak valid.');
        if (mb_strlen($nama) > 191) jsonError('Nama pimpinan maksimal 191 karakter.');
        if (!$kosong && mb_strlen($nama) < 3) jsonError('Nama pimpinan 3-191 karakter (atau kosongkan bila slot belum terisi).');
        if (mb_strlen($nip) > 50) jsonError('NIP pimpinan maksimal 50 karakter.');
        if (mb_strlen($jabatan) > 191) jsonError('Jabatan pimpinan maksimal 191 karakter.');
        if ($kosong && ($username !== '' || $password !== '')) jsonError('Slot kosong tidak boleh punya username/kata sandi.');
        if (!$kosong && ($username === '' || !preg_match('/^[a-zA-Z0-9._-]{3,30}$/', $username))) jsonError('Username tiap pimpinan yang terisi wajib 3-30 karakter (huruf, angka, titik, _ , -).');
        if ($password !== '' && APP_ENV === 'production' && !passwordLayakProduction($password)) jsonError('Password production minimal 12 karakter dan harus memuat huruf besar, huruf kecil, angka, serta simbol.');
        if ($password !== '' && APP_ENV !== 'production' && strlen($password) < 6) jsonError('Kata sandi baru minimal 6 karakter.');
        if (in_array($id, $seen, true)) jsonError('ID pimpinan duplikat.');
        $seen[] = $id;
    }
    // Username tidak boleh duplikat antar-baris form (slot kosong diabaikan)
    $unames = array_values(array_filter(
        array_map(fn($it) => strtolower(trim((string)($it['username'] ?? ''))), $items),
        fn($u) => $u !== ''
    ));
    if (count(array_unique($unames)) !== count($unames)) jsonError('Username pimpinan tidak boleh sama.');

    $st = $pdo->query('SELECT id, userId, urutan FROM pimpinan');
    $ada = [];
    $urutan = [];
    foreach ($st->fetchAll() as $row) {
        $ada[(int)$row['id']] = $row['userId'] === null ? null : (int)$row['userId'];
        $urutan[(int)$row['id']] = (int)$row['urutan'];
    }
    foreach ($seen as $id) {
        if (!array_key_exists($id, $ada)) jsonError('Salah satu data pimpinan tidak ditemukan.');
    }
    if (APP_ENV === 'production') {
        foreach ($items as $it) {
            if (trim((string)($it['nama'] ?? '')) === '') continue;
            $pid = (int)$it['id'];
            $password = (string)($it['password'] ?? '');
            if ($ada[$pid] === null && $password === '') jsonError('Isi password awal yang kuat untuk akun PIMPINAN/PEJABAT baru.');
            if ($password !== '' && !passwordLayakProduction($password)) jsonError('Password production minimal 12 karakter dan harus memuat huruf besar, huruf kecil, angka, serta simbol.');
        }
    }
    // Username tidak boleh dipakai akun lain (selain akun pimpinan yang sedang diedit)
    $st = $pdo->query('SELECT id, username FROM users');
    $userMap = [];
    foreach ($st->fetchAll() as $u) $userMap[strtolower((string)$u['username'])] = (int)$u['id'];
    foreach ($items as $it) {
        $low = strtolower(trim((string)($it['username'] ?? '')));
        if ($low === '') continue;
        $ownUid = $ada[(int)$it['id']];
        if (isset($userMap[$low]) && $userMap[$low] !== $ownUid) {
            jsonError("Username \"{$it['username']}\" sudah dipakai akun lain.");
        }
    }

    $pdo->beginTransaction();
    $jenisAda = kolomAda('pimpinan', 'jenis');
    $st = $pdo->prepare($jenisAda
        ? 'UPDATE pimpinan SET nama=?, nip=?, jabatan=?, jenis=? WHERE id=?'
        : 'UPDATE pimpinan SET nama=?, nip=?, jabatan=? WHERE id=?');
    $stUser = $pdo->prepare("INSERT INTO users (username, passwordHash, role, status) VALUES (?, ?, ?, 1)");
    $stRole = $pdo->prepare('UPDATE users SET role=?, status=1 WHERE id=?');
    $stEmpByUser = $pdo->prepare('SELECT id, nip FROM employees WHERE userId=? LIMIT 1');
    $stEmpByNip = $pdo->prepare('SELECT id FROM employees WHERE nip=? AND userId<>? LIMIT 1');
    $stEmpUpdate = $pdo->prepare('UPDATE employees SET nip=?, nama=?, jabatan=? WHERE id=?');
    $stEmpInsert = $pdo->prepare('INSERT INTO employees (userId, nip, nama, pangkat, golongan, jabatan, unitKerja) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stEntitlement = $pdo->prepare('INSERT INTO leave_entitlements (employeeId, leaveTypeId, tahun, hakCuti)
                                     SELECT ?, id, ?, hakDefault FROM leave_types WHERE aktif=1
                                     ON DUPLICATE KEY UPDATE hakCuti=hakCuti');
    foreach ($items as $it) {
        $pid = (int)$it['id'];
        $nama = trim((string)($it['nama'] ?? ''));
        $nip = trim((string)($it['nip'] ?? ''));
        $jabatan = trim((string)($it['jabatan'] ?? ''));
        $jenis = ($urutan[$pid] ?? 99) <= 5 ? 'PIMPINAN' : 'PEJABAT';
        if ($nama === '') {
            // Slot kosong (mis. Wakil Ketua): tanpa operasi akun, disembunyikan dari dropdown atasan.
            $params = ['', null, $jabatan !== '' ? $jabatan : null];
            if ($jenisAda) $params[] = $jenis;
            $params[] = $pid;
            $st->execute($params);
            if ($ada[$pid] !== null) {
                // Cabut & nonaktifkan akun lama slot ini (riwayat audit/notifikasi tidak dihapus).
                $pdo->prepare('UPDATE pimpinan SET userId=NULL WHERE id=?')->execute([$pid]);
                $pdo->prepare('UPDATE users SET status=0 WHERE id=?')->execute([$ada[$pid]]);
            }
            continue;
        }
        $params = [$nama, $nip !== '' ? $nip : null, $jabatan !== '' ? $jabatan : null];
        if ($jenisAda) $params[] = $jenis;
        $params[] = $pid;
        $st->execute($params);
        $username = trim((string)$it['username']);
        $password = (string)($it['password'] ?? '');
        $uid = $ada[$pid];
        $roleAkun = $jenis === 'PEJABAT' ? 'PEJABAT' : 'PIMPINAN';
        if ($uid === null) {
            // Belum punya akun -> buatkan dengan role sesuai jenis slot.
            $stUser->execute([$username, password_hash($password !== '' ? $password : PIMPINAN_PASSWORD_DEFAULT, PASSWORD_BCRYPT, ['cost' => 10]), $roleAkun]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare('UPDATE pimpinan SET userId=? WHERE id=?')->execute([$uid, $pid]);
        } else {
            if ($password !== '') {
                $pdo->prepare('UPDATE users SET username=?, passwordHash=? WHERE id=?')
                    ->execute([$username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]), $uid]);
            } else {
                $pdo->prepare('UPDATE users SET username=? WHERE id=?')->execute([$username, $uid]);
            }
            $stRole->execute([$roleAkun, $uid]);
        }

        // Pejabat juga memiliki profil employee agar dapat memakai seluruh alur pegawai.
        if ($jenis === 'PEJABAT') {
            $stEmpByUser->execute([$uid]);
            $emp = $stEmpByUser->fetch();
            $nipEmp = $nip !== '' ? $nip : 'PEJABAT-' . $pid;
            $stEmpByNip->execute([$nipEmp, $uid]);
            if ($stEmpByNip->fetchColumn()) $nipEmp = 'PEJABAT-' . $pid;

            if ($emp) {
                $stEmpUpdate->execute([$nipEmp, $nama, $jabatan !== '' ? $jabatan : '-', (int)$emp['id']]);
                $empId = (int)$emp['id'];
            } else {
                $stEmpInsert->execute([$uid, $nipEmp, $nama, '-', '-', $jabatan !== '' ? $jabatan : '-', '-']);
                $empId = (int)$pdo->lastInsertId();
            }
            $stEntitlement->execute([$empId, (int)date('Y')]);
        }
    }
    $pdo->commit();
    catatAudit((int)$user['id'], 'UBAH_PIMPINAN', 'Memperbarui daftar 11 nama pimpinan / atasan langsung beserta akun loginnya');
    json(['message' => 'Daftar pimpinan & akun login berhasil disimpan.']);
}

jsonError('Metode tidak didukung.', 405);
