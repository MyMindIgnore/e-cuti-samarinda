/* e-CUTI — utilitas JS global (toast, modal, lucide, polling notifikasi) */
(function () {
  'use strict';

  // Token CSRF untuk request same-origin yang mengubah data.
  var fetchOriginal = window.fetch.bind(window);
  window.fetch = function (input, init) {
    init = init || {};
    var method = String(init.method || (input instanceof Request ? input.method : 'GET')).toUpperCase();
    var url = typeof input === 'string' ? input : (input && input.url ? input.url : window.location.href);
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    if (tokenMeta && ['POST', 'PUT', 'PATCH', 'DELETE'].indexOf(method) !== -1) {
      try {
        if (new URL(url, window.location.href).origin === window.location.origin) {
          var headers = new Headers(input instanceof Request ? input.headers : undefined);
          new Headers(init.headers || {}).forEach(function (value, key) { headers.set(key, value); });
          headers.set('X-CSRF-Token', tokenMeta.content);
          init = Object.assign({}, init, { method: method, headers: headers });
        }
      } catch (e) { /* biarkan fetch asli menangani URL yang tidak valid */ }
    }
    return fetchOriginal(input, init);
  };

  // Inisialisasi ikon lucide
  function initIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }
  document.addEventListener('DOMContentLoaded', initIcons);

  // ---------- Toast (pengganti sonner) ----------
  window.toast = function (msg, type) {
    type = type || 'success';
    var wrap = document.getElementById('toast-wrap');
    if (!wrap) return;
    var el = document.createElement('div');
    el.className = 'toast toast-' + type;
    var icon = type === 'error' ? 'alert-circle' : (type === 'info' ? 'info' : 'check-circle-2');
    el.innerHTML = '<i data-lucide="' + icon + '" style="width:18px;height:18px;flex-shrink:0;margin-top:1px"></i><span></span>';
    el.querySelector('span').textContent = msg;
    wrap.appendChild(el);
    initIcons();
    setTimeout(function () {
      el.style.transition = 'opacity .3s';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 320);
    }, 3500);
  };

  // Tampilkan toast dari flash session (?toast=... dikirim server)
  document.addEventListener('DOMContentLoaded', function () {
    var t = document.getElementById('flash-toast');
    if (t && t.dataset.msg) window.toast(t.dataset.msg, t.dataset.type || 'success');
  });

  // ---------- Modal generik ----------
  window.openModal = function (id) {
    var m = document.getElementById(id);
    if (m) { m.classList.remove('hidden'); document.body.style.overflow = 'hidden'; initIcons(); }
  };
  window.closeModal = function (id) {
    var m = document.getElementById(id);
    if (m) { m.classList.add('hidden'); document.body.style.overflow = ''; }
  };
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop:not(.hidden)').forEach(function (m) {
        m.classList.add('hidden');
      });
      document.body.style.overflow = '';
    }
  });
  document.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-close-modal]');
    if (t) window.closeModal(t.getAttribute('data-close-modal'));
  });

  // ---------- Sidebar mobile ----------
  window.toggleMobileSidebar = function (open) {
    var m = document.getElementById('mobile-sidebar');
    if (!m) return;
    if (open) { m.classList.remove('hidden'); document.body.style.overflow = 'hidden'; }
    else { m.classList.add('hidden'); document.body.style.overflow = ''; }
    initIcons();
  };

  // ---------- Dropdown user ----------
  window.toggleUserMenu = function () {
    var m = document.getElementById('user-menu');
    if (m) { m.classList.toggle('hidden'); initIcons(); }
  };
  document.addEventListener('click', function (ev) {
    var m = document.getElementById('user-menu');
    var btn = document.getElementById('user-menu-btn');
    if (m && !m.classList.contains('hidden') && btn && !btn.contains(ev.target) && !m.contains(ev.target)) {
      m.classList.add('hidden');
    }
  });

  // ---------- Debounce ----------
  window.debounce = function (fn, ms) {
    var t;
    return function () {
      var args = arguments, ctx = this;
      clearTimeout(t);
      t = setTimeout(function () { fn.apply(ctx, args); }, ms || 300);
    };
  };

  // ---------- Polling jumlah notifikasi belum dibaca ----------
  document.addEventListener('DOMContentLoaded', function () {
    var badge = document.getElementById('notif-count');
    if (!badge) return;
    var base = badge.dataset.base || '/pegawai/notifikasi.php';
    async function load() {
      try {
        var apiBase = base.indexOf('/admin/') === 0 ? '/api/notifikasi.php' : '/api/notifikasi.php';
        var res = await fetch(apiBase + '?unread=true');
        if (!res.ok) return;
        var data = await res.json();
        var n = data.unread || 0;
        if (n > 0) {
          badge.textContent = n > 99 ? '99+' : n;
          badge.classList.remove('hidden');
        } else {
          badge.classList.add('hidden');
        }
      } catch (e) { /* abaikan */ }
    }
    load();
    setInterval(load, 60000);
  });

  // ---------- Konfirmasi hapus generik ----------
  window.confirmAction = function (msg) {
    return window.confirm(msg || 'Yakin ingin melanjutkan?');
  };
})();
