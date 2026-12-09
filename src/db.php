<?php
/** Koneksi PDO singleton (PostgreSQL / Neon DB). */

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

function pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbUrl = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? '');
    if ($dbUrl !== '') {
        $parts = parse_url($dbUrl);
        $host = $parts['host'] ?? DB_HOST;
        $port = $parts['port'] ?? 5432;
        $dbname = ltrim($parts['path'] ?? ('/' . DB_NAME), '/');
        $user = $parts['user'] ?? DB_USER;
        $pass = $parts['pass'] ?? DB_PASS;
    } else {
        $host = DB_HOST;
        $port = (int)DB_PORT === 3306 ? 5432 : (int)DB_PORT;
        $dbname = DB_NAME;
        $user = DB_USER;
        $pass = DB_PASS;
    }

    // Tambahkan Endpoint ID otomatis untuk libpq versi lama (XAMPP Windows)
    $options = '';
    if (str_contains($host, 'neon.tech') && preg_match('/^(ep-[^.]+?)(?:-pooler)?\./', $host, $m)) {
        $options = ';options=\'endpoint=' . $m[1] . '\'';
    }

    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=require%s', $host, $port, $dbname, $options);

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => true,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Koneksi database PostgreSQL gagal: ' . $e->getMessage());
    }
    return $pdo;
}