/* SI-KESA PWA Admin | Master Slot Jam Pelajaran (JP 1..terakhir + Istirahat) */
(function () {
  'use strict';

  var Api = window.SikesaApi;
  var E = window.SIKESA.endpoints;
  if (!Api || !window.SikesaAuth || !window.SikesaAuth.token()) return;

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function icon(n, cls) { return '<svg class="ico ' + (cls || '') + '" aria-hidden="true"><use href="#i-' + n + '"/></svg>'; }
  function toast(t, type) { if (window.SikesaUI) window.SikesaUI.toast(t, type); }

  var elBody = $('sj-body'), elState = $('sj-state');
  var all = [], editing = null, saving = false, deleting = null, delBusy = false;

  function byId(id) {
    for (var i = 0; i < all.length; i++) if (String(all[i].id_slot) === String(id)) return all[i];
    return null;
  }

  function showState(html) { elState.innerHTML = html; elState.hidden = !html; }

  function render(state, errMsg) {
    if (state === 'loading') {
      elBody.innerHTML = '<tr class="is-skeleton"><td colspan="6"><span class="skeleton skeleton--row"></span></td></tr>' +
        '<tr class="is-skeleton"><td colspan="6"><span class="skeleton skeleton--row"></span></td></tr>';
      showState('');
      return;
    }
    if (state === 'error') {
      elBody.innerHTML = '';
      showState('<strong>Data gagal dimuat</strong>' + esc(errMsg || 'Terjadi gangguan, coba lagi') +
        '<br><button type="button" class="btn btn--outline" data-act="retry">' + icon('refresh', 'ico--sm') + ' Coba lagi</button>');
      return;
    }
    if (!all.length) {
      elBody.innerHTML = '';
      showState('<strong>Belum ada slot jam</strong>Klik Tambah Slot Jam untuk mengatur JP 1 s.d. terakhir dan istirahat.');
      return;
    }
    showState('');
    elBody.innerHTML = all.map(function (r) {
      var jenisBadge = r.jenis === 'istirahat'
        ? '<span class="badge" style="background:#fef3c7;color:#92400e">Istirahat</span>'
        : '<span class="badge" style="background:#e8f0fe;color:#1d4ed8">Pelajaran</span>';
      var statusBadge = r.aktif
        ? '<span class="badge badge--aktif">Aktif</span>'
        : '<span class="badge badge--nonaktif">Nonaktif</span>';
      var rowStyle = r.jenis === 'istirahat' ? ' style="background:#fffdf4"' : '';
      return '<tr' + rowStyle + '>' +
        '<td><strong>' + esc(r.urutan) + '</strong></td>' +
        '<td><strong>' + esc(r.nama_slot) + '</strong></td>' +
        '<td>' + jenisBadge + '</td>' +
        '<td style="font-variant-numeric:tabular-nums">' + esc(r.jam_mulai) + ' – ' + esc(r.jam_selesai) + '</td>' +
        '<td>' + statusBadge + '</td>' +
        '<td><div class="row-actions">' +
          '<button type="button" class="icon-act" data-act="edit" data-id="' + esc(r.id_slot) + '" title="Ubah">' + icon('pencil', 'ico--sm') + '</button>' +
          '<button type="button" class="icon-act icon-act--danger" data-act="del" data-id="' + esc(r.id_slot) + '" title="Hapus">' + icon('trash', 'ico--sm') + '</button>' +
        '</div></td></tr>';
    }).join('');
  }

  function load(silent) {
    if (!silent) render('loading');
    return Api.get(E.slotJam).then(function (res) {
      all = (res && res.data && res.data.items) || [];
      render('ok');
    }).catch(function (err) {
      if (err && err.status === 401) return;
      render('error', err && err.message);
    });
  }

  var dlg = $('dlg-slot'), form = $('form-slot'), btnSave = $('sj-save'), elMsg = $('sj-form-msg');
  var F = { urutan: $('sj-urutan'), jenis: $('sj-jenis'), nama: $('sj-nama'), mulai: $('sj-mulai'), selesai: $('sj-selesai'), aktif: $('sj-aktif') };

  function clearErr() {
    ['urutan', 'nama', 'mulai', 'selesai'].forEach(function (k) {
      var e = $('sj-' + k + '-err');
      if (e) { e.hidden = true; e.textContent = ''; }
      if (F[k]) F[k].classList.remove('is-invalid');
    });
    elMsg.hidden = true; elMsg.textContent = '';
  }

  function openForm(item) {
    editing = item || null;
    clearErr();
    $('sj-form-title').textContent = editing ? 'Ubah Slot Jam' : 'Tambah Slot Jam';
    var nextUrutan = all.length ? (Math.max.apply(null, all.map(function (x) { return Number(x.urutan) || 0; })) + 1) : 1;
    var lastEnd = all.length ? all[all.length - 1].jam_selesai : '07:00';
    F.urutan.value = editing ? editing.urutan : nextUrutan;
    F.jenis.value = editing ? editing.jenis : 'pelajaran';
    F.nama.value = editing ? editing.nama_slot : '';
    F.mulai.value = editing ? editing.jam_mulai : lastEnd;
    F.selesai.value = editing ? editing.jam_selesai : '';
    F.aktif.checked = editing ? !!editing.aktif : true;
    saving = false; btnSave.disabled = false; btnSave.textContent = 'Simpan';
    dlg.showModal();
    F.nama.focus();
  }

  $('btn-tambah').addEventListener('click', function () { openForm(null); });
  $('sj-cancel').addEventListener('click', function () { if (!saving) dlg.close(); });
  $('sj-reset').addEventListener('click', function () { load(); });

  elState.addEventListener('click', function (ev) {
    if (ev.target.closest('[data-act="retry"]')) load();
  });
  elBody.addEventListener('click', function (ev) {
    var b = ev.target.closest('button[data-act]');
    if (!b) return;
    var item = byId(b.getAttribute('data-id'));
    if (!item) return;
    if (b.getAttribute('data-act') === 'edit') openForm(item);
    else openDelete(item);
  });

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (saving) return;
    clearErr();

    var body = {
      urutan: Number(F.urutan.value),
      jenis: F.jenis.value,
      nama_slot: F.nama.value.trim(),
      jam_mulai: F.mulai.value,
      jam_selesai: F.selesai.value,
      aktif: F.aktif.checked
    };
    var ok = true;
    if (!body.urutan || body.urutan < 1 || body.urutan > 30) { $('sj-urutan-err').textContent = 'Urutan 1–30 wajib diisi'; $('sj-urutan-err').hidden = false; ok = false; }
    if (!body.nama_slot) { $('sj-nama-err').textContent = 'Nama slot wajib diisi'; $('sj-nama-err').hidden = false; ok = false; }
    if (!body.jam_mulai) { $('sj-mulai-err').textContent = 'Jam mulai wajib diisi'; $('sj-mulai-err').hidden = false; ok = false; }
    if (!body.jam_selesai) { $('sj-selesai-err').textContent = 'Jam selesai wajib diisi'; $('sj-selesai-err').hidden = false; ok = false; }
    else if (body.jam_mulai && body.jam_selesai <= body.jam_mulai) { $('sj-selesai-err').textContent = 'Jam selesai harus lebih besar dari jam mulai'; $('sj-selesai-err').hidden = false; ok = false; }
    if (!ok) return;

    saving = true; btnSave.disabled = true; btnSave.textContent = 'Menyimpan...';
    var wasEdit = !!editing;
    (wasEdit ? Api.put(E.slotJam + '/' + editing.id_slot, body) : Api.post(E.slotJam, body)).then(function () {
      dlg.close();
      toast(wasEdit ? 'Slot jam diperbarui' : 'Slot jam ditambahkan');
      return load(true);
    }).catch(function (err) {
      if (err && err.status === 401) return;
      elMsg.textContent = (err && err.message) || 'Terjadi gangguan, coba lagi';
      elMsg.hidden = false;
    }).then(function () {
      saving = false; btnSave.disabled = false; btnSave.textContent = 'Simpan';
    });
  });

  var dDlg = $('dlg-hapus'), dTarget = $('dlg-hapus-target'), dMsg = $('dlg-hapus-msg'),
      dOk = $('dlg-hapus-ok'), dCancel = $('dlg-hapus-cancel');

  function openDelete(item) {
    deleting = item;
    $('dlg-hapus-title').textContent = 'Hapus Slot Jam';
    dTarget.innerHTML = '<strong>' + esc(item.nama_slot) + '</strong> (' + esc(item.jam_mulai) + '–' + esc(item.jam_selesai) + ')';
    dMsg.hidden = true; dMsg.textContent = '';
    dOk.hidden = false; dCancel.textContent = 'Batal';
    delBusy = false; dOk.disabled = false; dOk.textContent = 'Hapus';
    dDlg.showModal();
  }
  dCancel.addEventListener('click', function () { if (!delBusy) dDlg.close(); });
  dOk.addEventListener('click', function () {
    if (delBusy || !deleting) return;
    delBusy = true; dOk.disabled = true; dOk.textContent = 'Menghapus...';
    Api.del(E.slotJam + '/' + deleting.id_slot).then(function () {
      dDlg.close();
      toast('Slot jam dihapus');
      return load(true);
    }).catch(function (err) {
      if (err && err.status === 401) return;
      dMsg.className = 'notice ' + (err && err.status === 409 ? 'notice--info' : 'notice--warn');
      dMsg.textContent = (err && err.message) || 'Gagal menghapus slot jam.';
      if (err && err.status === 409) { dOk.hidden = true; dCancel.textContent = 'Tutup'; }
      dMsg.hidden = false;
    }).then(function () {
      delBusy = false; dOk.disabled = false; dOk.textContent = 'Hapus';
    });
  });

  load();
})();
