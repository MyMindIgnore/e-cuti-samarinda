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

    // Gunakan DATABASE_URL jika tersedia, atau rakit DSN dari DB_HOST/DB_PORT/DB_NAME
    $dbUrl = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? '');
    if ($dbUrl !== '') {
        $parts = parse_url($dbUrl);
        $host = $parts['host'] ?? DB_HOST;
        $port = $parts['port'] ?? 5432;
        $dbname = ltrim($parts['path'] ?? ('/' . DB_NAME), '/');
        $user = $parts['user'] ?? DB_USER;
        $pass = $parts['pass'] ?? DB_PASS;
        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=require', $host, $port, $dbname);
    } else {
        $port = (int)DB_PORT === 3306 ? 5432 : (int)DB_PORT;
        $user = DB_USER;
        $pass = DB_PASS;
        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=require', DB_HOST, $port, DB_NAME);
    }

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Koneksi database PostgreSQL gagal: ' . $e->getMessage());
    }
    return $pdo;
}