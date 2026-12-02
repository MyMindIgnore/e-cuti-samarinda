<?php
/** One-time bootstrap untuk admin pertama pada production. Jalankan hanya dari CLI. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/db.php';

if (App\APP_ENV !== 'production') {
    fwrite(STDERR, "APP_ENV harus production untuk memakai bootstrap ini.\n");
    exit(2);
}

$pdo = App\pdo();
if ((int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='ADMIN'")->fetchColumn() > 0) {
    fwrite(STDERR, "Admin sudah tersedia; bootstrap dihentikan tanpa perubahan.\n");
    exit(3);
}

$readLine = static function (string $label, bool $secret = false): string {
    fwrite(STDOUT, $label);
    $hidden = false;
    if ($secret && DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec')) {
        @shell_exec('stty -echo');
        $hidden = true;
    }
    $value = fgets(STDIN);
    if ($hidden) {
        @shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }
    return $value === false ? '' : rtrim($value, "\r\n");
};

$username = trim($readLine('Username admin: '));
if (!preg_match('/^[A-Za-z][A-Za-z0-9._-]{2,49}$/D', $username)) {
    fwrite(STDERR, "Username harus 3–50 karakter, diawali huruf, dan hanya memakai huruf, angka, titik, garis bawah, atau tanda hubung.\n");
    exit(4);
}

$password = $readLine('Password admin (minimal 12 karakter, ada huruf besar, huruf kecil, angka, dan simbol): ', true);
$confirm = $readLine('Ulangi password: ', true);
if (!hash_equals($password, $confirm)) {
    fwrite(STDERR, "Konfirmasi password tidak cocok.\n");
    exit(5);
}
if (strlen($password) < 12 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
    fwrite(STDERR, "Password tidak memenuhi syarat keamanan. Tidak ada akun yang dibuat.\n");
    exit(6);
}

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('INSERT INTO users (username,passwordHash,role,status) VALUES (?,?,\'ADMIN\',1)');
    $st->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
    $pdo->commit();
    fwrite(STDOUT, "Admin production berhasil dibuat. Simpan password di password manager; script ini tidak mencetaknya.\n");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "Pembuatan admin gagal; detail dicatat oleh PHP, bukan ditampilkan di sini.\n");
    exit(7);
}
