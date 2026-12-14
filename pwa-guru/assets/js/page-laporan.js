/* SI-KESA PWA Guru | halaman Laporan (pratinjau JSON + unduh Excel; mendukung Wali Kelas & Guru Mapel) */
(function () {
  'use strict';
  var S = window.SIKESA, L = S.laporan, U = S.ui;
  var $ = function (id) { return document.getElementById(id); };
  var st = { semester: 'ganjil', semAktif: 'ganjil', tahunAjaran: null, tipeGuru: 'guru_kelas', idMapelGuru: null };

  function pesan(t, jenis) {
    var p = $('lpPesan'); p.hidden = !t; p.textContent = t || '';
    p.className = 'mb-4 rounded-xl px-3 py-2 text-xs font-medium ' + (jenis === 'ok' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700');
  }
  function toggle() {
    document.querySelectorAll('[data-sem]').forEach(function (b) {
      var s = b.getAttribute('data-sem');
      b.textContent = U.cap(s) + (s === st.semAktif ? ' (Berjalan)' : '');
      b.className = 'px-5 py-1 rounded-full text-xs font-bold transition ' +
        (s === st.semester ? 'bg-[#eba048] text-white shadow-sm' : 'text-gray-500 hover:text-[#1f2937]');
    });
  }
  document.querySelectorAll('[data-sem]').forEach(function (b) {
    b.addEventListener('click', function () { st.semester = b.getAttribute('data-sem'); toggle(); $('lpHasil').hidden = true; });
  });

  function tabel(judul, kolom, baris) {
    var th = kolom.map(function (k) { return '<th class="px-3 py-2 text-[10px] font-bold text-gray-500 uppercase text-left">' + U.esc(k[0]) + '</th>'; }).join('');
    var tr = baris.map(function (r) {
      return '<tr class="border-b border-gray-50">' + kolom.map(function (k) { return '<td class="px-3 py-2 text-xs text-gray-700">' + U.esc(k[1](r)) + '</td>'; }).join('') + '</tr>';
    }).join('') || '<tr><td class="px-3 py-3 text-xs text-gray-400" colspan="' + kolom.length + '">Tidak ada data.</td></tr>';
    return '<h4 class="text-sm font-bold text-gray-800 mb-2 mt-2">' + judul + '</h4><table class="w-full mb-5"><thead class="bg-gray-50"><tr>' + th + '</tr></thead><tbody>' + tr + '</tbody></table>';
  }

  function tampil(d) {
    var kelasList = (d && d.kelas) || [];
    var jenis = st.tipeGuru === 'guru_mapel' ? 'nilai' : $('lpJenis').value;
    var h = '<p class="text-xs text-gray-500 mb-4">' + U.esc((d.meta || {}).sekolah) + ' \u00b7 ' + U.esc((d.meta || {}).tahun_ajaran) +
      ' \u00b7 Semester ' + U.esc(U.cap((d.meta || {}).semester)) +
      ((d.meta && d.meta.mapel) ? ' \u00b7 Mapel ' + U.esc(d.meta.mapel) : '') + '</p>';

    if (!kelasList.length) {
      h += '<p class="text-xs text-gray-400">Belum ada data pada pilihan ini.</p>';
    } else {
      kelasList.forEach(function (k) {
        if (st.tipeGuru === 'guru_mapel') {
          h += '<div class="mb-2 text-xs font-bold text-[#455a2d] uppercase tracking-wide">Kelas ' + U.esc(k.nama_kelas) + '</div>';
        }
        if (jenis !== 'nilai') {
          h += tabel('Rekap Absensi', [['No', function (r) { return r.nomor_absen == null ? '-' : r.nomor_absen; }], ['Nama', function (r) { return r.nama_siswa; }],
            ['Hadir', function (r) { return r.hadir; }], ['Sakit', function (r) { return r.sakit; }], ['Izin', function (r) { return r.izin; }], ['Alpa', function (r) { return r.alpa; }]], k.absensi || []);
        }
        if (jenis !== 'absensi') {
          h += tabel('Rekap Nilai', [['Nama', function (r) { return r.nama_siswa; }], ['Mapel', function (r) { return r.nama_mapel; }],
            ['UH', function (r) { var u = r.uh || {}; var ks = Object.keys(u); return ks.length ? ks.map(function (x) { return u[x]; }).join(', ') : '-'; }],
            ['ASTS', function (r) { return r.asts == null ? '-' : r.asts; }], ['ASAS', function (r) { return r.asas == null ? '-' : r.asas; }]], k.nilai || []);
        }
      });
    }
    var el = $('lpHasil'); el.innerHTML = h; el.hidden = false;
  }

  function paramSekarang() {
    var idKelas = st.tipeGuru === 'guru_mapel' ? $('lpKelasSelect').value : '';
    return {
      semester: st.semester,
      tahunAjaran: st.tahunAjaran,
      jenis: st.tipeGuru === 'guru_mapel' ? 'nilai' : $('lpJenis').value,
      idKelas: idKelas || undefined,
      idSiswa: $('lpSiswa').value || undefined,
      idMapel: st.tipeGuru === 'guru_mapel' ? st.idMapelGuru : ($('lpMapel').value || undefined)
    };
  }

  function jalankan(btn, fn) {
    if (!st.tahunAjaran) { pesan('Tahun ajaran aktif belum tersedia.'); return; }
    pesan(''); btn.disabled = true;
    fn().then(null, function (err) { pesan(U.pesanGalat(err)); }).then(function () { btn.disabled = false; });
  }

  $('lpPratinjau').addEventListener('click', function () {
    jalankan(this, function () { return L.preview(paramSekarang()).then(tampil); });
  });
  $('lpUnduh').addEventListener('click', function () {
    jalankan(this, function () {
      return L.unduhDanSimpan(paramSekarang()).then(function (nama) { pesan('Berkas ' + nama + ' diunduh.', 'ok'); });
    });
  });

  $('lpKelasSelect').addEventListener('change', function () {
    var idK = $('lpKelasSelect').value;
    if (!idK) {
      $('lpSiswa').innerHTML = '<option value="">Semua siswa (seluruh kelas)</option>';
      return;
    }
    S.referensi.siswa(Number(idK)).then(function (r) {
      $('lpSiswa').innerHTML = '<option value="">Semua siswa di kelas ini</option>' + (r.items || []).map(function (x) {
        return '<option value="' + x.id_siswa + '">' + U.esc(x.nama_siswa) + '</option>';
      }).join('');
    }).catch(function () {});
  });

  toggle();
  S.me.then(function (me) {
    if (!me) return;
    st.tipeGuru = (me.guru && me.guru.tipe_guru) || 'guru_kelas';
    var ta = me.tahun_ajaran;
    if (ta) {
      st.tahunAjaran = ta.id_tahun_ajaran;
      st.semAktif = ta.semester_aktif || ta.semester || 'ganjil';
      st.semester = st.semAktif;
      $('lpTahun').textContent = ta.nama_tahun + ' \u00b7 Tahun aktif';
      toggle();
    } else {
      $('lpTahun').textContent = 'Belum ada tahun ajaran aktif';
    }

    if (st.tipeGuru === 'guru_mapel' && me.mapel) {
      st.idMapelGuru = me.mapel.id_mapel;
      $('lpDesc').textContent = 'File Excel berisi rekap nilai mata pelajaran ' + me.mapel.nama_mapel + ' (UH, ASTS, ASAS) lintas kelas yang Anda ampu.';
      $('lpKelasStaticWrap').hidden = true;
      $('lpKelasSelectWrap').hidden = false;
      $('lpJenis').value = 'nilai';
      $('lpJenisWrap').hidden = true;
      var ka = me.kelas_ajar || [];
      $('lpKelasSelect').innerHTML = '<option value="">Semua kelas yang diajar (' + ka.length + ' kelas)</option>' +
        ka.map(function (k) { return '<option value="' + k.id_kelas + '">Kelas ' + U.esc(k.nama_kelas) + '</option>'; }).join('');
      $('lpMapel').innerHTML = '<option value="' + me.mapel.id_mapel + '">' + U.esc(me.mapel.nama_mapel) + '</option>';
      $('lpMapel').disabled = true;
      $('lpSiswa').innerHTML = '<option value="">Semua siswa (pilih kelas dulu untuk filter per siswa)</option>';
      return;
    }

    $('lpKelas').textContent = me.kelas ? 'Kelas ' + me.kelas.nama_kelas : '-';
    if (me.kelas) {
      S.referensi.siswa().then(function (r) {
        $('lpSiswa').innerHTML = '<option value="">Semua siswa (satu kelas)</option>' + (r.items || []).map(function (x) { return '<option value="' + x.id_siswa + '">' + U.esc(x.nama_siswa) + '</option>'; }).join('');
      }).catch(function () {});
      S.referensi.mapel().then(function (m) {
        $('lpMapel').innerHTML = '<option value="">Semua mata pelajaran (termasuk mapel Guru Mapel)</option>' + (m || []).map(function (x) { return '<option value="' + x.id_mapel + '">' + U.esc(x.nama_mapel) + '</option>'; }).join('');
      }).catch(function () {});
    }
  }).catch(function () {});
})();
