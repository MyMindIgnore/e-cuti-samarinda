<?php
/** Detail & edit pegawai admin (port dari app/admin/pegawai/[id]/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('ADMIN');
$id = (int)q('id');
if ($id <= 0) { setFlash('Pegawai tidak ditemukan.', 'error'); redirect('/admin/pegawai.php'); }

$pdo = pdo();
$st = $pdo->prepare('SELECT e.*, u.username, u.status AS akunStatus, u.createdAt AS dibuat FROM employees e JOIN users u ON u.id=e.userId WHERE e.id=?');
$st->execute([$id]);
$emp = $st->fetch();
if (!$emp) { setFlash('Pegawai tidak ditemukan.', 'error'); redirect('/admin/pegawai.php'); }

$tahun = (int)date('Y');
$ringkasan = ringkasanJatahPegawai($id, $tahun);
$st = $pdo->prepare('SELECT r.*, t.nama AS jenisNama FROM leave_requests r JOIN leave_types t ON t.id=r.leaveTypeId WHERE r.employeeId=? ORDER BY r.createdAt DESC LIMIT 50');
$st->execute([$id]);
$riwayat = $st->fetchAll();
$pimJenisAda = kolomAda('pimpinan', 'jenis');
$pimpinanList = array_values(array_filter(
  $pdo->query('SELECT id, nama, jabatan' . ($pimJenisAda ? ', jenis' : '') . ', urutan FROM pimpinan WHERE aktif=1 ORDER BY urutan ASC, id ASC')->fetchAll(),
  fn($p) => trim((string)($p['nama'] ?? '')) !== ''
));
foreach ($pimpinanList as &$pp) {
  if (empty($pp['jenis'])) $pp['jenis'] = ((int)($pp['urutan'] ?? 99)) <= 5 ? 'PIMPINAN' : 'PEJABAT';
}
unset($pp);

$title = 'Detail Pegawai';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Detail Pegawai', $emp['nama'] . ' • NIP. ' . $emp['nip']) ?>

<div class="grid lg:grid-cols-2 gap-5">
<?= cardOpen() ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Data Pegawai</h3>') ?>
<div class="px-5 py-4">
  <form id="form-edit" class="space-y-4">
    <div class="grid sm:grid-cols-2 gap-4">
      <div><?= labelField('e_username', 'Username', true) ?><?= inputField('e_username', 'x', $emp['username'], 'text', 'required') ?></div>
      <div class="flex items-end pb-1"><span class="text-xs px-2.5 py-1 rounded-full border <?= $emp['akunStatus'] ? 'bg-green-100 text-green-800 border-green-200' : 'bg-gray-100 text-gray-600 border-gray-200' ?>"><?= $emp['akunStatus'] ? 'Akun Aktif' : 'Akun Nonaktif' ?></span></div>
      <div><?= labelField('e_nip', 'NIP', true) ?><?= inputField('e_nip', 'x', $emp['nip'], 'text', 'required') ?></div>
      <div><?= labelField('e_nama', 'Nama Lengkap', true) ?><?= inputField('e_nama', 'x', $emp['nama'], 'text', 'required') ?></div>
      <div><?= labelField('e_pangkat', 'Pangkat') ?><?= inputField('e_pangkat', 'x', $emp['pangkat']) ?></div>
      <div><?= labelField('e_golongan', 'Golongan') ?><?= inputField('e_golongan', 'x', $emp['golongan']) ?></div>
      <div><?= labelField('e_jabatan', 'Jabatan') ?><?= inputField('e_jabatan', 'x', $emp['jabatan']) ?></div>
      <div><?= labelField('e_unit', 'Unit Kerja') ?><?= inputField('e_unit', 'x', $emp['unitKerja']) ?></div>
      <div>
        <?= labelField('e_atasan', 'Atasan Langsung (Pimpinan)') ?>
        <select id="e_atasan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500">
          <option value="">-- Belum ditentukan --</option>
          <?php $grupAtasan = null; ?>
          <?php foreach ($pimpinanList as $p): ?><?php
            $grup = strtoupper((string)($p['jenis'] ?? 'PIMPINAN')) === 'PEJABAT' ? 'Pejabat' : 'Pimpinan';
            if ($grup !== $grupAtasan) {
              if ($grupAtasan !== null) echo '</optgroup>';
              echo '<optgroup label="' . $grup . '">';
              $grupAtasan = $grup;
            }
          ?>
          <option value="<?= (int)$p['id'] ?>"<?= ((int)($emp['atasanPimpinanId'] ?? 0) === (int)$p['id']) ? ' selected' : '' ?>><?= e($p['nama'] . (!empty($p['jabatan']) ? ' — ' . $p['jabatan'] : '')) ?></option>
          <?php endforeach; ?>
          <?php if ($grupAtasan !== null) echo '</optgroup>'; ?>
        </select>
      </div>
      <div><?= labelField('e_telp', 'Nomor Telepon') ?><?= inputField('e_telp', 'x', $emp['nomorTelepon'] ?? '') ?></div>
      <div><?= labelField('e_alamat', 'Alamat') ?><?= inputField('e_alamat', 'x', $emp['alamat'] ?? '') ?></div>
    </div>
    <button type="submit" id="btn-simpan" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-maroon-800 hover:bg-maroon-900 text-white">Simpan Perubahan</button>
  </form>
</div>
</div>

<?= cardOpen() ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Jatah Cuti ' . $tahun . '</h3>') ?>
<div class="px-5 py-4 space-y-3">
  <?php foreach ($ringkasan as $j):
    $persen = $j['hak'] > 0 ? ($j['terpakai'] / $j['hak']) * 100 : 0; ?>
  <div>
    <div class="flex items-center justify-between text-sm mb-1">
      <span class="font-medium text-gray-700"><?= e($j['nama']) ?></span>
      <span class="text-xs text-gray-500">Hak <?= $j['hak'] ?> • Terpakai <?= $j['terpakai'] ?> • Sisa <b class="text-maroon-800"><?= $j['sisa'] ?></b></span>
    </div>
    <?= progressBar($persen) ?>
  </div>
  <?php endforeach; ?>
</div>
</div>
</div>

<?= cardOpen('mt-5') ?>
<?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Riwayat Pengajuan</h3>') ?>
<div class="!p-0">
  <?php if (!$riwayat): ?>
    <?= emptyState('Belum ada pengajuan.') ?>
  <?php else: ?>
  <div class="overflow-x-auto border border-gray-200 rounded-lg">
    <table class="min-w-full text-sm">
      <thead><tr class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Nomor</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Jenis Cuti</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Periode</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold max-md:hidden">Hari</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold">Status</th>
        <th class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold text-right">Aksi</th>
      </tr></thead>
      <tbody class="divide-y divide-gray-100">
        <?php foreach ($riwayat as $r): ?>
        <tr class="hover:bg-gray-50">
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden font-mono text-xs whitespace-nowrap"><?= e($r['nomorPengajuan']) ?></td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 font-medium"><?= e($r['jenisNama']) ?>
            <span class="sm:hidden block font-normal text-xs text-gray-500 mt-0.5"><?= formatPeriode($r['tanggalMulai'], $r['tanggalSelesai']) ?> • <?= (int)$r['jumlahHari'] ?> hari</span></td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden"><?= formatPeriode($r['tanggalMulai'], $r['tanggalSelesai']) ?></td>
          <td class="px-3 py-2.5 sm:px-4 sm:py-3 max-md:hidden whitespace-nowrap"><?= (int)$r['jumlahHari'] ?> hari</td>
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

<script>
var EID = <?= $id ?>;
document.getElementById('form-edit').addEventListener('submit', async function (ev) {
  ev.preventDefault();
  var btn = document.getElementById('btn-simpan');
  btn.disabled = true;
  var g = function (id) { return document.getElementById(id).value; };
  try {
    var res = await fetch('/api/pegawai-detail.php?id=' + EID, {
      method: 'PATCH', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ username: g('e_username'), nip: g('e_nip'), nama: g('e_nama'), pangkat: g('e_pangkat'), golongan: g('e_golongan'), jabatan: g('e_jabatan'), unitKerja: g('e_unit'), atasanPimpinanId: document.getElementById('e_atasan').value === '' ? null : parseInt(document.getElementById('e_atasan').value, 10), nomorTelepon: g('e_telp'), alamat: g('e_alamat') }),
    });
    var j = await res.json();
    toast(j.message || j.error || 'Selesai.', res.ok ? 'success' : 'error');
    if (res.ok) setTimeout(function () { window.location.reload(); }, 800);
  } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
  btn.disabled = false;
});
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
