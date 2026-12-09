<?php
/** API audit log (admin). Query: q, page, limit. */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
requireApiAdmin($user);

$qq = q('q');
$page = max(1, (int)(q('page', '1')));
$limit = min(100, max(1, (int)(q('limit', '20'))));

$where = ''; $params = [];
if ($qq !== '') {
    $where = 'WHERE (a.action LIKE ? OR a.description LIKE ? OR u.username LIKE ?)';
    $params = ["%$qq%", "%$qq%", "%$qq%"];
}
$st = pdo()->prepare("SELECT COUNT(*) FROM audit_logs a JOIN users u ON u.id=a.userId $where");
$st->execute($params);
$total = (int)$st->fetchColumn();

$st = pdo()->prepare("SELECT a.*, u.username FROM audit_logs a JOIN users u ON u.id=a.userId $where
                      ORDER BY a.createdAt DESC LIMIT ? OFFSET ?");
$params[] = $limit; $params[] = ($page - 1) * $limit;
$st->execute($params);
json(['data' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'limit' => $limit]);
