/* SI-KESA PWA Guru | halaman Jadwal Pelajaran (READ-ONLY; mendukung Wali Kelas & Guru Mapel + Slot JP & Istirahat) */
(function () {
  'use strict';
  var S = window.SIKESA, J = S.jadwal || {}, U = S.ui;
  var $ = function (id) { return document.getElementById(id); };
  var HARI = J.HARI || ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
  var NAMA_HARI = { senin: 'Senin', selasa: 'Selasa', rabu: 'Rabu', kamis: 'Kamis', jumat: 'Jumat', sabtu: 'Sabtu' };
  var HARI_KEYS = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
  var HARI_INI = HARI_KEYS[new Date().getDay()];

  var st = { semester: 'ganjil', semAktif: 'ganjil', tipeGuru: 'guru_kelas', items: [], slots: [] };

  function tab() {
    ['ganjil', 'genap'].forEach(function (s) {
      var b = $('tab' + U.cap(s));
      if (!b) return;
      b.textContent = U.cap(s) + (s === st.semAktif ? ' (Berjalan)' : '');
      b.className = 'pb-2.5 text-[13px] transition-colors border-b-2 ' +
        (s === st.semester ? 'border-[#eba048] text-[#eba048] font-bold' : 'border-transparent text-gray-500 hover:text-gray-800 font-semibold');
    });
  }

  function formatJam(t) {
    return String(t || '').slice(0, 5);
  }

  /* Tampilan matriks: baris = JP & istirahat, kolom = Senin-Sabtu (sama seperti jadwal di PWA Admin). */
  function slotTurunan(items) {
    var seen = {}, out = [];
    (items || []).forEach(function (j) {
      var k = formatJam(j.jam_mulai);
      if (seen[k]) return;
      seen[k] = true;
      out.push({ id_slot: j.id_slot, nama_slot: j.nama_slot || 'JP', jenis: 'pelajaran', jam_mulai: j.jam_mulai, jam_selesai: j.jam_selesai });
    });
    out.sort(function (x, y) { return x.jam_mulai < y.jam_mulai ? -1 : x.jam_mulai > y.jam_mulai ? 1 : 0; });
    return out;
  }

  function selJadwal(j) {
    if (!j) return '<td style="padding:6px;text-align:center;color:#cbd5e1;font-size:13px;vertical-align:middle">—</td>';
    var isGm = j.jenis_pengampu === 'guru_mapel';
    if (st.tipeGuru === 'guru_mapel') {
      return '<td style="padding:6px"><div style="min-height:54px;padding:8px;border:1px solid #cfe0b4;border-radius:8px;background:#f4f7ee">' +
        '<div style="font-weight:700;font-size:12.5px;color:#365314;line-height:1.25">Kelas ' + U.esc(j.nama_kelas) + '</div>' +
        '<div style="font-size:12px;color:#4b5563;margin-top:2px">' + U.esc(j.nama_mapel) + '</div>' +
        (j.keterangan ? '<div style="font-size:11px;color:#6b7280;margin-top:2px">' + U.esc(j.keterangan) + '</div>' : '') +
        '</div></td>';
    }
    var bg = isGm ? '#fffbeb' : '#f4f7ee', bd = isGm ? '#fcd34d' : '#cfe0b4';
    var tag = isGm
      ? '<span style="display:inline-block;margin-top:3px;padding:1px 6px;border-radius:4px;font-size:10px;font-weight:600;background:#fef3c7;color:#92400e">' + U.esc(j.nama_guru || 'Guru Mapel') + '</span>'
      : '<div style="margin-top:3px;font-size:11px;color:#6b7280">' + U.esc(j.nama_guru || 'Wali Kelas') + '</div>';
    return '<td style="padding:6px"><div style="min-height:54px;padding:8px;border:1px solid ' + bd + ';border-radius:8px;background:' + bg + '">' +
      '<div style="font-weight:700;font-size:12.5px;color:#1f2937;line-height:1.25">' + U.esc(j.nama_mapel) + '</div>' + tag +
      (j.keterangan ? '<div style="font-size:11px;color:#6b7280;margin-top:2px">' + U.esc(j.keterangan) + '</div>' : '') +
      '</div></td>';
  }

  function render() {
    var grid = $('gridJadwal');
    if (!grid) return;
    var slots = (st.slots || []).slice();
    if (!slots.length) slots = slotTurunan(st.items);
    if (!slots.length) {
      grid.innerHTML = '<div class="bg-white rounded-xl border border-gray-100 p-8 text-center text-sm text-gray-400">' +
        '<i class="ph ph-calendar-x text-2xl block mb-2"></i>Belum ada jadwal pelajaran pada semester ini.</div>';
      return;
    }

    var peta = {};
    (st.items || []).forEach(function (j) {
      if (j.id_slot != null) peta[j.hari + '|s' + j.id_slot] = j;
      peta[j.hari + '|' + formatJam(j.jam_mulai)] = j;
    });

    var thHari = HARI.map(function (h) {
      var ini = (h === HARI_INI);
      return '<th style="padding:12px 8px;text-align:left;font-size:12px;letter-spacing:.06em;text-transform:uppercase;' +
        (ini ? 'background:#455a2d;color:#fff' : 'color:#4b5563') + '">' + NAMA_HARI[h] + (ini ? ' · Hari ini' : '') + '</th>';
    }).join('');

    var rows = slots.map(function (s) {
      var jam = U.esc(formatJam(s.jam_mulai)) + '–' + U.esc(formatJam(s.jam_selesai));
      if (s.jenis === 'istirahat') {
        return '<tr style="background:#fdf6e3">' +
          '<td style="padding:12px;font-weight:700;color:#92400e"><div>' + U.esc(s.nama_slot) + '</div><small style="font-weight:500">' + jam + '</small></td>' +
          '<td colspan="6" style="text-align:center;font-weight:600;color:#92400e;letter-spacing:.03em">' + U.esc(s.nama_slot) + ' (' + jam + ')</td></tr>';
      }
      var cells = HARI.map(function (h) {
        var j = (s.id_slot != null && peta[h + '|s' + s.id_slot]) || peta[h + '|' + formatJam(s.jam_mulai)] || null;
        return selJadwal(j);
      }).join('');
      return '<tr style="border-top:1px solid #f1f1ea">' +
        '<td style="padding:12px;white-space:nowrap"><div style="font-weight:700;color:#455a2d">' + U.esc(s.nama_slot) + '</div>' +
        '<small style="color:#6b7280">' + jam + '</small></td>' + cells + '</tr>';
    }).join('');

    grid.innerHTML = '<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-x-auto">' +
      '<table style="width:100%;min-width:900px;border-collapse:collapse">' +
      '<thead><tr style="background:#f7f6f0"><th style="padding:12px;text-align:left;font-size:12px;letter-spacing:.06em;color:#4b5563;width:110px">JAM / JP</th>' + thHari + '</tr></thead>' +
      '<tbody>' + rows + '</tbody></table></div>';
  }

  function tampilError(err) {
    var grid = $('gridJadwal');
    if (!grid) return;
    grid.innerHTML = '<div class="col-span-full bg-red-50 border border-red-200 text-red-700 rounded-xl p-5 text-sm flex items-center justify-between gap-3 flex-wrap">' +
      '<span>' + U.esc(U.pesanGalat(err)) + '</span>' +
      '<button type="button" id="btnRetryJadwal" class="px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs font-bold">Coba Lagi</button>' +
    '</div>';
    var btn = $('btnRetryJadwal');
    if (btn) btn.addEventListener('click', muat);
  }

  function ambilJadwal(semester) {
    if (typeof J.daftarPenuh === 'function') {
      return J.daftarPenuh({ semester: semester });
    }
    return S.api.get('/api/guru/jadwal', { semester: semester, per_page: 200 }).then(function (d) {
      return { items: (d && d.items) || [], slots: (d && d.slots) || [] };
    });
  }

  function muat() {
    tab();
    var grid = $('gridJadwal');
    if (grid) grid.innerHTML = '<div class="skel h-32"></div><div class="skel h-32"></div>';
    return ambilJadwal(st.semester).then(function (d) {
      st.items = (d && d.items) || [];
      st.slots = (d && d.slots) || [];
      render();
    }, tampilError);
  }

  $('tabGanjil').addEventListener('click', function () { st.semester = 'ganjil'; muat(); });
  $('tabGenap').addEventListener('click', function () { st.semester = 'genap'; muat(); });

  S.me.then(function (me) {
    if (!me || !me.tahun_ajaran) return;
    st.tipeGuru = (me.guru && me.guru.tipe_guru) || 'guru_kelas';
    if (st.tipeGuru === 'guru_kelas' && !me.kelas) return;
    if (st.tipeGuru === 'guru_mapel' && !me.mapel) return;
    if (st.tipeGuru === 'guru_mapel') {
      $('jdSubJudul').textContent = 'Jadwal mengajar mingguan Anda (' + me.mapel.nama_mapel + ') di seluruh kelas yang Anda ampu.';
    }
    st.semAktif = me.tahun_ajaran.semester_aktif || me.tahun_ajaran.semester || 'ganjil';
    st.semester = st.semAktif;
    return muat();
  }).catch(tampilError);
})();
