<?php
/** Registrasi mandiri pegawai (port dari app/register + api/register). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../src/bootstrap.php';

startSession();
if (currentUser()) redirect(dashboardUrl(currentUser()));
if (APP_ENV === 'production') {
    http_response_code(404);
    exit('Pendaftaran mandiri dinonaktifkan. Hubungi administrator untuk membuat akun.');
}

$error = '';
$old = [];
$tahun = (int)date('Y');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    $d = [
        'username' => post('username'), 'password' => post('password'), 'konfirmasi' => post('konfirmasi'),
        'nip' => post('nip'), 'nama' => post('nama'),
        'pangkat' => post('pangkat', '-'), 'golongan' => post('golongan', '-'),
        'jabatan' => post('jabatan', '-'), 'unitKerja' => post('unitKerja', '-'),
        'nomorTelepon' => post('nomorTelepon'), 'alamat' => post('alamat'),
    ];
    $old = $d;
    $err = validasiRegister($d);
    if (empty($_POST['pernyataan'])) $err[] = 'Anda harus menyetujui pernyataan kebenaran data.';
    if (!$err) {
        $pdo = pdo();
        $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username=?');
        $c->execute([$d['username']]);
        if ((int)$c->fetchColumn() > 0) $err[] = 'Username sudah dipakai.';
        $c = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE nip=?');
        $c->execute([$d['nip']]);
        if ((int)$c->fetchColumn() > 0) $err[] = 'NIP sudah terdaftar.';
    }
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('INSERT INTO users (username, passwordHash, role, status) VALUES (?, ?, ?, 1)');
            $st->execute([$d['username'], password_hash($d['password'], PASSWORD_BCRYPT, ['cost' => 10]), 'PEGAWAI']);
            $userId = (int)$pdo->lastInsertId();
            $st = $pdo->prepare('INSERT INTO employees (userId, nip, nama, pangkat, golongan, jabatan, unitKerja, nomorTelepon, alamat)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$userId, $d['nip'], $d['nama'], $d['pangkat'], $d['golongan'], $d['jabatan'], $d['unitKerja'],
                          $d['nomorTelepon'] !== '' ? $d['nomorTelepon'] : null, $d['alamat'] !== '' ? $d['alamat'] : null]);
            $employeeId = (int)$pdo->lastInsertId();
            // Jatah cuti tahunan tahun berjalan
            $st = $pdo->prepare('SELECT id FROM leave_types WHERE nama=? LIMIT 1');
            $st->execute(['Cuti Tahunan']);
            if ($ctId = $st->fetchColumn()) {
                $pdo->prepare('INSERT INTO leave_entitlements (employeeId, leaveTypeId, tahun, hakCuti) VALUES (?, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE hakCuti=VALUES(hakCuti)')
                    ->execute([$employeeId, $ctId, $tahun, HAK_CUTI_TAHUNAN_DEFAULT]);
            }
            buatNotifikasi($userId, 'Selamat Datang di e-CUTI',
                "Akun Anda berhasil dibuat. Jatah cuti tahunan $tahun sebesar " . HAK_CUTI_TAHUNAN_DEFAULT . " hari telah tersedia. Silakan ajukan cuti melalui menu Ajukan Cuti.");
            foreach (semuaAdminAktif() as $a) {
                buatNotifikasi((int)$a['id'], 'Pegawai Baru Mendaftar',
                    "{$d['nama']} (NIP: {$d['nip']}) mendaftar akun mandiri. Mohon periksa kelengkapan datanya.");
            }
            catatAudit($userId, 'REGISTER_MANDIRI', "Registrasi mandiri {$d['nama']} (NIP: {$d['nip']})");
            $pdo->commit();
            kirimWaAdmin(waIntro('👤 PEGAWAI BARU MENDAFTAR')
                . "\nNama: {$d['nama']}\nNIP: {$d['nip']}\nMohon periksa kelengkapan datanya di aplikasi e-CUTI.");
            $st = $pdo->prepare('SELECT u.*, e.id AS employeeId, e.nama FROM users u LEFT JOIN employees e ON e.userId=u.id WHERE u.id=?');
            $st->execute([$userId]);
            loginUser($st->fetch());
            setFlash('Pendaftaran berhasil. Selamat datang di e-CUTI!');
            redirect('/pegawai/');
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Pendaftaran gagal: ' . $e->getMessage();
        }
    } else {
        $error = $err[0];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar | e-CUTI PA Samarinda</title>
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
<div class="w-full max-w-2xl bg-white rounded-2xl shadow-2xl p-6 sm:p-8 animate-fade-in">
  <div class="flex items-center gap-3 mb-1">
    <img src="/assets/img/logo-pa-samarinda.png" alt="Logo" class="h-12 w-auto object-contain">
    <div class="leading-tight"><p class="font-bold text-maroon-800 text-xl">e-CUTI</p><p class="text-gray-500 text-xs">Pendaftaran Akun Pegawai</p></div>
  </div>
  <h1 class="text-xl font-bold text-gray-800 mt-3">Daftar Mandiri</h1>
  <p class="text-sm text-gray-500 mb-6">Lengkapi data akun, identitas, dan kontak Anda.</p>
  <?php if ($error): ?>
  <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700"><?= e($error) ?></div>
  <?php endif; ?>
  <form method="post" class="space-y-6">
    <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
    <div>
      <h2 class="text-sm font-semibold text-maroon-800 border-b border-maroon-100 pb-2 mb-3">1. Data Akun</h2>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><?= labelField('username', 'Username', true) ?><?= inputField('username', 'username', $old['username'] ?? '', 'text', 'required placeholder="huruf/angka/titik"') ?></div>
        <div></div>
        <div><?= labelField('password', 'Kata Sandi', true) ?><?= inputField('password', 'password', '', 'password', 'required placeholder="min. 6 karakter"') ?></div>
        <div><?= labelField('konfirmasi', 'Konfirmasi Kata Sandi', true) ?><?= inputField('konfirmasi', 'konfirmasi', '', 'password', 'required') ?></div>
      </div>
    </div>
    <div>
      <h2 class="text-sm font-semibold text-maroon-800 border-b border-maroon-100 pb-2 mb-3">2. Identitas Kepegawaian</h2>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><?= labelField('nip', 'NIP', true) ?><?= inputField('nip', 'nip', $old['nip'] ?? '', 'text', 'required') ?></div>
        <div><?= labelField('nama', 'Nama Lengkap', true) ?><?= inputField('nama', 'nama', $old['nama'] ?? '', 'text', 'required') ?></div>
        <div><?= labelField('pangkat', 'Pangkat') ?><?= inputField('pangkat', 'pangkat', $old['pangkat'] ?? '', 'text') ?></div>
        <div><?= labelField('golongan', 'Golongan') ?><?= inputField('golongan', 'golongan', $old['golongan'] ?? '', 'text') ?></div>
        <div><?= labelField('jabatan', 'Jabatan') ?><?= inputField('jabatan', 'jabatan', $old['jabatan'] ?? '', 'text') ?></div>
        <div><?= labelField('unitKerja', 'Unit Kerja') ?><?= inputField('unitKerja', 'unitKerja', $old['unitKerja'] ?? '', 'text') ?></div>
      </div>
    </div>
    <div>
      <h2 class="text-sm font-semibold text-maroon-800 border-b border-maroon-100 pb-2 mb-3">3. Kontak</h2>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><?= labelField('nomorTelepon', 'Nomor Telepon / WA') ?><?= inputField('nomorTelepon', 'nomorTelepon', $old['nomorTelepon'] ?? '', 'text', 'placeholder="08xxxxxxxxxx"') ?></div>
        <div><?= labelField('alamat', 'Alamat') ?><?= inputField('alamat', 'alamat', $old['alamat'] ?? '', 'text') ?></div>
      </div>
    </div>
    <label class="flex items-start gap-2 text-sm text-gray-600">
      <input type="checkbox" name="pernyataan" value="1" class="mt-1 accent-red-800" required>
      <span>Saya menyatakan bahwa seluruh data yang saya isi adalah benar.</span>
    </label>
    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg transition-colors px-4 py-2.5 text-sm bg-maroon-800 hover:bg-maroon-900 text-white">
      <i data-lucide="user-plus" class="w-4 h-4"></i> Daftar Akun
    </button>
  </form>
  <p class="text-sm text-gray-500 mt-5 text-center">Sudah punya akun? <a href="/login.php" class="text-maroon-700 font-medium hover:underline">Masuk</a></p>
  <p class="text-xs text-gray-400 mt-6 text-center">&copy; 2026 e-CUTI • Pengadilan Agama Samarinda Kelas I-A</p>
</div>
<script src="/assets/js/app.js"></script>
</body>
</html>
