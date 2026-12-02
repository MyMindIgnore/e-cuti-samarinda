<?php
/** Notifikasi user (port dari app/pegawai/notifikasi/page.tsx; dipakai juga oleh admin). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin();
$isAdmin = $user['role'] === 'ADMIN';
$base = $isAdmin ? '/admin' : (($user['role'] === 'PIMPINAN') ? '/pimpinan' : '/pegawai');

$pdo = pdo();
$st = $pdo->prepare('SELECT * FROM notifications WHERE userId=? ORDER BY createdAt DESC LIMIT 50');
$st->execute([(int)$user['id']]);
$data = $st->fetchAll();
$unread = 0;
foreach ($data as $n) if (!(int)$n['isRead']) $unread++;

$title = 'Notifikasi';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Notifikasi', $unread > 0 ? "Anda memiliki $unread notifikasi belum dibaca." : 'Semua notifikasi sudah dibaca.',
  $unread > 0 ? '<button onclick="tandaiSemua()" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-3 py-1.5 text-xs bg-maroon-800 hover:bg-maroon-900 text-white"><i data-lucide="check-check" class="w-4 h-4"></i> Tandai Semua Dibaca</button>' : '') ?>

<?= cardOpen() ?>
<div class="px-5 py-4">
  <?php if (!$data): ?>
    <?= emptyState('Belum ada notifikasi.', '', 'bell-off') ?>
  <?php else: ?>
  <ul class="divide-y divide-gray-100" id="notif-list">
    <?php foreach ($data as $n): $baca = (bool)$n['isRead']; ?>
    <li data-id="<?= (int)$n['id'] ?>" class="py-3.5 flex gap-3 cursor-pointer <?= $baca ? '' : 'bg-maroon-50/60 -mx-5 px-5' ?>">
      <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 <?= $baca ? 'bg-gray-100 text-gray-400' : 'bg-maroon-100 text-maroon-700' ?>">
        <i data-lucide="bell" class="w-4 h-4"></i>
      </div>
      <div class="min-w-0 flex-1">
        <p class="text-sm font-semibold text-gray-800"><?= e($n['title']) ?></p>
        <p class="text-sm text-gray-600 mt-0.5"><?= e($n['message']) ?></p>
        <p class="text-xs text-gray-400 mt-1"><?= formatDateTime($n['createdAt']) ?></p>
      </div>
      <?php if (!$baca): ?><span class="w-2.5 h-2.5 rounded-full bg-maroon-600 flex-shrink-0 mt-1.5"></span><?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</div>
</div>

<script>
async function tandai(id) {
  try {
    await fetch('/api/notifikasi.php', { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(id ? { id: id } : {}) });
  } catch (e) {}
}
async function tandaiSemua() {
  await tandai(null);
  window.location.reload();
}
document.querySelectorAll('#notif-list li').forEach(function (li) {
  li.addEventListener('click', async function () {
    await tandai(parseInt(li.dataset.id, 10));
    window.location.reload();
  });
});
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
