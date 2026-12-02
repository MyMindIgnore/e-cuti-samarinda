<?php
/** Kalender cuti pegawai (port dari app/pegawai/kalender/page.tsx). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('PEGAWAI');
$jenisList = pdo()->query('SELECT id, nama FROM leave_types WHERE aktif=1 ORDER BY id ASC')->fetchAll();

$title = 'Kalender Cuti';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Kalender Cuti Seluruh Pegawai', 'Jadwal cuti yang telah disetujui. Setiap pegawai dapat melihat siapa saja yang cuti pada hari itu.') ?>

<?= cardOpen() ?>
<div class="px-5 py-4">
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-w-2xl">
    <select id="f-jenis" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
      <option value="">Semua Jenis Cuti</option>
      <?php foreach ($jenisList as $j): ?>
      <option value="<?= (int)$j['id'] ?>"><?= e($j['nama']) ?></option>
      <?php endforeach; ?>
    </select>
    <div id="ss-pegawai" class="relative"></div>
  </div>
</div>
</div>

<div id="kalender" class="mt-5"></div>

<script src="/assets/js/kalender.js"></script>
<script src="/assets/js/search-select.js"></script>
<script>
(function () {
  var fJenis = '', fPegawai = '';
  var kal = initKalender({ rootId: 'kalender' });
  var pegawaiOptions = [];

  async function muat(isiOpsi) {
    var items = [];
    try {
      items = await fetchKalender({ jenis: fJenis, pegawai: fPegawai });
    } catch (e) { toast('Gagal memuat kalender.', 'error'); }
    kal.setItems(items);
    if (isiOpsi) {
      // Opsi pegawai disusun dari data kalender (endpoint pegawai khusus admin)
      try {
        var r = await fetch('/api/kalender.php?limit=100');
        var j = await r.json();
        var m = {};
        (j.data || []).forEach(function (d) { m[d.employee.id] = d.employee.nama; });
        var arr = Object.keys(m).map(function (id) { return { value: id, label: m[id] }; });
        arr.sort(function (a, b) { return a.label.localeCompare(b.label); });
        ss.setOptions(arr);
      } catch (e) {}
    }
  }

  var ss = initSearchSelect('ss-pegawai', {
    options: [], value: '', placeholder: 'Semua Pegawai',
    onChange: function (v) { fPegawai = v; muat(false); }
  });
  document.getElementById('f-jenis').addEventListener('change', function (ev) { fJenis = ev.target.value; muat(false); });
  muat(true);
})();
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
