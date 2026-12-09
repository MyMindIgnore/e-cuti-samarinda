<?php
/** Jatah cuti pegawai + riwayat pemakaian (port dari app/pegawai/jatah-cuti/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('PEGAWAI');
$empId = (int)$user['employeeId'];
$tahun = (int)(q('tahun') ?: date('Y'));
$tahunIni = (int)date('Y');

$ringkasan = ringkasanJatahPegawai($empId, $tahun);

$pdo = pdo();
$st = $pdo->prepare("SELECT r.*, t.nama AS jenisNama FROM leave_requests r JOIN leave_types t ON t.id=r.leaveTypeId
                     WHERE r.employeeId=? AND r.tanggalMulai>=? AND r.tanggalMulai<? ORDER BY r.createdAt DESC LIMIT 100");
$st->execute([$empId, "$tahun-01-01", ($tahun + 1) . '-01-01']);
$riwayat = $st->fetchAll();

$title = 'Jatah Cuti Saya';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Jatah Cuti Saya', "Rincian hak, pemakaian, dan sisa cuti tahun $tahun.") ?>

<?= cardOpen() ?>
<div class="px-5 py-4">
  <form method="get" id="thn-form" class="max-w-xs">
    <select name="tahun" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" onchange="document.getElementById('thn-form').submit()">
      <?php for ($t = $tahunIni + 1; $t >= $tahunIni - 1; $t--): ?>
      <option value="<?= $t ?>" <?= $tahun === $t ? 'selected' : '' ?>>Tahun <?= $t ?></option>
      <?php endfor; ?>
    </select>
  </form>
</div>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
  <?php foreach ($ringkasan as $j):
    $persen = $j['hak'] > 0 ? ($j['terpakai'] / $j['hak']) * 100 : 0; ?>
  <?= cardOpen() ?>
  <div class="px-5 py-4">
    <div class="flex items-center justify-between gap-2">
      <h3 class="font-semibold text-gray-800 text-sm"><?= e($j['nama']) ?></h3>
      <?php if ($j['membutuhkanDokumen']): ?><span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200 whitespace-nowrap">Wajib dokumen</span><?php endif; ?>
    </div>
    <div class="grid grid-cols-3 gap-2 mt-4 text-center">
      <div class="bg-gray-50 rounded-lg p-2.5"><p class="text-xl font-bold text-maroon-800"><?= $j['hak'] ?></p><p class="text-[11px] text-gray-500">Hak</p></div>
      <div class="bg-gray-50 rounded-lg p-2.5"><p class="text-xl font-bold text-gray-700"><?= $j['terpakai'] ?></p><p class="text-[11px] text-gray-500">Terpakai</p></div>
      <div class="bg-maroon-50 rounded-lg p-2.5 border border-maroon-100"><p class="text-xl font-bold text-maroon-800"><?= $j['sisa'] ?></p><p class="text-[11px] text-gray-500">Sisa</p></div>
    </div>
    <?php if ($j['sedangDiajukan'] > 0): ?><p class="text-xs text-amber-700 mt-2">Sedang diajukan: <?= $j['sedangDiajukan'] ?> hari</p><?php endif; ?>
    <div class="mt-3"><?= progressBar($persen) ?></div>
  </div>
  </div>
  <?php endforeach; ?>
</div>

<?= cardOpen() ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Riwayat Pemakaian ' . $tahun . '</h3>') ?>
<div class="!p-0">
  <?php if (!$riwayat): ?>
    <?= emptyState('Belum ada pemakaian cuti pada tahun ini.') ?>
  <?php else: ?>
  <div class="overflow-x-auto border border-gray-200 rounded-lg">
    <table class="min-w-full text-sm">
      <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Nomor</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Jenis Cuti</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Periode</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Hari</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Status</th>
      </tr></thead>
      <tbody class="divide-y divide-gray-100">
        <?php foreach ($riwayat as $r): ?>
        <tr class="hover:bg-gray-50">
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden font-mono text-xs whitespace-nowrap"><?= e($r['nomorPengajuan']) ?></td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 font-medium">
            <?= e($r['jenisNama']) ?>
            <span class="sm:hidden block font-normal text-xs text-gray-500 mt-0.5"><?= formatPeriode($r['tanggalMulai'], $r['tanggalSelesai']) ?> • <?= (int)$r['jumlahHari'] ?> hari</span>
          </td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden"><?= formatPeriode($r['tanggalMulai'], $r['tanggalSelesai']) ?></td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap"><?= (int)$r['jumlahHari'] ?> hari</td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3"><?= statusBadge($r['status']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
</div>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
