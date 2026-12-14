/* SI-KESA PWA Admin | Pengaturan Website Publik Full Dinamis + Maintenance + PPDB Lengkap */
(function () {
  'use strict';

  var Api = window.SikesaApi;
  var E = window.SIKESA.endpoints;
  if (!Api || !window.SikesaAuth || !window.SikesaAuth.token()) return;

  var BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function toast(t, type) { if (window.SikesaUI) window.SikesaUI.toast(t, type); }
  function errText(err) { return (err && err.message) || 'Terjadi gangguan, coba lagi'; }

  function toEmbedYoutube(s) {
    s = String(s || '').trim();
    if (!/^https?:\/\//i.test(s)) return s;
    try {
      var u = new URL(s);
      if (!/^(www\.|m\.|music\.)?youtube(-nocookie)?\.com$/i.test(u.hostname) && !/^youtu\.be$/i.test(u.hostname)) return s;
      var parts = u.pathname.split('/').filter(Boolean), id = '';
      if (/^youtu\.be$/i.test(u.hostname)) id = parts[0] || '';
      else if (parts[0] === 'watch') id = u.searchParams.get('v') || '';
      else if (parts[0] === 'shorts' || parts[0] === 'live') id = parts[1] || '';
      else return s;
      return /^[\w-]{6,}$/.test(id) ? 'https://www.youtube.com/embed/' + id : s;
    } catch (e) { return s; }
  }

  function fmtWaktu(raw) {
    if (!raw) return '';
    var dt = new Date(raw);
    if (isNaN(dt.getTime())) return '';
    var p = {};
    new Intl.DateTimeFormat('en-GB', {
      timeZone: 'Asia/Jakarta', year: 'numeric', month: 'numeric', day: 'numeric',
      hour: '2-digit', minute: '2-digit', hour12: false
    }).formatToParts(dt).forEach(function (x) { p[x.type] = x.value; });
    return Number(p.day) + ' ' + BULAN[Number(p.month) - 1] + ' ' + p.year + ', ' + (p.hour === '24' ? '00' : p.hour) + '.' + p.minute + ' WIB';
  }

  /* ---------- Tabs ---------- */
  var tabsWrap = $('set-tabs');
  function setTab(name) {
    tabsWrap.querySelectorAll('.set-tab').forEach(function (b) {
      var on = b.getAttribute('data-tab') === name;
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-selected', String(on));
    });
    document.querySelectorAll('.set-panel').forEach(function (p) {
      p.hidden = p.getAttribute('data-panel') !== name;
    });
  }
  tabsWrap.addEventListener('click', function (ev) {
    var b = ev.target.closest('.set-tab');
    if (b) setTab(b.getAttribute('data-tab'));
  });

  /* ---------- Maintenance aplikasi Guru/Wali ---------- */
  var elAppMaint = $('f-aplikasi_maintenance'), elAppMaintBox = $('app-maint-box'),
      elAppMaintLbl = $('app-maint-switch-label');
  function syncAppMaintUI() {
    var on = !!elAppMaint.checked;
    elAppMaintBox.classList.toggle('is-on', on);
    elAppMaintLbl.textContent = on ? 'Aktif (Aplikasi Dinonaktifkan)' : 'Nonaktif (Normal)';
  }
  elAppMaint.addEventListener('change', syncAppMaintUI);

  /* ---------- Maintenance UI sync ---------- */
  var elMaint = $('f-website_maintenance'), elMaintBox = $('maint-box'),
      elMaintBadge = $('maint-badge'), elMaintLbl = $('maint-switch-label');
  function syncMaintUI() {
    var on = !!elMaint.checked;
    elMaintBox.classList.toggle('is-on', on);
    elMaintBadge.className = 'badge ' + (on ? 'badge--nonaktif' : 'badge--aktif');
    elMaintBadge.style.background = on ? '#fee2e2' : '';
    elMaintBadge.style.color = on ? '#b91c1c' : '';
    elMaintBadge.textContent = on ? 'Website Dinonaktifkan (Perbaikan)' : 'Website Aktif';
    elMaintLbl.textContent = on ? 'Aktif (Sedang Perbaikan)' : 'Nonaktif (Website Normal)';
  }
  elMaint.addEventListener('change', syncMaintUI);

  function updatePpdbBadge(efektif) {
    var b = $('ppdb-efektif-badge');
    if (!b) return;
    if (efektif === 'dibuka') {
      b.className = 'badge badge--aktif'; b.style.cssText = ''; b.textContent = 'Status Efektif: Sedang Dibuka';
    } else if (efektif === 'ditutup') {
      b.className = 'badge badge--nonaktif'; b.style.cssText = ''; b.textContent = 'Status Efektif: Sudah Ditutup';
    } else {
      b.className = 'badge'; b.style.cssText = 'background:#fef3c7;color:#92400e'; b.textContent = 'Status Efektif: Belum Dibuka';
    }
  }

  /* ---------- Dynamic CRUD list builders ---------- */
  var listDefs = {
    profil_misi: {
      type: 'str', placeholder: 'Tulis satu butir misi sekolah...'
    },
    ppdb_persyaratan: {
      type: 'str', placeholder: 'Contoh: Fotokopi Akta Kelahiran sebanyak 1 lembar.'
    },
    profil_sejarah: {
      type: 'obj',
      render: function (item, idx) {
        return '<div class="dyn-item__top"><span class="dyn-item__num">Bagian Sejarah #' + (idx + 1) + '</span>' +
          '<button type="button" class="btn btn--soft btn--sm" data-del-item style="color:#dc2626">Hapus</button></div>' +
          '<input class="input" type="text" data-k="judul" placeholder="Judul bagian (mis. 26 Januari 1953 / Akreditasi)" value="' + esc(item.judul || '') + '">' +
          '<textarea class="input" data-k="isi" placeholder="Isi cerita sejarah...">' + esc(item.isi || '') + '</textarea>';
      }
    },
    ppdb_jadwal: {
      type: 'obj',
      render: function (item, idx) {
        return '<div class="dyn-item__top"><span class="dyn-item__num">Tahap Jadwal #' + (idx + 1) + '</span>' +
          '<button type="button" class="btn btn--soft btn--sm" data-del-item style="color:#dc2626">Hapus</button></div>' +
          '<div class="dyn-grid-3">' +
            '<input class="input" type="text" data-k="tahap" placeholder="Nama tahap (mis. Pendaftaran Online)" value="' + esc(item.tahap || '') + '">' +
            '<input class="input" type="date" data-k="tanggal_mulai" aria-label="Tanggal mulai" value="' + esc(item.tanggal_mulai || '') + '">' +
            '<input class="input" type="date" data-k="tanggal_selesai" aria-label="Tanggal selesai" value="' + esc(item.tanggal_selesai || '') + '">' +
          '</div>' +
          '<input class="input" type="text" data-k="keterangan" placeholder="Keterangan tambahan (opsional)" value="' + esc(item.keterangan || '') + '">';
      }
    },
    ppdb_informasi: {
      type: 'obj',
      render: function (item, idx) {
        var ik = item.ikon || 'kalender';
        var wr = item.warna || '';
        var opts = [
          ['kalender', 'Ikon: Kalender'],
          ['papan', 'Ikon: Papan / Daftar'],
          ['dokumen', 'Ikon: Dokumen'],
          ['centang', 'Ikon: Centang'],
          ['info', 'Ikon: Informasi'],
          ['waktu', 'Ikon: Jam / Waktu'],
          ['sekolah', 'Ikon: Sekolah'],
          ['telepon', 'Ikon: Telepon']
        ].map(function (o) { return '<option value="' + o[0] + '"' + (ik === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('');
        var wOpts = [
          ['', 'Warna: Otomatis (Selang-seling)'],
          ['green', 'Warna: Hijau'],
          ['cream', 'Warna: Krem']
        ].map(function (o) { return '<option value="' + o[0] + '"' + (wr === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('');
        return '<div class="dyn-item__top"><span class="dyn-item__num">Kartu Info #' + (idx + 1) + '</span>' +
          '<div class="dyn-item__acts">' +
            '<button type="button" class="btn btn--soft btn--sm" data-move-item="-1" title="Geser ke atas">↑</button>' +
            '<button type="button" class="btn btn--soft btn--sm" data-move-item="1" title="Geser ke bawah">↓</button>' +
            '<button type="button" class="btn btn--soft btn--sm" data-del-item style="color:#dc2626">Hapus</button>' +
          '</div></div>' +
          '<div class="dyn-grid-3">' +
            '<input class="input" type="text" data-k="judul" placeholder="Judul kartu (mis. Jadwal)" value="' + esc(item.judul || '') + '">' +
            '<select class="input" data-k="ikon" aria-label="Pilih ikon">' + opts + '</select>' +
            '<select class="input" data-k="warna" aria-label="Pilih warna kartu">' + wOpts + '</select>' +
          '</div>' +
          '<textarea class="input" style="min-height:60px" data-k="isi" placeholder="Keterangan singkat kartu...">' + esc(item.isi || '') + '</textarea>';
      }
    },
    ppdb_alur: {
      type: 'obj',
      render: function (item, idx) {
        return '<div class="dyn-item__top"><span class="dyn-item__num">Langkah #' + (idx + 1) + '</span>' +
          '<button type="button" class="btn btn--soft btn--sm" data-del-item style="color:#dc2626">Hapus</button></div>' +
          '<input class="input" type="text" data-k="judul" placeholder="Judul langkah (mis. Persiapkan Data)" value="' + esc(item.judul || '') + '">' +
          '<textarea class="input" data-k="isi" placeholder="Penjelasan langkah...">' + esc(item.isi || '') + '</textarea>';
      }
    },
    ppdb_faq: {
      type: 'obj',
      render: function (item, idx) {
        return '<div class="dyn-item__top"><span class="dyn-item__num">FAQ #' + (idx + 1) + '</span>' +
          '<button type="button" class="btn btn--soft btn--sm" data-del-item style="color:#dc2626">Hapus</button></div>' +
          '<input class="input" type="text" data-k="q" placeholder="Pertanyaan..." value="' + esc(item.q || '') + '">' +
          '<textarea class="input" data-k="a" placeholder="Jawaban...">' + esc(item.a || '') + '</textarea>';
      }
    }
  };

  function makeItemNode(key, val, idx) {
    var def = listDefs[key];
    var div = document.createElement('div');
    if (def.type === 'str') {
      div.className = 'dyn-item dyn-item--row';
      div.innerHTML = '<span class="dyn-item__num" style="min-width:24px">' + (idx + 1) + '.</span>' +
        '<input class="input" style="flex:1" type="text" data-str placeholder="' + esc(def.placeholder) + '" value="' + esc(val || '') + '">' +
        '<div class="dyn-item__acts">' +
          '<button type="button" class="btn btn--soft btn--sm" data-move-item="-1" title="Geser ke atas">↑</button>' +
          '<button type="button" class="btn btn--soft btn--sm" data-move-item="1" title="Geser ke bawah">↓</button>' +
          '<button type="button" class="btn btn--soft btn--sm" data-del-item style="color:#dc2626">Hapus</button>' +
        '</div>';
    } else {
      div.className = 'dyn-item';
      div.innerHTML = def.render(val || {}, idx);
    }
    return div;
  }

  function renumberList(wrap) {
    if (!wrap) return;
    Array.prototype.forEach.call(wrap.children, function (el, idx) {
      var num = el.querySelector('.dyn-item__num');
      if (!num) return;
      if (el.classList.contains('dyn-item--row')) {
        num.textContent = (idx + 1) + '.';
      } else {
        num.textContent = num.textContent.replace(/#\d+$/, '#' + (idx + 1));
      }
    });
  }

  function renderList(key, arr) {
    var wrap = $('list-' + key);
    if (!wrap) return;
    wrap.innerHTML = '';
    (Array.isArray(arr) ? arr : []).forEach(function (v, idx) {
      wrap.appendChild(makeItemNode(key, v, idx));
    });
  }

  function readList(key) {
    var wrap = $('list-' + key);
    var def = listDefs[key];
    if (!wrap || !def) return [];
    var out = [];
    Array.prototype.forEach.call(wrap.children, function (el) {
      if (def.type === 'str') {
        var v = (el.querySelector('[data-str]') || {}).value || '';
        if (v.trim()) out.push(v.trim());
      } else {
        var obj = {}, hasVal = false;
        el.querySelectorAll('[data-k]').forEach(function (inp) {
          var k = inp.getAttribute('data-k');
          var val = inp.value.trim();
          obj[k] = val;
          if (val && k !== 'ikon' && k !== 'warna') hasVal = true;
        });
        if (hasVal) out.push(obj);
      }
    });
    return out;
  }

  document.addEventListener('click', function (ev) {
    var addBtn = ev.target.closest('[data-add-list]');
    if (addBtn) {
      var k = addBtn.getAttribute('data-add-list');
      var w = $('list-' + k);
      if (w) {
        var node = makeItemNode(k, listDefs[k].type === 'str' ? '' : {}, w.children.length);
        w.appendChild(node);
        var firstInp = node.querySelector('input, textarea');
        if (firstInp) firstInp.focus();
      }
      return;
    }
    var moveBtn = ev.target.closest('[data-move-item]');
    if (moveBtn) {
      var itemM = moveBtn.closest('.dyn-item');
      var wrapM = itemM && itemM.parentElement;
      if (itemM && wrapM) {
        var dir = Number(moveBtn.getAttribute('data-move-item'));
        if (dir < 0 && itemM.previousElementSibling) wrapM.insertBefore(itemM, itemM.previousElementSibling);
        else if (dir > 0 && itemM.nextElementSibling) wrapM.insertBefore(itemM.nextElementSibling, itemM);
        renumberList(wrapM);
      }
      return;
    }
    var delBtn = ev.target.closest('[data-del-item]');
    if (delBtn) {
      var item = delBtn.closest('.dyn-item');
      var wrapD = item && item.parentElement;
      if (item) { item.remove(); renumberList(wrapD); }
    }
  });

  /* ---------- Field mapping per tab ---------- */
  var TAB_SIMPLE = {
    status: ['website_maintenance_judul', 'website_maintenance_pesan', 'website_maintenance_estimasi', 'aplikasi_maintenance_pesan'],
    kontak: [
      'sekolah_nama', 'sekolah_tagline', 'sekolah_deskripsi',
      'kontak_alamat', 'kontak_telepon', 'kontak_whatsapp', 'kontak_email', 'kontak_jam_layanan',
      'sosmed_instagram', 'sosmed_facebook', 'sosmed_youtube', 'sosmed_tiktok',
      'kontak_peta_embed', 'kontak_peta_link'
    ],
    profil: ['video_profil_url', 'profil_visi', 'profil_sambutan'],
    ppdb: [
      'ppdb_status', 'ppdb_tahun_ajaran', 'ppdb_tanggal_buka', 'ppdb_tanggal_tutup',
      'ppdb_form_url', 'ppdb_pesan_belum_dibuka', 'ppdb_pesan_ditutup',
      'ppdb_informasi_judul', 'ppdb_persyaratan_judul',
      'ppdb_catatan_persyaratan', 'ppdb_catatan_nik'
    ]
  };
  var TAB_LISTS = {
    status: [],
    kontak: [],
    profil: ['profil_misi', 'profil_sejarah'],
    ppdb: ['ppdb_jadwal', 'ppdb_informasi', 'ppdb_persyaratan', 'ppdb_alur', 'ppdb_faq']
  };

  function valOf(data, k) {
    var v = data && data[k];
    if (v && typeof v === 'object' && 'nilai' in v) return v.nilai;
    return v;
  }

  function renderMeta(data) {
    var best = null;
    Object.keys(data || {}).forEach(function (k) {
      var row = data[k];
      if (row && typeof row === 'object' && row.diubah_pada) {
        if (!best || String(row.diubah_pada) > String(best.pada)) {
          best = { pada: row.diubah_pada, oleh: row.diubah_oleh || '' };
        }
      }
    });
    var elMeta = $('set-meta-text');
    if (!elMeta) return;
    if (!best) { elMeta.textContent = 'Belum ada riwayat perubahan.'; return; }
    var t = fmtWaktu(best.pada);
    elMeta.textContent = 'Terakhir diubah' + (best.oleh ? ' oleh ' + best.oleh : '') + (t ? ' pada ' + t : '');
  }

  function isiForm(data) {
    elMaint.checked = !!valOf(data, 'website_maintenance');
    syncMaintUI();
    elAppMaint.checked = !!valOf(data, 'aplikasi_maintenance');
    syncAppMaintUI();
    updatePpdbBadge(valOf(data, 'ppdb_status_efektif'));

    Object.keys(TAB_SIMPLE).forEach(function (tab) {
      TAB_SIMPLE[tab].forEach(function (k) {
        var el = $('f-' + k);
        if (!el) return;
        var v = valOf(data, k);
        el.value = v == null ? '' : String(v);
      });
    });
    Object.keys(TAB_LISTS).forEach(function (tab) {
      TAB_LISTS[tab].forEach(function (k) {
        renderList(k, valOf(data, k));
      });
    });
    renderMeta(data);
  }

  var elState = $('set-state'), elMsg = $('set-msg');
  function load() {
    elState.hidden = true; elMsg.hidden = true;
    Api.get(E.pengaturan).then(function (res) {
      var d = (res && res.data) || {};
      isiForm(d);
    }).catch(function (err) {
      if (err && err.status === 401) return;
      elState.innerHTML = '<strong>Pengaturan gagal dimuat</strong>' + esc(errText(err)) +
        '<br><button type="button" class="btn btn--outline" id="set-retry">Coba lagi</button>';
      elState.hidden = false;
      var rb = $('set-retry');
      if (rb) rb.addEventListener('click', load);
    });
  }

  function simpanTab(tab, btn) {
    elMsg.hidden = true;
    var body = {};
    if (tab === 'status') {
      body.website_maintenance = elMaint.checked;
      body.aplikasi_maintenance = elAppMaint.checked;
    }
    (TAB_SIMPLE[tab] || []).forEach(function (k) {
      var el = $('f-' + k);
      if (!el) return;
      var val = el.value.trim();
      if (k === 'video_profil_url' && val) {
        val = toEmbedYoutube(val);
        el.value = val;
      }
      body[k] = val === '' ? null : val;
    });
    (TAB_LISTS[tab] || []).forEach(function (k) {
      body[k] = readList(k);
    });

    var awal = btn ? btn.textContent : '';
    if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }
    Api.put(E.pengaturan, body).then(function (res) {
      var d = (res && res.data) || {};
      isiForm(d);
      toast('Pengaturan website berhasil disimpan');
    }).catch(function (err) {
      if (err && err.status === 401) return;
      var msg = errText(err);
      if (err && err.errors) {
        var firstKey = Object.keys(err.errors)[0];
        if (firstKey) msg += ' (' + err.errors[firstKey] + ')';
      }
      elMsg.textContent = msg;
      elMsg.hidden = false;
      toast(msg, 'error');
    }).then(function () {
      if (btn) { btn.disabled = false; btn.textContent = awal; }
    });
  }

    document.querySelectorAll('.set-panel').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var tab = form.getAttribute('data-panel');
      var btn = (ev.submitter && ev.submitter.hasAttribute('data-save-tab'))
        ? ev.submitter
        : form.querySelector('[data-save-tab]');
      simpanTab(tab, btn);
    });
  });

  load();
})();
