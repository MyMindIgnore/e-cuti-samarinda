<?php
/** Detail permohonan + aksi admin (port dari app/admin/permohonan/[id]/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('ADMIN');
$id = (int)q('id');
if ($id <= 0) { setFlash('Pengajuan tidak ditemukan.', 'error'); redirect('/admin/permohonan.php'); }

$r = ambilPengajuan($id);
if (!$r) { setFlash('Pengajuan tidak ditemukan.', 'error'); redirect('/admin/permohonan.php'); }
$bolehSurat = true;

$title = 'Detail Permohonan';
require __DIR__ . '/../../src/views/layout_top.php';

$slotAksi = '';
if (in_array($r['status'], ['MENUNGGU_VERIFIKASI', 'SEDANG_DIVERIFIKASI'], true)) {
    $slotAksi = cardOpen('mt-5') . cardHeader('<h3 class="text-base font-semibold text-gray-800">Tindakan Admin</h3>')
      . '<div class="px-5 py-4 space-y-2">'
      . ($r['status'] === 'MENUNGGU_VERIFIKASI'
          ? '<button onclick="aksi(\'VERIFIKASI\')" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg px-4 py-2 text-sm bg-blue-600 hover:bg-blue-700 text-white"><i data-lucide="file-check" class="w-4 h-4"></i> Mulai Verifikasi</button>' : '')
      . '<button onclick="openModal(\'modal-setuju\')" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg px-4 py-2 text-sm bg-green-600 hover:bg-green-700 text-white"><i data-lucide="check-circle-2" class="w-4 h-4"></i> Setujui</button>'
      . '<button onclick="openModal(\'modal-perbaikan\')" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg px-4 py-2 text-sm bg-amber-500 hover:bg-amber-600 text-white"><i data-lucide="pencil" class="w-4 h-4"></i> Minta Perbaikan</button>'
      . '<button onclick="openModal(\'modal-tolak\')" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg px-4 py-2 text-sm bg-red-600 hover:bg-red-700 text-white"><i data-lucide="x-circle" class="w-4 h-4"></i> Tolak</button>'
      . '</div></div>';
}

require __DIR__ . '/../../src/views/detail_pengajuan.php';
?>

<?= modalOpen('modal-tolak', 'Tolak Pengajuan') ?>
<form id="form-tolak" class="space-y-4">
  <div><?= labelField('alasan-tolak', 'Alasan Penolakan', true) ?><?= textareaField('alasan-tolak', 'x', '', 'rows="3" required placeholder="Tuliskan alasan penolakan..."') ?></div>
  <div class="flex justify-end gap-2">
    <button type="button" data-close-modal="modal-tolak" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700">Batal</button>
    <button type="submit" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-red-600 hover:bg-red-700 text-white">Tolak Pengajuan</button>
  </div>
</form>
<?= modalClose() ?>

<?= modalOpen('modal-perbaikan', 'Minta Perbaikan') ?>
<form id="form-perbaikan" class="space-y-4">
  <div><?= labelField('catatan-perbaikan', 'Catatan Perbaikan', true) ?><?= textareaField('catatan-perbaikan', 'x', '', 'rows="3" required placeholder="Tuliskan bagian yang harus diperbaiki..."') ?></div>
  <div class="flex justify-end gap-2">
    <button type="button" data-close-modal="modal-perbaikan" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700">Batal</button>
    <button type="submit" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-amber-500 hover:bg-amber-600 text-white">Kirim Permintaan</button>
  </div>
</form>
<?= modalClose() ?>

<?= modalOpen('modal-setuju', 'Setujui Pengajuan', 'sm') ?>
<form id="form-setuju" class="space-y-4">
  <div class="flex flex-col items-center text-center pt-2">
    <div class="w-16 h-16 rounded-full bg-green-100 flex items-center justify-center">
      <i data-lucide="check-circle-2" class="w-9 h-9 text-green-600"></i>
    </div>
    <p class="mt-3 text-sm text-gray-600">Setujui pengajuan <span class="font-mono font-semibold text-gray-800"><?= e($r['nomorPengajuan']) ?></span> milik <span class="font-semibold text-gray-800"><?= e($r['nama']) ?></span>?</p>
    <p class="mt-1 text-xs text-gray-400">Pegawai akan menerima notifikasi persetujuan.</p>
  </div>
  <div class="flex justify-end gap-2">
    <button type="button" data-close-modal="modal-setuju" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700">Batal</button>
    <button type="submit" id="btn-setuju" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-green-600 hover:bg-green-700 text-white"><i data-lucide="check" class="w-4 h-4"></i> Ya, Setujui</button>
  </div>
</form>
<?= modalClose() ?>

<div id="modal-berhasil" class="modal-backdrop hidden">
  <div class="modal-box max-w-sm">
    <div class="px-6 py-8 text-center">
      <div class="w-20 h-20 mx-auto rounded-full bg-green-100 flex items-center justify-center animate-pop">
        <i data-lucide="check" class="w-10 h-10 text-green-600"></i>
      </div>
      <h3 class="mt-4 text-lg font-bold text-gray-800">Pengajuan Disetujui!</h3>
      <p class="mt-1.5 text-sm text-gray-600">Pengajuan <span class="font-mono font-semibold text-gray-800"><?= e($r['nomorPengajuan']) ?></span> milik <span class="font-semibold text-gray-800"><?= e($r['nama']) ?></span> berhasil disetujui. Surat cuti sudah siap diunduh.</p>
      <div class="mt-6 space-y-2">
        <a href="/api/surat-cuti.php?id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg px-4 py-2.5 text-sm bg-green-600 hover:bg-green-700 text-white"><i data-lucide="download" class="w-4 h-4"></i> Unduh Surat Cuti (PDF)</a>
        <a href="/api/surat-cuti-word.php?id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg px-4 py-2.5 text-sm bg-blue-600 hover:bg-blue-700 text-white"><i data-lucide="download" class="w-4 h-4"></i> Unduh Formulir Cuti (Word)</a>
        <button type="button" onclick="window.location.reload()" class="w-full inline-flex items-center justify-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700">Selesai</button>
      </div>
    </div>
  </div>
</div>

<script>
var RID = <?= (int)$r['id'] ?>;
async function aksi(aksi, catatan, alasan) {
  try {
    var res = await fetch('/api/cuti-detail.php?id=' + RID, {
      method: 'PATCH', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ aksi: aksi, catatan: catatan || '', alasan: alasan || '' }),
    });
    var j = await res.json();
    if (!res.ok) { toast(j.error || 'Gagal memproses.', 'error'); return; }
    if (aksi === 'SETUJUI') { openModal('modal-berhasil'); if (window.lucide) window.lucide.createIcons(); return; }
    toast(j.message || 'Berhasil.');
    setTimeout(function () { window.location.reload(); }, 800);
  } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
}
document.getElementById('form-setuju').addEventListener('submit', function (ev) {
  ev.preventDefault();
  var btn = document.getElementById('btn-setuju');
  btn.disabled = true;
  closeModal('modal-setuju');
  aksi('SETUJUI', '', '').finally(function () { btn.disabled = false; });
});
document.getElementById('form-tolak').addEventListener('submit', function (ev) {
  ev.preventDefault();
  closeModal('modal-tolak');
  aksi('TOLAK', '', document.getElementById('alasan-tolak').value);
});
document.getElementById('form-perbaikan').addEventListener('submit', function (ev) {
  ev.preventDefault();
  closeModal('modal-perbaikan');
  aksi('MINTA_PERBAIKAN', document.getElementById('catatan-perbaikan').value, '');
});
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
