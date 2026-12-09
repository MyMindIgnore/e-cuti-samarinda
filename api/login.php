<?php
/** Halaman login (port dari app/login/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../src/bootstrap.php';

startSession();
$user = currentUser();
if ($user) redirect(dashboardUrl($user));

$error = '';
$callback = q('callbackUrl', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    $username = post('username');
    $password = post('password');
    if (loginAttemptsLimited($username)) {
        $error = 'Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit.';
    } else {
        $err = validasiLogin($username, $password);
        if ($err) {
            $error = $err[0];
        } else {
            $st = pdo()->prepare('SELECT u.*, e.id AS employeeId, COALESCE(e.nama, p.nama, u.username) AS nama, p.id AS pimpinanId
                                  FROM users u
                                  LEFT JOIN employees e ON e.userId=u.id
                                  LEFT JOIN pimpinan p ON p.userId=u.id
                                  WHERE u.username=? OR e.nip=? LIMIT 1');
            $st->execute([$username, $username]);
            $row = $st->fetch();
            if (!$row || !(int)$row['status'] || !password_verify($password, $row['passwordHash'])) {
                recordFailedLogin($username);
                $error = 'Username/NIP atau kata sandi salah, atau akun nonaktif.';
            } else {
                clearFailedLogins($username);
                loginUser($row);
                $cb = post('callbackUrl');
                if ($cb !== '' && str_starts_with($cb, '/') && !str_starts_with($cb, '//')) redirect($cb);
                redirect(dashboardUrl(currentUser()));
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk | e-CUTI PA Samarinda</title>
<link rel="icon" type="image/png" href="/assets/img/logo-pa-samarinda.png">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config = { theme: { extend: { colors: {
  maroon: {50:'#fdf3f3',100:'#fbe5e5',200:'#f6cfcf',300:'#efabab',400:'#e47f7f',500:'#d45c5c',600:'#b93f3f',700:'#971212',800:'#800000',900:'#5e0505',950:'#420303'},
  gold: {50:'#fbf9ec',100:'#f5edd0',200:'#ead9a1',300:'#dec06c',400:'#d4ab45',500:'#c5a038',600:'#a67e2c',700:'#855c25',800:'#6f4b26',900:'#603f25',950:'#382113'}
} } } };</script>
<link rel="stylesheet" href="/assets/css/app.css">
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-maroon-900 via-maroon-800 to-maroon-950 flex items-center justify-center p-4">
<div id="toast-wrap"></div>
<div class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden grid md:grid-cols-2 animate-fade-in">
  <div class="hidden md:flex flex-col items-center justify-center bg-maroon-800 text-white p-10 text-center">
    <img src="/assets/img/logo-pa-samarinda.png" alt="Logo PA Samarinda" class="h-28 w-auto object-contain bg-white/95 rounded-2xl p-2">
    <h2 class="text-2xl font-bold mt-6">e-CUTI</h2>
    <p class="text-sm text-maroon-100 mt-1">Pengadilan Agama Samarinda Kelas I-A</p>
    <p class="text-xs text-maroon-200 mt-4 leading-relaxed">Sistem Informasi Permohonan Cuti<br>cepat, transparan, dan terdokumentasi.</p>
  </div>
  <div class="p-6 sm:p-10">
    <div class="md:hidden flex items-center gap-2.5 mb-6">
      <img src="/assets/img/logo-pa-samarinda.png" alt="Logo" class="h-12 w-auto object-contain">
      <div class="leading-tight"><p class="font-bold text-maroon-800 text-xl">e-CUTI</p><p class="text-gray-500 text-xs">PA Samarinda Kelas I-A</p></div>
    </div>
    <h1 class="text-xl font-bold text-gray-800">Masuk Aplikasi</h1>
    <p class="text-sm text-gray-500 mb-6">Gunakan NIP atau username Anda.</p>
    <?php if ($error): ?>
    <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" class="space-y-4">
      <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="callbackUrl" value="<?= e($callback) ?>">
      <div>
        <?= labelField('username', 'NIP / Username', true) ?>
        <?= inputField('username', 'username', post('username'), 'text', 'required autocomplete="username" placeholder="cth: 198103152005011001"') ?>
      </div>
      <div>
        <?= labelField('password', 'Kata Sandi', true) ?>
        <div class="relative">
          <?= inputField('password', 'password', '', 'password', 'required autocomplete="current-password" placeholder="••••••••" class="pr-10"') ?>
          <button type="button" onclick="var i=document.getElementById('password');i.type=i.type==='password'?'text':'password'" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"><i data-lucide="eye" class="w-5 h-5"></i></button>
        </div>
      </div>
      <button type="submit" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg transition-colors px-4 py-2.5 text-sm bg-maroon-800 hover:bg-maroon-900 text-white">
        <i data-lucide="log-in" class="w-4 h-4"></i> Masuk
      </button>
    </form>
    <p class="text-sm text-gray-500 mt-5 text-center">Belum punya akun? <a href="/register.php" class="text-maroon-700 font-medium hover:underline">Daftar mandiri</a></p>
    <p class="text-xs text-gray-400 mt-6 text-center">&copy; 2026 e-CUTI • Pengadilan Agama Samarinda Kelas I-A</p>
  </div>
</div>
<script src="/assets/js/app.js"></script>
</body>
</html>
