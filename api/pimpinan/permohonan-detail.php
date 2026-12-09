<?php
/** Detail permohonan untuk pimpinan + kotak tanda tangan digital. */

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
if (!$pim) { logoutUser(); redirect('/login.php'); }
$isKetua = pimpinanAdalahKetua($pim);
$peranSaya = $isKetua ? 'KETUA' : 'ATASAN';

$id = (int)q('id');
if ($id <= 0) { setFlash('Pengajuan tidak ditemukan.', 'error'); redirect('/pimpinan/permohonan.php'); }

$r = ambilPengajuan($id);
if (!$r) { setFlash('Pengajuan tidak ditemukan.', 'error'); redirect('/pimpinan/permohonan.php'); }
if (!$isKetua && (int)($r['pimpinanId'] ?? 0) !== $pid) {
    setFlash('Pengajuan ini tidak menunjuk Anda sebagai atasan langsung.', 'error');
    redirect('/pimpinan/permohonan.php');
}
$bolehSurat = false;
$ttdSaya = $r['signatures'][$peranSaya] ?? null;
$bolehTtd = ($r['status'] ?? '') !== 'DITOLAK';

$title = 'Detail Permohonan';
require __DIR__ . '/../../src/views/layout_top.php';

$judulTtd = $isKetua ? 'Tanda Tangan Ketua (Keputusan Pejabat)' : 'Tanda Tangan Atasan Langsung (Pertimbangan)';
ob_start();
?>
<?= cardOpen('mt-5') ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800">' . e($judulTtd) . '</h3>') ?>
<div class="px-5 py-4 space-y-3">
  <?php if (!$bolehTtd): ?>
    <div class="px-4 py-3 rounded-lg bg-gray-50 border border-gray-200 text-sm text-gray-600">
      Pengajuan ini sudah ditolak sehingga tidak dapat ditandatangani.
    </div>
  <?php elseif ($ttdSaya): ?>
    <div class="px-4 py-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-800 flex items-center gap-2">
      <i data-lucide="check-circle-2" class="w-5 h-5 flex-shrink-0"></i>
      <span>Sudah ditandatangani pada <?= formatDateTime($ttdSaya['createdAt']) ?>. Tanda tangan akan tercetak otomatis di Formulir Cuti (Word).</span>
    </div>
    <div class="border border-gray-200 rounded-lg bg-white p-3">
      <img src="<?= e(privateFileUrl((int)$r['id'], 'signature', $peranSaya)) ?>" alt="Tanda tangan <?= e($ttdSaya['pimpinanNama']) ?>" class="max-h-28 w-auto mx-auto">
      <p class="text-center text-xs text-gray-500 mt-1"><?= e($ttdSaya['pimpinanNama']) ?></p>
    </div>
    <button type="button" id="btn-ulang" class="w-full inline-flex items-center justify-center gap-2 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700"><i data-lucide="pen-line" class="w-4 h-4"></i> Tanda Tangan Ulang</button>
  <?php endif; ?>
  <?php if ($bolehTtd): ?>
  <div id="blok-pad" class="<?= $ttdSaya ? 'hidden' : '' ?>">
    <p class="text-xs text-gray-500 mb-1.5">Tulis tanda tangan Anda pada kotak di bawah (pakai mouse / jari / stylus), atau unggah gambar tanda tangan:</p>
    <div class="border-2 border-dashed border-gray-300 rounded-xl bg-white overflow-hidden">
      <canvas id="pad-ttd" width="900" height="300" class="w-full h-44 block cursor-crosshair" style="touch-action:none"></canvas>
    </div>
    <div class="flex items-center gap-3 my-3 text-xs text-gray-400" aria-hidden="true"><span class="flex-1 h-px bg-gray-200"></span><span>atau</span><span class="flex-1 h-px bg-gray-200"></span></div>
    <div class="border border-gray-200 rounded-xl bg-gray-50 p-3">
      <div class="flex flex-wrap items-center gap-2">
        <label for="upload-ttd" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 cursor-pointer"><i data-lucide="upload" class="w-4 h-4"></i> Unggah Gambar TTD</label>
        <input type="file" id="upload-ttd" accept="image/png,image/jpeg,image/webp" class="hidden">
        <button type="button" id="btn-upload-hapus" class="hidden inline-flex items-center gap-1.5 font-medium rounded-lg px-3 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-100 text-gray-600"><i data-lucide="x" class="w-4 h-4"></i> Hapus file</button>
      </div>
      <p class="text-[11px] text-gray-400 mt-2">PNG / JPG / WEBP, maks 2 MB. Gambar otomatis dikonversi ke PNG dan dimasukkan ke kotak di atas.</p>
      <div id="upload-preview" class="hidden mt-2 border border-gray-200 rounded-lg bg-white p-2">
        <img id="upload-img" src="" alt="Pratinjau gambar tanda tangan" class="max-h-24 w-auto mx-auto">
      </div>
    </div>
    <div class="flex gap-2 mt-3">
      <button type="button" id="btn-hapus" class="flex-1 inline-flex items-center justify-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700"><i data-lucide="eraser" class="w-4 h-4"></i> Hapus</button>
      <button type="button" id="btn-simpan" class="flex-[2] inline-flex items-center justify-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-maroon-800 hover:bg-maroon-900 text-white"><i data-lucide="pen-line" class="w-4 h-4"></i> Simpan Tanda Tangan</button>
    </div>
    <p class="text-[11px] text-gray-400 mt-2">Tanda tangan tersimpan akan tercetak otomatis pada Formulir Cuti (Word) di kolom <?= $isKetua ? '“Keputusan Pejabat”' : '“Pertimbangan Atasan”' ?>.</p>
  </div>
  <?php endif; ?>
