<?php
/** Profil pegawai: data kepegawaian + kontak + ganti password (port dari app/pegawai/profil/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('PEGAWAI');
$empId = (int)$user['employeeId'];
$pdo = pdo();

$st = $pdo->prepare('SELECT e.*, u.username FROM employees e JOIN users u ON u.id=e.userId WHERE e.id=?');
$st->execute([$empId]);
$emp = $st->fetch();

$title = 'Profil Saya';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Profil Saya', 'Data kepegawaian, kontak, dan keamanan akun.') ?>

<div class="grid lg:grid-cols-2 gap-5">
<?= cardOpen() ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Data Kepegawaian</h3>') ?>
<div class="px-5 py-4">
  <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
    <div><dt class="text-xs text-gray-500">Nama</dt><dd class="font-medium"><?= e($emp['nama']) ?></dd></div>
    <div><dt class="text-xs text-gray-500">NIP</dt><dd class="font-medium font-mono"><?= e($emp['nip']) ?></dd></div>
    <div><dt class="text-xs text-gray-500">Username</dt><dd class="font-medium"><?= e($emp['username']) ?></dd></div>
    <div><dt class="text-xs text-gray-500">Pangkat / Golongan</dt><dd class="font-medium"><?= e($emp['pangkat']) ?> / <?= e($emp['golongan']) ?></dd></div>
    <div><dt class="text-xs text-gray-500">Jabatan</dt><dd class="font-medium"><?= e($emp['jabatan']) ?></dd></div>
    <div><dt class="text-xs text-gray-500">Unit Kerja</dt><dd class="font-medium"><?= e($emp['unitKerja']) ?></dd></div>
  </dl>
</div>
</div>

<?= cardOpen() ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Kontak</h3>') ?>
<div class="px-5 py-4">
  <form id="form-kontak" class="space-y-4">
    <div><?= labelField('telp', 'Nomor Telepon / WA') ?><?= inputField('telp', 'x', $emp['nomorTelepon'] ?? '', 'text', 'placeholder="08xxxxxxxxxx"') ?></div>
    <div><?= labelField('alamat', 'Alamat') ?><?= textareaField('alamat', 'x', $emp['alamat'] ?? '', 'rows="2"') ?></div>
    <button type="submit" id="btn-kontak" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-maroon-800 hover:bg-maroon-900 text-white">Simpan Kontak</button>
  </form>
</div>
</div>
</div>

<?= cardOpen('mt-5 max-w-2xl') ?>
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

<script>
var EID = <?= $empId ?>;
document.getElementById('form-kontak').addEventListener('submit', async function (ev) {
  ev.preventDefault();
  var btn = document.getElementById('btn-kontak');
  btn.disabled = true;
  try {
    var res = await fetch('/api/pegawai-detail.php?id=' + EID, {
      method: 'PATCH', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ nomorTelepon: document.getElementById('telp').value, alamat: document.getElementById('alamat').value }),
    });
    var j = await res.json();
    toast(j.message || j.error || 'Selesai.', res.ok ? 'success' : 'error');
  } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
  btn.disabled = false;
});
document.getElementById('form-pass').addEventListener('submit', async function (ev) {
  ev.preventDefault();
  var baru = document.getElementById('pb').value, konf = document.getElementById('pk').value;
  if (baru.length < 6) { toast('Kata sandi baru minimal 6 karakter.', 'error'); return; }
  if (baru !== konf) { toast('Konfirmasi kata sandi tidak sama.', 'error'); return; }
  var btn = document.getElementById('btn-pass');
  btn.disabled = true;
  try {
    var res = await fetch('/api/pegawai-detail.php?id=' + EID, {
      method: 'PATCH', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ aksi: 'GANTI_PASSWORD', passwordLama: document.getElementById('pl').value, passwordBaru: baru }),
    });
    var j = await res.json();
    toast(j.message || j.error || 'Selesai.', res.ok ? 'success' : 'error');
    if (res.ok) ev.target.reset();
  } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
  btn.disabled = false;
});
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
