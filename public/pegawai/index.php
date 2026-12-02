<?php
/** Dashboard pegawai (port dari app/pegawai/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('PEGAWAI');
$empId = (int)$user['employeeId'];
$tahun = (int)date('Y');
$pdo = pdo();

$st = $pdo->prepare('SELECT * FROM employees WHERE id=?');
$st->execute([$empId]);
$employee = $st->fetch();

$count = function (string $in) use ($pdo, $empId): int {
    return (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE employeeId=$empId AND status IN ($in)")->fetchColumn();
};
$diproses = $count("'MENUNGGU_VERIFIKASI','SEDANG_DIVERIFIKASI'");
$disetujui = $count("'DISETUJUI'");
$ditolak = $count("'DITOLAK'");
$perluPerbaikan = $count("'PERLU_PERBAIKAN'");

$st = $pdo->prepare('SELECT r.*, t.nama AS jenisNama FROM leave_requests r JOIN leave_types t ON t.id=r.leaveTypeId
                     WHERE r.employeeId=? ORDER BY r.createdAt DESC LIMIT 5');
$st->execute([$empId]);
$terakhir = $st->fetchAll();

$jatah = ['hak' => 0, 'terpakai' => 0, 'sedangDiajukan' => 0, 'sisa' => 0];
$st = $pdo->prepare('SELECT id FROM leave_types WHERE nama=? LIMIT 1');
$st->execute(['Cuti Tahunan']);
if ($ctId = $st->fetchColumn()) $jatah = hitungJatah($empId, (int)$ctId, $tahun);
$persen = $jatah['hak'] > 0 ? round(($jatah['terpakai'] / $jatah['hak']) * 100) : 0;

$title = 'Dashboard';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<div class="space-y-5">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Selamat Datang, <?= e($employee['nama'] ?? $user['name']) ?></h1>
      <p class="text-sm text-gray-500 mt-0.5">NIP. <?= e($employee['nip'] ?? '-') ?> • Berikut ringkasan cuti Anda tahun <?= $tahun ?>.</p>
    </div>
    <?= btnLink('/pegawai/ajukan-cuti.php', '<i data-lucide="plus" class="w-[18px] h-[18px]"></i> AJUKAN CUTI', 'primary', 'lg', '') ?>
  </div>

  <?= cardOpen('border-l-4 !border-l-maroon-800') ?>
    <?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Jatah Cuti Tahunan ' . $tahun . '</h3>') ?>
    <div class="px-5 py-4">
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-4">
        <div class="bg-gray-50 rounded-lg p-3 text-center"><p class="text-2xl font-bold text-maroon-800"><?= $jatah['hak'] ?></p><p class="text-xs text-gray-500">Hak (Hari)</p></div>
        <div class="bg-gray-50 rounded-lg p-3 text-center"><p class="text-2xl font-bold text-gray-700"><?= $jatah['terpakai'] ?></p><p class="text-xs text-gray-500">Terpakai (Hari)</p></div>
        <div class="bg-gray-50 rounded-lg p-3 text-center"><p class="text-2xl font-bold text-amber-600"><?= $jatah['sedangDiajukan'] ?></p><p class="text-xs text-gray-500">Sedang Diajukan</p></div>
        <div class="bg-maroon-50 rounded-lg p-3 text-center border border-maroon-100"><p class="text-2xl font-bold text-maroon-800"><?= $jatah['sisa'] ?></p><p class="text-xs text-gray-500">Sisa (Hari)</p></div>
      </div>
      <div class="flex items-center gap-3">
        <?= progressBar($jatah['hak'] > 0 ? ($jatah['terpakai'] / $jatah['hak']) * 100 : 0, 'flex-1') ?>
        <span class="text-xs font-medium text-gray-600 whitespace-nowrap"><?= $persen ?>% terpakai</span>
      </div>
    </div>
  </div>

  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <?= statCard('Pengajuan Diproses', (string)$diproses, 'clock', 'bg-amber-100 text-amber-700') ?>
    <?= statCard('Pengajuan Disetujui', (string)$disetujui, 'check-circle-2', 'bg-green-100 text-green-700') ?>
    <?= statCard('Pengajuan Ditolak', (string)$ditolak, 'x-circle', 'bg-red-100 text-red-700') ?>
    <?= statCard('Perlu Perbaikan', (string)$perluPerbaikan, 'alert-triangle', 'bg-orange-100 text-orange-700') ?>
  </div>

  <?= cardOpen() ?>
    <?= cardHeader('<div class="flex items-center justify-between"><h3 class="text-base font-semibold text-gray-800">Pengajuan Terakhir</h3><a href="/pegawai/riwayat.php" class="text-sm font-medium text-maroon-800 hover:underline">Lihat Semua Riwayat →</a></div>') ?>
    <div class="!p-0">
      <?php if (!$terakhir): ?>
        <?= emptyState('Belum ada riwayat pengajuan cuti.', 'Klik tombol Ajukan Cuti untuk membuat pengajuan pertama Anda.', 'calendar-days') ?>
      <?php else: ?>
      <div class="overflow-x-auto border border-gray-200 rounded-lg">
        <table class="min-w-full text-sm">
          <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
            <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Jenis Cuti</th>
            <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Tgl Pengajuan</th>
            <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Periode</th>
            <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Durasi</th>
            <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Status</th>
          </tr></thead>
          <tbody class="divide-y divide-gray-100">
            <?php foreach ($terakhir as $p): ?>
            <tr class="hover:bg-gray-50">
              <td class="px-3 py-2.5 sm:px-4 sm:py-3 font-medium">
                <?= e($p['jenisNama']) ?>
                <span class="sm:hidden block font-normal text-xs text-gray-500 mt-0.5"><?= formatTanggal($p['createdAt']) ?> • <?= formatPeriode($p['tanggalMulai'], $p['tanggalSelesai']) ?> • <?= (int)$p['jumlahHari'] ?> hari</span>
              </td>
              <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap"><?= formatTanggal($p['createdAt']) ?></td>
              <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden"><?= formatPeriode($p['tanggalMulai'], $p['tanggalSelesai']) ?></td>
              <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap"><?= (int)$p['jumlahHari'] ?> hari</td>
              <td class="px-3 py-2.5 sm:px-4 sm:py-3"><?= statusBadge($p['status']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
