<?php
// Ambil path URL yang diminta browser
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rtrim($uri, '/');

// Jika membuka halaman utama (/), arahkan ke pages/index.php
if ($uri === '' || $uri === '/') {
    $target = __DIR__ . '/../pages/index.php';
} else {
    $target = __DIR__ . '/../pages' . $uri;
}

// Jika file .php ditemukan di folder pages/, jalankan file tersebut
if (is_file($target) && pathinfo($target, PATHINFO_EXTENSION) === 'php') {
    // Sesuaikan SCRIPT_NAME & PHP_SELF agar redirect/session/relative path tetap akurat
    $_SERVER['SCRIPT_NAME'] = $uri === '' ? '/index.php' : $uri;
    $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
    chdir(dirname($target));
    require $target;
    exit;
}

http_response_code(404);
echo "404 Not Found";