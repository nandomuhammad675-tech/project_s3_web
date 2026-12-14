/* SI-KESA PWA Admin | Jadwal Pelajaran Matrix (Hari x Slot JP & Istirahat) */
(function () {
  'use strict';

  var Api = window.SikesaApi;
  var E = window.SIKESA.endpoints;
  if (!Api || !window.SikesaAuth || !window.SikesaAuth.token()) return;

  var HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
  var HARI_LABEL = { senin: 'Senin', selasa: 'Selasa', rabu: 'Rabu', kamis: 'Kamis', jumat: 'Jumat', sabtu: 'Sabtu' };

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function toList(res) {
    var d = res && res.data;
    if (Array.isArray(d)) return d;
    if (d && Array.isArray(d.items)) return d.items;
    return [];
  }
  function toast(t, type) { if (window.SikesaUI) window.SikesaUI.toast(t, type); }

  var st = {
    mode: 'kelas', // 'kelas' | 'guru'
    tahunList: [],
    kelasList: [],
    mapelList: [],
    guruMapelList: [],
    slots: [],
    jadwal: [],
    idTahun: '',
    semester: 'ganjil',
    idKelas: '',
    idGuru: '',
    selTarget: null,
    saving: false
  };

  var elTahun = $('jd-tahun'), elSem = $('jd-semester'), elKelas = $('jd-kelas'), elGuru = $('jd-guru');
  var elWrapKelas = $('jd-wrap-kelas'), elWrapGuru = $('jd-wrap-guru');
  var elBody = $('jd-body'), elState = $('jd-state'), elInfo = $('jd-info-bar');

  function setMode(m) {
    st.mode = m;
    $('jd-mode-kelas').className = 'btn btn--sm ' + (m === 'kelas' ? 'btn--primary' : 'btn--soft');
    $('jd-mode-guru').className = 'btn btn--sm ' + (m === 'guru' ? 'btn--primary' : 'btn--soft');
    elWrapKelas.hidden = m !== 'kelas';
    elWrapGuru.hidden = m !== 'guru';
    muatJadwal();
  }

  function showState(html) { elState.innerHTML = html; elState.hidden = !html; }

  function kelasAktifObj() {
    for (var i = 0; i < st.kelasList.length; i++) if (String(st.kelasList[i].id_kelas) === String(st.idKelas)) return st.kelasList[i];
    return null;
  }

  function renderSemesterOptions() {
    var ta = st.tahunList.find(function (t) { return String(t.id_tahun_ajaran) === String(st.idTahun); });
    var semAktif = ta && (ta.status_aktif === true || ta.status_aktif === 1 || String(ta.status_aktif) === '1') ? ta.semester_aktif : null;
    elSem.innerHTML =
      '<option value="ganjil">Semester Ganjil' + (semAktif === 'ganjil' ? ' (Berjalan)' : '') + '</option>' +
      '<option value="genap">Semester Genap' + (semAktif === 'genap' ? ' (Berjalan)' : '') + '</option>';
    elSem.value = st.semester;
  }

  function muatKelas() {
    if (!st.idTahun) { st.kelasList = []; elKelas.innerHTML = '<option value="">Belum ada kelas</option>'; return Promise.resolve(); }
    return Api.get(E.kelas, { id_tahun_ajaran: st.idTahun, per_page: 100 }).then(function (res) {
      st.kelasList = toList(res).sort(function (a, b) {
        return (Number(a.tingkat_kelas) - Number(b.tingkat_kelas)) || String(a.nama_kelas).localeCompare(String(b.nama_kelas), 'id');
      });
      if (!st.kelasList.length) {
        elKelas.innerHTML = '<option value="">Belum ada kelas</option>';
        st.idKelas = '';
        return;
      }
      elKelas.innerHTML = st.kelasList.map(function (k) {
        return '<option value="' + esc(k.id_kelas) + '">Kelas ' + esc(k.nama_kelas) + (k.nama_guru_wali ? ' — ' + esc(k.nama_guru_wali) : '') + '</option>';
      }).join('');
      if (!st.kelasList.some(function (k) { return String(k.id_kelas) === String(st.idKelas); })) {
        st.idKelas = String(st.kelasList[0].id_kelas);
      }
      elKelas.value = st.idKelas;
    });
  }

  function muatJadwal() {
    elBody.innerHTML = '<tr class="is-skeleton"><td colspan="7"><span class="skeleton skeleton--row"></span></td></tr>' +
      '<tr class="is-skeleton"><td colspan="7"><span class="skeleton skeleton--row"></span></td></tr>';
    showState('');

    if (!st.idTahun) { elBody.innerHTML = ''; showState('<strong>Belum ada tahun ajaran</strong>Buat tahun ajaran terlebih dahulu.'); return; }
    if (st.mode === 'kelas' && !st.idKelas) { elBody.innerHTML = ''; elInfo.hidden = true; showState('<strong>Belum ada kelas</strong>Tambahkan kelas pada tahun ajaran ini terlebih dahulu.'); return; }
    if (st.mode === 'guru' && !st.idGuru) { elBody.innerHTML = ''; elInfo.hidden = true; showState('<strong>Belum ada Guru Mapel</strong>Tambahkan guru bertipe Guru Mapel terlebih dahulu.'); return; }

    var q = { id_tahun_ajaran: st.idTahun, semester: st.semester, per_page: 300 };
    if (st.mode === 'kelas') q.id_kelas = st.idKelas;
    else q.id_guru = st.idGuru;

    Api.get(E.jadwal, q).then(function (res) {
      var d = (res && res.data) || {};
      st.jadwal = d.items || [];
      st.slots = d.slots || [];
      renderMatrix();
    }).catch(function (err) {
      if (err && err.status === 401) return;
      elBody.innerHTML = '';
      showState('<strong>Jadwal gagal dimuat</strong>' + esc((err && err.message) || 'Terjadi gangguan.'));
    });
  }

  function renderMatrix() {
    if (!st.slots.length) {
      elBody.innerHTML = '';
      showState('<strong>Master slot jam masih kosong</strong>Buka menu <em>Jam Pelajaran (JP)</em> untuk menambahkan JP 1 s.d. terakhir dan istirahat.');
      return;
    }

    if (st.mode === 'kelas') {
      var k = kelasAktifObj();
      elInfo.innerHTML = 'Klik kotak hari &times; JP untuk mengisi atau mengubah mata pelajaran. <strong>Kelas ' + esc(k ? k.nama_kelas : '-') +
        '</strong> &middot; Wali Kelas: <strong>' + esc((k && k.nama_guru_wali) || 'Belum ditetapkan') + '</strong>';
      elInfo.hidden = false;
    } else {
      var g = st.guruMapelList.find(function (x) { return String(x.id_guru) === String(st.idGuru); });
      elInfo.innerHTML = 'Jadwal mengajar mingguan <strong>' + esc(g ? g.nama_guru : '-') + '</strong> (' + esc((g && g.nama_mapel) || 'Guru Mapel') + ') lintas semua kelas.';
      elInfo.hidden = false;
    }

    // Peta hari|id_slot -> array item (1 item pada mode kelas; bisa 1 item di kelas tertentu pada mode guru)
    var peta = {};
    st.jadwal.forEach(function (j) {
      var key = j.hari + '|' + (j.id_slot || j.jam_mulai.slice(0, 5));
      peta[key] = j;
    });

    elBody.innerHTML = st.slots.map(function (s) {
      if (s.jenis === 'istirahat') {
        return '<tr style="background:#fdf6e3">' +
          '<td style="font-weight:700;color:#92400e"><div>' + esc(s.nama_slot) + '</div><small style="font-weight:500">' + esc(s.jam_mulai) + '–' + esc(s.jam_selesai) + '</small></td>' +
          '<td colspan="6" style="text-align:center;font-weight:600;color:#92400e;letter-spacing:.03em">' + esc(s.nama_slot) + ' (' + esc(s.jam_mulai) + ' – ' + esc(s.jam_selesai) + ')</td>' +
          '</tr>';
      }

      var cells = HARI.map(function (h) {
        var j = peta[h + '|' + s.id_slot] || peta[h + '|' + s.jam_mulai];
        if (st.mode === 'guru') {
          if (!j) return '<td style="color:#cbd5e1;text-align:center">—</td>';
          return '<td style="background:#f4f7ee">' +
            '<div style="font-weight:700;color:#365314;font-size:13px">Kelas ' + esc(j.nama_kelas) + '</div>' +
            '<div style="font-size:12px;color:#4b5563">' + esc(j.nama_mapel) + '</div>' +
            (j.keterangan ? '<div style="font-size:11px;color:#6b7280">' + esc(j.keterangan) + '</div>' : '') +
            '</td>';
        }
        if (!j) {
          return '<td style="padding:6px"><button type="button" data-sel="' + h + '|' + s.id_slot + '" style="width:100%;min-height:54px;border:1px dashed #d1d5db;border-radius:8px;background:#fff;color:#9ca3af;font-size:12px;cursor:pointer">+ Isi</button></td>';
        }
        var isGm = j.jenis_pengampu === 'guru_mapel';
        var bg = isGm ? '#fffbeb' : '#f4f7ee';
        var bd = isGm ? '#fcd34d' : '#cfe0b4';
        var tag = isGm
          ? '<span style="display:inline-block;margin-top:3px;padding:1px 6px;border-radius:4px;font-size:10px;font-weight:600;background:#fef3c7;color:#92400e">' + esc(j.nama_guru || 'Guru Mapel') + '</span>'
          : '<span style="display:inline-block;margin-top:3px;font-size:11px;color:#6b7280">' + esc(j.nama_guru || 'Wali Kelas') + '</span>';
        return '<td style="padding:6px"><button type="button" data-sel="' + h + '|' + s.id_slot + '" style="width:100%;min-height:54px;text-align:left;padding:8px;border:1px solid ' + bd + ';border-radius:8px;background:' + bg + ';cursor:pointer">' +
          '<div style="font-weight:700;font-size:12.5px;color:#1f2937;line-height:1.25">' + esc(j.nama_mapel) + '</div>' + tag +
          (j.keterangan ? '<div style="font-size:11px;color:#6b7280;margin-top:2px">' + esc(j.keterangan) + '</div>' : '') +
          '</button></td>';
      }).join('');

      return '<tr>' +
        '<td><div style="font-weight:700;color:var(--olive-800,#455a2d)">' + esc(s.nama_slot) + '</div><small style="color:var(--ink-3)">' + esc(s.jam_mulai) + '–' + esc(s.jam_selesai) + '</small></td>' +
        cells + '</tr>';
    }).join('');
  }

  /* ---------- Modal edit 1 sel ---------- */
  var dlg = $('dlg-sel'), form = $('form-sel');
  var elMapel = $('sel-mapel'), elSelGuru = $('sel-guru'), elWrapSelGuru = $('sel-wrap-guru'),
      elKet = $('sel-ket'), elMsg = $('sel-msg'), btnKosong = $('sel-kosongkan'), btnSave = $('sel-save');

  function syncGuruDropdown(idMapel, selectedGuru) {
    var m = st.mapelList.find(function (x) { return String(x.id_mapel) === String(idMapel); });
    if (!m || m.jenis_pengampu !== 'guru_mapel') {
      elWrapSelGuru.hidden = true;
      elSelGuru.innerHTML = '';
      return;
    }
    var kandidat = st.guruMapelList.filter(function (g) { return String(g.id_mapel) === String(m.id_mapel) && g.status_akun === 'aktif'; });
    elWrapSelGuru.hidden = false;
    if (!kandidat.length) {
      elSelGuru.innerHTML = '<option value="">(Belum ada Guru Mapel aktif untuk mapel ini)</option>';
      return;
    }
    elSelGuru.innerHTML = kandidat.map(function (g) {
      return '<option value="' + esc(g.id_guru) + '">' + esc(g.nama_guru) + '</option>';
    }).join('');
    if (selectedGuru && kandidat.some(function (g) { return String(g.id_guru) === String(selectedGuru); })) {
      elSelGuru.value = String(selectedGuru);
    }
  }

  elMapel.addEventListener('change', function () { syncGuruDropdown(elMapel.value, null); });

  function bukaSel(hari, idSlot) {
    var k = kelasAktifObj();
    var slot = st.slots.find(function (x) { return String(x.id_slot) === String(idSlot); });
    if (!k || !slot) return;
    var existing = st.jadwal.find(function (j) { return j.hari === hari && String(j.id_slot) === String(idSlot); }) || null;
    st.selTarget = { hari: hari, slot: slot, existing: existing };

    $('sel-title').textContent = (existing ? 'Ubah' : 'Isi') + ' Jadwal — ' + HARI_LABEL[hari] + ', ' + slot.nama_slot;
    $('sel-sub').textContent = 'Kelas ' + k.nama_kelas + ' · ' + slot.jam_mulai + '–' + slot.jam_selesai + ' · Semester ' + (st.semester === 'genap' ? 'Genap' : 'Ganjil');

    // Filter mapel yang berlaku untuk tingkat kelas ini
    var cocok = st.mapelList.filter(function (m) {
      var tb = Array.isArray(m.tingkat_berlaku) ? m.tingkat_berlaku : [1, 2, 3, 4, 5, 6];
      return tb.indexOf(Number(k.tingkat_kelas)) > -1;
    });
    elMapel.innerHTML = '<option value="">— Kosongkan slot ini —</option>' + cocok.map(function (m) {
      var tag = m.jenis_pengampu === 'guru_mapel' ? ' [Guru Mapel]' : ' [Guru Kelas]';
      return '<option value="' + esc(m.id_mapel) + '">' + esc(m.nama_mapel) + tag + '</option>';
    }).join('');
    elMapel.value = existing ? String(existing.id_mapel) : '';
    syncGuruDropdown(elMapel.value, existing ? existing.id_guru : null);
    elKet.value = existing && existing.keterangan ? existing.keterangan : '';
    btnKosong.hidden = !existing;
    elMsg.hidden = true; elMsg.textContent = '';
    st.saving = false; btnSave.disabled = false; btnSave.textContent = 'Simpan';
    dlg.showModal();
    elMapel.focus();
  }

  function kirimSel(idMapel) {
    if (st.saving || !st.selTarget) return;
    st.saving = true; btnSave.disabled = true; btnKosong.disabled = true; btnSave.textContent = 'Menyimpan...';
    elMsg.hidden = true;
    var body = {
      id_kelas: Number(st.idKelas),
      semester: st.semester,
      hari: st.selTarget.hari,
      id_slot: Number(st.selTarget.slot.id_slot),
      id_mapel: idMapel ? Number(idMapel) : null,
      id_guru: (!elWrapSelGuru.hidden && elSelGuru.value) ? Number(elSelGuru.value) : null,
      keterangan: elKet.value.trim() || null
    };
    Api.put(E.jadwal + '/sel', body).then(function () {
      dlg.close();
      toast(idMapel ? 'Jadwal disimpan' : 'Slot jadwal dikosongkan');
      muatJadwal();
    }).catch(function (err) {
      if (err && err.status === 401) return;
      elMsg.textContent = (err && err.message) || 'Gagal menyimpan jadwal.';
      elMsg.hidden = false;
    }).then(function () {
      st.saving = false; btnSave.disabled = false; btnKosong.disabled = false; btnSave.textContent = 'Simpan';
    });
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    kirimSel(elMapel.value);
  });
  btnKosong.addEventListener('click', function () { kirimSel(null); });
  $('sel-cancel').addEventListener('click', function () { if (!st.saving) dlg.close(); });

  elBody.addEventListener('click', function (ev) {
    var b = ev.target.closest('button[data-sel]');
    if (!b || st.mode !== 'kelas') return;
    var p = b.getAttribute('data-sel').split('|');
    bukaSel(p[0], p[1]);
  });

  $('jd-mode-kelas').addEventListener('click', function () { setMode('kelas'); });
  $('jd-mode-guru').addEventListener('click', function () { setMode('guru'); });
  elTahun.addEventListener('change', function () {
    st.idTahun = elTahun.value;
    renderSemesterOptions();
    muatKelas().then(muatJadwal);
  });
  elSem.addEventListener('change', function () { st.semester = elSem.value; muatJadwal(); });
  elKelas.addEventListener('change', function () { st.idKelas = elKelas.value; muatJadwal(); });
  elGuru.addEventListener('change', function () { st.idGuru = elGuru.value; muatJadwal(); });
  $('jd-refresh').addEventListener('click', muatJadwal);

  /* ---------- Init ---------- */
  Promise.all([
    Api.get(E.tahunAjaran).then(toList),
    Api.get(E.mapel, { per_page: 200 }).then(toList),
    Api.get(E.guru, { per_page: 200, tipe: 'guru_mapel' }).then(toList)
  ]).then(function (r) {
    st.tahunList = r[0] || [];
    st.mapelList = r[1] || [];
    st.guruMapelList = r[2] || [];

    var aktif = st.tahunList.find(function (t) { return t.status_aktif === true || t.status_aktif === 1 || String(t.status_aktif) === '1'; }) || st.tahunList[0];
    elTahun.innerHTML = st.tahunList.map(function (t) {
      var isA = t.status_aktif === true || t.status_aktif === 1 || String(t.status_aktif) === '1';
      return '<option value="' + esc(t.id_tahun_ajaran) + '">' + esc(t.nama_tahun) + (isA ? ' (Aktif)' : '') + '</option>';
    }).join('');
    if (aktif) {
      st.idTahun = String(aktif.id_tahun_ajaran);
      st.semester = aktif.semester_aktif || 'ganjil';
      elTahun.value = st.idTahun;
    }
    renderSemesterOptions();

    elGuru.innerHTML = st.guruMapelList.length
      ? st.guruMapelList.map(function (g) { return '<option value="' + esc(g.id_guru) + '">' + esc(g.nama_guru) + (g.nama_mapel ? ' (' + esc(g.nama_mapel) + ')' : '') + '</option>'; }).join('')
      : '<option value="">Belum ada Guru Mapel</option>';
    if (st.guruMapelList.length) st.idGuru = String(st.guruMapelList[0].id_guru);

    return muatKelas().then(muatJadwal);
  }).catch(function (err) {
    if (err && err.status === 401) return;
    elBody.innerHTML = '';
    showState('<strong>Gagal memuat referensi</strong>' + esc((err && err.message) || 'Terjadi gangguan.'));
  });
})();
