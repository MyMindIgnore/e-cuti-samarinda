<?php
/** Audit log admin + pencarian (port dari app/admin/audit-log/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('ADMIN');

$title = 'Audit Log';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Audit Log', 'Catatan seluruh aktivitas penting administrator.') ?>

<?= cardOpen() ?>
<div class="px-5 py-4">
  <div class="relative max-w-md">
    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
    <input id="f-q" placeholder="Cari aksi, deskripsi, username..." class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500">
  </div>
</div>
</div>

<?= cardOpen() ?>
<div class="!p-0">
  <div id="tbl-loading"><?= loadingSpinner('Memuat audit log...') ?></div>
  <div id="tbl-empty" class="hidden"><?= emptyState('Belum ada aktivitas tercatat.') ?></div>
  <div id="tbl-wrap" class="hidden overflow-x-auto border border-gray-200 rounded-lg">
    <table class="min-w-full text-sm">
      <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Waktu</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-lg:hidden">Pengguna</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Aksi</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Deskripsi</th>
      </tr></thead>
      <tbody id="tbl-body" class="divide-y divide-gray-100"></tbody>
    </table>
  </div>
</div>
</div>

<script>
(function () {
  var NAMA_BULAN = <?= json_encode(NAMA_BULAN, JSON_UNESCAPED_UNICODE) ?>;
  function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
  function fmtDT(dt) {
    var x = new Date(dt.replace(' ', 'T'));
    var p = function (n) { return String(n).padStart(2, '0'); };
    return x.getDate() + ' ' + NAMA_BULAN[x.getMonth()].slice(0, 3) + ' ' + x.getFullYear() + ', ' + p(x.getHours()) + ':' + p(x.getMinutes());
  }
  async function muat() {
    document.getElementById('tbl-loading').classList.remove('hidden');
    document.getElementById('tbl-wrap').classList.add('hidden');
    document.getElementById('tbl-empty').classList.add('hidden');
    try {
      var sp = new URLSearchParams({ limit: '100' });
      var q = document.getElementById('f-q').value.trim();
      if (q) sp.set('q', q);
      var res = await fetch('/api/audit-log.php?' + sp.toString());
      var j = await res.json();
      var rows = j.data || [];
      document.getElementById('tbl-loading').classList.add('hidden');
      var body = document.getElementById('tbl-body');
      body.innerHTML = '';
      if (!rows.length) { document.getElementById('tbl-empty').classList.remove('hidden'); if (window.lucide) window.lucide.createIcons(); return; }
      rows.forEach(function (a) {
        var tr = document.createElement('tr');
        tr.className = 'hover:bg-gray-50';
        tr.innerHTML =
          '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap text-xs text-gray-500">' + fmtDT(a.createdAt) + '</td>' +
          '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-lg:hidden font-medium">' + esc(a.username) + '</td>' +
          '<td class="px-3 py-2.5 sm:px-4 sm:py-3"><span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium border bg-maroon-50 text-maroon-800 border-maroon-200 font-mono">' + esc(a.action) + '</span>' +
            '<span class="sm:hidden block font-normal text-xs text-gray-500 mt-1">' + fmtDT(a.createdAt) + ' • ' + esc(a.username) + '</span>' +
            '<span class="md:hidden block font-normal text-xs text-gray-600 mt-0.5">' + esc(a.description) + '</span></td>' +
          '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden text-gray-600">' + esc(a.description) + '</td>';
        body.appendChild(tr);
      });
      document.getElementById('tbl-wrap').classList.remove('hidden');
      if (window.lucide) window.lucide.createIcons();
    } catch (e) { toast('Gagal memuat data.', 'error'); document.getElementById('tbl-loading').classList.add('hidden'); }
  }
  document.getElementById('f-q').addEventListener('input', debounce(muat, 300));
  muat();
})();
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
