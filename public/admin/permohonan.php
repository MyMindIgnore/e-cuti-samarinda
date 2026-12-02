<?php
/** Daftar permohonan cuti admin + filter + pencarian (port dari app/admin/permohonan/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('ADMIN');
$jenisList = pdo()->query('SELECT id, nama FROM leave_types WHERE aktif=1 ORDER BY id ASC')->fetchAll();
$tahunIni = (int)date('Y');
$statusAwal = q('status');

$title = 'Permohonan Cuti';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Permohonan Cuti', 'Klik Lihat Detail untuk verifikasi.') ?>

<?= cardOpen() ?>
<div class="px-5 py-4">
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
    <div class="sm:col-span-2 relative">
      <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
      <input id="f-q" placeholder="Cari nama, NIP, nomor..." class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500">
    </div>
    <select id="f-tahun" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <option value="">Semua Tahun</option>
      <?php for ($t = $tahunIni; $t >= $tahunIni - 4; $t--): ?><option value="<?= $t ?>"><?= $t ?></option><?php endfor; ?>
    </select>
    <select id="f-bulan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <option value="">Semua Bulan</option>
      <?php foreach (NAMA_BULAN as $i => $n): ?><option value="<?= $i + 1 ?>"><?= e($n) ?></option><?php endforeach; ?>
    </select>
    <select id="f-jenis" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <option value="">Semua Jenis</option>
      <?php foreach ($jenisList as $j): ?><option value="<?= (int)$j['id'] ?>"><?= e($j['nama']) ?></option><?php endforeach; ?>
    </select>
    <select id="f-status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <option value="">Semua Status</option>
      <?php foreach (STATUS_LIST as $s): ?><option value="<?= $s ?>" <?= $statusAwal === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option><?php endforeach; ?>
    </select>
  </div>
</div>
</div>

<?= cardOpen() ?>
<div class="!p-0">
  <div id="tbl-loading"><?= loadingSpinner('Memuat pengajuan...') ?></div>
  <div id="tbl-empty" class="hidden"><?= emptyState('Tidak ada pengajuan.', 'Coba ubah kata kunci atau filter.') ?></div>
  <div id="tbl-wrap" class="hidden overflow-x-auto border border-gray-200 rounded-lg">
    <table class="min-w-full text-sm">
      <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-lg:hidden">No</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-lg:hidden">Nomor</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Pegawai</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Jenis Cuti</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Periode</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Durasi</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Status</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold text-right">Aksi</th>
      </tr></thead>
      <tbody id="tbl-body" class="divide-y divide-gray-100"></tbody>
    </table>
  </div>
  <p id="tbl-total" class="hidden px-5 py-3 text-xs text-gray-500"></p>
</div>
</div>

<script>
(function () {
  function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
  function fmtPeriode(a, b) {
    function f(d) { var x = new Date(d + 'T00:00:00'); var bl = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']; return x.getDate() + ' ' + bl[x.getMonth()] + ' ' + x.getFullYear(); }
    return f(a) + ' - ' + f(b);
  }
  var badge = { MENUNGGU_VERIFIKASI: ['Menunggu Verifikasi', 'bg-amber-100 text-amber-800 border-amber-200', 'bg-amber-500'], SEDANG_DIVERIFIKASI: ['Sedang Diverifikasi', 'bg-blue-100 text-blue-800 border-blue-200', 'bg-blue-500'], PERLU_PERBAIKAN: ['Perlu Perbaikan', 'bg-orange-100 text-orange-800 border-orange-200', 'bg-orange-500'], DISETUJUI: ['Disetujui', 'bg-green-100 text-green-800 border-green-200', 'bg-green-500'], DITOLAK: ['Ditolak', 'bg-red-100 text-red-800 border-red-200', 'bg-red-500'] };

  async function muat() {
    var q = document.getElementById('f-q').value.trim();
    var tahun = document.getElementById('f-tahun').value;
    var bulan = document.getElementById('f-bulan').value;
    var jenis = document.getElementById('f-jenis').value;
    var status = document.getElementById('f-status').value;
    document.getElementById('tbl-loading').classList.remove('hidden');
    document.getElementById('tbl-wrap').classList.add('hidden');
    document.getElementById('tbl-empty').classList.add('hidden');
    document.getElementById('tbl-total').classList.add('hidden');
    try {
      var sp = new URLSearchParams({ limit: '100' });
      if (q) sp.set('q', q);
      if (tahun) sp.set('tahun', tahun);
      if (jenis) sp.set('jenis', jenis);
      if (status) sp.set('status', status);
      var res = await fetch('/api/cuti.php?' + sp.toString());
      var j = await res.json();
      var rows = j.data || [];
      if (bulan) rows = rows.filter(function (d) { return new Date(d.tanggalMulai + 'T00:00:00').getMonth() === parseInt(bulan, 10) - 1; });
      render(rows);
    } catch (e) { toast('Gagal memuat data.', 'error'); document.getElementById('tbl-loading').classList.add('hidden'); }
  }

  function render(rows) {
    document.getElementById('tbl-loading').classList.add('hidden');
    var body = document.getElementById('tbl-body');
    body.innerHTML = '';
    if (!rows.length) {
      document.getElementById('tbl-empty').classList.remove('hidden');
      if (window.lucide) window.lucide.createIcons();
      return;
    }
    rows.forEach(function (p, i) {
      var b = badge[p.status] || [p.status, 'bg-gray-100 text-gray-700 border-gray-300', 'bg-gray-500'];
      var tr = document.createElement('tr');
      tr.className = 'hover:bg-gray-50' + (p.status === 'MENUNGGU_VERIFIKASI' ? ' bg-amber-50/40' : '');
      tr.innerHTML =
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-lg:hidden whitespace-nowrap">' + (i + 1) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-lg:hidden font-mono text-xs whitespace-nowrap">' + esc(p.nomorPengajuan) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 font-medium">' + esc(p.employee.nama) +
          '<span class="block font-normal font-mono text-[11px] text-gray-400">' + esc(p.employee.nip) + '</span>' +
          '<span class="sm:hidden block font-normal text-xs text-gray-500 mt-0.5">' + esc(p.leaveType.nama) + ' • ' + fmtPeriode(p.tanggalMulai, p.tanggalSelesai) + ' • ' + p.jumlahHari + ' hari</span></td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden">' + esc(p.leaveType.nama) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden">' + fmtPeriode(p.tanggalMulai, p.tanggalSelesai) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap">' + p.jumlahHari + ' hari</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3"><span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border ' + b[1] + '"><span class="w-1.5 h-1.5 rounded-full ' + b[2] + '"></span>' + b[0] + '</span></td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 text-right whitespace-nowrap"><a href="/admin/permohonan-detail.php?id=' + p.id + '" class="inline-flex items-center gap-1 text-xs font-medium text-maroon-700 hover:underline"><i data-lucide="eye" class="w-4 h-4"></i><span class="hidden md:inline">Lihat Detail</span></a></td>';
      body.appendChild(tr);
    });
    document.getElementById('tbl-wrap').classList.remove('hidden');
    var t = document.getElementById('tbl-total');
    t.textContent = 'Total ' + rows.length + ' pengajuan.';
    t.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
  }

  var deb = debounce(muat, 300);
  document.getElementById('f-q').addEventListener('input', deb);
  ['f-tahun', 'f-bulan', 'f-jenis', 'f-status'].forEach(function (id) {
    document.getElementById(id).addEventListener('change', muat);
  });
  muat();
})();
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
