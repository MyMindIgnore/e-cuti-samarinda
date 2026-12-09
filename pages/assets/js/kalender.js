/* Kalender cuti — port dari components/calendar/CalendarView.tsx */
(function () {
  'use strict';

  var NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

  var LIBUR_NASIONAL_2026 = {
    '01-01': 'Tahun Baru 2026 Masehi', '01-16': 'Isra Mikraj Nabi Muhammad SAW',
    '02-17': 'Tahun Baru Imlek 2577 Kongzili', '03-19': 'Hari Suci Nyepi (Tahun Baru Saka 1948)',
    '03-21': 'Idulfitri 1447 H', '03-22': 'Idulfitri 1447 H', '04-03': 'Wafat Yesus Kristus',
    '04-05': 'Kebangkitan Yesus Kristus (Paskah)', '05-01': 'Hari Buruh Internasional',
    '05-14': 'Kenaikan Yesus Kristus', '05-27': 'Iduladha 1447 H', '05-31': 'Hari Raya Waisak 2570 BE',
    '06-01': 'Hari Lahir Pancasila', '06-16': '1 Muharam Tahun Baru Islam 1448 H',
    '08-17': 'Proklamasi Kemerdekaan', '08-25': 'Maulid Nabi Muhammad SAW',
    '12-25': 'Kelahiran Yesus Kristus'
  };
  var CUTI_BERSAMA_2026 = {
    '02-16': 'Cuti Bersama Imlek', '03-18': 'Cuti Bersama Nyepi', '03-20': 'Cuti Bersama Idulfitri',
    '03-23': 'Cuti Bersama Idulfitri', '03-24': 'Cuti Bersama Idulfitri',
    '05-15': 'Cuti Bersama Kenaikan Yesus Kristus', '05-28': 'Cuti Bersama Iduladha',
    '12-24': 'Cuti Bersama Natal'
  };

  var WARNA_JENIS = {
    'Cuti Tahunan': 'bg-green-100 text-green-800 border-green-300',
    'Cuti Sakit': 'bg-red-100 text-red-800 border-red-300',
    'Cuti Besar': 'bg-purple-100 text-purple-800 border-purple-300',
    'Cuti Melahirkan': 'bg-pink-100 text-pink-800 border-pink-300',
    'Cuti Karena Alasan Penting': 'bg-orange-100 text-orange-800 border-orange-300',
    'Cuti di Luar Tanggungan Negara': 'bg-gray-200 text-gray-800 border-gray-400'
  };

  function detailHariLibur(tahun, bulan1, tgl) {
    if (tahun !== 2026) return null;
    var key = String(bulan1).padStart(2, '0') + '-' + String(tgl).padStart(2, '0');
    if (LIBUR_NASIONAL_2026[key]) return { nama: LIBUR_NASIONAL_2026[key], jenis: 'NASIONAL' };
    if (CUTI_BERSAMA_2026[key]) return { nama: CUTI_BERSAMA_2026[key], jenis: 'BERSAMA' };
    return null;
  }

  function warnaJenis(nama) {
    return WARNA_JENIS[nama] || 'bg-gray-100 text-gray-700 border-gray-300';
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function fmtTanggalHari(y, m0, tgl) {
    var d = new Date(y, m0, tgl);
    return NAMA_HARI[d.getDay()] + ', ' + tgl + ' ' + NAMA_BULAN[m0] + ' ' + y;
  }

  function pad(n) { return String(n).padStart(2, '0'); }

  window.initKalender = function (opts) {
    var root = document.getElementById(opts.rootId);
    var now = new Date();
    var state = { bulan: now.getMonth(), tahun: now.getFullYear(), items: [], modal: null };

    function setBulan(b, t) {
      state.bulan = b; state.tahun = t;
      render();
    }

    function peta() {
      var m = {};
      state.items.forEach(function (it) {
        var a = new Date(it.tanggalMulai + 'T00:00:00'), b = new Date(it.tanggalSelesai + 'T00:00:00');
        for (var d = new Date(a); d <= b; d.setDate(d.getDate() + 1)) {
          var key = d.getFullYear() + '-' + d.getMonth() + '-' + d.getDate();
          (m[key] = m[key] || []).push(it);
        }
      });
      return m;
    }

    function render() {
      var bulan = state.bulan, tahun = state.tahun;
      var hariPertama = new Date(tahun, bulan, 1).getDay();
      var jumlahHari = new Date(tahun, bulan + 1, 0).getDate();
      var pm = peta();
      var tahunList = [];
      for (var t = now.getFullYear() - 2; t <= now.getFullYear() + 3; t++) tahunList.push(t);

      var h = '<div class="bg-white rounded-xl shadow-sm border border-gray-200">';
      h += '<div class="px-5 py-4 border-b border-gray-100"><div class="flex flex-wrap items-center justify-between gap-3">';
      h += '<h3 class="text-base font-semibold text-gray-800">' + NAMA_BULAN[bulan] + ' ' + tahun + '</h3>';
      h += '<div class="flex items-center gap-2">';
      h += '<button data-nav="-1" class="p-2 rounded-lg border border-gray-200 hover:bg-gray-50" aria-label="Bulan sebelumnya"><i data-lucide="chevron-left" class="w-[17px] h-[17px]"></i></button>';
      h += '<select data-sel-bulan class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white w-auto">' +
        NAMA_BULAN.map(function (n, i) { return '<option value="' + i + '"' + (i === bulan ? ' selected' : '') + '>' + n + '</option>'; }).join('') + '</select>';
      h += '<select data-sel-tahun class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white w-auto">' +
        tahunList.map(function (t) { return '<option value="' + t + '"' + (t === tahun ? ' selected' : '') + '>' + t + '</option>'; }).join('') + '</select>';
      h += '<button data-nav="1" class="p-2 rounded-lg border border-gray-200 hover:bg-gray-50" aria-label="Bulan berikutnya"><i data-lucide="chevron-right" class="w-[17px] h-[17px]"></i></button>';
      h += '</div></div></div>';

      h += '<div class="px-5 py-4">';
      h += '<div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-gray-500 mb-1">' +
        ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'].map(function (x) { return '<div class="py-1">' + x + '</div>'; }).join('') + '</div>';
      h += '<div class="grid grid-cols-7 gap-1">';
      for (var k = 0; k < hariPertama; k++) h += '<div class="min-h-[64px] sm:min-h-[84px]"></div>';
      for (var tgl = 1; tgl <= jumlahHari; tgl++) {
        var key = tahun + '-' + bulan + '-' + tgl;
        var daftar = pm[key] || [];
        var libur = detailHariLibur(tahun, bulan + 1, tgl);
        var isMinggu = new Date(tahun, bulan, tgl).getDay() === 0;
        var isMerah = isMinggu || (libur && libur.jenis === 'NASIONAL');
        var isToday = tgl === now.getDate() && bulan === now.getMonth() && tahun === now.getFullYear();
        var boxCls = isToday ? 'border-maroon-500 ring-1 ring-maroon-500 bg-maroon-50/40'
          : (libur && libur.jenis === 'NASIONAL') ? 'border-red-200 bg-red-50/60'
          : (libur && libur.jenis === 'BERSAMA') ? 'border-orange-200 bg-orange-50/60' : 'border-gray-200 bg-white';
        var tglCls = isToday ? 'bg-maroon-800 text-white' : (isMerah ? 'text-red-600' : 'text-gray-600');
        var title = daftar.length > 0 ? 'Klik untuk melihat detail' : (libur ? libur.nama : 'Tidak ada cuti');
        h += '<div role="button" tabindex="0" data-tgl="' + tgl + '" title="' + esc(title) + '" class="min-h-[64px] sm:min-h-[84px] rounded-lg border p-1 overflow-hidden cursor-pointer transition hover:shadow-md hover:border-maroon-300 ' + boxCls + '">';
        h += '<p class="text-xs font-semibold w-5 h-5 flex items-center justify-center rounded-full ' + tglCls + '">' + tgl + '</p>';
        if (libur) {
          h += '<p class="mt-0.5 text-[9px] sm:text-[10px] leading-tight px-1 truncate font-medium ' + (libur.jenis === 'NASIONAL' ? 'text-red-700' : 'text-orange-700') + '" title="' + esc(libur.nama) + '">' + esc(libur.nama) + '</p>';
        }
        h += '<div class="mt-0.5 space-y-0.5">';
        daftar.slice(0, 2).forEach(function (d) {
          h += '<div title="' + esc(d.nama + ' — ' + d.jenisCuti) + '" class="text-[10px] leading-tight px-1 py-0.5 rounded border truncate ' + warnaJenis(d.jenisCuti) + '">' + esc(d.nama) + '</div>';
        });
        if (daftar.length > 2) h += '<p class="text-[10px] text-gray-500 px-1">+' + (daftar.length - 2) + ' lainnya</p>';
        h += '</div></div>';
      }
      h += '</div>';

      h += '<div class="mt-4 flex flex-wrap gap-2">';
      Object.keys(WARNA_JENIS).forEach(function (nama) {
        h += '<span class="text-[11px] px-2 py-1 rounded-full border ' + WARNA_JENIS[nama] + '">' + esc(nama) + '</span>';
      });
      h += '<span class="text-[11px] px-2 py-1 rounded-full border bg-red-50 text-red-700 border-red-300">Hari Libur Nasional / Minggu</span>';
      h += '<span class="text-[11px] px-2 py-1 rounded-full border bg-orange-50 text-orange-700 border-orange-300">Cuti Bersama 2026</span>';
      h += '</div></div></div>';

      // Modal
      h += '<div id="' + opts.rootId + '-modal" class="modal-backdrop hidden"><div class="modal-box max-w-lg">';
      h += '<div class="flex items-center justify-between px-5 py-4 border-b border-gray-100"><h3 class="font-semibold text-gray-800" data-modal-title></h3>';
      h += '<button type="button" data-modal-close class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400"><i data-lucide="x" class="w-5 h-5"></i></button></div>';
      h += '<div class="px-5 py-4" data-modal-body></div></div></div>';

      root.innerHTML = h;
      if (window.lucide) window.lucide.createIcons();

      root.querySelectorAll('[data-nav]').forEach(function (b) {
        b.addEventListener('click', function () {
          var d = parseInt(b.dataset.nav, 10);
          var nb = bulan + d, nt = tahun;
          if (nb < 0) { nb = 11; nt--; }
          if (nb > 11) { nb = 0; nt++; }
          setBulan(nb, nt);
        });
      });
      root.querySelector('[data-sel-bulan]').addEventListener('change', function (ev) { setBulan(parseInt(ev.target.value, 10), tahun); });
      root.querySelector('[data-sel-tahun]').addEventListener('change', function (ev) { setBulan(bulan, parseInt(ev.target.value, 10)); });
      root.querySelectorAll('[data-tgl]').forEach(function (cell) {
        function buka() { bukaModal(parseInt(cell.dataset.tgl, 10)); }
        cell.addEventListener('click', buka);
        cell.addEventListener('keydown', function (ev) {
          if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); buka(); }
        });
      });
      root.querySelector('[data-modal-close]').addEventListener('click', tutupModal);
      root.querySelector('#' + opts.rootId + '-modal').addEventListener('click', function (ev) {
        if (ev.target.id === opts.rootId + '-modal') tutupModal();
      });
    }

    function bukaModal(tgl) {
      var pm = peta();
      var daftar = pm[state.tahun + '-' + state.bulan + '-' + tgl] || [];
      var libur = detailHariLibur(state.tahun, state.bulan + 1, tgl);
      var judul = fmtTanggalHari(state.tahun, state.bulan, tgl) + (libur ? ' — ' + libur.nama : '');
      var body;
      if (!daftar.length) {
        body = '<p class="text-sm text-gray-500">Tidak ada pegawai yang cuti pada tanggal ini.</p>';
      } else {
        body = '<div class="space-y-3"><p class="text-xs text-gray-500">' + daftar.length + ' pegawai cuti</p>';
        daftar.forEach(function (d) {
          body += '<div class="rounded-lg border border-gray-200 p-3"><div class="flex flex-wrap items-center justify-between gap-2">';
          body += '<p class="text-sm font-semibold text-gray-800">' + esc(d.nama) + '</p>';
          body += '<span class="text-[11px] px-2 py-0.5 rounded-full border ' + warnaJenis(d.jenisCuti) + '">' + esc(d.jenisCuti) + '</span></div>';
          body += '<p class="mt-1.5 text-sm text-gray-600"><span class="font-medium text-gray-500">Alasan: </span>' + esc(d.alasan || '-') + '</p></div>';
        });
        body += '</div>';
      }
      root.querySelector('[data-modal-title]').textContent = judul;
      root.querySelector('[data-modal-body]').innerHTML = body;
      var m = root.querySelector('#' + opts.rootId + '-modal');
      m.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
    }

    function tutupModal() {
      var m = root.querySelector('#' + opts.rootId + '-modal');
      if (m) m.classList.add('hidden');
      document.body.style.overflow = '';
    }

    window.setKalenderItems = function (items) {
      state.items = items || [];
      render();
    };

    render();
    return { setItems: window.setKalenderItems };
  };

  window.fetchKalender = async function (params) {
    var sp = new URLSearchParams({ limit: '100' });
    if (params.jenis) sp.set('jenis', params.jenis);
    if (params.pegawai) sp.set('employeeId', params.pegawai);
    var res = await fetch('/api/kalender.php?' + sp.toString());
    var j = await res.json();
    return (j.data || []).map(function (d) {
      return {
        id: d.id, nama: d.employee.nama, jenisCuti: d.leaveType.nama,
        tanggalMulai: d.tanggalMulai.slice(0, 10), tanggalSelesai: d.tanggalSelesai.slice(0, 10),
        alasan: d.alasan
      };
    });
  };
})();
