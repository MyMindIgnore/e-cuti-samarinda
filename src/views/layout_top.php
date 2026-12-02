<?php
/**
 * Awal layout dashboard (head + sidebar + header + <main>).
 * Variabel yang diharapkan: $title (string), $user (array dari requireLogin).
 */

use function App\e;
use function App\csrfToken;

$role = $user['role'];
$isAdmin = $role === 'ADMIN';
$isPimpinan = $role === 'PIMPINAN';
$isPejabat = $role === 'PEJABAT';
// Sekretaris tetap pimpinan (dashboard + Permohonan untuk Saya) sekaligus bisa mengajukan cuti.
$isSekretaris = $isPimpinan && \App\adalahSekretaris($user);
$base = $isAdmin ? '/admin' : ($isPimpinan ? '/pimpinan' : ($isPejabat ? '/pegawai' : '/pegawai'));

$menu = $isAdmin ? [
  ['href' => '/admin/', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
  ['href' => '/admin/permohonan.php', 'label' => 'Permohonan Cuti', 'icon' => 'file-text'],
  ['href' => '/admin/pegawai.php', 'label' => 'Data Pegawai', 'icon' => 'users'],
  ['href' => '/admin/pimpinan.php', 'label' => 'Pimpinan & Atasan', 'icon' => 'user-cog'],
  ['href' => '/admin/jatah-cuti.php', 'label' => 'Jatah Cuti', 'icon' => 'pie-chart'],
  ['href' => '/admin/kalender.php', 'label' => 'Kalender Cuti', 'icon' => 'calendar-days'],
  ['href' => '/admin/laporan.php', 'label' => 'Laporan', 'icon' => 'bar-chart-3'],
  ['href' => '/admin/audit-log.php', 'label' => 'Audit Log', 'icon' => 'scroll-text'],
] : ($isSekretaris ? [
  ['href' => '/pimpinan/', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
  ['href' => '/pimpinan/permohonan.php', 'label' => 'Permohonan untuk Saya', 'icon' => 'file-text'],
  ['href' => '/pegawai/ajukan-cuti.php', 'label' => 'Ajukan Cuti', 'icon' => 'file-plus-2'],
  ['href' => '/pegawai/riwayat.php', 'label' => 'Riwayat Pengajuan', 'icon' => 'history'],
  ['href' => '/pegawai/jatah-cuti.php', 'label' => 'Jatah Cuti Saya', 'icon' => 'pie-chart'],
  ['href' => '/pegawai/kalender.php', 'label' => 'Kalender Cuti', 'icon' => 'calendar-days'],
  ['href' => '/pimpinan/profil.php', 'label' => 'Profil Saya', 'icon' => 'user-round'],
] : ($isPimpinan ? [
  ['href' => '/pimpinan/', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
  ['href' => '/pimpinan/permohonan.php', 'label' => 'Permohonan untuk Saya', 'icon' => 'file-text'],
  ['href' => '/pimpinan/profil.php', 'label' => 'Profil Saya', 'icon' => 'user-round'],
] : ($isPejabat ? [
  ['href' => '/pegawai/', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
  ['href' => '/pimpinan/permohonan.php', 'label' => 'Permohonan untuk Saya', 'icon' => 'file-text'],
  ['href' => '/pegawai/ajukan-cuti.php', 'label' => 'Ajukan Cuti', 'icon' => 'file-plus-2'],
  ['href' => '/pegawai/riwayat.php', 'label' => 'Riwayat Pengajuan', 'icon' => 'history'],
  ['href' => '/pegawai/jatah-cuti.php', 'label' => 'Jatah Cuti Saya', 'icon' => 'pie-chart'],
  ['href' => '/pegawai/kalender.php', 'label' => 'Kalender Cuti', 'icon' => 'calendar-days'],
  ['href' => '/pegawai/profil.php', 'label' => 'Profil Saya', 'icon' => 'user-round'],
] : [
  ['href' => '/pegawai/', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
  ['href' => '/pegawai/ajukan-cuti.php', 'label' => 'Ajukan Cuti', 'icon' => 'file-plus-2'],
  ['href' => '/pegawai/riwayat.php', 'label' => 'Riwayat Pengajuan', 'icon' => 'history'],
  ['href' => '/pegawai/jatah-cuti.php', 'label' => 'Jatah Cuti Saya', 'icon' => 'pie-chart'],
  ['href' => '/pegawai/kalender.php', 'label' => 'Kalender Cuti', 'icon' => 'calendar-days'],
  ['href' => '/pegawai/profil.php', 'label' => 'Profil Saya', 'icon' => 'user-round'],
])));

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$inisial = strtoupper(mb_substr($user['name'] ?? '?', 0, 1));
$flash = $_SESSION['flash'] ?? null;
$csrf = csrfToken();
unset($_SESSION['flash']);

function menuAktif(string $href, string $path, string $base): bool {
  if ($href === $base . '/' ) return $path === $href || $path === rtrim($href, '/') || $path === $base || $path === $base . '/index.php';
  return $path === $href || str_starts_with($path, rtrim($href, '.php') . '/') || str_starts_with($path, $href);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= e($csrf) ?>">
<title><?= e($title ?? 'e-CUTI') ?> | e-CUTI PA Samarinda</title>
<link rel="icon" type="image/png" href="/assets/img/logo-pa-samarinda.png">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
  theme: { extend: {
    colors: {
      maroon: {50:'#fdf3f3',100:'#fbe5e5',200:'#f6cfcf',300:'#efabab',400:'#e47f7f',500:'#d45c5c',600:'#b93f3f',700:'#971212',800:'#800000',900:'#5e0505',950:'#420303'},
      gold: {50:'#fbf9ec',100:'#f5edd0',200:'#ead9a1',300:'#dec06c',400:'#d4ab45',500:'#c5a038',600:'#a67e2c',700:'#855c25',800:'#6f4b26',900:'#603f25',950:'#382113'}
    }
  }}
};
</script>
<link rel="stylesheet" href="/assets/css/app.css">
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="/assets/js/app.js"></script>
</head>
<body class="antialiased">
<div id="toast-wrap"></div>
<?php if ($flash): ?>
<div id="flash-toast" data-msg="<?= e($flash['msg']) ?>" data-type="<?= e($flash['type'] ?? 'success') ?>" class="hidden"></div>
<?php endif; ?>

<div class="flex min-h-screen">
  <!-- Sidebar desktop -->
  <aside class="hidden lg:flex flex-col w-64 flex-shrink-0 bg-white border-r border-gray-200 min-h-screen sticky top-0 h-screen print:hidden">
    <div class="px-5 py-5 border-b border-gray-100">
      <div class="flex items-center gap-2.5">
        <img src="/assets/img/logo-pa-samarinda.png" alt="Logo" class="h-11 w-auto object-contain">
        <div class="leading-tight">
          <p class="font-bold text-maroon-800 text-lg">e-CUTI</p>
          <p class="text-gray-500 text-[10px]">PA Samarinda Kelas I-A</p>
        </div>
      </div>
      <p class="text-[11px] text-gray-500 mt-2 leading-snug">Sistem Informasi Permohonan Cuti<br>Pengadilan Agama Samarinda Kelas I-A</p>
    </div>
    <div class="flex-1 overflow-y-auto py-4">
      <nav class="space-y-1 px-3">
        <?php foreach ($menu as $m): $aktif = menuAktif($m['href'], $path, $base); ?>
        <a href="<?= e($m['href']) ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= $aktif ? 'bg-maroon-800 text-white shadow-sm' : 'text-gray-600 hover:bg-maroon-50 hover:text-maroon-900' ?>">
          <i data-lucide="<?= e($m['icon']) ?>" class="w-[19px] h-[19px]"></i><?= e($m['label']) ?>
        </a>
        <?php endforeach; ?>
      </nav>
    </div>
    <div class="px-5 py-4 border-t border-gray-100">
      <p class="text-[11px] text-gray-400"><?= $isAdmin ? 'Panel Administrator' : ($isPimpinan ? 'Panel Pimpinan' : ($isPejabat ? 'Panel Pejabat' : 'Panel Pegawai')) ?> • v1.0</p>
    </div>
  </aside>

  <!-- Drawer mobile -->
  <div id="mobile-sidebar" class="hidden fixed inset-0 z-40 lg:hidden print:hidden">
    <div class="absolute inset-0 bg-black/50" onclick="toggleMobileSidebar(false)"></div>
    <aside class="absolute left-0 top-0 bottom-0 w-72 bg-white shadow-xl flex flex-col animate-fade-in">
      <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
        <div class="flex items-center gap-2">
          <img src="/assets/img/logo-pa-samarinda.png" alt="Logo" class="h-9 w-auto object-contain">
          <p class="font-bold text-maroon-800">e-CUTI</p>
        </div>
        <button onclick="toggleMobileSidebar(false)" class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-500" aria-label="Tutup menu">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>
      <div class="flex-1 overflow-y-auto py-4">
        <nav class="space-y-1 px-3">
          <?php foreach ($menu as $m): $aktif = menuAktif($m['href'], $path, $base); ?>
          <a href="<?= e($m['href']) ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= $aktif ? 'bg-maroon-800 text-white shadow-sm' : 'text-gray-600 hover:bg-maroon-50 hover:text-maroon-900' ?>">
            <i data-lucide="<?= e($m['icon']) ?>" class="w-[19px] h-[19px]"></i><?= e($m['label']) ?>
          </a>
          <?php endforeach; ?>
        </nav>
      </div>
      <div class="px-5 py-4 border-t border-gray-100">
        <p class="text-[11px] text-gray-400">Sistem Informasi Permohonan Cuti</p>
      </div>
    </aside>
  </div>

  <div class="flex-1 flex flex-col min-w-0">
    <!-- Header -->
    <header class="sticky top-0 z-30 bg-maroon-800 text-white shadow-md print:hidden">
      <div class="flex items-center gap-3 px-4 sm:px-6 h-16">
        <button onclick="toggleMobileSidebar(true)" class="lg:hidden p-2 -ml-2 rounded-lg hover:bg-maroon-700" aria-label="Buka menu">
          <i data-lucide="menu" class="w-[22px] h-[22px]"></i>
        </button>
        <div class="flex-1 min-w-0">
          <p class="text-[11px] sm:text-xs text-gold-200 leading-tight">Pengadilan Agama Samarinda Kelas I-A</p>
          <p class="font-bold text-sm sm:text-base leading-tight truncate">e-CUTI <span class="hidden sm:inline font-normal text-maroon-100">• Sistem Informasi Permohonan Cuti</span></p>
        </div>
        <a href="<?= $base ?>/notifikasi.php" class="relative p-2 rounded-lg hover:bg-maroon-700" aria-label="Notifikasi">
          <i data-lucide="bell" class="w-5 h-5"></i>
          <span id="notif-count" data-base="<?= $base ?>/notifikasi.php" class="hidden absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-gold-500 text-[10px] font-bold items-center justify-center text-maroon-900"></span>
        </a>
        <div class="relative">
          <button id="user-menu-btn" onclick="toggleUserMenu()" class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-maroon-700">
            <div class="w-8 h-8 rounded-full bg-gold-500 flex items-center justify-center font-bold text-sm text-maroon-900"><?= e($inisial) ?></div>
            <div class="hidden sm:block text-left leading-tight">
              <p class="text-sm font-medium max-w-[140px] truncate"><?= e($user['name']) ?></p>
              <p class="text-[11px] text-maroon-200"><?= $isAdmin ? 'Administrator' : ($isPimpinan ? 'Pimpinan' : ($isPejabat ? 'Pejabat' : 'Pegawai')) ?></p>
            </div>
            <i data-lucide="chevron-down" class="w-4 h-4 hidden sm:block"></i>
          </button>
          <div id="user-menu" class="hidden absolute right-0 mt-1 w-44 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50 text-gray-700">
            <a href="<?= $base ?>/profil.php" class="block px-4 py-2 text-sm hover:bg-gray-100">Profil Saya</a>
            <form method="post" action="/logout.php">
              <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
              <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 flex items-center gap-2">
                <i data-lucide="log-out" class="w-[15px] h-[15px]"></i> Keluar
              </button>
            </form>
          </div>
        </div>
      </div>
    </header>

    <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto animate-fade-in print:max-w-none print:p-0 print:bg-white">
