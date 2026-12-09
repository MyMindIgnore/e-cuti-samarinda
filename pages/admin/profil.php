<?php
/** Profil admin: ganti kata sandi (port dari app/admin/profil/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('ADMIN');

$title = 'Profil Saya';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Profil Saya', 'Kelola keamanan akun administrator.') ?>

<?= cardOpen('max-w-2xl') ?>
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
