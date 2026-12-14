/* SI-KESA PWA Admin | kerangka: sidebar, pencarian menu, avatar, toast */
(function () {
  'use strict';
  var Auth = window.SikesaAuth;
  if (!Auth || (window.SIKESA.requireAuth && !Auth.token())) return;

  document.body.classList.add('is-ready');

  /* Toast */
  window.SikesaUI = {
    toast: function (text, type) {
      var stack = document.getElementById('toast-stack');
      if (!stack) return;
      var el = document.createElement('div');
      el.className = 'toast' + (type === 'error' ? ' toast--error' : '');
      el.textContent = text;
      stack.appendChild(el);
      setTimeout(function () { el.remove(); }, 4500);
    }
  };

  /* Avatar: inisial dari nama/username */
  var av = document.getElementById('avatar');
  var u = Auth.user();
  if (av && u) {
    var name = (u.nama || u.username || 'Admin').trim();
    var parts = name.split(/\s+/);
    av.textContent = ((parts[0] || '')[0] + ((parts[1] || parts[0] || '')[1] || '')).toUpperCase().slice(0, 2);
    av.title = name;
  }

  /* Sidebar: buka-tutup submenu */
  document.querySelectorAll('[data-toggle-sub]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var sub = document.getElementById(btn.getAttribute('data-toggle-sub'));
      var open = !sub.classList.contains('is-open');
      sub.classList.toggle('is-open', open);
      btn.classList.toggle('is-open', open);
      btn.setAttribute('aria-expanded', String(open));
    });
  });

  /* Sidebar versi layar kecil */
  var sidebar = document.getElementById('sidebar');
  var backdrop = document.querySelector('.sidebar-backdrop');
  function setSidebar(open) {
    sidebar.classList.toggle('is-open', open);
    backdrop.hidden = !open;
  }
  document.querySelectorAll('[data-sidebar-open]').forEach(function (b) { b.addEventListener('click', function () { setSidebar(true); }); });
  document.querySelectorAll('[data-sidebar-close]').forEach(function (b) { b.addEventListener('click', function () { setSidebar(false); }); });

  /* Keluar */
  document.querySelectorAll('[data-action="logout"]').forEach(function (b) {
    b.addEventListener('click', function () { Auth.logout(); });
  });

  /* Pencarian menu */
  var input = document.getElementById('global-search');
  var list = document.getElementById('search-results');
  if (input && list) {
    var items = Array.from(document.querySelectorAll('.sidebar a[href]')).map(function (a) {
      var parentBtn = a.closest('.nav-sub') && a.closest('.nav-sub').previousElementSibling;
      return {
        label: a.textContent.trim(),
        group: parentBtn ? parentBtn.querySelector('.nav-item__text').textContent.trim() : '',
        href: a.getAttribute('href')
      };
    });
    var focusIdx = -1;

    function render(q) {
      q = q.trim().toLowerCase();
      list.innerHTML = '';
      focusIdx = -1;
      if (!q) { list.hidden = true; input.setAttribute('aria-expanded', 'false'); return; }
      var hits = items.filter(function (i) { return (i.label + ' ' + i.group).toLowerCase().indexOf(q) > -1; }).slice(0, 8);
      if (!hits.length) {
        var li = document.createElement('li');
        li.className = 'search__empty';
        li.textContent = 'Menu tidak ditemukan';
        list.appendChild(li);
      } else {
        hits.forEach(function (h) {
          var li = document.createElement('li');
          var a = document.createElement('a');
          a.href = h.href; a.textContent = h.label;
          if (h.group) { var s = document.createElement('small'); s.textContent = h.group; a.appendChild(s); }
          li.appendChild(a); list.appendChild(li);
        });
      }
      list.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }
    input.addEventListener('input', function () { render(input.value); });
    input.addEventListener('keydown', function (ev) {
      var links = Array.from(list.querySelectorAll('a'));
      if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
        ev.preventDefault();
        if (!links.length) return;
        focusIdx = (focusIdx + (ev.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
        links.forEach(function (l, i) { l.classList.toggle('is-focus', i === focusIdx); });
      } else if (ev.key === 'Enter') {
        var t = links[Math.max(focusIdx, 0)];
        if (t) window.location.href = t.href;
      } else if (ev.key === 'Escape') { render(''); input.blur(); }
    });
    document.addEventListener('click', function (ev) {
      if (!ev.target.closest('.search')) render('');
    });
  }

  /* Lonceng: guru/kelas yang belum mengisi absensi hari ini (GET /api/admin/dasbor/absensi) */
  var bell = document.getElementById('btn-bell');
  var dot = document.getElementById('bell-dot');
  var panel = document.getElementById('bell-panel');
  var belum = [];
  function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function renderBell(libur) {
    if (!panel) return;
    var h = '<div class="bell-panel__head">Pemberitahuan</div>';
    if (libur) h += '<div class="bell-panel__empty">Hari ini libur, tidak ada absensi.</div>';
    else if (!belum.length) h += '<div class="bell-panel__empty">Semua kelas sudah mengisi absensi hari ini.</div>';
    else {
      h += '<ul class="bell-panel__list">' + belum.slice(0, 12).map(function (k) {
        return '<li><b>' + esc(k.nama_guru_wali || 'Wali kelas belum ditetapkan') + '</b><span>Kelas ' + esc(k.nama_kelas) + ' belum mengisi absensi</span></li>';
      }).join('') + '</ul>';
      if (belum.length > 12) h += '<div class="bell-panel__empty">+ ' + (belum.length - 12) + ' kelas lainnya</div>';
    }
    panel.innerHTML = h;
  }
  function muatBell() {
    if (!bell || !window.SikesaApi || (window.SIKESA && window.SIKESA.route === 'login')) return;
    window.SikesaApi.get('/api/admin/dasbor/absensi', { per_page: 100 }).then(function (res) {
      var d = (res && res.data) || {};
      var items = d.items || [];
      belum = items.filter(function (k) { return k.status === 'belum'; });
      var libur = items.length > 0 && items.every(function (k) { return k.status === 'libur'; });
      if (dot) dot.hidden = !belum.length;
      bell.setAttribute('aria-label', belum.length ? belum.length + ' kelas belum absensi' : 'Pemberitahuan');
      renderBell(libur);
    }, function () { /* tanpa notifikasi bila server tidak terjangkau */ });
  }
  if (bell) {
    bell.addEventListener('click', function (e) { e.stopPropagation(); if (panel) panel.hidden = !panel.hidden; });
    document.addEventListener('click', function (e) { if (panel && !panel.hidden && !e.target.closest('#bell-panel')) panel.hidden = true; });
    muatBell();
    setInterval(muatBell, 5 * 60 * 1000);
  }

  /* Poin 5: Badge Semester Berjalan di Topbar Admin */
  var taBadge = document.getElementById('topbar-ta-badge');
  if (taBadge && window.SikesaApi && window.SIKESA && window.SIKESA.route !== 'login') {
    window.SikesaApi.get('/api/admin/tahun-ajaran').then(function (res) {
      var list = (res && res.data && res.data.items) || (res && res.data) || [];
      if (!Array.isArray(list)) return;
      var aktif = list.find(function (t) { return t && (t.status_aktif === true || t.status_aktif === 1 || String(t.status_aktif) === '1'); });
      if (!aktif) {
        taBadge.textContent = 'Belum ada TA aktif';
        taBadge.className = 'pill pill--amber topbar__ta';
        taBadge.hidden = false;
        return;
      }
      var sem = String(aktif.semester_aktif || 'ganjil').toLowerCase() === 'genap' ? 'Genap' : 'Ganjil';
      taBadge.textContent = 'TA ' + aktif.nama_tahun + ' · Semester ' + sem + ' (Berjalan)';
      taBadge.hidden = false;
    }).catch(function () {});
  }
})();