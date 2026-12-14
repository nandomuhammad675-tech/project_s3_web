/* SI-KESA PWA Admin | Data Master: Guru (Guru Kelas, Guru Mapel, Kepala Sekolah, Staf) */
(function () {
  'use strict';

  var Api = window.SikesaApi;
  var CFG = window.SIKESA;
  var E = CFG.endpoints;
  if (!Api || !window.SikesaAuth || !window.SikesaAuth.token()) return;

  var PER_PAGE = 10;
  var FOTO_MAX_SIDE = 800;
  var TIPE_LABEL = {
    guru_kelas: 'Guru Kelas',
    guru_mapel: 'Guru Mapel',
    kepala_sekolah: 'Kepala Sekolah',
    staf: 'Staf'
  };
  var STAF_JABATAN = [
    'Operator Sekolah',
    'Staf Tata Usaha',
    'Petugas Perpustakaan',
    'Penjaga Sekolah',
    'Staf Sekolah'
  ];

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function pick(o, keys, fb) {
    for (var i = 0; i < keys.length; i++) if (o && o[keys[i]] !== undefined && o[keys[i]] !== null) return o[keys[i]];
    return fb;
  }
  function toList(res) {
    if (Array.isArray(res)) return res;
    var d = res && res.data;
    if (Array.isArray(d)) return d;
    if (d && Array.isArray(d.items)) return d.items;
    if (res && Array.isArray(res.items)) return res.items;
    return [];
  }
  function flag(v) {
    if (typeof v === 'boolean') return v;
    if (typeof v === 'number') return v === 1;
    return ['1', 'true', 'aktif', 'active', 'ya'].indexOf(String(v == null ? '' : v).toLowerCase()) > -1;
  }
  function icon(n, cls) { return '<svg class="ico ' + (cls || '') + '" aria-hidden="true"><use href="#i-' + n + '"/></svg>'; }
  function toast(t, type) { if (window.SikesaUI) window.SikesaUI.toast(t, type); }
  function errText(err) { return err && err.message ? err.message : 'Terjadi gangguan, coba lagi'; }
  function itemUrl(id) { return E.guru + '/' + encodeURIComponent(id); }

  function norm(r) {
    var kelas = pick(r, ['kelas_aktif', 'nama_kelas'], '');
    if (kelas && typeof kelas === 'object') kelas = kelas.nama_kelas || '';
    return {
      id: pick(r, ['id_guru', 'id'], null),
      nama: String(pick(r, ['nama_guru', 'nama'], '') || '').trim(),
      nip: String(pick(r, ['nip'], '') || '').trim(),
      tipe: String(pick(r, ['tipe_guru'], 'guru_kelas') || 'guru_kelas'),
      idMapel: pick(r, ['id_mapel'], null),
      namaMapel: String(pick(r, ['nama_mapel'], '') || '').trim(),
      jabatan: String(pick(r, ['jabatan'], '') || '').trim(),
      foto: (function (v) { v = String(v || ''); return /^(uploads|aset|media|assets)\//.test(v) && window.SikesaApi ? window.SikesaApi.fileUrl(v) : v; })(pick(r, ['foto_profil', 'foto'], '')),
      email: String(pick(r, ['email'], '') || '').trim(),
      telepon: String(pick(r, ['no_telepon', 'telepon'], '') || '').trim(),
      username: String(pick(r, ['username'], '') || '').trim(),
      aktif: flag(pick(r, ['status_akun', 'aktif'], 0)),
      idKelasAktif: pick(r, ['id_kelas_aktif'], null),
      kelas: String(kelas || '').trim()
    };
  }
  function byId(id) {
    for (var i = 0; i < all.length; i++) if (String(all[i].id) === String(id)) return all[i];
    return null;
  }

  var elBody = $('gr-body'), elState = $('gr-state'), elFooter = $('gr-footer'),
      elCount = $('gr-count'), elPager = $('gr-pager'), elSearch = $('gr-search'),
      elStatus = $('gr-status'), elTipeFilter = $('gr-tipe-filter'), elTable = $('gr-table');

  var all = [], mapelGuruList = [], kelasAktifList = [];
  var query = '', statusFilter = '', tipeFilter = '', sort = null, page = 1, loadState = 'loading';

  function loadRefs() {
    var jMapel = Api.get(E.mapel, { per_page: 200, jenis_pengampu: 'guru_mapel' }).then(toList).catch(function () { return []; });
    var jKelas = Api.get(E.tahunAjaran).then(function (res) {
      var tas = toList(res);
      var aktif = tas.find(function (t) { return flag(t.status_aktif); });
      if (!aktif) return [];
      return Api.get(E.kelas, { id_tahun_ajaran: aktif.id_tahun_ajaran, per_page: 100 }).then(toList);
    }).catch(function () { return []; });
    return Promise.all([jMapel, jKelas]).then(function (r) {
      mapelGuruList = r[0] || [];
      kelasAktifList = (r[1] || []).sort(function (a, b) {
        return (Number(a.tingkat_kelas) - Number(b.tingkat_kelas)) || String(a.nama_kelas).localeCompare(String(b.nama_kelas), 'id');
      });
      if (dlg && dlg.open) {
        if (F.tipe.value === 'guru_kelas') {
          isiDropdownKelas(F.kelas.value || (editing && editing.tipe === 'guru_kelas' ? editing.idKelasAktif : ''));
        } else if (F.tipe.value === 'guru_mapel') {
          isiDropdownMapel(F.mapel.value || (editing && editing.tipe === 'guru_mapel' ? editing.idMapel : ''));
        }
      }
    });
  }

  function load(silent) {
    if (!silent) { loadState = 'loading'; render(); }
    return Promise.all([
      Api.get(E.guru, { per_page: 200 }).then(toList),
      loadRefs()
    ]).then(function (r) {
      all = (r[0] || []).map(norm);
      loadState = 'ok';
      render();
    }).catch(function (err) {
      if (err && err.status === 401) return;
      loadState = 'error';
      render(errText(err));
    });
  }

  function filtered() {
    var q = query.trim().toLowerCase();
    var rows = all.filter(function (r) {
      if (statusFilter === 'aktif' && !r.aktif) return false;
      if (statusFilter === 'nonaktif' && r.aktif) return false;
      if (tipeFilter && r.tipe !== tipeFilter) return false;
      return !q || (r.nama + ' ' + r.nip + ' ' + r.jabatan + ' ' + r.kelas + ' ' + r.namaMapel).toLowerCase().indexOf(q) > -1;
    });
    if (sort) {
      var k = sort.key, m = sort.dir === 'desc' ? -1 : 1;
      rows = rows.slice().sort(function (a, b) { return m * a[k].localeCompare(b[k], 'id', { sensitivity: 'base', numeric: true }); });
    }
    return rows;
  }

  function showState(html) { elState.innerHTML = html; elState.hidden = !html; }
  function skeleton() {
    var sk = '';
    for (var i = 0; i < 3; i++) sk += '<tr class="is-skeleton"><td colspan="7"><span class="skeleton skeleton--row"></span></td></tr>';
    return sk;
  }

  function tipeBadge(t) {
    var lbl = TIPE_LABEL[t] || t;
    if (t === 'guru_mapel') return '<span class="badge" style="background:#fef3c7;color:#92400e">' + esc(lbl) + '</span>';
    if (t === 'kepala_sekolah') return '<span class="badge" style="background:#ede9fe;color:#5b21b6">' + esc(lbl) + '</span>';
    if (t === 'staf') return '<span class="badge badge--nonaktif">' + esc(lbl) + '</span>';
    return '<span class="badge" style="background:#e8f0fe;color:#1d4ed8">' + esc(lbl) + '</span>';
  }

  function render(errMsg) {
    Array.prototype.forEach.call(elTable.querySelectorAll('.th-sort'), function (b) {
      var on = sort && sort.key === b.getAttribute('data-sort');
      b.classList.toggle('is-sorted', !!on);
      b.querySelector('.th-sort__arrow').textContent = on ? (sort.dir === 'asc' ? '▲' : '▼') : '';
      b.parentNode.setAttribute('aria-sort', on ? (sort.dir === 'asc' ? 'ascending' : 'descending') : 'none');
    });

    if (loadState === 'loading') { elBody.innerHTML = skeleton(); showState(''); elFooter.hidden = true; return; }
    if (loadState === 'error') {
      elBody.innerHTML = ''; elFooter.hidden = true;
      showState('<strong>Data gagal dimuat</strong>' + esc(errMsg || 'Terjadi gangguan, coba lagi') +
        '<br><button type="button" class="btn btn--outline" data-act="retry">' + icon('refresh', 'ico--sm') + ' Coba lagi</button>');
      return;
    }
    if (!all.length) {
      elBody.innerHTML = ''; elFooter.hidden = true;
      showState('<strong>Belum ada data guru</strong>Klik Tambah Guru untuk mulai mengisi.');
      return;
    }
    var rows = filtered();
    if (!rows.length) {
      elBody.innerHTML = ''; elFooter.hidden = true;
      showState('<strong>Tidak ada hasil</strong>Tidak ada guru yang cocok dengan filter.' +
        '<br><button type="button" class="btn btn--outline" data-act="reset">' + icon('refresh', 'ico--sm') + ' Reset pencarian</button>');
      return;
    }
    showState('');

    var pages = Math.max(1, Math.ceil(rows.length / PER_PAGE));
    if (page > pages) page = pages;
    var from = (page - 1) * PER_PAGE;
    var slice = rows.slice(from, from + PER_PAGE);

    elBody.innerHTML = slice.map(function (r) {
      var nip = r.nip ? esc(r.nip) : '<span class="is-muted">-</span>';
      var jab = r.jabatan ? esc(r.jabatan) : '<span class="is-muted">-</span>';
      var badge = '<span class="badge ' + (r.aktif ? 'badge--aktif' : 'badge--nonaktif') + '">' + (r.aktif ? 'Aktif' : 'Nonaktif') + '</span>';
      var tugas = '<span class="is-muted">-</span>';
      if (r.tipe === 'guru_mapel') {
        tugas = r.namaMapel ? 'Mapel <strong>' + esc(r.namaMapel) + '</strong>' : '<span class="is-muted">Belum pilih mapel</span>';
      } else if (r.tipe === 'guru_kelas' && r.kelas) {
        tugas = r.aktif
          ? 'Kelas <strong>' + esc(r.kelas) + '</strong>'
          : '<span class="cell-italic" title="Akun nonaktif, kelas ini perlu wali pengganti">Kelas ' + esc(r.kelas) + '</span>';
      }
      return '<tr>' +
        '<td><strong>' + esc(r.nama) + '</strong></td>' +
        '<td>' + nip + '</td>' +
        '<td>' + tipeBadge(r.tipe) + '</td>' +
        '<td>' + jab + '</td>' +
        '<td>' + badge + '</td>' +
        '<td>' + tugas + '</td>' +
        '<td><div class="row-actions">' +
          '<button type="button" class="icon-act" data-act="edit" data-id="' + esc(r.id) + '" aria-label="Ubah ' + esc(r.nama) + '" title="Ubah">' + icon('pencil', 'ico--sm') + '</button>' +
          '<button type="button" class="icon-act icon-act--danger" data-act="del" data-id="' + esc(r.id) + '" aria-label="Hapus ' + esc(r.nama) + '" title="Hapus">' + icon('trash', 'ico--sm') + '</button>' +
        '</div></td></tr>';
    }).join('');

    elFooter.hidden = false;
    elCount.textContent = 'Menampilkan ' + (from + 1) + '–' + (from + slice.length) + ' dari ' + rows.length + ' data';
    renderPager(pages);
  }

  function renderPager(pages) {
    var start = Math.max(1, Math.min(page - 2, pages - 4));
    var end = Math.min(pages, start + 4);
    var h = '<button type="button" class="pager__prev" data-page="' + (page - 1) + '" aria-label="Halaman sebelumnya"' + (page <= 1 ? ' disabled' : '') + '>' + icon('chevron') + '</button>';
    for (var p = start; p <= end; p++) {
      h += '<button type="button" data-page="' + p + '"' + (p === page ? ' class="is-current" aria-current="page"' : '') + ' aria-label="Halaman ' + p + '">' + p + '</button>';
    }
    h += '<button type="button" data-page="' + (page + 1) + '" aria-label="Halaman berikutnya"' + (page >= pages ? ' disabled' : '') + '>' + icon('chevron') + '</button>';
    elPager.innerHTML = h;
  }

  var timer = null;
  elSearch.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(function () { query = elSearch.value; page = 1; render(); }, 150);
  });
  elStatus.addEventListener('change', function () { statusFilter = elStatus.value; page = 1; render(); });
  if (elTipeFilter) elTipeFilter.addEventListener('change', function () { tipeFilter = elTipeFilter.value; page = 1; render(); });

  function resetView() {
    query = ''; statusFilter = ''; tipeFilter = ''; sort = null; page = 1;
    elSearch.value = ''; elStatus.value = '';
    if (elTipeFilter) elTipeFilter.value = '';
    render();
  }
  $('gr-reset').addEventListener('click', resetView);

  elTable.querySelector('thead').addEventListener('click', function (ev) {
    var b = ev.target.closest('.th-sort');
    if (!b) return;
    var key = b.getAttribute('data-sort');
    if (!sort || sort.key !== key) sort = { key: key, dir: 'asc' };
    else if (sort.dir === 'asc') sort.dir = 'desc';
    else sort = null;
    page = 1; render();
  });
  elPager.addEventListener('click', function (ev) {
    var b = ev.target.closest('button[data-page]');
    if (!b || b.disabled) return;
    page = Number(b.getAttribute('data-page')); render();
  });
  elState.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-act]');
    if (!b) return;
    if (b.getAttribute('data-act') === 'retry') load();
    if (b.getAttribute('data-act') === 'reset') resetView();
  });
  elBody.addEventListener('click', function (ev) {
    var b = ev.target.closest('button[data-act]');
    if (!b) return;
    var item = byId(b.getAttribute('data-id'));
    if (!item) return;
    if (b.getAttribute('data-act') === 'edit') openForm(item);
    else openDelete(item);
  });

  /* ---------- formulir tambah / ubah ---------- */
  var dlg = $('dlg-guru'), form = $('form-guru');
  var F = {
    nama: $('gr-nama'), nip: $('gr-nip'), tipe: $('gr-tipe'),
    kelas: $('gr-kelas-wali'), mapel: $('gr-mapel'), jabatan: $('gr-jabatan-select'),
    email: $('gr-email'), telepon: $('gr-telepon'), foto: $('gr-foto'),
    username: $('gr-username'), password: $('gr-password')
  };
  var ERR = {};
  Object.keys(F).forEach(function (k) { ERR[k] = $('gr-' + k + '-err'); });
  var wrapKelas = $('gr-wrap-kelas'), wrapMapel = $('gr-wrap-mapel'), wrapJabSel = $('gr-wrap-jabatan-select');
  var btnSave = $('gr-save'), elFormMsg = $('gr-form-msg'),
      elAkun = $('gr-akun'), elAkunNote = $('gr-akun-note'),
      elFotoPrev = $('gr-foto-preview'), btnFotoClear = $('gr-foto-clear'), btnPw = $('gr-pw-toggle');
  var editing = null, saving = false;
  var fotoState = 'keep', fotoData = null;

  function fieldError(key, text) {
    if (!ERR[key]) return;
    ERR[key].textContent = text || ''; ERR[key].hidden = !text;
    if (F[key]) {
      F[key].classList.toggle('is-invalid', !!text);
      F[key].setAttribute('aria-invalid', text ? 'true' : 'false');
    }
  }
  function clearErrors() {
    Object.keys(F).forEach(function (k) { fieldError(k, ''); });
    elFormMsg.hidden = true; elFormMsg.textContent = '';
  }
  function setSaving(on) {
    saving = on; btnSave.disabled = on; btnSave.textContent = on ? 'Menyimpan...' : 'Simpan';
  }
  function showFoto(src) {
    elFotoPrev.innerHTML = src ? '<img alt="" src="' + esc(src) + '">' : icon('user-plus');
    btnFotoClear.hidden = !src;
  }

  function isiDropdownKelas(selectedId) {
    var h = '<option value="">Guru Kelas (Belum ditetapkan kelas)</option>';
    kelasAktifList.forEach(function (k) {
      var id = String(k.id_kelas);
      var dipakaiOrangLain = k.id_guru_wali && (!editing || String(k.id_guru_wali) !== String(editing.id));
      h += '<option value="' + esc(id) + '"' + (dipakaiOrangLain ? ' disabled' : '') + '>Guru Kelas ' + esc(k.nama_kelas) +
        (dipakaiOrangLain ? ' (sudah diisi ' + esc(k.nama_guru_wali || 'wali lain') + ')' : '') + '</option>';
    });
    F.kelas.innerHTML = h;
    F.kelas.value = selectedId ? String(selectedId) : '';
  }

  function isiDropdownMapel(selectedId) {
    var h = '<option value="">Pilih mata pelajaran...</option>';
    if (!mapelGuruList.length) {
      h = '<option value="">Belum ada mapel bertipe Guru Mapel</option>';
    } else {
      mapelGuruList.forEach(function (m) {
        h += '<option value="' + esc(m.id_mapel) + '">Guru ' + esc(m.nama_mapel) + '</option>';
      });
    }
    F.mapel.innerHTML = h;
    F.mapel.value = selectedId ? String(selectedId) : '';
  }

  function isiDropdownJabatanStatis(tipe, currentVal) {
    if (tipe === 'kepala_sekolah') {
      F.jabatan.innerHTML = '<option value="Kepala Sekolah">Kepala Sekolah</option>';
      F.jabatan.value = 'Kepala Sekolah';
      return;
    }
    var list = STAF_JABATAN.slice();
    if (currentVal && list.indexOf(currentVal) === -1) list.unshift(currentVal);
    F.jabatan.innerHTML = list.map(function (j) { return '<option value="' + esc(j) + '">' + esc(j) + '</option>'; }).join('');
    F.jabatan.value = currentVal || list[0];
  }

  function syncTipeUI(currentItem) {
    var t = F.tipe.value;
    wrapKelas.hidden = t !== 'guru_kelas';
    wrapMapel.hidden = t !== 'guru_mapel';
    wrapJabSel.hidden = (t !== 'kepala_sekolah' && t !== 'staf');
    if (t === 'guru_kelas') {
      isiDropdownKelas(currentItem && currentItem.tipe === 'guru_kelas' ? currentItem.idKelasAktif : '');
    } else if (t === 'guru_mapel') {
      isiDropdownMapel(currentItem && currentItem.tipe === 'guru_mapel' ? currentItem.idMapel : '');
    } else {
      isiDropdownJabatanStatis(t, currentItem && currentItem.tipe === t ? currentItem.jabatan : '');
    }
  }

  F.tipe.addEventListener('change', function () {
    clearErrors();
    syncTipeUI(editing);
  });

  function openForm(item) {
    editing = item || null;
    clearErrors();
    $('gr-form-title').textContent = editing ? 'Ubah Guru / Staf' : 'Tambah Guru / Staf';
    $('gr-form-lead').textContent = editing
      ? 'Perbarui data guru dan penugasannya, lalu simpan.'
      : 'Isi data guru dan pilih jenis serta jabatannya. Akun login Guru dibuat sekaligus.';

    F.nama.value = editing ? editing.nama : '';
    F.nip.value = editing ? editing.nip : '';
    F.tipe.value = editing ? editing.tipe : 'guru_kelas';
    syncTipeUI(editing);
    F.email.value = editing ? editing.email : '';
    F.telepon.value = editing ? editing.telepon : '';
    F.username.value = ''; F.password.value = '';
    F.password.type = 'password'; btnPw.textContent = 'Tampilkan'; btnPw.setAttribute('aria-pressed', 'false');
    F.foto.value = ''; fotoState = 'keep'; fotoData = null;
    showFoto(editing ? editing.foto : '');

    elAkun.hidden = !!editing;
    elAkunNote.hidden = !editing;

    setSaving(false);
    dlg.showModal();
    F.nama.focus();
  }

  $('btn-tambah').addEventListener('click', function () { openForm(null); });
  $('gr-cancel').addEventListener('click', function () { if (!saving) dlg.close(); });
  dlg.addEventListener('cancel', function (ev) { if (saving) ev.preventDefault(); });

  btnPw.addEventListener('click', function () {
    var show = F.password.type === 'password';
    F.password.type = show ? 'text' : 'password';
    btnPw.textContent = show ? 'Sembunyikan' : 'Tampilkan';
    btnPw.setAttribute('aria-pressed', String(show));
  });

  F.foto.addEventListener('change', function () {
    fieldError('foto', '');
    var file = F.foto.files && F.foto.files[0];
    if (!file) return;
    if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1) {
      F.foto.value = ''; fieldError('foto', 'Format gambar tidak didukung'); return;
    }
    compress(file).then(function (dataUrl) {
      fotoState = 'new'; fotoData = dataUrl; showFoto(dataUrl);
    }).catch(function () {
      F.foto.value = ''; fieldError('foto', 'Format gambar tidak didukung');
    });
  });
  btnFotoClear.addEventListener('click', function () {
    F.foto.value = ''; fotoState = 'clear'; fotoData = null; fieldError('foto', ''); showFoto('');
  });

  function compress(file) {
    return new Promise(function (resolve, reject) {
      var url = URL.createObjectURL(file);
      var img = new Image();
      img.onload = function () {
        var w = img.naturalWidth, h = img.naturalHeight;
        if (!w || !h) { URL.revokeObjectURL(url); reject(); return; }
        var s = Math.min(1, FOTO_MAX_SIDE / Math.max(w, h));
        var c = document.createElement('canvas');
        c.width = Math.round(w * s); c.height = Math.round(h * s);
        var ctx = c.getContext('2d');
        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
        ctx.drawImage(img, 0, 0, c.width, c.height);
        URL.revokeObjectURL(url);
        resolve(c.toDataURL('image/jpeg', 0.82));
      };
      img.onerror = function () { URL.revokeObjectURL(url); reject(); };
      img.src = url;
    });
  }

  function validate(v) {
    var ok = true, first = null;
    function bad(key, text) { fieldError(key, text); ok = false; if (!first) first = F[key]; }

    if (!v.nama) bad('nama', 'Nama wajib diisi');
    else if (v.nama.length > 100) bad('nama', 'Nama maksimal 100 karakter');
    if (v.nip.length > 20) bad('nip', 'NIP maksimal 20 karakter');
    if (v.tipe === 'guru_mapel' && !v.idMapel) bad('mapel', 'Pilih mata pelajaran yang diampu Guru Mapel');
    if (v.email) {
      if (v.email.length > 100) bad('email', 'Email maksimal 100 karakter');
      else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.email)) bad('email', 'Format email tidak valid');
    }
    if (v.telepon.length > 20) bad('telepon', 'No. telepon maksimal 20 karakter');
    if (!editing) {
      if (!v.username) bad('username', 'Username wajib diisi');
      else if (v.username.length > 50) bad('username', 'Username maksimal 50 karakter');
      if (v.password.length < 8) bad('password', 'Password minimal 8 karakter');
    }
    if (first) first.focus();
    return ok;
  }

  function showServerError(err) {
    var msg = errText(err);
    var map = [['username', /username/i], ['password', /password/i], ['nip', /\bnip\b/i], ['email', /email/i], ['mapel', /mapel|mata pelajaran/i]];
    if (err && (err.status === 409 || err.status === 422)) {
      for (var i = 0; i < map.length; i++) {
        if (map[i][1].test(msg) && !(map[i][0] === 'username' && editing)) {
          fieldError(map[i][0], msg); if (F[map[i][0]]) F[map[i][0]].focus(); return;
        }
      }
    }
    elFormMsg.textContent = msg; elFormMsg.hidden = false;
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (saving) return;
    clearErrors();

    var tipe = F.tipe.value;
    var idMapel = tipe === 'guru_mapel' ? (Number(F.mapel.value) || null) : null;
    var idKelasWali = tipe === 'guru_kelas' ? (Number(F.kelas.value) || null) : null;
    var jabatan = '';
    if (tipe === 'guru_kelas') {
      if (idKelasWali) {
        var optK = F.kelas.options[F.kelas.selectedIndex];
        jabatan = optK ? optK.textContent.replace(/\s*\(.*?\)\s*$/, '').trim() : 'Guru Kelas';
      } else {
        jabatan = 'Guru Kelas';
      }
    } else if (tipe === 'guru_mapel') {
      var optM = F.mapel.options[F.mapel.selectedIndex];
      jabatan = optM && idMapel ? optM.textContent.trim() : 'Guru Mapel';
    } else {
      jabatan = F.jabatan.value || (tipe === 'kepala_sekolah' ? 'Kepala Sekolah' : 'Staf Sekolah');
    }

    var v = {
      nama: F.nama.value.trim(), nip: F.nip.value.trim(), tipe: tipe,
      idMapel: idMapel, idKelasWali: idKelasWali, jabatan: jabatan,
      email: F.email.value.trim(), telepon: F.telepon.value.trim(),
      username: F.username.value.trim(), password: F.password.value
    };
    if (!validate(v)) return;

    var body = {
      nama_guru: v.nama,
      nip: v.nip || null,
      tipe_guru: v.tipe,
      id_mapel: v.idMapel,
      jabatan: v.jabatan || null,
      email: v.email || null,
      no_telepon: v.telepon || null
    };
    if (v.tipe === 'guru_kelas') body.id_kelas_wali = v.idKelasWali;
    if (fotoState === 'clear') body.foto_profil = null;
    if (fotoState === 'new') body.foto_profil = fotoData;
    if (!editing) { body.username = v.username; body.password = v.password; }

    setSaving(true);
    var wasEdit = !!editing;
    (wasEdit ? Api.put(itemUrl(editing.id), body) : Api.post(E.guru, body)).then(function () {
      dlg.close();
      toast(wasEdit ? 'Data guru diperbarui' : 'Guru dan akunnya ditambahkan');
      return load(true);
    }).catch(function (err) {
      if (err && err.status === 401) return;
      showServerError(err);
    }).then(function () { setSaving(false); });
  });

  /* ---------- hapus ---------- */
  var dDlg = $('dlg-hapus'), dTarget = $('dlg-hapus-target'), dMsg = $('dlg-hapus-msg'),
      dOk = $('dlg-hapus-ok'), dCancel = $('dlg-hapus-cancel');
  var deleting = null, delBusy = false;

  function setDelBusy(on) { delBusy = on; dOk.disabled = on; dOk.textContent = on ? 'Menghapus...' : 'Hapus'; }

  function openDelete(item) {
    deleting = item;
    $('dlg-hapus-title').textContent = 'Hapus Guru';
    dTarget.innerHTML = '<strong>' + esc(item.nama) + '</strong>' + (item.jabatan ? ' · ' + esc(item.jabatan) : '');
    dMsg.hidden = true; dMsg.textContent = '';
    dOk.hidden = false; dCancel.textContent = 'Batal';
    setDelBusy(false);
    dDlg.showModal();
    dCancel.focus();
  }

  dCancel.addEventListener('click', function () { if (!delBusy) dDlg.close(); });
  dDlg.addEventListener('cancel', function (ev) { if (delBusy) ev.preventDefault(); });

  dOk.addEventListener('click', function () {
    if (delBusy || !deleting) return;
    setDelBusy(true);
    Api.del(itemUrl(deleting.id)).then(function () {
      dDlg.close();
      toast('Guru dihapus');
      return load(true);
    }).catch(function (err) {
      if (err && err.status === 401) return;
      var msg = errText(err);
      if (err && err.status === 409) {
        dMsg.className = 'notice notice--info';
        dMsg.innerHTML = esc(msg) + '<span class="notice__hint">Guru masih terkait data atau masih menjadi wali kelas. Lepas penetapan wali atau nonaktifkan akun.</span>';
        dOk.hidden = true; dCancel.textContent = 'Tutup';
      } else {
        dMsg.className = 'notice notice--warn';
        dMsg.textContent = msg;
      }
      dMsg.hidden = false;
    }).then(function () { setDelBusy(false); });
  });

  load();
})();
