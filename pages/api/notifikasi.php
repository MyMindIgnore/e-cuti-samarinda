<?php
/** API notifikasi user yang login. GET: daftar (?unread=true = hitung saja). PATCH: tandai dibaca ({id?} / semua). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
$method = strtoupper(post('_method', '') ?: ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$pdo = pdo();

if ($method === 'GET') {
    if (q('unread') === 'true') {
        $st = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE userId=? AND isRead=0');
        $st->execute([(int)$user['id']]);
        json(['unread' => (int)$st->fetchColumn()]);
    }
    $page = max(1, (int)(q('page', '1')));
    $limit = min(50, max(1, (int)(q('limit', '20'))));
    $st = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE userId=?');
    $st->execute([(int)$user['id']]);
    $total = (int)$st->fetchColumn();
    $st = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE userId=? AND isRead=0');
    $st->execute([(int)$user['id']]);
    $unread = (int)$st->fetchColumn();
    $st = $pdo->prepare('SELECT * FROM notifications WHERE userId=? ORDER BY createdAt DESC LIMIT ? OFFSET ?');
    $st->execute([(int)$user['id'], $limit, ($page - 1) * $limit]);
    json(['data' => $st->fetchAll(), 'total' => $total, 'unread' => $unread, 'page' => $page, 'limit' => $limit]);
}

if ($method === 'PATCH') {
    $body = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    if (!empty($body['id'])) {
        $pdo->prepare('UPDATE notifications SET isRead=1 WHERE id=? AND userId=?')->execute([(int)$body['id'], (int)$user['id']]);
    } else {
        $pdo->prepare('UPDATE notifications SET isRead=1 WHERE userId=?')->execute([(int)$user['id']]);
    }
    json(['message' => 'Notifikasi ditandai dibaca.']);
}

jsonError('Metode tidak didukung.', 405);
