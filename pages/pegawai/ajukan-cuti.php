<?php
/** Wizard ajukan cuti 5 langkah (port dari app/pegawai/ajukan-cuti/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('PEGAWAI');
$empId = (int)$user['employeeId'];
$pdo = pdo();

$st = $pdo->prepare('SELECT * FROM employees WHERE id=?');
$st->execute([$empId]);
$pegawai = $st->fetch();
if (!$pegawai) {
  // Sesi login lama tanpa data employee (mis. Risni sebelum baris employees dibuat):
  // paksa login ulang agar sesi memuat employeeId yang baru.
  setFlash('Data kepegawaian Anda baru diperbarui. Silakan login ulang.', 'error');
  logoutUser();
  redirect('/login.php?callbackUrl=' . urlencode('/pegawai/ajukan-cuti.php'));
}
$jenisList = $pdo->query('SELECT * FROM leave_types WHERE aktif=1 ORDER BY id ASC')->fetchAll();
$user = requireLogin('PEGAWAI');
$pimJenisAda = kolomAda('pimpinan', 'jenis');
//
// Filter pimpinan list:
// - Kasubbag (mis. Janainah, Abd. Azis, Ruslina) hanya boleh memilih Sekretaris.
// - Sekretaris tetap hanya boleh memilih Ketua.
// - PEJABAT selain Kasubbag (mis. Panitera Muda) boleh memilih Panitera atau Sekretaris.
//
$modeAtasan = modeAtasanUntukPengaju($user, $pegawai);
if ($modeAtasan === 'sekretaris') {
  $pimpinanList = array_values(array_filter(
    $pdo->query('SELECT id, nama, nip, jabatan' . ($pimJenisAda ? ', jenis' : '') . ', urutan FROM pimpinan WHERE aktif=1 ORDER BY urutan ASC, id ASC')->fetchAll(),
    fn($p) => trim((string)($p['nama'] ?? '')) !== '' && pimpinanAdalahSekretaris($p)
  ));
  if (!$pimpinanList && ($sek = pimpinanSekretaris())) $pimpinanList = [$sek];
} elseif ($modeAtasan === 'panitera-sekretaris') {
  $pimpinanList = array_values(array_filter(
    $pdo->query('SELECT id, nama, nip, jabatan' . ($pimJenisAda ? ', jenis' : '') . ', urutan FROM pimpinan WHERE aktif=1 ORDER BY urutan ASC, id ASC')->fetchAll(),
    fn($p) => trim((string)($p['nama'] ?? '')) !== '' && (pimpinanAdalahPanitera($p) || pimpinanAdalahSekretaris($p))
  ));
} elseif ($modeAtasan === 'ketua' || $user['role'] === 'PEJABAT') {
  $pimpinanList = array_values(array_filter(
    $pdo->query("SELECT id, nama, nip, jabatan, urutan FROM pimpinan WHERE aktif=1 AND urutan = 1 ORDER BY urutan ASC, id ASC")->fetchAll(),
    fn($p) => trim((string)($p['nama'] ?? '')) !== ''
  ));
} else {
  $pimpinanList = array_values(array_filter(
    $pdo->query('SELECT id, nama, nip, jabatan' . ($pimJenisAda ? ', jenis' : '') . ', urutan FROM pimpinan WHERE aktif=1 ORDER BY urutan ASC, id ASC')->fetchAll(),
    fn($p) => trim((string)($p['nama'] ?? '')) !== ''
  ));
}
foreach ($pimpinanList as &$pp) {
  if (empty($pp['jenis'])) $pp['jenis'] = ((int)($pp['urutan'] ?? 99)) <= 5 ? 'PIMPINAN' : 'PEJABAT';
}
unset($pp);
$hariIni = date('Y-m-d');

$title = 'Ajukan Cuti';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Ajukan Cuti', 'Lengkapi 5 langkah berikut untuk mengajukan cuti.') ?>

<?= cardOpen() ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800" id="step-title">Langkah 1: Data Pegawai</h3>') ?>
<div class="px-5 py-4">
  <!-- Indikator langkah -->
  <div class="flex items-center justify-center gap-1 sm:gap-2 mb-6 flex-wrap" id="step-indicator">
    <?php $steps = [['Data Pegawai','user-round'],['Jenis Cuti','list-checks'],['Detail Cuti','calendar-range'],['Dokumen','paperclip'],['Konfirmasi','clipboard-check']]; ?>
    <?php foreach ($steps as $i => $s): ?>
    <button type="button" data-stepbtn="<?= $i ?>" class="flex items-center gap-1.5 sm:gap-2">
      <span data-dot="<?= $i ?>" class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold border-2 border-gray-200 text-gray-400 bg-white"><i data-lucide="<?= $s[1] ?>" class="w-4 h-4"></i></span>
      <span class="hidden md:inline text-xs font-medium text-gray-500"><?= $s[0] ?></span>
    </button>
    <?php if ($i < 4): ?><div class="w-3 sm:w-6 h-px bg-gray-300"></div><?php endif; ?>
    <?php endforeach; ?>
  </div>

  <div id="form-err" class="hidden mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700"></div>

  <!-- STEP 0: data pegawai -->
  <div data-step="0">
    <div class="grid sm:grid-cols-2 gap-4 text-sm">
      <div><p class="text-gray-500 text-xs">Nama</p><p class="font-medium"><?= e($pegawai['nama'] ?? '-') ?></p></div>
      <div><p class="text-gray-500 text-xs">NIP</p><p class="font-medium font-mono"><?= e($pegawai['nip'] ?? '-') ?></p></div>
      <div><p class="text-gray-500 text-xs">Jabatan</p><p class="font-medium"><?= e($pegawai['jabatan'] ?? '-') ?></p></div>
      <div><p class="text-gray-500 text-xs">Unit Kerja</p><p class="font-medium"><?= e($pegawai['unitKerja'] ?? '-') ?></p></div>
    </div>
  </div>

  <!-- STEP 1: jenis cuti -->
  <div data-step="1" class="hidden">
    <div class="grid sm:grid-cols-2 gap-3" id="jenis-grid">
      <?php foreach ($jenisList as $j): ?>
      <button type="button" data-jenis="<?= (int)$j['id'] ?>" data-nama="<?= e($j['nama']) ?>" data-dok="<?= (int)$j['membutuhkanDokumen'] ?>" data-desk="<?= e($j['deskripsi'] ?? '') ?>"
        class="jenis-card text-left border-2 border-gray-200 rounded-xl p-4 hover:border-maroon-300 transition-colors">
        <p class="font-semibold text-gray-800"><?= e($j['nama']) ?></p>
        <?php if (!empty($j['deskripsi'])): ?><p class="text-xs text-gray-500 mt-1"><?= e($j['deskripsi']) ?></p><?php endif; ?>
        <p class="text-xs mt-2 <?= (int)$j['membutuhkanDokumen'] ? 'text-amber-700 font-medium' : 'text-gray-400' ?>">
          <?= (int)$j['membutuhkanDokumen'] ? 'Wajib lampirkan dokumen' : 'Tanpa dokumen' ?>
        </p>
      </button>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- STEP 2: detail -->
  <div data-step="2" class="hidden">
    <div class="grid sm:grid-cols-2 gap-4">
      <div><?= labelField('mulai', 'Tanggal Mulai', true) ?><?= inputField('mulai', 'x', '', 'date', 'min="' . $hariIni . '"') ?></div>
      <div><?= labelField('selesai', 'Tanggal Selesai', true) ?><?= inputField('selesai', 'x', '', 'date', 'min="' . $hariIni . '"') ?></div>
      <div class="sm:col-span-2 rounded-lg bg-maroon-50 border border-maroon-100 px-4 py-3 text-sm">
        <span class="text-gray-600">Jumlah hari: <b id="jml-hari" class="text-maroon-800">0</b> hari</span>
        <span id="sisa-info" class="block text-xs text-gray-500 mt-1"></span>
      </div>
      <div class="sm:col-span-2"><?= labelField('alasan', 'Alasan / Keperluan', true) ?><?= textareaField('alasan', 'x', '', 'rows="3" placeholder="Tuliskan alasan cuti..."') ?></div>
      <div class="sm:col-span-2"><?= labelField('alamat', 'Alamat Selama Cuti', true) ?><?= textareaField('alamat', 'x', e($pegawai['alamat'] ?? ''), 'rows="2"') ?></div>
      <div><?= labelField('telp', 'Nomor Telepon / WA', true) ?><?= inputField('telp', 'x', e($pegawai['nomorTelepon'] ?? ''), 'text', 'placeholder="08xxxxxxxxxx"') ?></div>
      <div class="sm:col-span-2">
        <?= labelField('pimpinan', 'Pimpinan / Atasan Langsung (Pertimbangan)', true) ?>
        <select id="pimpinan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500">
          <option value="">-- Pilih pimpinan / atasan langsung --</option>
          <?php $atasanDefault = (int)($pegawai['atasanPimpinanId'] ?? 0); ?>
          <?php $grupAtasan = null; ?>
          <?php foreach ($pimpinanList as $p): ?><?php
            $label = $p['nama'];
            if (!empty($p['jabatan'])) $label .= ' — ' . $p['jabatan'];
            if (!empty($p['nip'])) $label .= ' (NIP. ' . $p['nip'] . ')';
            $grup = strtoupper((string)($p['jenis'] ?? 'PIMPINAN')) === 'PEJABAT' ? 'Pejabat' : 'Pimpinan';
            if ($grup !== $grupAtasan) {
              if ($grupAtasan !== null) echo '</optgroup>';
              echo '<optgroup label="' . $grup . '">';
              $grupAtasan = $grup;
            }
          ?><option value="<?= (int)$p['id'] ?>"<?= $atasanDefault === (int)$p['id'] ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
          <?php if ($grupAtasan !== null) echo '</optgroup>'; ?>
        </select>
      </div>
    </div>
  </div>

  <!-- STEP 3: dokumen -->
  <div data-step="3" class="hidden">
    <p class="text-sm text-gray-600 mb-3">Lampirkan dokumen pendukung (PDF/JPG/PNG, maks 5 MB per berkas). <span id="dok-wajib" class="hidden font-medium text-amber-700">Jenis cuti terpilih mewajibkan dokumen.</span></p>
    <label class="flex flex-col items-center justify-center border-2 border-dashed border-gray-300 rounded-xl p-6 cursor-pointer hover:border-maroon-400 hover:bg-maroon-50/50 transition-colors">
      <i data-lucide="upload-cloud" class="w-8 h-8 text-gray-400"></i>
      <span class="text-sm text-gray-600 mt-2">Klik untuk memilih berkas</span>
      <input type="file" id="dokumen" multiple accept=".pdf,.jpg,.jpeg,.png" class="hidden">
    </label>
    <ul id="file-list" class="mt-3 space-y-2 text-sm"></ul>
  </div>

  <!-- STEP 4: konfirmasi -->
  <div data-step="4" class="hidden">
    <dl id="ringkasan" class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm"></dl>
    <div id="ringkasan-dok" class="mt-3 text-sm"></div>
    <div class="mt-5 border border-gray-200 rounded-xl p-4 bg-gray-50/60">
      <p class="text-sm font-semibold text-gray-800">Tanda Tangan Pemohon <span class="font-normal text-gray-400">(opsional)</span></p>
      <p class="text-xs text-gray-500 mt-0.5 mb-2">Gambar di kotak (mouse / jari / stylus) atau unggah gambar. TTD tercetak di Formulir Cuti (Word) pada kolom “Hormat saya”.</p>
      <div class="border-2 border-dashed border-gray-300 rounded-xl bg-white overflow-hidden">
        <canvas id="pad-ttd-pegawai" width="900" height="300" class="w-full h-40 block cursor-crosshair" style="touch-action:none"></canvas>
      </div>
      <div class="flex flex-wrap items-center gap-2 mt-3">
        <button type="button" id="btn-ttd-hapus" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-3 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-100 text-gray-700"><i data-lucide="eraser" class="w-4 h-4"></i> Hapus</button>
        <label for="upload-ttd-pegawai" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-3 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 cursor-pointer"><i data-lucide="upload" class="w-4 h-4"></i> Unggah Gambar</label>
        <input type="file" id="upload-ttd-pegawai" accept="image/png,image/jpeg,image/webp" class="hidden">
        <button type="button" id="btn-ttd-upload-hapus" class="hidden inline-flex items-center gap-1.5 font-medium rounded-lg px-3 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-100 text-gray-600"><i data-lucide="x" class="w-4 h-4"></i> Hapus file</button>
      </div>
      <div id="upload-ttd-pegawai-preview" class="hidden mt-2 border border-gray-200 rounded-lg bg-white p-2">
        <img id="upload-ttd-pegawai-img" src="" alt="Pratinjau tanda tangan pemohon" class="max-h-24 w-auto mx-auto">
      </div>
    </div>
    <label class="flex items-start gap-2 text-sm text-gray-700 mt-5">
      <input type="checkbox" id="setuju" class="mt-1 accent-red-800">
      <span>Saya menyatakan bahwa seluruh data pengajuan ini adalah benar.</span>
    </label>
  </div>

  <!-- Sukses -->
  <div data-step="5" class="hidden text-center py-6">
    <i data-lucide="check-circle-2" class="w-16 h-16 mx-auto text-green-600"></i>
    <h3 class="text-lg font-bold text-gray-800 mt-4">Pengajuan Berhasil Dibuat!</h3>
    <p class="text-sm text-gray-500 mt-1">Nomor pengajuan Anda:</p>
    <p id="nomor-sukses" class="text-xl font-mono font-bold text-maroon-800 mt-1"></p>
    <div class="flex justify-center gap-2 mt-6">
      <?= btnLink('/pegawai/riwayat.php', 'Lihat Riwayat', 'secondary') ?>
      <?= btnLink('/pegawai/ajukan-cuti.php', 'Ajukan Lagi', 'primary') ?>
    </div>
  </div>

  <div class="flex justify-between mt-6" id="nav-btn">
    <button type="button" id="btn-prev" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-white border border-gray-300 hover:bg-gray-50 text-gray-700"><i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali</button>
    <button type="button" id="btn-next" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-maroon-800 hover:bg-maroon-900 text-white">Lanjut <i data-lucide="arrow-right" class="w-4 h-4"></i></button>
  </div>
</div>
</div>

<script>
(function () {
  var step = 0, jenisId = null, files = [], sisaJatah = {};
  var titles = ['Langkah 1: Data Pegawai', 'Langkah 2: Jenis Cuti', 'Langkah 3: Detail Cuti', 'Langkah 4: Dokumen', 'Langkah 5: Konfirmasi'];
  var $ = function (id) { return document.getElementById(id); };

  function showErr(msg) {
    var box = $('form-err');
    if (!msg) { box.classList.add('hidden'); return; }
    box.textContent = msg; box.classList.remove('hidden');
    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function render() {
    document.querySelectorAll('[data-step]').forEach(function (el) {
      el.classList.toggle('hidden', parseInt(el.dataset.step, 10) !== step);
    });
    $('step-title').textContent = titles[step];
    document.querySelectorAll('[data-dot]').forEach(function (d) {
      var i = parseInt(d.dataset.dot, 10);
      d.className = 'w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold border-2 ' +
        (i < step ? 'border-maroon-800 bg-maroon-800 text-white' : (i === step ? 'border-maroon-800 text-maroon-800 bg-maroon-50' : 'border-gray-200 text-gray-400 bg-white'));
    });
    $('btn-prev').style.visibility = step === 0 ? 'hidden' : 'visible';
    $('btn-next').innerHTML = step === 4
      ? '<i data-lucide="send" class="w-4 h-4"></i> Kirim Pengajuan'
      : 'Lanjut <i data-lucide="arrow-right" class="w-4 h-4"></i>';
    $('nav-btn').style.display = step === 5 ? 'none' : 'flex';
    showErr('');
    if (window.lucide) window.lucide.createIcons();
  }

  document.querySelectorAll('[data-stepbtn]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = parseInt(b.dataset.stepbtn, 10);
      if (i < step && step < 5) { step = i; render(); }
    });
  });

  // Pilih jenis
  var cards = document.querySelectorAll('.jenis-card');
  cards.forEach(function (c) {
    c.addEventListener('click', function () {
      cards.forEach(function (x) { x.classList.remove('!border-maroon-800', 'bg-maroon-50/60'); });
      c.classList.add('!border-maroon-800', 'bg-maroon-50/60');
      jenisId = parseInt(c.dataset.jenis, 10);
      $('dok-wajib').classList.toggle('hidden', c.dataset.dok !== '1');
    });
  });

  function hitungHari(a, b) {
    if (!a || !b) return 0;
    var m = new Date(a + 'T00:00:00'), s = new Date(b + 'T00:00:00');
    var d = Math.floor((s - m) / 86400000) + 1;
    return d > 0 ? d : 0;
  }

  function refreshHari() {
    var h = hitungHari($('mulai').value, $('selesai').value);
    $('jml-hari').textContent = h;
    return h;
  }
  $('mulai').addEventListener('change', function () { refreshHari(); muatSisa(); });
  $('selesai').addEventListener('change', function () { refreshHari(); muatSisa(); });

  function tahunCuti() {
    return $('mulai').value ? new Date($('mulai').value + 'T00:00:00').getFullYear() : new Date().getFullYear();
  }
  async function muatSisa() {
    if (!jenisId) return;
    try {
      var res = await fetch('/api/jatah-cuti.php?tahun=' + tahunCuti());
      var j = await res.json();
      (j.data || []).forEach(function (x) { sisaJatah[x.leaveTypeId] = x; });
      var s = sisaJatah[jenisId];
      if (s) $('sisa-info').textContent = 'Sisa jatah ' + (document.querySelector('.jenis-card[data-jenis="' + jenisId + '"]').dataset.nama) + ': ' + s.sisa + ' hari (hak ' + s.hak + ' hari).';
    } catch (e) {}
  }

  // File
  $('dokumen').addEventListener('change', function (ev) {
    Array.from(ev.target.files || []).forEach(function (f) {
      if (f.size > 5 * 1024 * 1024) { toast('File "' + f.name + '" melebihi 5 MB.', 'error'); return; }
      if (!['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'].includes(f.type)) { toast('File "' + f.name + '" harus PDF/JPG/PNG.', 'error'); return; }
      files.push(f);
    });
    ev.target.value = '';
    renderFiles();
  });
  function renderFiles() {
    var ul = $('file-list'); ul.innerHTML = '';
    files.forEach(function (f, i) {
      var li = document.createElement('li');
      li.className = 'flex items-center justify-between bg-gray-50 border border-gray-200 rounded-lg px-3 py-2';
      li.innerHTML = '<span class="truncate"></span>';
      li.querySelector('span').textContent = f.name + ' (' + (f.size / 1024).toFixed(1) + ' KB)';
      var del = document.createElement('button');
      del.type = 'button'; del.className = 'text-red-500 hover:text-red-700 ml-2';
      del.innerHTML = '<i data-lucide="trash-2" class="w-4 h-4"></i>';
      del.onclick = function () { files.splice(i, 1); renderFiles(); };
      li.appendChild(del); ul.appendChild(li);
    });
    if (window.lucide) window.lucide.createIcons();
  }

  function validasi() {
    if (step === 1 && !jenisId) return 'Silakan pilih jenis cuti terlebih dahulu.';
    if (step === 2) {
      if (!$('mulai').value || !$('selesai').value) return 'Tanggal mulai dan tanggal selesai wajib diisi.';
      if ($('selesai').value < $('mulai').value) return 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
      if ($('alasan').value.trim().length < 5) return 'Alasan cuti minimal 5 karakter.';
      if ($('alamat').value.trim().length < 5) return 'Alamat selama cuti minimal 5 karakter.';
      if ($('telp').value.trim().length < 9) return 'Nomor telepon minimal 9 digit.';
      if (!$('pimpinan').value) return 'Silakan pilih pimpinan / atasan langsung terlebih dahulu.';
      var h = refreshHari(), s = sisaJatah[jenisId];
      if (s && s.hak > 0 && h > s.sisa) return 'Jumlah hari (' + h + ') melebihi sisa jatah Anda (' + s.sisa + ' hari).';
    }
    if (step === 3) {
      var kartu = document.querySelector('.jenis-card[data-jenis="' + jenisId + '"]');
      if (kartu && kartu.dataset.dok === '1' && files.length === 0) return 'Jenis cuti "' + kartu.dataset.nama + '" wajib melampirkan dokumen pendukung.';
    }
    return '';
  }

  function ringkasan() {
    var kartu = document.querySelector('.jenis-card[data-jenis="' + jenisId + '"]');
    var selP = $('pimpinan');
    var rows = [
      ['Jenis Cuti', kartu ? kartu.dataset.nama : '-'],
      ['Tanggal Mulai', $('mulai').value], ['Tanggal Selesai', $('selesai').value],
      ['Jumlah Hari', refreshHari() + ' hari'], ['Alasan', $('alasan').value.trim()],
      ['Alamat Selama Cuti', $('alamat').value.trim()], ['Nomor Telepon', $('telp').value.trim()],
      ['Pimpinan / Atasan Langsung', selP.selectedIndex > 0 ? selP.options[selP.selectedIndex].text : '-'],
    ];
    $('ringkasan').innerHTML = rows.map(function (r) {
      return '<div><dt class="text-xs text-gray-500">' + r[0] + '</dt><dd class="font-medium"></dd></div>';
    }).join('');
    Array.from($('ringkasan').querySelectorAll('dd')).forEach(function (dd, i) { dd.textContent = rows[i][1]; });
    $('ringkasan-dok').innerHTML = files.length
      ? '<p class="text-xs text-gray-500 mb-1">Dokumen (' + files.length + '):</p><ul class="list-disc list-inside text-gray-700"></ul>'
      : '<p class="text-xs text-gray-400">Tanpa dokumen lampiran.</p>';
    var ul = $('ringkasan-dok').querySelector('ul');
    if (ul) files.forEach(function (f) { var li = document.createElement('li'); li.textContent = f.name; ul.appendChild(li); });
  }

  // ---- TTD pemohon (opsional, langkah Konfirmasi) ----
  var padTtd = $('pad-ttd-pegawai');
  var ttdAda = false, ttdGambar = false;
  var ttdUpload = $('upload-ttd-pegawai');
  var ttdPreview = $('upload-ttd-pegawai-preview');
  var ttdImg = $('upload-ttd-pegawai-img');
  var ttdBtnHapusFile = $('btn-ttd-upload-hapus');
  var padCtx = padTtd ? padTtd.getContext('2d') : null;
  if (padCtx) { padCtx.lineWidth = 4; padCtx.lineCap = 'round'; padCtx.lineJoin = 'round'; padCtx.strokeStyle = '#111827'; }

  function ttdResetUpload() {
    if (ttdUpload) ttdUpload.value = '';
    if (ttdPreview) ttdPreview.classList.add('hidden');
    if (ttdImg) ttdImg.removeAttribute('src');
    if (ttdBtnHapusFile) ttdBtnHapusFile.classList.add('hidden');
  }
  function ttdBersihkan() {
    if (padCtx) padCtx.clearRect(0, 0, padTtd.width, padTtd.height);
    ttdAda = false;
    ttdResetUpload();
  }
  function ttdPosisi(ev) {
    var rect = padTtd.getBoundingClientRect();
    return { x: (ev.clientX - rect.left) * (padTtd.width / rect.width), y: (ev.clientY - rect.top) * (padTtd.height / rect.height) };
  }
  if (padTtd && padCtx) {
    padTtd.addEventListener('pointerdown', function (ev) {
      ev.preventDefault();
      ttdGambar = true;
      if (ttdPreview && !ttdPreview.classList.contains('hidden')) ttdResetUpload();
      var p = ttdPosisi(ev);
      padCtx.beginPath();
      padCtx.moveTo(p.x, p.y);
      try { padTtd.setPointerCapture(ev.pointerId); } catch (e) {}
    });
    padTtd.addEventListener('pointermove', function (ev) {
      if (!ttdGambar) return;
      ev.preventDefault();
      var p = ttdPosisi(ev);
      padCtx.lineTo(p.x, p.y);
      padCtx.stroke();
      ttdAda = true;
    });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (t) {
      padTtd.addEventListener(t, function () { ttdGambar = false; });
    });
  }
  var btnTtdHapus = $('btn-ttd-hapus');
  if (btnTtdHapus) btnTtdHapus.addEventListener('click', ttdBersihkan);
  if (ttdBtnHapusFile) ttdBtnHapusFile.addEventListener('click', ttdBersihkan);
  if (ttdUpload) ttdUpload.addEventListener('change', function () {
    var f = ttdUpload.files && ttdUpload.files[0];
    if (!f || !padCtx) return;
    if (['image/png', 'image/jpeg', 'image/webp'].indexOf(f.type) === -1) { toast('File harus berupa gambar PNG, JPG, atau WEBP.', 'error'); ttdResetUpload(); return; }
    if (f.size > 2 * 1024 * 1024) { toast('Ukuran file maksimal 2 MB.', 'error'); ttdResetUpload(); return; }
    var reader = new FileReader();
    reader.onload = function () {
      var img = new Image();
      img.onload = function () {
        padCtx.clearRect(0, 0, padTtd.width, padTtd.height);
        var skala = Math.min(padTtd.width / img.width, padTtd.height / img.height);
        var w = Math.max(1, Math.floor(img.width * skala));
        var h = Math.max(1, Math.floor(img.height * skala));
        padCtx.drawImage(img, Math.floor((padTtd.width - w) / 2), Math.floor((padTtd.height - h) / 2), w, h);
        ttdAda = true;
        ttdImg.src = reader.result;
        ttdPreview.classList.remove('hidden');
        ttdBtnHapusFile.classList.remove('hidden');
      };
      img.onerror = function () { toast('File gambar tidak dapat dibaca.', 'error'); ttdResetUpload(); };
      img.src = reader.result;
    };
    reader.onerror = function () { toast('File gambar tidak dapat dibaca.', 'error'); ttdResetUpload(); };
    reader.readAsDataURL(f);
  });

  $('btn-prev').addEventListener('click', function () { step = Math.max(0, step - 1); render(); });
  $('btn-next').addEventListener('click', async function () {
    var msg = validasi();
    if (msg) { showErr(msg); return; }
    if (step < 4) { step++; if (step === 4) ringkasan(); render(); return; }
    // submit
    if (!$('setuju').checked) { showErr('Centang pernyataan kebenaran data terlebih dahulu.'); return; }
    showErr('');
    $('btn-next').disabled = true;
    $('btn-next').innerHTML = 'Mengirim...';
    try {
      var form = new FormData();
      form.append('leaveTypeId', String(jenisId));
      form.append('tanggalMulai', $('mulai').value);
      form.append('tanggalSelesai', $('selesai').value);
      form.append('alasan', $('alasan').value.trim());
      form.append('alamatCuti', $('alamat').value.trim());
      form.append('nomorTelepon', $('telp').value.trim());
      form.append('pimpinanId', $('pimpinan').value);
      if (ttdAda && padTtd) form.append('ttdPegawai', padTtd.toDataURL('image/png'));
      files.forEach(function (f) { form.append('dokumen', f); });
      var res = await fetch('/api/cuti.php', { method: 'POST', body: form });
      var j = await res.json();
      if (!res.ok) { showErr(j.error || 'Gagal mengajukan cuti.'); toast(j.error || 'Gagal mengajukan cuti.', 'error'); }
      else {
        $('nomor-sukses').textContent = j.data.nomorPengajuan;
        step = 5; render(); toast('Pengajuan berhasil dibuat.');
      }
    } catch (e) { showErr('Terjadi kesalahan jaringan.'); }
    $('btn-next').disabled = false;
    $('btn-next').innerHTML = '<i data-lucide="send" class="w-4 h-4"></i> Kirim Pengajuan';
    if (window.lucide) window.lucide.createIcons();
  });

  render();
})();
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
