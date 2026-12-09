<?php
/** Detail riwayat pengajuan pegawai + batalkan + perbaiki (port dari app/pegawai/riwayat/[id]/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('PEGAWAI');
$id = (int)q('id');
if ($id <= 0) { setFlash('Pengajuan tidak ditemukan.', 'error'); redirect('/pegawai/riwayat.php'); }

$r = ambilPengajuan($id);
if (!$r || (int)$r['employeeId'] !== (int)$user['employeeId']) {
    setFlash('Pengajuan tidak ditemukan.', 'error');
    redirect('/pegawai/riwayat.php');
}
$bolehSurat = true;

$pdo = pdo();
$st = $pdo->prepare('SELECT * FROM leave_types WHERE aktif=1 ORDER BY id ASC');
$st->execute();
$jenisList = $st->fetchAll();

$title = 'Detail Pengajuan';
require __DIR__ . '/../../src/views/layout_top.php';

$slotAksi = '';
if ($r['status'] === 'MENUNGGU_VERIFIKASI') {
    $slotAksi = cardOpen('mt-5') . cardHeader('<h3 class="text-base font-semibold text-gray-800">Aksi</h3>')
      . '<div class="px-5 py-4"><button onclick="batalkan()" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg px-4 py-2 text-sm bg-red-600 hover:bg-red-700 text-white"><i data-lucide="x-circle" class="w-4 h-4"></i> Batalkan Pengajuan</button></div></div>';
} elseif ($r['status'] === 'PERLU_PERBAIKAN') {
    $slotAksi = cardOpen('mt-5') . cardHeader('<h3 class="text-base font-semibold text-gray-800">Aksi</h3>')
      . '<div class="px-5 py-4"><button onclick="openModal(\'modal-perbaiki\')" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg px-4 py-2 text-sm bg-amber-500 hover:bg-amber-600 text-white"><i data-lucide="pencil" class="w-4 h-4"></i> Perbaiki & Kirim Ulang</button></div></div>';
}

require __DIR__ . '/../../src/views/detail_pengajuan.php';
?>

<!-- Modal perbaikan -->
<?php if ($r['status'] === 'PERLU_PERBAIKAN'): ?>
<?= modalOpen('modal-perbaiki', 'Perbaiki Pengajuan', 'lg') ?>
<form id="form-perbaiki" class="space-y-4">
  <div><?= labelField('f_jenis', 'Jenis Cuti', true) ?>
    <select id="f_jenis" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <?php foreach ($jenisList as $j): ?>
      <option value="<?= (int)$j['id'] ?>" <?= (int)$j['id'] === (int)$r['leaveTypeId'] ? 'selected' : '' ?>><?= e($j['nama']) ?></option>
      <?php endforeach; ?>
    </select></div>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><?= labelField('f_mulai', 'Tanggal Mulai', true) ?><?= inputField('f_mulai', 'x', toInputDate($r['tanggalMulai']), 'date') ?></div>
    <div><?= labelField('f_selesai', 'Tanggal Selesai', true) ?><?= inputField('f_selesai', 'x', toInputDate($r['tanggalSelesai']), 'date') ?></div>
  </div>
  <div><?= labelField('f_alasan', 'Alasan / Keperluan', true) ?><?= textareaField('f_alasan', 'x', $r['alasan'], 'rows="3"') ?></div>
  <div><?= labelField('f_alamat', 'Alamat Selama Cuti', true) ?><?= textareaField('f_alamat', 'x', $r['alamatCuti'], 'rows="2"') ?></div>
  <div><?= labelField('f_telp', 'Nomor Telepon / WA', true) ?><?= inputField('f_telp', 'x', $r['nomorTelepon']) ?></div>
  <div class="flex justify-end gap-2 pt-1">
    <button type="button" data-close-modal="modal-perbaiki" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700">Batal</button>
    <button type="submit" id="btn-perbaiki" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-amber-500 hover:bg-amber-600 text-white">Kirim Ulang</button>
  </div>
</form>
<?= modalClose() ?>
<?php endif; ?>

<script>
var RID = <?= (int)$r['id'] ?>;
async function batalkan() {
  if (!confirmAction('Yakin ingin membatalkan pengajuan ini?')) return;
  try {
    var res = await fetch('/api/cuti-detail.php?id=' + RID, { method: 'DELETE' });
    var j = await res.json();
    if (!res.ok) { toast(j.error || 'Gagal membatalkan.', 'error'); return; }
    toast(j.message || 'Pengajuan dibatalkan.');
    setTimeout(function () { window.location.href = '/pegawai/riwayat.php'; }, 800);
  } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
}
var fp = document.getElementById('form-perbaiki');
if (fp) fp.addEventListener('submit', async function (ev) {
  ev.preventDefault();
  var btn = document.getElementById('btn-perbaiki');
  btn.disabled = true; btn.textContent = 'Mengirim...';
  try {
    var res = await fetch('/api/cuti-detail.php?id=' + RID, {
      method: 'PATCH', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        leaveTypeId: parseInt(document.getElementById('f_jenis').value, 10),
        tanggalMulai: document.getElementById('f_mulai').value,
        tanggalSelesai: document.getElementById('f_selesai').value,
        alasan: document.getElementById('f_alasan').value,
        alamatCuti: document.getElementById('f_alamat').value,
        nomorTelepon: document.getElementById('f_telp').value,
      }),
    });
    var j = await res.json();
    if (!res.ok) { toast(j.error || 'Gagal memperbaiki.', 'error'); }
    else { toast(j.message || 'Berhasil.'); setTimeout(function () { window.location.reload(); }, 800); }
  } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
  btn.disabled = false; btn.textContent = 'Kirim Ulang';
});
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
