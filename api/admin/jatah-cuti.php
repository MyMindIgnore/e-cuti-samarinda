<?php
/** Pengelolaan jatah cuti admin (port dari app/admin/jatah-cuti/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('ADMIN');
$tahun = (int)(q('tahun') ?: date('Y'));
$tahunIni = (int)date('Y');
$jenisList = pdo()->query('SELECT id, nama FROM leave_types WHERE aktif=1 ORDER BY id ASC')->fetchAll();

$title = 'Jatah Cuti';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Pengelolaan Jatah Cuti', 'Atur hak cuti per pegawai. Sisa = Hak − Terpakai (disetujui). Ditolak & diproses tidak mengurangi.',
  '<select id="f-tahun" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white w-auto">'
  . implode('', array_map(function ($t) use ($tahun) {
      return '<option value="' . $t . '"' . ($tahun === $t ? ' selected' : '') . '>Tahun ' . $t . '</option>';
    }, [$tahunIni - 1, $tahunIni, $tahunIni + 1]))
  . '</select>') ?>

<?= cardOpen() ?>
<div class="px-5 py-4">
  <div class="relative max-w-md">
    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
    <input id="f-q" placeholder="Cari nama atau NIP..." class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500">
  </div>
</div>
</div>

<?= cardOpen() ?>
<div class="!p-0">
  <div id="tbl-loading"><?= loadingSpinner('Memuat rekap jatah...') ?></div>
  <div id="tbl-empty" class="hidden"><?= emptyState('Tidak ada data.', 'Coba ubah kata kunci.') ?></div>
  <div id="tbl-wrap" class="hidden overflow-x-auto border border-gray-200 rounded-lg">
    <table class="min-w-full text-sm">
      <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Nama / NIP</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Jabatan</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Hak</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Terpakai</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Diajukan</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Sisa</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold text-right">Aksi</th>
      </tr></thead>
      <tbody id="tbl-body" class="divide-y divide-gray-100"></tbody>
    </table>
  </div>
</div>
</div>

<!-- Modal kelola -->
<?= modalOpen('modal-kelola', 'Kelola Jatah Cuti', 'md') ?>
<div id="kelola-nama" class="text-sm font-semibold text-gray-800 mb-4"></div>
<div id="kelola-detail" class="space-y-2.5 mb-4 text-sm"></div>
<form id="form-kelola" class="space-y-4 border-t border-gray-100 pt-4">
  <div class="grid sm:grid-cols-2 gap-4">
    <div><?= labelField('k_jenis', 'Jenis Cuti', true) ?>
      <select id="k_jenis" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
        <?php foreach ($jenisList as $j): ?><option value="<?= (int)$j['id'] ?>"><?= e($j['nama']) ?></option><?php endforeach; ?>
      </select></div>
    <div><?= labelField('k_hak', 'Hak Cuti (hari)', true) ?><?= inputField('k_hak', 'x', '12', 'number', 'min="0" max="365" required') ?></div>
  </div>
  <div class="flex justify-end gap-2">
    <button type="button" data-close-modal="modal-kelola" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700">Batal</button>
    <button type="submit" id="btn-simpan" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-maroon-800 hover:bg-maroon-900 text-white">Simpan</button>
  </div>
</form>
<?= modalClose() ?>

<script>
(function () {
  var tahun = <?= $tahun ?>;
  var rekap = [];
  var target = null;

  function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

  async function muat() {
    document.getElementById('tbl-loading').classList.remove('hidden');
    document.getElementById('tbl-wrap').classList.add('hidden');
    document.getElementById('tbl-empty').classList.add('hidden');
    try {
      var res = await fetch('/api/admin-jatah.php?tahun=' + tahun);
      var j = await res.json();
      rekap = j.data || [];
      render();
    } catch (e) { toast('Gagal memuat data.', 'error'); document.getElementById('tbl-loading').classList.add('hidden'); }
  }

  function render() {
    document.getElementById('tbl-loading').classList.add('hidden');
    var q = document.getElementById('f-q').value.trim().toLowerCase();
    var rows = rekap.filter(function (r) {
      return !q || r.nama.toLowerCase().indexOf(q) !== -1 || (r.nip || '').indexOf(q) !== -1;
    });
    var body = document.getElementById('tbl-body');
    body.innerHTML = '';
    if (!rows.length) { document.getElementById('tbl-empty').classList.remove('hidden'); if (window.lucide) window.lucide.createIcons(); return; }
    rows.forEach(function (r) {
      var persen = r.hak > 0 ? Math.round((r.terpakai / r.hak) * 100) : 0;
      var tr = document.createElement('tr');
      tr.className = 'hover:bg-gray-50' + (r.statusAkun ? '' : ' opacity-60');
      tr.innerHTML =
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 font-medium">' + esc(r.nama) +
          '<span class="block font-normal font-mono text-[11px] text-gray-400">' + esc(r.nip) + '</span>' +
          '<span class="sm:hidden block font-normal text-xs text-gray-500 mt-0.5">Hak ' + r.hak + ' • Terpakai ' + r.terpakai + ' • Sisa ' + r.sisa + '</span></td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap">' + esc(r.jabatan) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap">' + r.hak + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap">' + r.terpakai + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap">' + r.sedangDiajukan + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 whitespace-nowrap"><b class="text-maroon-800">' + r.sisa + '</b> <span class="text-[11px] text-gray-400">' + persen + '%</span></td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 text-right whitespace-nowrap"><button data-kelola="' + r.employeeId + '" class="inline-flex items-center gap-1 text-xs font-medium text-maroon-700 hover:underline"><i data-lucide="pencil-line" class="w-4 h-4"></i><span class="hidden md:inline">Kelola</span></button></td>';
      body.appendChild(tr);
    });
    document.getElementById('tbl-wrap').classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
    body.querySelectorAll('[data-kelola]').forEach(function (b) {
      b.addEventListener('click', function () { bukaKelola(parseInt(b.dataset.kelola, 10)); });
    });
  }

  async function bukaKelola(employeeId) {
    target = rekap.find(function (r) { return r.employeeId === employeeId; });
    if (!target) return;
    document.getElementById('kelola-nama').textContent = target.nama + ' (' + target.nip + ')';
    document.getElementById('kelola-detail').innerHTML = '<p class="text-gray-400 text-xs">Memuat...</p>';
    openModal('modal-kelola');
    try {
      var res = await fetch('/api/admin-jatah.php?tahun=' + tahun + '&employeeId=' + employeeId);
      var j = await res.json();
      var box = document.getElementById('kelola-detail');
      box.innerHTML = '';
      (j.data || []).forEach(function (d) {
        var persen = d.hak > 0 ? Math.round((d.terpakai / d.hak) * 100) : 0;
        var row = document.createElement('div');
        row.innerHTML = '<div class="flex items-center justify-between gap-2 mb-1"><span class="font-medium text-gray-700">' + esc(d.nama) + '</span><span class="text-xs text-gray-500">Hak ' + d.hak + ' • Pakai ' + d.terpakai + ' • Sisa <b>' + d.sisa + '</b></span></div>' +
          '<div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-maroon-800 to-gold-500" style="width:' + persen + '%"></div></div>';
        box.appendChild(row);
        if (d.nama === 'Cuti Tahunan') {
          document.getElementById('k_jenis').value = String(d.leaveTypeId);
          document.getElementById('k_hak').value = String(d.hak);
        }
      });
    } catch (e) { document.getElementById('kelola-detail').innerHTML = '<p class="text-red-500 text-xs">Gagal memuat rincian.</p>'; }
  }

  document.getElementById('form-kelola').addEventListener('submit', async function (ev) {
    ev.preventDefault();
    var btn = document.getElementById('btn-simpan');
    btn.disabled = true;
    try {
      var res = await fetch('/api/admin-jatah.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ employeeId: target.employeeId, leaveTypeId: parseInt(document.getElementById('k_jenis').value, 10), tahun: tahun, hakCuti: parseInt(document.getElementById('k_hak').value, 10) || 0 }),
      });
      var j = await res.json();
      if (!res.ok) { toast(j.error || 'Gagal menyimpan.', 'error'); }
      else { toast(j.message || 'Berhasil.'); closeModal('modal-kelola'); muat(); }
    } catch (e) { toast('Terjadi kesalahan.', 'error'); }
    btn.disabled = false;
  });

  document.getElementById('f-tahun').addEventListener('change', function (ev) {
    window.location.href = '/admin/jatah-cuti.php?tahun=' + ev.target.value;
  });
  document.getElementById('f-q').addEventListener('input', debounce(render, 300));
  muat();
})();
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
