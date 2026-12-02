<?php
/** Riwayat pengajuan pegawai + filter (port dari app/pegawai/riwayat/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('PEGAWAI');
$empId = (int)$user['employeeId'];
$pdo = pdo();

$tahun = q('tahun'); $jenis = q('jenis'); $status = q('status');
$tahunIni = (int)date('Y');
$jenisList = $pdo->query('SELECT id, nama FROM leave_types WHERE aktif=1 ORDER BY id ASC')->fetchAll();

$where = ['r.employeeId=?']; $params = [$empId];
if ($tahun !== '') { $where[] = 'r.tanggalMulai>=? AND r.tanggalMulai<?'; $params[] = "$tahun-01-01"; $params[] = ((int)$tahun + 1) . '-01-01'; }
if ($jenis !== '') { $where[] = 'r.leaveTypeId=?'; $params[] = (int)$jenis; }
if ($status !== '') { $where[] = 'r.status=?'; $params[] = $status; }
$w = 'WHERE ' . implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) FROM leave_requests r $w");
$st->execute($params);
$total = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT r.*, t.nama AS jenisNama FROM leave_requests r JOIN leave_types t ON t.id=r.leaveTypeId
                     $w ORDER BY r.createdAt DESC LIMIT 100");
$st->execute($params);
$data = $st->fetchAll();

$title = 'Riwayat Pengajuan';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Riwayat Pengajuan Saya', "Menampilkan $total pengajuan. Termasuk yang disetujui, ditolak, perlu perbaikan, dan sedang diproses.") ?>

<?= cardOpen() ?>
<div class="px-5 py-4">
  <form method="get" class="grid grid-cols-1 sm:grid-cols-3 gap-3" id="filter-form">
    <select name="tahun" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" onchange="document.getElementById('filter-form').submit()">
      <option value="">Semua Tahun</option>
      <?php for ($t = $tahunIni; $t >= $tahunIni - 4; $t--): ?>
      <option value="<?= $t ?>" <?= $tahun === (string)$t ? 'selected' : '' ?>>Tahun <?= $t ?></option>
      <?php endfor; ?>
    </select>
    <select name="jenis" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" onchange="document.getElementById('filter-form').submit()">
      <option value="">Semua Jenis Cuti</option>
      <?php foreach ($jenisList as $j): ?>
      <option value="<?= (int)$j['id'] ?>" <?= $jenis === (string)$j['id'] ? 'selected' : '' ?>><?= e($j['nama']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" onchange="document.getElementById('filter-form').submit()">
      <option value="">Semua Status</option>
      <?php foreach (STATUS_LIST as $s): ?>
      <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>
</div>

<?= cardOpen() ?>
<div class="!p-0">
  <?php if (!$data): ?>
    <?= emptyState('Belum ada riwayat pengajuan cuti.', 'Coba ubah filter atau ajukan cuti baru.') ?>
  <?php else: ?>
  <div class="overflow-x-auto border border-gray-200 rounded-lg">
    <table class="min-w-full text-sm">
      <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Nomor Pengajuan</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Tgl Pengajuan</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Jenis Cuti</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Periode</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Durasi</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Status</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold text-right">Aksi</th>
      </tr></thead>
      <tbody class="divide-y divide-gray-100">
        <?php foreach ($data as $r): ?>
        <tr class="hover:bg-gray-50">
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden font-mono text-xs whitespace-nowrap"><?= e($r['nomorPengajuan']) ?></td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap"><?= formatTanggal($r['createdAt']) ?></td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 font-medium">
            <?= e($r['jenisNama']) ?>
            <span class="sm:hidden block font-normal text-xs text-gray-500 mt-0.5">
              <?= e($r['nomorPengajuan']) ?> • <?= formatPeriode($r['tanggalMulai'], $r['tanggalSelesai']) ?> • <?= (int)$r['jumlahHari'] ?> hari
            </span>
          </td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden"><?= formatPeriode($r['tanggalMulai'], $r['tanggalSelesai']) ?></td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap"><?= (int)$r['jumlahHari'] ?> hari</td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3"><?= statusBadge($r['status']) ?></td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-right whitespace-nowrap">
            <a href="/pegawai/riwayat-detail.php?id=<?= (int)$r['id'] ?>" class="inline-flex items-center gap-1 text-xs font-medium text-maroon-700 hover:underline"><i data-lucide="eye" class="w-4 h-4"></i><span class="hidden md:inline">Lihat Detail</span></a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
</div>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
