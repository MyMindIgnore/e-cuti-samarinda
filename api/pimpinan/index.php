<?php
/** Dashboard pimpinan: ringkasan pengajuan yang perlu ditandatangani. */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin();
if (!in_array($user['role'], ['PIMPINAN', 'PEJABAT'], true)) redirect(dashboardUrl($user));
if (!kolomAda('pimpinan', 'userId')) {
    setFlash('Fitur pimpinan belum tersedia. Jalankan migrasi database/upgrade_ttd.sql terlebih dahulu.', 'error');
    redirect('/login.php');
}
$pid = (int)($user['pimpinanId'] ?? 0);
$pim = $pid > 0 ? ambilPimpinan($pid) : null;
if (!$pim) {
    logoutUser();
    redirect('/login.php');
}
$isKetua = pimpinanAdalahKetua($pim);
$peranSaya = $isKetua ? 'KETUA' : 'ATASAN';
$scope = $isKetua ? '' : 'AND r.pimpinanId=' . $pid;

$pdo = pdo();
$hitung = function (string $kondisi) use ($pdo, $scope, $peranSaya): int {
    $ttdAda = tabelSignaturesAda();
    if (str_contains($kondisi, 'PERLU_TTD')) {
        if (!$ttdAda) return 0;
        $st = $pdo->prepare("SELECT COUNT(*) FROM leave_requests r
                             LEFT JOIN signatures s ON s.leaveRequestId=r.id AND s.peran=?
                             WHERE r.status<>'DITOLAK' AND s.id IS NULL $scope");
        $st->execute([$peranSaya]);
        return (int)$st->fetchColumn();
    }
    $st = $pdo->prepare("SELECT COUNT(*) FROM leave_requests r WHERE $kondisi $scope");
    $st->execute();
    return (int)$st->fetchColumn();
};

$perluTtd = $hitung('PERLU_TTD');
$menunggu = $hitung("r.status='MENUNGGU_VERIFIKASI'");
$proses = $hitung("r.status IN ('MENUNGGU_VERIFIKASI','SEDANG_DIVERIFIKASI','PERLU_PERBAIKAN')");
$disetujui = $hitung("r.status='DISETUJUI'");
$total = $hitung('1=1');

$ttdJoin = '';
$ttdSelect = 'NULL AS ttdSaya';
if (tabelSignaturesAda()) {
    $ttdJoin = 'LEFT JOIN signatures s ON s.leaveRequestId=r.id AND s.peran=' . $pdo->quote($peranSaya);
    $ttdSelect = 's.id AS ttdSaya';
}
$st = $pdo->prepare("SELECT r.*, e.nama AS empNama, e.nip AS empNip, t.nama AS typeNama, $ttdSelect
                     FROM leave_requests r
                     JOIN employees e ON e.id=r.employeeId
                     JOIN leave_types t ON t.id=r.leaveTypeId
                     $ttdJoin
                     WHERE 1=1 $scope ORDER BY r.createdAt DESC LIMIT 5");
$st->execute();
$terbaru = $st->fetchAll();

$title = 'Dashboard Pimpinan';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader(
  'Selamat datang, ' . ($pim['nama'] ?? $user['name']),
  ($isKetua ? 'Anda login sebagai Ketua — menerima SEMUA pengajuan cuti.' : 'Anda login sebagai ' . ($pim['jabatan'] ?: 'Atasan Langsung') . ' — hanya menerima pengajuan yang memilih Anda.')
  . ' Beri tanda tangan digital pada pengajuan yang dituju.'
) ?>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
  <?= statCard('Perlu TTD Saya', (string)$perluTtd, 'pen-line', 'bg-amber-50 text-amber-700') ?>
  <?= statCard('Menunggu Verifikasi', (string)$menunggu, 'clock', 'bg-blue-50 text-blue-700') ?>
  <?= statCard('Disetujui', (string)$disetujui, 'check-circle-2', 'bg-green-50 text-green-700') ?>
  <?= statCard('Total ' . ($isKetua ? 'Semua' : 'Untuk Saya'), (string)$total, 'file-text', 'bg-maroon-50 text-maroon-800') ?>
</div>

<?= cardOpen() ?>
<?= cardHeader('<div class="flex flex-wrap items-center justify-between gap-2"><h3 class="text-base font-semibold text-gray-800">Pengajuan Terbaru</h3>' . btnLink('/pimpinan/permohonan.php', 'Lihat Semua', 'secondary', 'sm') . '</div>') ?>
<div class="!p-0">
  <?php if (!$terbaru): ?>
    <?= emptyState('Belum ada pengajuan untuk Anda.', $isKetua ? '' : 'Pengajuan akan muncul bila ada pegawai yang memilih Anda sebagai atasan langsung.', 'inbox') ?>
  <?php else: ?>
  <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
        <th class="px-4 py-3 font-semibold">Nomor</th>
        <th class="px-4 py-3 font-semibold">Pegawai</th>
        <th class="px-4 py-3 font-semibold max-md:hidden">Jenis</th>
        <th class="px-4 py-3 font-semibold">Status</th>
        <th class="px-4 py-3 font-semibold">TTD Saya</th>
        <th class="px-4 py-3 font-semibold text-right">Aksi</th>
      </tr></thead>
      <tbody class="divide-y divide-gray-100">
        <?php foreach ($terbaru as $t): ?>
        <tr class="hover:bg-gray-50">
          <td class="px-4 py-3 font-mono text-xs"><?= e($t['nomorPengajuan']) ?></td>
          <td class="px-4 py-3 font-medium"><?= e($t['empNama']) ?><span class="block font-normal font-mono text-[11px] text-gray-400"><?= e($t['empNip']) ?></span></td>
          <td class="px-4 py-3 max-md:hidden"><?= e($t['typeNama']) ?></td>
          <td class="px-4 py-3"><?= statusBadge($t['status']) ?></td>
          <td class="px-4 py-3">
            <?php if ($t['status'] === 'DITOLAK'): ?><span class="text-xs text-gray-400">-</span>
            <?php elseif (!empty($t['ttdSaya'])): ?><span class="inline-flex items-center gap-1 text-xs font-medium text-green-700"><i data-lucide="check-circle-2" class="w-4 h-4"></i>Sudah</span>
            <?php else: ?><span class="inline-flex items-center gap-1 text-xs font-medium text-amber-700"><i data-lucide="pen-line" class="w-4 h-4"></i>Belum</span><?php endif; ?>
          </td>
          <td class="px-4 py-3 text-right whitespace-nowrap"><a href="/pimpinan/permohonan-detail.php?id=<?= (int)$t['id'] ?>" class="inline-flex items-center gap-1 text-xs font-medium text-maroon-700 hover:underline"><i data-lucide="eye" class="w-4 h-4"></i>Lihat & TTD</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
</div>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
