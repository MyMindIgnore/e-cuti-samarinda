<?php
/**
 * Runtime configuration loader.
 * Secrets live in environment variables or config.private.php outside public/.
 */

declare(strict_types=1);

namespace App;

$privateConfigPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.private.php';
$privateConfig = is_file($privateConfigPath) ? require $privateConfigPath : [];
if (!is_array($privateConfig)) {
    throw new \RuntimeException('config.private.php harus mengembalikan array konfigurasi.');
}

$getSetting = static function (string $key, mixed $default = '') use ($privateConfig): mixed {
    $value = getenv($key);
    if ($value !== false) return $value;
    return $privateConfig[$key] ?? $default;
};

$appEnv = strtolower((string)$getSetting('APP_ENV', 'production'));
if (!in_array($appEnv, ['local', 'test', 'production'], true)) {
    throw new \RuntimeException('APP_ENV harus local, test, atau production.');
}
if ($appEnv === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $requiredSetting) {
        if (trim((string)$getSetting($requiredSetting, '')) === '') {
            throw new \RuntimeException("Konfigurasi production $requiredSetting belum diisi.");
        }
    }
}

define(__NAMESPACE__ . '\\APP_ENV', $appEnv);
define(__NAMESPACE__ . '\\DB_HOST', (string)$getSetting('DB_HOST', '127.0.0.1'));
define(__NAMESPACE__ . '\\DB_PORT', (int)$getSetting('DB_PORT', 3306));
define(__NAMESPACE__ . '\\DB_NAME', (string)$getSetting('DB_NAME', 'ecuti'));
define(__NAMESPACE__ . '\\DB_USER', (string)$getSetting('DB_USER', 'root'));
define(__NAMESPACE__ . '\\DB_PASS', (string)$getSetting('DB_PASS', ''));

define(__NAMESPACE__ . '\\APP_TIMEZONE', (string)$getSetting('APP_TIMEZONE', 'Asia/Makassar'));
define(__NAMESPACE__ . '\\PRIVATE_STORAGE_DIR', (string)$getSetting('PRIVATE_STORAGE_DIR', ''));
define(__NAMESPACE__ . '\\WA_FONTTE_URL', (string)$getSetting('WA_FONTTE_URL', 'https://api.fonnte.com/send'));
define(__NAMESPACE__ . '\\WA_FONTTE_TOKEN', (string)$getSetting('WA_FONTTE_TOKEN', ''));
define(__NAMESPACE__ . '\\WA_ADMIN_PHONES', (string)$getSetting('WA_ADMIN_PHONES', ''));

define(__NAMESPACE__ . '\\APP_NAME', 'e-CUTI');
define(__NAMESPACE__ . '\\INSTANSI', 'Pengadilan Agama Samarinda Kelas I-A');
define(__NAMESPACE__ . '\\SESSION_LIFETIME', 8 * 60 * 60);
define(__NAMESPACE__ . '\\UPLOAD_DIR', 'uploads');
define(__NAMESPACE__ . '\\KETUA_NAMA', 'Rukayah S.Ag., M.H.');
define(__NAMESPACE__ . '\\KETUA_NIP', '197208141992032010');

date_default_timezone_set(APP_TIMEZONE);
