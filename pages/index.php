<?php
/** Akar aplikasi: arahkan sesuai sesi. */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../src/bootstrap.php';

$user = currentUser();
redirect($user ? dashboardUrl($user) : '/login.php');
