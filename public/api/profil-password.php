<?php
/** API ganti password akun sendiri (PATCH). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
$method = strtoupper(post('_method', '') ?: ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method !== 'PATCH') jsonError('Metode tidak didukung.', 405);

$body = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$lama = (string)($body['passwordLama'] ?? '');
$baru = (string)($body['passwordBaru'] ?? '');
if ($lama === '' || $baru === '') jsonError('Password lama dan baru wajib diisi.');
if (strlen($baru) < 6) jsonError('Password baru minimal 6 karakter.');

$pdo = pdo();
$st = $pdo->prepare('SELECT passwordHash FROM users WHERE id=?');
$st->execute([(int)$user['id']]);
$row = $st->fetch();
if (!$row) jsonError('Akun tidak ditemukan.', 404);
if (!password_verify($lama, $row['passwordHash'])) jsonError('Password lama salah.');

$pdo->prepare('UPDATE users SET passwordHash=? WHERE id=?')->execute([password_hash($baru, PASSWORD_BCRYPT, ['cost' => 10]), (int)$user['id']]);
json(['message' => 'Password berhasil diubah.']);
