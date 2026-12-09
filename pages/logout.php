<?php
/** Logout. */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit('Metode tidak didukung.');
}
requireCsrfToken();
logoutUser();
redirect('/login.php');
