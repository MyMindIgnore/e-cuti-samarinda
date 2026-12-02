<?php
/** Profil pimpinan: data jabatan + username + ganti password. */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin();
if (!in_array($user['role'], ['PIMPINAN', 'PEJABAT'], true)) redirect(dashboardUrl($user));
if (!kolomAda('pimpinan', 'userId')) {
    setFlash('Fitur pimpinan belum tersedia. Jalankan migrasi database/upgrade_ttd.sql terlebih dahulu.', 'error');
    redirect('/login.php');
}
$pid = (int)($user['pimpinanId'] ?? 0);
$pim = $pid > 0 ? ambilPimpinan($pid) : null;
if (!$pim) { logoutUser(); redirect('/login.php'); }

$title = 'Profil Saya';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Profil Saya', 'Data pimpinan dan keamanan akun.') ?>

<div class="grid lg:grid-cols-2 gap-5">
<?= cardOpen() ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Data Pimpinan</h3>') ?>
<div class="px-5 py-4">
  <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
    <div><dt class="text-xs text-gray-500">Nama</dt><dd class="font-medium"><?= e($pim['nama']) ?></dd></div>
    <div><dt class="text-xs text-gray-500">NIP</dt><dd class="font-medium font-mono"><?= e($pim['nip'] ?? '-') ?></dd></div>
    <div><dt class="text-xs text-gray-500">Username</dt><dd class="font-medium"><?= e($pim['username'] ?? '-') ?></dd></div>
    <div><dt class="text-xs text-gray-500">Jabatan</dt><dd class="font-medium"><?= e($pim['jabatan'] ?? '-') ?></dd></div>
    <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Peran Tanda Tangan</dt><dd class="font-medium"><?= pimpinanAdalahKetua($pim) ? 'Ketua — Keputusan Pejabat (menerima semua pengajuan)' : 'Atasan Langsung — Pertimbangan (menerima pengajuan yang memilih Anda)' ?></dd></div>
  </dl>
</div>
</div>

<?= cardOpen() ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Ganti Kata Sandi</h3>') ?>
<div class="px-5 py-4">
  <form id="form-pass" class="space-y-4">
    <div><?= labelField('pl', 'Kata Sandi Lama', true) ?><?= inputField('pl', 'x', '', 'password', 'required') ?></div>
    <div class="grid sm:grid-cols-2 gap-4">
      <div><?= labelField('pb', 'Kata Sandi Baru', true) ?><?= inputField('pb', 'x', '', 'password', 'required placeholder="min. 6 karakter"') ?></div>
      <div><?= labelField('pk', 'Konfirmasi Kata Sandi Baru', true) ?><?= inputField('pk', 'x', '', 'password', 'required') ?></div>
    </div>
    <button type="submit" id="btn-pass" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-maroon-800 hover:bg-maroon-900 text-white">Ubah Kata Sandi</button>
  </form>
</div>
</div>
</div>

<script>
document.getElementById('form-pass').addEventListener('submit', async function (ev) {
  ev.preventDefault();
  var baru = document.getElementById('pb').value, konf = document.getElementById('pk').value;
  if (baru.length < 6) { toast('Kata sandi baru minimal 6 karakter.', 'error'); return; }
  if (baru !== konf) { toast('Konfirmasi kata sandi tidak sama.', 'error'); return; }
  var btn = document.getElementById('btn-pass');
  btn.disabled = true;
  try {
    var res = await fetch('/api/profil-password.php', {
      method: 'PATCH', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ passwordLama: document.getElementById('pl').value, passwordBaru: baru }),
    });
    var j = await res.json();
    toast(j.message || j.error || 'Selesai.', res.ok ? 'success' : 'error');
    if (res.ok) ev.target.reset();
  } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
  btn.disabled = false;
});
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