</div>
</div>
<?php
$slotAksi = ob_get_clean();

require __DIR__ . '/../../src/views/detail_pengajuan.php';
?>

<script>
var RID = <?= (int)$r['id'] ?>;
(function () {
  var canvas = document.getElementById('pad-ttd');
  if (!canvas) return;
  var ctx = canvas.getContext('2d');
  ctx.lineWidth = 4;
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';
  ctx.strokeStyle = '#111827';
  var menggambar = false, pernah = false;
  var uploadInput = document.getElementById('upload-ttd');
  var uploadPreview = document.getElementById('upload-preview');
  var uploadImg = document.getElementById('upload-img');
  var btnUploadHapus = document.getElementById('btn-upload-hapus');

  function resetUpload() {
    if (uploadInput) uploadInput.value = '';
    if (uploadPreview) uploadPreview.classList.add('hidden');
    if (uploadImg) uploadImg.removeAttribute('src');
    if (btnUploadHapus) btnUploadHapus.classList.add('hidden');
  }

  function posisi(ev) {
    var rect = canvas.getBoundingClientRect();
    return {
      x: (ev.clientX - rect.left) * (canvas.width / rect.width),
      y: (ev.clientY - rect.top) * (canvas.height / rect.height)
    };
  }
  canvas.addEventListener('pointerdown', function (ev) {
    ev.preventDefault();
    menggambar = true;
    if (uploadPreview && !uploadPreview.classList.contains('hidden')) resetUpload();
    var p = posisi(ev);
    ctx.beginPath();
    ctx.moveTo(p.x, p.y);
    canvas.setPointerCapture(ev.pointerId);
  });
  canvas.addEventListener('pointermove', function (ev) {
    if (!menggambar) return;
    ev.preventDefault();
    var p = posisi(ev);
    ctx.lineTo(p.x, p.y);
    ctx.stroke();
    pernah = true;
  });
  function berhenti() { menggambar = false; }
  canvas.addEventListener('pointerup', berhenti);
  canvas.addEventListener('pointercancel', berhenti);
  canvas.addEventListener('pointerleave', berhenti);

  function bersihkan() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    pernah = false;
    resetUpload();
  }
  document.getElementById('btn-hapus').addEventListener('click', bersihkan);

  // Unggah gambar TTD -> gambar ke kanvas (tetap dikirim sebagai PNG via API yang sama)
  if (uploadInput) uploadInput.addEventListener('change', function () {
    var f = uploadInput.files && uploadInput.files[0];
    if (!f) return;
    var tipeOk = ['image/png', 'image/jpeg', 'image/webp'];
    if (tipeOk.indexOf(f.type) === -1) { toast('File harus berupa gambar PNG, JPG, atau WEBP.', 'error'); resetUpload(); return; }
    if (f.size > 2 * 1024 * 1024) { toast('Ukuran file maksimal 2 MB.', 'error'); resetUpload(); return; }
    var reader = new FileReader();
    reader.onload = function () {
      var img = new Image();
      img.onload = function () {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        var skala = Math.min(canvas.width / img.width, canvas.height / img.height);
        var w = Math.max(1, Math.floor(img.width * skala));
        var h = Math.max(1, Math.floor(img.height * skala));
        ctx.drawImage(img, Math.floor((canvas.width - w) / 2), Math.floor((canvas.height - h) / 2), w, h);
        pernah = true;
        uploadImg.src = reader.result;
        uploadPreview.classList.remove('hidden');
        btnUploadHapus.classList.remove('hidden');
        toast('Gambar dimasukkan ke kotak tanda tangan. Klik "Simpan Tanda Tangan" untuk menyimpan.');
      };
      img.onerror = function () { toast('File gambar tidak dapat dibaca.', 'error'); resetUpload(); };
      img.src = reader.result;
    };
    reader.onerror = function () { toast('File gambar tidak dapat dibaca.', 'error'); resetUpload(); };
    reader.readAsDataURL(f);
  });
  if (btnUploadHapus) btnUploadHapus.addEventListener('click', bersihkan);
  var btnUlang = document.getElementById('btn-ulang');
  if (btnUlang) btnUlang.addEventListener('click', function () {
    document.getElementById('blok-pad').classList.remove('hidden');
    bersihkan();
    btnUlang.classList.add('hidden');
  });

  document.getElementById('btn-simpan').addEventListener('click', async function () {
    if (!pernah) { toast('Silakan tanda tangani pada kotak atau unggah gambar terlebih dahulu.', 'error'); return; }
    var btn = document.getElementById('btn-simpan');
    btn.disabled = true;
    btn.innerHTML = 'Menyimpan...';
    try {
      var res = await fetch('/api/signature.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ leaveRequestId: RID, image: canvas.toDataURL('image/png') }),
      });
      var j = await res.json();
      if (!res.ok) { toast(j.error || 'Gagal menyimpan tanda tangan.', 'error'); }
      else { toast(j.message || 'Tanda tangan tersimpan.'); setTimeout(function () { window.location.reload(); }, 900); }
    } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
    btn.disabled = false;
    btn.innerHTML = '<i data-lucide="pen-line" class="w-4 h-4"></i> Simpan Tanda Tangan';
    if (window.lucide) window.lucide.createIcons();
  });
})();
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
