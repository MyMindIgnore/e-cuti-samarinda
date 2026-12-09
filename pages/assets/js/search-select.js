/* Dropdown searchable — port dari components/ui/SearchSelect.tsx */
(function () {
  'use strict';

  window.initSearchSelect = function (containerId, opts) {
    var root = document.getElementById(containerId);
    var options = opts.options || [];
    var value = opts.value || '';
    var placeholder = opts.placeholder || 'Semua';
    var onChange = opts.onChange || function () {};
    var terbuka = false, ketikan = '', sorot = 0;

    function hasil() {
      var semua = [{ value: '', label: placeholder }].concat(options);
      var k = ketikan.trim().toLowerCase();
      return k ? semua.filter(function (o) { return o.label.toLowerCase().indexOf(k) !== -1; }) : semua;
    }
    function terpilih() {
      for (var i = 0; i < options.length; i++) if (options[i].value === value) return options[i];
      return null;
    }

    function render() {
      var list = hasil();
      var sel = terpilih();
      var h = '<div class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 bg-white flex items-center gap-2" data-ss-box>';
      h += '<input data-ss-input value="' + esc(terbuka ? ketikan : (sel ? sel.label : '')) + '" placeholder="' + esc(placeholder) + '" class="flex-1 min-w-0 bg-transparent placeholder-gray-400 focus:outline-none cursor-text" aria-label="' + esc(placeholder) + '">';
      if (value) {
        h += '<button type="button" data-ss-clear aria-label="Reset pilihan" class="p-0.5 rounded text-gray-400 hover:text-gray-600 hover:bg-gray-100"><i data-lucide="x" class="w-[15px] h-[15px]"></i></button>';
      } else {
        h += '<i data-lucide="chevron-down" class="w-4 h-4 flex-shrink-0 text-gray-400" style="' + (terbuka ? 'transform:rotate(180deg)' : '') + '"></i>';
      }
      h += '</div>';
      if (terbuka) {
        h += '<ul class="absolute z-20 mt-1 w-full max-h-60 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg py-1 text-sm" data-ss-list>';
        if (!list.length) {
          h += '<li class="px-3 py-2 text-gray-500">Tidak ada pegawai ditemukan.</li>';
        } else {
          list.forEach(function (o, i) {
            h += '<li><button type="button" data-ss-idx="' + i + '" class="w-full flex items-center justify-between gap-2 px-3 py-2 text-left ' + (i === sorot ? 'bg-maroon-50 text-maroon-900' : 'text-gray-700') + '">';
            h += '<span class="truncate">' + esc(o.label) + '</span>';
            if (o.value === value) h += '<i data-lucide="check" class="w-[15px] h-[15px] flex-shrink-0 text-maroon-800"></i>';
            h += '</button></li>';
          });
        }
        h += '</ul>';
      }
      root.innerHTML = h;
      if (window.lucide) window.lucide.createIcons();

      var box = root.querySelector('[data-ss-box]');
      var input = root.querySelector('[data-ss-input]');
      box.addEventListener('click', function () { terbuka = !terbuka; render(); var inp = root.querySelector('[data-ss-input]'); if (inp && terbuka) inp.focus(); });
      input.addEventListener('input', function (ev) { ketikan = ev.target.value; sorot = 0; if (!terbuka) terbuka = true; render(); var inp = root.querySelector('[data-ss-input]'); inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length); });
      input.addEventListener('focus', function () { if (!terbuka) { terbuka = true; render(); } });
      input.addEventListener('keydown', function (ev) {
        var l = hasil();
        if (ev.key === 'Escape') { terbuka = false; ketikan = ''; render(); }
        else if (ev.key === 'ArrowDown') { ev.preventDefault(); sorot = Math.min(sorot + 1, Math.max(l.length - 1, 0)); render(); refocus(); }
        else if (ev.key === 'ArrowUp') { ev.preventDefault(); sorot = Math.max(sorot - 1, 0); render(); refocus(); }
        else if (ev.key === 'Enter') { ev.preventDefault(); if (l.length) pilih(l[Math.min(sorot, l.length - 1)].value); }
      });
      var clear = root.querySelector('[data-ss-clear]');
      if (clear) clear.addEventListener('click', function (ev) { ev.stopPropagation(); pilih(''); });
      root.querySelectorAll('[data-ss-idx]').forEach(function (b) {
        b.addEventListener('mouseenter', function () { sorot = parseInt(b.dataset.ssIdx, 10); });
        b.addEventListener('click', function (ev) { ev.stopPropagation(); pilih(list[parseInt(b.dataset.ssIdx, 10)].value); });
      });
    }

    function refocus() {
      var inp = root.querySelector('[data-ss-input]');
      if (inp) { inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length); }
    }
    function esc(s) {
      return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function pilih(v) {
      value = v; terbuka = false; ketikan = ''; sorot = 0;
      render(); onChange(v);
    }

    document.addEventListener('mousedown', function (ev) {
      if (terbuka && !root.contains(ev.target)) { terbuka = false; render(); }
    });

    render();
    return {
      setOptions: function (o) { options = o; render(); },
      setValue: function (v) { value = v; render(); },
      getValue: function () { return value; }
    };
  };
})();
