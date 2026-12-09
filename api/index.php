<?php
// Ambil path URL yang diminta browser
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$cleanUri = rtrim($uri, '/');

// Jika diakses lewat PHP Built-in Server (lokal) dan yang diminta adalah file statis (CSS, JS, gambar, font)
if (PHP_SAPI === 'cli-server' && $cleanUri !== '') {
    $staticFile = __DIR__ . '/../pages' . $cleanUri;
    if (is_file($staticFile) && pathinfo($staticFile, PATHINFO_EXTENSION) !== 'php') {
        return false; // Biarkan server C bawaan PHP langsung mengirim file statis
    }
}

// Tentukan target file PHP di folder pages/
if ($cleanUri === '') {
    $target = __DIR__ . '/../pages/index.php';
    $scriptName = '/index.php';
} else {
    $candidate = __DIR__ . '/../pages' . $cleanUri;
    if (is_dir($candidate) && is_file($candidate . '/index.php')) {
        // Jika URL mengarah ke folder (misal /admin atau /admin/), arahkan ke index.php di dalamnya
        $target = $candidate . '/index.php';
        $scriptName = $cleanUri . '/index.php';
    } else {
        $target = $candidate;
        $scriptName = $cleanUri;
    }
}

// Jika file .php ditemukan di folder pages/, jalankan file tersebut
if (is_file($target) && pathinfo($target, PATHINFO_EXTENSION) === 'php') {
    $_SERVER['SCRIPT_NAME'] = $scriptName;
    $_SERVER['PHP_SELF'] = $scriptName;
    chdir(dirname($target));
    require $target;
    exit;
}

http_response_code(404);
echo "404 Not Found";