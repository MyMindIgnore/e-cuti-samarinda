<?php
/** API daftar jenis cuti aktif (untuk dropdown). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

requireApiUser();
json(['data' => pdo()->query('SELECT * FROM leave_types WHERE aktif=1 ORDER BY id ASC')->fetchAll()]);
