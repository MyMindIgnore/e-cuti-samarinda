<?php
/** Dashboard admin + grafik pengajuan per bulan (port dari app/admin/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('ADMIN');
$pdo = pdo();
$tahun = (int)date('Y');
$awalBulan = date('Y-m-01');

$totalPegawai = (int)$pdo->query("SELECT COUNT(*) FROM employees e JOIN users u ON u.id=e.userId WHERE u.role='PEGAWAI' AND u.status=1")->fetchColumn();
$bulanIni = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE createdAt>=" . $pdo->quote($awalBulan . ' 00:00:00'))->fetchColumn();
$menunggu = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='MENUNGGU_VERIFIKASI'")->fetchColumn();
$disetujui = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='DISETUJUI'")->fetchColumn();
$ditolak = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='DITOLAK'")->fetchColumn();
$terbaru = $pdo->query('SELECT r.*, e.nama AS empNama, e.nip AS empNip, t.nama AS jenisNama
                        FROM leave_requests r JOIN employees e ON e.id=r.employeeId JOIN leave_types t ON t.id=r.leaveTypeId
                        ORDER BY r.createdAt DESC LIMIT 8')->fetchAll();
$perBulan = [];
for ($b = 1; $b <= 12; $b++) {
    $dari = sprintf('%04d-%02d-01 00:00:00', $tahun, $b);
    $sampai = $b === 12 ? ($tahun + 1) . '-01-01 00:00:00' : sprintf('%04d-%02d-01 00:00:00', $tahun, $b + 1);
    $perBulan[] = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE createdAt>=" . $pdo->quote($dari) . " AND createdAt<" . $pdo->quote($sampai))->fetchColumn();
}

$title = 'Dashboard';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<div class="space-y-5">
  <div>
    <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Dashboard Administrator</h1>
    <p class="text-sm text-gray-500 mt-0.5">Ringkasan seluruh sistem permohonan cuti <?= $tahun ?>.</p>
  </div>

  <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
    <a href="/admin/pegawai.php"><div class="bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow p-4 sm:p-5 flex items-center gap-4"><div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl flex items-center justify-center flex-shrink-0 bg-maroon-100 text-maroon-800"><i data-lucide="users" class="w-5 h-5 sm:w-6 sm:h-6"></i></div><div class="min-w-0"><p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $totalPegawai ?></p><p class="text-xs sm:text-sm text-gray-500 truncate">Total Pegawai</p></div></div></a>
    <a href="/admin/permohonan.php"><div class="bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow p-4 sm:p-5 flex items-center gap-4"><div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl flex items-center justify-center flex-shrink-0 bg-blue-100 text-blue-700"><i data-lucide="calendar-plus" class="w-5 h-5 sm:w-6 sm:h-6"></i></div><div class="min-w-0"><p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $bulanIni ?></p><p class="text-xs sm:text-sm text-gray-500 truncate">Pengajuan Bulan Ini</p></div></div></a>
    <a href="/admin/permohonan.php?status=MENUNGGU_VERIFIKASI"><div class="bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow p-4 sm:p-5 flex items-center gap-4"><div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl flex items-center justify-center flex-shrink-0 bg-amber-100 text-amber-700"><i data-lucide="hourglass" class="w-5 h-5 sm:w-6 sm:h-6"></i></div><div class="min-w-0"><p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $menunggu ?></p><p class="text-xs sm:text-sm text-gray-500 truncate">Menunggu Verifikasi</p></div></div></a>
    <a href="/admin/permohonan.php?status=DISETUJUI"><div class="bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow p-4 sm:p-5 flex items-center gap-4"><div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl flex items-center justify-center flex-shrink-0 bg-green-100 text-green-700"><i data-lucide="check-circle-2" class="w-5 h-5 sm:w-6 sm:h-6"></i></div><div class="min-w-0"><p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $disetujui ?></p><p class="text-xs sm:text-sm text-gray-500 truncate">Disetujui</p></div></div></a>
    <a href="/admin/permohonan.php?status=DITOLAK"><div class="bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow p-4 sm:p-5 flex items-center gap-4"><div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl flex items-center justify-center flex-shrink-0 bg-red-100 text-red-700"><i data-lucide="x-circle" class="w-5 h-5 sm:w-6 sm:h-6"></i></div><div class="min-w-0"><p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $ditolak ?></p><p class="text-xs sm:text-sm text-gray-500 truncate">Ditolak</p></div></div></a>
  </div>

  <?= cardOpen() ?>
  <?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Grafik Pengajuan ' . $tahun . ' (per Bulan)</h3>') ?>
  <div class="px-5 py-4"><div class="relative h-64 sm:h-72"><canvas id="chart-pengajuan"></canvas></div></div>
  </div>

  <?= cardOpen() ?>
  <?= cardHeader('<div class="flex items-center justify-between"><h3 class="text-base font-semibold text-gray-800">Pengajuan Terbaru</h3><a href="/admin/permohonan.php" class="text-sm font-medium text-maroon-800 hover:underline">Lihat Semua →</a></div>') ?>
  <div class="!p-0">
    <?php if (!$terbaru): ?>
      <?= emptyState('Belum ada pengajuan.') ?>
    <?php else: ?>
    <div class="overflow-x-auto border border-gray-200 rounded-lg">
      <table class="min-w-full text-sm">
        <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
          <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-lg:hidden">No</th>
          <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Nomor</th>
          <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Nama</th>
          <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Jenis</th>
          <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Periode</th>
          <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Status</th>
          <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold text-right">Aksi</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-100">
          <?php $no = 0; foreach ($terbaru as $r): $no++; ?>
          <tr class="hover:bg-gray-50 <?= $r['status'] === 'MENUNGGU_VERIFIKASI' ? 'bg-amber-50/50' : '' ?>">
            <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-lg:hidden whitespace-nowrap"><?= $no ?></td>
            <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden font-mono text-xs whitespace-nowrap"><?= e($r['nomorPengajuan']) ?></td>
            <td class="px-3 py-2.5 sm:px-4 sm:py-3 font-medium"><?= e($r['empNama']) ?>
              <span class="sm:hidden block font-normal text-xs text-gray-500 mt-0.5"><?= e($r['jenisNama']) ?> • <?= formatPeriode($r['tanggalMulai'], $r['tanggalSelesai']) ?></span></td>
            <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden"><?= e($r['jenisNama']) ?></td>
            <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden"><?= formatPeriode($r['tanggalMulai'], $r['tanggalSelesai']) ?></td>
            <td class="px-3 py-2.5 sm:px-4 sm:py-3"><?= statusBadge($r['status']) ?></td>
            <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-right whitespace-nowrap">
              <a href="/admin/permohonan-detail.php?id=<?= (int)$r['id'] ?>" class="inline-flex items-center gap-1 text-xs font-medium text-maroon-700 hover:underline"><i data-lucide="eye" class="w-4 h-4"></i><span class="hidden md:inline">Lihat Detail</span></a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  var ctx = document.getElementById('chart-pengajuan');
  if (!ctx || !window.Chart) return;
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
      datasets: [{ label: 'Pengajuan', data: <?= json_encode($perBulan) ?>, backgroundColor: '#800000', borderRadius: 6, maxBarThickness: 42 }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
})();
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
