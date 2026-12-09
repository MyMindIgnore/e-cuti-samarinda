<?php
/**
 * API Detail pegawai (?id=).
 * GET   — detail + entitlement + 50 riwayat (admin atau pemilik)
 * PATCH — pegawai: kontak sendiri / GANTI_PASSWORD; admin: RESET_PASSWORD / TOGGLE_STATUS / edit
 */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
$method = strtoupper(post('_method', '') ?: ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$id = (int)(q('id') ?: post('id'));
if ($id <= 0) jsonError('ID tidak valid.');

$pdo = pdo();
$st = $pdo->prepare('SELECT e.*, u.id AS uid, u.username, u.status AS akunStatus, u.createdAt AS dibuat
                     FROM employees e JOIN users u ON u.id=e.userId WHERE e.id=?');
$st->execute([$id]);
$existing = $st->fetch();
if (!$existing) jsonError('Pegawai tidak ditemukan.', 404);

// ---------------- GET ----------------
if ($method === 'GET') {
    if (bolehAlurPegawai($user) && $id !== (int)$user['employeeId']) jsonError('Akses ditolak.', 403);
    $st = $pdo->prepare('SELECT en.*, t.nama AS typeNama FROM leave_entitlements en JOIN leave_types t ON t.id=en.leaveTypeId WHERE en.employeeId=? ORDER BY en.tahun DESC, t.id ASC');
    $st->execute([$id]);
    $existing['entitlements'] = $st->fetchAll();
    $st = $pdo->prepare('SELECT r.*, t.nama AS jenisNama FROM leave_requests r JOIN leave_types t ON t.id=r.leaveTypeId WHERE r.employeeId=? ORDER BY r.createdAt DESC LIMIT 50');
    $st->execute([$id]);
    $existing['requests'] = $st->fetchAll();
    json(['data' => $existing]);
}

if ($method !== 'PATCH') jsonError('Metode tidak didukung.', 405);

$body = json_decode(file_get_contents('php://input'), true) ?? $_POST;

// ---------------- Cabang pegawai ----------------
if (bolehAlurPegawai($user)) {
    if ($id !== (int)$user['employeeId']) jsonError('Akses ditolak.', 403);
    if (($body['aksi'] ?? '') === 'GANTI_PASSWORD') {
        $lama = (string)($body['passwordLama'] ?? '');
        $baru = (string)($body['passwordBaru'] ?? '');
        if ($lama === '' || $baru === '') jsonError('Password lama dan password baru wajib diisi.');
        if (APP_ENV === 'production' && !passwordLayakProduction($baru)) jsonError('Password production minimal 12 karakter dan harus memuat huruf besar, huruf kecil, angka, serta simbol.');
        if (APP_ENV !== 'production' && strlen($baru) < 6) jsonError('Password baru minimal 6 karakter.');
        $st = $pdo->prepare('SELECT passwordHash FROM users WHERE id=?');
        $st->execute([(int)$existing['uid']]);
        if (!password_verify($lama, (string)$st->fetchColumn())) jsonError('Password lama salah.');
        $pdo->prepare('UPDATE users SET passwordHash=? WHERE id=?')->execute([password_hash($baru, PASSWORD_BCRYPT, ['cost' => 10]), (int)$existing['uid']]);
        json(['message' => 'Password berhasil diubah.']);
    }
    $pdo->prepare('UPDATE employees SET nomorTelepon=?, alamat=? WHERE id=?')
        ->execute([array_key_exists('nomorTelepon', $body) ? $body['nomorTelepon'] : $existing['nomorTelepon'],
                   array_key_exists('alamat', $body) ? $body['alamat'] : $existing['alamat'], $id]);
    json(['message' => 'Profil berhasil diperbarui.']);
}

// ---------------- Cabang admin ----------------
requireApiAdmin($user);

if (($body['aksi'] ?? '') === 'RESET_PASSWORD') {
    $pass = (string)($body['password'] ?? '');
    if (APP_ENV === 'production' && !passwordLayakProduction($pass)) jsonError('Password production minimal 12 karakter dan harus memuat huruf besar, huruf kecil, angka, serta simbol.');
    if (APP_ENV !== 'production' && strlen($pass) < 6) jsonError('Password minimal 6 karakter.');
    $pdo->prepare('UPDATE users SET passwordHash=? WHERE id=?')->execute([password_hash($pass, PASSWORD_BCRYPT, ['cost' => 10]), (int)$existing['uid']]);
    catatAudit((int)$user['id'], 'RESET_PASSWORD', "Mereset password pegawai {$existing['nama']}");
    json(['message' => 'Password berhasil direset.']);
}

if (($body['aksi'] ?? '') === 'TOGGLE_STATUS') {
    $baru = $existing['akunStatus'] ? 0 : 1;
    $pdo->prepare('UPDATE users SET status=? WHERE id=?')->execute([$baru, (int)$existing['uid']]);
    catatAudit((int)$user['id'], $baru ? 'AKTIFKAN_AKUN' : 'NONAKTIFKAN_AKUN',
        ($baru ? 'Mengaktifkan' : 'Menonaktifkan') . " akun {$existing['nama']}");
    json(['message' => $baru ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.']);
}

// Edit data
$namaBaru = trim((string)($body['nama'] ?? $existing['nama']));
if (mb_strlen($namaBaru) < 3) jsonError('Nama minimal 3 karakter.');
$atasanId = $existing['atasanPimpinanId'] ?? null;
if (array_key_exists('atasanPimpinanId', $body)) {
    $atasanId = null;
    if ($body['atasanPimpinanId'] !== '' && $body['atasanPimpinanId'] !== null) {
        $atasanId = (int)$body['atasanPimpinanId'];
        $st = $pdo->prepare('SELECT COUNT(*) FROM pimpinan WHERE id=? AND aktif=1');
        $st->execute([$atasanId]);
        if ((int)$st->fetchColumn() <= 0) jsonError('Atasan langsung tidak valid.');
    }
}
$pdo->prepare('UPDATE employees SET nip=?, nama=?, pangkat=?, golongan=?, jabatan=?, unitKerja=?, nomorTelepon=?, alamat=?, atasanPimpinanId=? WHERE id=?')
    ->execute([
        $body['nip'] ?? $existing['nip'], $namaBaru,
        $body['pangkat'] ?? $existing['pangkat'], $body['golongan'] ?? $existing['golongan'],
        $body['jabatan'] ?? $existing['jabatan'], $body['unitKerja'] ?? $existing['unitKerja'],
        array_key_exists('nomorTelepon', $body) ? $body['nomorTelepon'] : $existing['nomorTelepon'],
        array_key_exists('alamat', $body) ? $body['alamat'] : $existing['alamat'],
        $atasanId, $id,
    ]);
if (!empty($body['username']) && $body['username'] !== $existing['username']) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username=?');
    $st->execute([$body['username']]);
    if ((int)$st->fetchColumn() > 0) jsonError('Username sudah digunakan.');
    $pdo->prepare('UPDATE users SET username=? WHERE id=?')->execute([$body['username'], (int)$existing['uid']]);
}
catatAudit((int)$user['id'], 'EDIT_PEGAWAI', "Mengubah data pegawai $namaBaru");
json(['message' => 'Data pegawai berhasil diperbarui.']);
