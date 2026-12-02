<?php
/** Bootstrap: dimuat di setiap halaman & API. */

declare(strict_types=1);

namespace App;

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/validasi.php';
require_once __DIR__ . '/leave.php';
require_once __DIR__ . '/laporan.php';
require_once __DIR__ . '/hari_libur.php';
require_once __DIR__ . '/whatsapp.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/surat.php';
require_once __DIR__ . '/surat-docx.php';
