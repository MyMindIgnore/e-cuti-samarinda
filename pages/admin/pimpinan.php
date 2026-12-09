<?php
/** Kelola 11 slot pimpinan / atasan langsung (dipakai dropdown form ajukan cuti). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireLogin('ADMIN');

$title = 'Pimpinan & Atasan';
require __DIR__ . '/../../src/views/layout_top.php';
?>

<?= pageHeader('Pimpinan / Atasan Langsung', 'Ubah 11 nama, NIP, dan jabatan yang tampil sebagai opsi “Pimpinan / Atasan Langsung” pada form ajukan cuti pegawai. Setiap pimpinan punya akun login (username + kata sandi) untuk memberi tanda tangan digital.') ?>

<?= cardOpen('mb-5') ?>
<div class="px-5 py-4 text-sm text-gray-600">
  <p><i data-lucide="info" class="w-4 h-4 inline -mt-0.5 mr-1 text-maroon-700"></i>Akun pimpinan dan pejabat dipakai login di halaman masuk untuk menandatangani pengajuan cuti. Pimpinan yang <b>berjabatan “Ketua”</b> otomatis menjadi penanda tangan “Keputusan Pejabat” dan menerima notifikasi <b>semua</b> pengajuan; pimpinan lain hanya menerima notifikasi pengajuan yang memilihnya sebagai atasan langsung. Kosongkan kolom <b>Kata Sandi Baru</b> bila tidak ingin mengubahnya. Slot yang dikosongkan namanya (mis. <b>Wakil Ketua</b>) tidak punya akun login dan <b>tidak tampil</b> di pilihan atasan sampai diisi kembali.</p>
  <?php if (APP_ENV === 'production'): ?><p class="mt-2 text-xs text-amber-700">Password awal baru atau password yang direset harus minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol. Password lama yang tidak diubah tetap berlaku.</p><?php endif; ?>
</div>
</div>

<?= cardOpen() ?>
<div class="px-5 py-4">
  <div id="pim-loading"><?= loadingSpinner('Memuat daftar pimpinan...') ?></div>
  <form id="form-pimpinan" class="hidden space-y-3">
    <div id="pim-list" class="space-y-3"></div>
    <div class="flex justify-end pt-2">
      <button type="submit" id="btn-simpan" class="inline-flex items-center gap-1.5 font-medium rounded-lg px-4 py-2 text-sm bg-maroon-800 hover:bg-maroon-900 text-white"><i data-lucide="save" class="w-4 h-4"></i> Simpan</button>
    </div>
  </form>
</div>
</div>

<script>
(function () {
  var items = [];

  function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

  async function muat() {
    try {
      var res = await fetch('/api/pimpinan.php');
      var j = await res.json();
      items = j.data || [];
      render();
    } catch (e) { toast('Gagal memuat data.', 'error'); document.getElementById('pim-loading').classList.add('hidden'); }
  }

  function kelompokJenis(p) { return String(p.jenis || '').toUpperCase() === 'PEJABAT' ? 'PEJABAT' : 'PIMPINAN'; }

  function render() {
    document.getElementById('pim-loading').classList.add('hidden');
    var box = document.getElementById('pim-list');
    box.innerHTML = '';
    var grup = [
      { kunci: 'PIMPINAN', judul: 'Pimpinan', ket: 'Ketua, Wakil Ketua, Panitera, Sekretaris, Bendahara', baris: [] },
      { kunci: 'PEJABAT', judul: 'Pejabat', ket: 'Panitera Muda s/d Kasubbag (berurut 1–6)', baris: [] },
    ];
    items.forEach(function (p) {
      (kelompokJenis(p) === 'PEJABAT' ? grup[1] : grup[0]).baris.push(p);
    });
    grup.forEach(function (g) {
      var h = document.createElement('p');
      h.className = 'text-sm font-bold text-maroon-800 pt-2 flex items-center gap-2';
      h.innerHTML = '<i data-lucide="' + (g.kunci === 'PEJABAT' ? 'briefcase' : 'crown') + '" class="w-4 h-4"></i>' +
        esc(g.judul) + '<span class="text-xs font-normal text-gray-400">' + esc(g.ket) + '</span>';
      box.appendChild(h);
      g.baris.forEach(function (p, i) { box.appendChild(barisPimpinan(p, i + 1, g.judul)); });
    });
    document.getElementById('form-pimpinan').classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
  }

  function barisPimpinan(p, nomor, sebutanGrup) {
    var kosong = !String(p.nama || '').trim();
    var row = document.createElement('div');
    row.className = 'border border-gray-200 rounded-xl p-3 sm:p-4' + (kosong ? ' bg-gray-50/70 border-dashed' : '');
    row.innerHTML = '<div class="flex flex-wrap items-center gap-2 mb-3">' +
        '<span class="w-8 h-8 flex-shrink-0 rounded-full ' + (kosong ? 'bg-gray-300 text-gray-600' : 'bg-maroon-800 text-white') + ' text-sm font-bold flex items-center justify-center">' + nomor + '</span>' +
        '<p class="text-sm font-semibold text-gray-700">' + esc(sebutanGrup) + ' ' + nomor + (p.jabatan ? ' — ' + esc(p.jabatan) : '') + '</p>' +
        (p.isKetua ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gold-100 text-gold-800 border border-gold-300"><i data-lucide="crown" class="w-3 h-3"></i>Ketua</span>' : '') +
        (kosong
          ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-200 text-gray-600 border border-gray-300">Belum terisi</span>'
          : (p.username ? '' : '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-red-700 border border-red-200">Belum punya akun</span>')) + '</div>' +
      '<div class="grid sm:grid-cols-3 gap-3">' +
        '<div><label class="block text-xs font-medium text-gray-500 mb-1">Nama</label>' +
        '<input data-id="' + p.id + '" data-field="nama" value="' + esc(p.nama) + '" maxlength="191"' + (kosong ? ' placeholder="Kosong — belum terisi"' : ' required minlength="3" placeholder="Nama ' + esc(sebutanGrup.toLowerCase()) + ' ' + nomor + '"') +
        ' class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500"></div>' +
        '<div><label class="block text-xs font-medium text-gray-500 mb-1">NIP</label>' +
        '<input data-id="' + p.id + '" data-field="nip" value="' + esc(p.nip) + '" maxlength="50" placeholder="NIP ' + esc(sebutanGrup.toLowerCase()) + ' ' + nomor + '"' +
        ' class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500"></div>' +
        '<div><label class="block text-xs font-medium text-gray-500 mb-1">Jabatan</label>' +
        '<input data-id="' + p.id + '" data-field="jabatan" value="' + esc(p.jabatan) + '" maxlength="191" placeholder="Jabatan ' + esc(sebutanGrup.toLowerCase()) + ' ' + nomor + '"' +
        ' class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500"></div>' +
        '<div><label class="block text-xs font-medium text-gray-500 mb-1">Username Login</label>' +
        '<input data-id="' + p.id + '" data-field="username" value="' + (kosong ? '' : esc(p.username)) + '" maxlength="30"' + (kosong ? ' disabled placeholder="—"' : ' required minlength="3" placeholder="cth: rukayah"') +
        ' class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500 disabled:bg-gray-100 disabled:text-gray-400"></div>' +
        '<div class="sm:col-span-2"><label class="block text-xs font-medium text-gray-500 mb-1">Kata Sandi Baru (kosongkan bila tidak diubah)</label>' +
        '<input data-id="' + p.id + '" data-field="password" value="" maxlength="60" placeholder="<?= APP_ENV === 'production' ? '12+ karakter, kombinasi kuat' : 'min. 6 karakter' ?> — isi hanya bila ingin mereset"' +
        ' type="password" autocomplete="new-password"' + (kosong ? ' disabled' : '') +
        ' class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500 disabled:bg-gray-100"></div>' +
      '</div>';
    // Bila nama diisi pada slot kosong, aktifkan kembali kolom akunnya.
    var inpNama = row.querySelector('[data-field="nama"]');
    inpNama.addEventListener('input', function () {
      var terisi = inpNama.value.trim() !== '';
      row.querySelector('[data-field="username"]').disabled = !terisi;
      row.querySelector('[data-field="password"]').disabled = !terisi;
    });
    return row;
  }

  document.getElementById('form-pimpinan').addEventListener('submit', async function (ev) {
    ev.preventDefault();
    var btn = document.getElementById('btn-simpan');
    btn.disabled = true;
    try {
      var byId = {};
      Array.from(document.querySelectorAll('#pim-list input')).forEach(function (inp) {
        var id = parseInt(inp.dataset.id, 10);
        if (!byId[id]) byId[id] = { id: id, nama: '', nip: '', jabatan: '', username: '', password: '' };
        byId[id][inp.dataset.field] = inp.disabled ? '' : inp.value.trim();
      });
      var payload = Object.keys(byId).map(function (k) { return byId[k]; });
      var res = await fetch('/api/pimpinan.php', {
        method: 'PUT', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ items: payload }),
      });
      var j = await res.json();
      toast(j.message || j.error || 'Selesai.', res.ok ? 'success' : 'error');
      if (res.ok) muat();
    } catch (e) { toast('Terjadi kesalahan jaringan.', 'error'); }
    btn.disabled = false;
  });

  muat();
})();
</script>

<?php require __DIR__ . '/../../src/views/layout_bottom.php'; ?>
