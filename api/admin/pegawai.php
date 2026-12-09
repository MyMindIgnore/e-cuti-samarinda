<?php
/** Data pegawai admin: tabel + tambah + reset password + aktif/nonaktif (port dari app/admin/pegawai/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('ADMIN');
$tahunIni = (int)date('Y');

$title = 'Data Pegawai';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Data Pegawai', '', '<button onclick="openModal(\'modal-tambah\')" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-maroon-800 hover:bg-maroon-900 text-white"><i data-lucide="plus" class="w-[17px] h-[17px]"></i> Tambah Pegawai</button>') ?>

<?= cardOpen() ?>
<div class="px-5 py-4">
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-w-2xl">
    <div class="relative">
      <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
      <input id="f-q" placeholder="Cari nama, NIP, jabatan..." class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500">
    </div>
    <select id="f-status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <option value="">Semua Status</option>
      <option value="aktif">Aktif</option>
      <option value="nonaktif">Nonaktif</option>
    </select>
  </div>
</div>
</div>

<?= cardOpen() ?>
<div class="!p-0">
  <div id="tbl-loading"><?= loadingSpinner('Memuat data pegawai...') ?></div>
  <div id="tbl-empty" class="hidden"><?= emptyState('Tidak ada data pegawai.', 'Coba ubah kata kunci atau filter.') ?></div>
  <div id="tbl-wrap" class="hidden overflow-x-auto border border-gray-200 rounded-lg">
    <table class="min-w-full text-sm">
      <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Nama / NIP</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Jabatan</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Unit Kerja</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Hak / Sisa</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-lg:hidden">Status</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold text-right">Aksi</th>
      </tr></thead>
      <tbody id="tbl-body" class="divide-y divide-gray-100"></tbody>
    </table>
  </div>
</div>
</div>

<!-- Modal tambah -->
<?= modalOpen('modal-tambah', 'Tambah Pegawai', 'lg') ?>
<form id="form-tambah" class="space-y-4">
  <div class="grid sm:grid-cols-2 gap-4">
    <div><?= labelField('t_username', 'Username', true) ?><?= inputField('t_username', 'x', '', 'text', 'required') ?></div>
    <div><?= labelField('t_password', APP_ENV === 'production' ? 'Password awal (12+ karakter, huruf besar/kecil, angka, simbol)' : 'Password', true) ?><?= inputField('t_password', 'x', APP_ENV === 'production' ? '' : 'pegawai123', 'password', APP_ENV === 'production' ? 'required minlength="12" autocomplete="new-password"' : 'required autocomplete="new-password"') ?></div>
    <div><?= labelField('t_nip', 'NIP', true) ?><?= inputField('t_nip', 'x', '', 'text', 'required') ?></div>
    <div><?= labelField('t_nama', 'Nama Lengkap', true) ?><?= inputField('t_nama', 'x', '', 'text', 'required') ?></div>
    <div><?= labelField('t_pangkat', 'Pangkat') ?><?= inputField('t_pangkat', 'x', '') ?></div>
    <div><?= labelField('t_golongan', 'Golongan') ?><?= inputField('t_golongan', 'x', '') ?></div>
    <div><?= labelField('t_jabatan', 'Jabatan') ?><?= inputField('t_jabatan', 'x', '') ?></div>
    <div><?= labelField('t_unit', 'Unit Kerja') ?><?= inputField('t_unit', 'x', '') ?></div>
    <div><?= labelField('t_telp', 'Nomor Telepon') ?><?= inputField('t_telp', 'x', '', 'text', 'placeholder="08xxxxxxxxxx"') ?></div>
    <div><?= labelField('t_alamat', 'Alamat') ?><?= inputField('t_alamat', 'x', '') ?></div>
    <div><?= labelField('t_hak', 'Hak Cuti Tahunan ' . $tahunIni) ?><?= inputField('t_hak', 'x', '12', 'number', 'min="0" max="365"') ?></div>
  </div>
  <div class="flex justify-end gap-2">
    <button type="button" data-close-modal="modal-tambah" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700">Batal</button>
    <button type="submit" id="btn-tambah" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-maroon-800 hover:bg-maroon-900 text-white">Simpan</button>
  </div>
</form>
<?= modalClose() ?>

<!-- Modal konfirmasi toggle -->
<?= modalOpen('modal-toggle', 'Ubah Status Akun', 'sm') ?>
<p class="text-sm text-gray-600" id="toggle-text"></p>
<div class="flex justify-end gap-2 mt-4">
  <button type="button" data-close-modal="modal-toggle" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700">Batal</button>
  <button type="button" id="btn-toggle" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-amber-500 hover:bg-amber-600 text-white">Ya, Lanjutkan</button>
</div>
<?= modalClose() ?>

<!-- Modal reset password -->
<?= modalOpen('modal-reset', 'Reset Password', 'sm') ?>
<form id="form-reset" class="space-y-4">
  <div><?= labelField('r_pass', APP_ENV === 'production' ? 'Password baru (12+ karakter, huruf besar/kecil, angka, simbol)' : 'Password Baru', true) ?><?= inputField('r_pass', 'x', APP_ENV === 'production' ? '' : 'pegawai123', 'password', APP_ENV === 'production' ? 'required minlength="12" autocomplete="new-password"' : 'required autocomplete="new-password"') ?></div>
  <div class="flex justify-end gap-2">
    <button type="button" data-close-modal="modal-reset" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700">Batal</button>
    <button type="submit" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-maroon-800 hover:bg-maroon-900 text-white">Reset</button>
  </div>
</form>
<?= modalClose() ?>

<script>
(function () {
  var targetId = null, targetNama = '', targetAktif = true;

  function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

  async function muat() {
    var q = document.getElementById('f-q').value.trim();
    var status = document.getElementById('f-status').value;
    document.getElementById('tbl-loading').classList.remove('hidden');
    document.getElementById('tbl-wrap').classList.add('hidden');
    document.getElementById('tbl-empty').classList.add('hidden');
    try {
      var sp = new URLSearchParams({ limit: '100' });
      if (q) sp.set('q', q);
      if (status) sp.set('status', status);
      var res = await fetch('/api/pegawai.php?' + sp.toString());
      var j = await res.json();
      render(j.data || []);
    } catch (e) { toast('Gagal memuat data.', 'error'); document.getElementById('tbl-loading').classList.add('hidden'); }
  }

  function render(rows) {
    document.getElementById('tbl-loading').classList.add('hidden');
    var body = document.getElementById('tbl-body');
    body.innerHTML = '';
    if (!rows.length) { document.getElementById('tbl-empty').classList.remove('hidden'); if (window.lucide) window.lucide.createIcons(); return; }
    rows.forEach(function (p) {
      var tr = document.createElement('tr');
      tr.className = 'hover:bg-gray-50' + (p.statusAkun ? '' : ' opacity-60');
      tr.innerHTML =
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 font-medium">' + esc(p.nama) +
          '<span class="block font-normal font-mono text-[11px] text-gray-400">' + esc(p.nip) + '</span>' +
          '<span class="sm:hidden block font-normal text-xs text-gray-500 mt-0.5">' + esc(p.jabatan) + ' • ' + esc(p.unitKerja) + '</span>' +
          '<span class="sm:hidden block font-normal text-xs text-maroon-700 mt-0.5">' + p.hakCuti + ' / ' + p.sisa + ' hari</span></td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap">' + esc(p.jabatan) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap">' + esc(p.unitKerja) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap">' + p.hakCuti + ' / <b class="text-maroon-800">' + p.sisa + '</b></td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-lg:hidden">' + (p.statusAkun
          ? '<span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium border bg-green-100 text-green-800 border-green-200">Aktif</span>'
          : '<span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium border bg-gray-100 text-gray-600 border-gray-200">Nonaktif</span>') + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 text-right whitespace-nowrap">' +
          '<a href="/admin/pegawai-detail.php?id=' + p.id + '" title="Lihat/Edit" class="inline-flex p-1.5 rounded-lg text-maroon-700 hover:bg-maroon-50"><i data-lucide="eye" class="w-4 h-4"></i></a>' +
          '<button title="Reset password" data-reset="' + p.id + '" class="inline-flex p-1.5 rounded-lg text-gray-500 hover:bg-gray-100"><i data-lucide="key-round" class="w-4 h-4"></i></button>' +
          '<button title="' + (p.statusAkun ? 'Nonaktifkan' : 'Aktifkan') + '" data-toggle="' + p.id + '" data-nama="' + esc(p.nama) + '" data-aktif="' + (p.statusAkun ? '1' : '0') + '" class="inline-flex p-1.5 rounded-lg ' + (p.statusAkun ? 'text-amber-600 hover:bg-amber-50' : 'text-green-600 hover:bg-green-50') + '"><i data-lucide="' + (p.statusAkun ? 'user-x' : 'user-check') + '" class="w-4 h-4"></i></button>' +
        '</td>';
      body.appendChild(tr);
    });
    document.getElementById('tbl-wrap').classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();

    body.querySelectorAll('[data-reset]').forEach(function (b) {
      b.addEventListener('click', function () { targetId = parseInt(b.dataset.reset, 10); openModal('modal-reset'); });
    });
    body.querySelectorAll('[data-toggle]').forEach(function (b) {
      b.addEventListener('click', function () {
        targetId = parseInt(b.dataset.toggle, 10);
        targetAktif = b.dataset.aktif === '1';
        document.getElementById('toggle-text').textContent = (targetAktif ? 'Nonaktifkan' : 'Aktifkan') + ' akun ' + b.dataset.nama + '?';
        openModal('modal-toggle');
      });
    });
  }

  document.getElementById('form-tambah').addEventListener('submit', async function (ev) {
    ev.preventDefault();
    var btn = document.getElementById('btn-tambah');
    btn.disabled = true;
    var g = function (id) { return document.getElementById(id).value; };
    try {
      var res = await fetch('/api/pegawai.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ username: g('t_username'), password: g('t_password') || <?= json_encode(APP_ENV === 'production' ? '' : 'pegawai123') ?>, nip: g('t_nip'), nama: g('t_nama'), pangkat: g('t_pangkat'), golongan: g('t_golongan'), jabatan: g('t_jabatan'), unitKerja: g('t_unit'), nomorTelepon: g('t_telp'), alamat: g('t_alamat'), hakCuti: parseInt(g('t_hak'), 10) || 12, tahun: <?= $tahunIni ?> }),
      });
      var j = await res.json();
      if (!res.ok) { toast(j.error || 'Gagal menambah pegawai.', 'error'); }
      else { toast(j.message || 'Berhasil.'); closeModal('modal-tambah'); ev.target.reset(); document.getElementById('t_password').value = <?= json_encode(APP_ENV === 'production' ? '' : 'pegawai123') ?>; document.getElementById('t_hak').value = '12'; muat(); }
    } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
    btn.disabled = false;
  });

  document.getElementById('btn-toggle').addEventListener('click', async function () {
    closeModal('modal-toggle');
    try {
      var res = await fetch('/api/pegawai-detail.php?id=' + targetId, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ aksi: 'TOGGLE_STATUS' }) });
      var j = await res.json();
      toast(j.message || j.error || 'Selesai.', res.ok ? 'success' : 'error');
      if (res.ok) muat();
    } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
  });

  document.getElementById('form-reset').addEventListener('submit', async function (ev) {
    ev.preventDefault();
    var pass = document.getElementById('r_pass').value;
    if (pass.length < 6) { toast('Password minimal 6 karakter.', 'error'); return; }
    closeModal('modal-reset');
    try {
      var res = await fetch('/api/pegawai-detail.php?id=' + targetId, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ aksi: 'RESET_PASSWORD', password: pass }) });
      var j = await res.json();
      toast(j.message || j.error || 'Selesai.', res.ok ? 'success' : 'error');
    } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
  });

  var deb = debounce(muat, 300);
  document.getElementById('f-q').addEventListener('input', deb);
  document.getElementById('f-status').addEventListener('change', muat);
  muat();
})();
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
