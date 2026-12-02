<?php
/**
 * Contoh private config.
 * Salin file ini ke root project sebagai config.private.php, isi kredensial lokal/hosting,
 * dan pastikan tetap di luar public/ serta document root. Jangan commit file hasil salinan.
 */

return [
    'APP_ENV' => 'production',
    'DB_HOST' => 'localhost',
    'DB_PORT' => 3306,
    'DB_NAME' => 'cpaneluser_ecuti',
    'DB_USER' => 'cpaneluser_app',
    'DB_PASS' => 'REPLACE_WITH_UNIQUE_STRONG_PASSWORD',
    'APP_TIMEZONE' => 'Asia/Makassar',
    'PRIVATE_STORAGE_DIR' => '/home/cpaneluser/ecuti-private-files', // wajib berada di luar public_html
    'WA_FONTTE_URL' => 'https://api.fonnte.com/send',
    'WA_FONTTE_TOKEN' => 'REPLACE_OR_LEAVE_EMPTY_TO_DISABLE',
    'WA_ADMIN_PHONES' => '',
];
