<?php
/** Laporan cuti admin: filter + tabel + export Excel + cetak/PDF (port dari app/admin/laporan/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('ADMIN');
$pdo = pdo();
$tahunIni = (int)date('Y');
$jenisList = $pdo->query('SELECT id, nama FROM leave_types WHERE aktif=1 ORDER BY id ASC')->fetchAll();
$pegawaiRows = $pdo->query("SELECT e.id, e.nama FROM employees e JOIN users u ON u.id=e.userId WHERE u.role='PEGAWAI' ORDER BY e.nama ASC LIMIT 100")->fetchAll();

$title = 'Laporan Cuti';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<!-- Kop khusus cetakan -->
<div class="hidden print:block text-center">
  <p class="text-lg font-bold tracking-wide">PENGADILAN AGAMA SAMARINDA KELAS I-A</p>
  <p class="text-xs mt-0.5">Jl. Juanda No. 21, Samarinda, Kalimantan Timur</p>
  <p class="text-xs">Telp. (0541) 123456 | Email: pa.samarinda@gmail.com</p>
  <div class="border-b-4 border-double border-black mt-2 mb-3"></div>
  <p class="text-base font-bold underline underline-offset-4">LAPORAN REKAPITULASI CUTI PEGAWAI</p>
  <p class="text-xs mt-1" id="kop-periode"></p>
  <p class="text-xs text-gray-600" id="kop-filter"></p>
</div>

<div class="print:hidden">
<?= pageHeader('Laporan Cuti', 'Menampilkan rekap pengajuan cuti pegawai.',
  '<button id="btn-excel" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-3 py-1.5 text-xs bg-green-600 hover:bg-green-700 text-white"><i data-lucide="file-spreadsheet" class="w-[15px] h-[15px]"></i> Export Excel</button>'
  . '<button onclick="window.print()" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-3 py-1.5 text-xs bg-white border border-gray-300 hover:bg-gray-50 text-gray-700"><i data-lucide="printer" class="w-[15px] h-[15px]"></i> Cetak / PDF</button>') ?>
</div>

<?= cardOpen('print:hidden') ?>
<div class="px-5 py-4">
  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
    <select id="f-tahun" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <?php for ($t = $tahunIni; $t >= $tahunIni - 4; $t--): ?><option value="<?= $t ?>" <?= $t === $tahunIni ? 'selected' : '' ?>><?= $t ?></option><?php endfor; ?>
    </select>
    <select id="f-bulan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <option value="">Semua Bulan</option>
      <?php foreach (NAMA_BULAN as $i => $n): ?><option value="<?= $i + 1 ?>"><?= e($n) ?></option><?php endforeach; ?>
    </select>
    <select id="f-pegawai" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <option value="">Semua Pegawai</option>
      <?php foreach ($pegawaiRows as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nama']) ?></option><?php endforeach; ?>
    </select>
    <select id="f-jenis" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <option value="">Semua Jenis</option>
      <?php foreach ($jenisList as $j): ?><option value="<?= (int)$j['id'] ?>"><?= e($j['nama']) ?></option><?php endforeach; ?>
    </select>
    <select id="f-status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <option value="">Semua Status</option>
      <?php foreach (STATUS_LIST as $s): ?><option value="<?= $s ?>"><?= e(statusLabel($s)) ?></option><?php endforeach; ?>
    </select>
  </div>
</div>
</div>

<?= cardOpen('print:shadow-none print:rounded-none print:border-black/30') ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800" id="rekap-title">Rekapitulasi Cuti</h3>', 'print:hidden') ?>
<div class="!p-0">
  <div id="tbl-loading"><?= loadingSpinner('Memuat laporan...') ?></div>
  <div id="tbl-empty" class="hidden"><?= emptyState('Tidak ada data pada filter ini.') ?></div>
  <div id="tbl-wrap" class="hidden overflow-x-auto border border-gray-200 rounded-lg print:overflow-visible">
    <table class="min-w-full text-sm">
      <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-lg:hidden print:!table-cell">No</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden print:!table-cell">Nomor</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Nama / NIP</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden print:!table-cell">Jabatan</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden print:!table-cell">Jenis Cuti</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden print:!table-cell">Periode</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden print:!table-cell">Hari</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Status</th>
      </tr></thead>
      <tbody id="tbl-body" class="divide-y divide-gray-100"></tbody>
    </table>
  </div>
</div>
</div>

<!-- Blok tanda tangan khusus cetakan -->
<div class="hidden print:block" id="ttd-block">
  <div class="flex justify-end mt-6 text-sm">
    <div class="text-center w-64">
      <p id="ttd-tanggal"></p>
      <p>Mengetahui,</p>
      <p class="font-bold">Ketua</p>
      <div class="h-20"></div>
      <p class="font-bold underline underline-offset-4"><?= e(KETUA_NAMA) ?></p>
      <p>NIP. <?= e(KETUA_NIP) ?></p>
    </div>
  </div>
  <p class="text-xs text-gray-500 mt-4" id="ttd-cetak"></p>
</div>

<script>
(function () {
  var NAMA_BULAN = <?= json_encode(NAMA_BULAN, JSON_UNESCAPED_UNICODE) ?>;
  var rows = [];

  function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
  function fmtPeriode(a, b) {
    function f(d) { var x = new Date(d + 'T00:00:00'); var bl = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']; return x.getDate() + ' ' + bl[x.getMonth()] + ' ' + x.getFullYear(); }
    return f(a) + ' - ' + f(b);
  }
  function fmtTgl(dt) {
    var x = new Date(dt.replace(' ', 'T'));
    return x.getDate() + ' ' + NAMA_BULAN[x.getMonth()] + ' ' + x.getFullYear();
  }
  function optText(id) {
    var el = document.getElementById(id);
    return el.options[el.selectedIndex].text;
  }

  async function muat() {
    var tahun = document.getElementById('f-tahun').value;
    var bulan = document.getElementById('f-bulan').value;
    var pegawai = document.getElementById('f-pegawai').value;
    var jenis = document.getElementById('f-jenis').value;
    var status = document.getElementById('f-status').value;
    document.getElementById('tbl-loading').classList.remove('hidden');
    document.getElementById('tbl-wrap').classList.add('hidden');
    document.getElementById('tbl-empty').classList.add('hidden');
    try {
      var sp = new URLSearchParams();
      if (tahun) sp.set('tahun', tahun);
      if (bulan) sp.set('bulan', bulan);
      if (pegawai) sp.set('pegawai', pegawai);
      if (jenis) sp.set('jenis', jenis);
      if (status) sp.set('status', status);
      var res = await fetch('/api/laporan.php?' + sp.toString());
      var j = await res.json();
      rows = j.data || [];
      render(tahun, bulan, pegawai, jenis, status);
    } catch (e) { toast('Gagal memuat laporan.', 'error'); document.getElementById('tbl-loading').classList.add('hidden'); }
  }

  function render(tahun, bulan, pegawai, jenis, status) {
    document.getElementById('tbl-loading').classList.add('hidden');
    var body = document.getElementById('tbl-body');
    body.innerHTML = '';
    document.getElementById('rekap-title').textContent = 'Rekapitulasi Cuti — ' + (bulan ? NAMA_BULAN[parseInt(bulan, 10) - 1] + ' ' : '') + tahun;
    if (!rows.length) {
      document.getElementById('tbl-empty').classList.remove('hidden');
      document.getElementById('ttd-block').style.display = 'none';
      if (window.lucide) window.lucide.createIcons();
      return;
    }
    rows.forEach(function (r) {
      var tr = document.createElement('tr');
      tr.className = 'hover:bg-gray-50';
      tr.innerHTML =
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-lg:hidden print:!table-cell whitespace-nowrap">' + r.no + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden print:!table-cell font-mono text-xs whitespace-nowrap">' + esc(r.nomorPengajuan) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3"><p class="font-medium">' + esc(r.nama) + '</p><p class="text-xs text-gray-400 font-mono">' + esc(r.nip) + '</p>' +
          '<p class="sm:hidden print:hidden text-xs text-gray-500 mt-0.5">' + esc(r.jenisCuti) + ' • ' + fmtPeriode(r.tanggalMulai, r.tanggalSelesai) + ' • ' + r.jumlahHari + ' hari</p></td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden print:!table-cell min-w-[130px]">' + esc(r.jabatan) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden print:!table-cell">' + esc(r.jenisCuti) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden print:!table-cell">' + fmtPeriode(r.tanggalMulai, r.tanggalSelesai) + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden print:!table-cell whitespace-nowrap">' + r.jumlahHari + '</td>' +
        '<td class="px-3 py-2.5 sm:px-4 sm:py-3 whitespace-nowrap">' + esc(r.statusLabel) + '</td>';
      body.appendChild(tr);
    });
    document.getElementById('tbl-wrap').classList.remove('hidden');
    document.getElementById('ttd-block').style.display = '';
    if (window.lucide) window.lucide.createIcons();

    // Kop + tanda tangan cetakan
    document.getElementById('kop-periode').textContent = 'Periode: ' + (bulan ? NAMA_BULAN[parseInt(bulan, 10) - 1] + ' ' : '') + tahun;
    document.getElementById('kop-filter').textContent = 'Pegawai: ' + optText('f-pegawai') + ' • Jenis: ' + optText('f-jenis') + ' • Status: ' + optText('f-status');
    var now = new Date();
    document.getElementById('ttd-tanggal').textContent = 'Samarinda, ' + now.getDate() + ' ' + NAMA_BULAN[now.getMonth()] + ' ' + now.getFullYear();
    document.getElementById('ttd-cetak').textContent = 'Dicetak pada ' + fmtTgl(now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0') + ' ' + String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0') + ':00') + ', ' + String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0') + ' melalui e-CUTI PA Samarinda • ' + rows.length + ' baris data';
  }

  document.getElementById('btn-excel').addEventListener('click', async function () {
    var btn = this;
    btn.disabled = true;
    try {
      var res = await fetch('/api/laporan-export.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ tahun: document.getElementById('f-tahun').value, bulan: document.getElementById('f-bulan').value || undefined, pegawai: document.getElementById('f-pegawai').value || undefined, jenis: document.getElementById('f-jenis').value || undefined, status: document.getElementById('f-status').value || undefined }),
      });
      if (!res.ok) { toast('Gagal mengekspor Excel.', 'error'); return; }
      var blob = await res.blob();
      var url = URL.createObjectURL(blob);
      var a = document.createElement('a');
      a.href = url;
      a.download = 'laporan-cuti-' + document.getElementById('f-tahun').value + (document.getElementById('f-bulan').value ? '-' + document.getElementById('f-bulan').value : '') + '.xlsx';
      a.click();
      URL.revokeObjectURL(url);
      toast('Laporan Excel berhasil diunduh.');
    } catch (e) { toast('Terjadi kesalahan.', 'error'); }
    btn.disabled = false;
  });

  ['f-tahun', 'f-bulan', 'f-pegawai', 'f-jenis', 'f-status'].forEach(function (id) {
    document.getElementById(id).addEventListener('change', muat);
  });
  muat();
})();
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
