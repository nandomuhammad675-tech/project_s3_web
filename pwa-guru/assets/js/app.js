/*
 * SI-KESA PWA Guru | kerangka halaman: penjaga sesi, profil di sidebar, filter menu Guru Kelas vs Guru Mapel, keluar, toast.
 */
(function (global) {
  'use strict';

  var S = global.SIKESA;
  var api = S.api;
  var cfg = global.SIKESA_CONFIG || {};
  var doc = global.document;

  function ke(url) { if (url) global.location.replace(url); }

  function getUser() {
    try { return JSON.parse(global.localStorage.getItem(cfg.userKey || 'sikesa_guru_user') || 'null'); } catch (e) { return null; }
  }
  function bersihkanSesi() {
    api.hapusToken();
    try { global.localStorage.removeItem(cfg.userKey || 'sikesa_guru_user'); } catch (e) {}
  }
  function keLogin(pesan) {
    bersihkanSesi();
    if (pesan) { try { global.sessionStorage.setItem('sikesa_login_msg', pesan); } catch (e) {} }
    ke(cfg.loginUrl);
  }

  api.onSesiBerakhir(function () {
    try { global.localStorage.removeItem(cfg.userKey || 'sikesa_guru_user'); } catch (e) {}
    try { global.sessionStorage.setItem('sikesa_login_msg', 'Sesi berakhir, silakan masuk lagi.'); } catch (e) {}
  });

  var u0 = getUser();
  if (!S.auth.adalahMasuk() || (u0 && u0.role && u0.role !== 'guru')) {
    keLogin();
    return;
  }

  function periksaSesi(pesan) { if (!S.auth.adalahMasuk()) keLogin(pesan); }
  global.addEventListener('pageshow', function (ev) { if (ev.persisted) periksaSesi(); });
  global.addEventListener('storage', function (ev) { if (ev.key === (cfg.tokenKey || 'sikesa_guru_token')) periksaSesi(); });
  doc.addEventListener('visibilitychange', function () { if (!doc.hidden) periksaSesi('Sesi berakhir, silakan masuk lagi.'); });

  var BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function dua(n) { return (n < 10 ? '0' : '') + n; }
  function isoDari(d) { return d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate()); }
  function dariIso(iso) { var p = String(iso).split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function tanggalPanjang(iso) { var d = dariIso(iso); return HARI[d.getDay()] + ', ' + d.getDate() + ' ' + BULAN[d.getMonth()] + ' ' + d.getFullYear(); }
  function tanggalPendek(iso) { var d = dariIso(iso); return d.getDate() + ' ' + BULAN[d.getMonth()].slice(0, 3) + ' ' + d.getFullYear(); }
  function cap(s) { s = String(s || ''); return s.charAt(0).toUpperCase() + s.slice(1); }
  function inisial(nama) {
    var p = String(nama || '').trim().split(/\s+/);
    return ((p[0] || '').charAt(0) + (p.length > 1 ? p[p.length - 1].charAt(0) : (p[0] || '').charAt(1))).toUpperCase() || '--';
  }

  function toast(teks, jenis) {
    var stack = doc.getElementById('toast-stack');
    if (!stack) return;
    var el = doc.createElement('div');
    el.className = 'pointer-events-auto px-4 py-3 rounded-xl shadow-lg text-sm font-medium text-white ' +
      (jenis === 'error' ? 'bg-red-600' : 'bg-[#455a2d]');
    el.textContent = teks;
    stack.appendChild(el);
    global.setTimeout(function () { el.remove(); }, 4500);
  }

  function pesanGalat(err) {
    if (!err) return 'Terjadi gangguan, coba lagi.';
    if (err.status === 0 || err.status >= 500) return err.status === 0 ? err.message : 'Terjadi gangguan, coba lagi.';
    if (err.status === 403) return err.message || 'Anda tidak memiliki akses.';
    return err.message || 'Terjadi gangguan, coba lagi.';
  }

  function sibuk(tombol, janji, teksSibuk) {
    if (!tombol) return janji;
    var awal = tombol.innerHTML;
    tombol.disabled = true;
    if (teksSibuk) tombol.textContent = teksSibuk;
    function selesai() { tombol.disabled = false; tombol.innerHTML = awal; }
    janji.then(selesai, selesai);
    return janji;
  }

  /* ---------- profil + tipe guru (Guru Kelas vs Guru Mapel vs Kepsek/Staf) ---------- */
  function aturMenuSidebar(tipe) {
    var sembunyi = [];
    if (tipe === 'guru_mapel') {
      sembunyi = ['absensi', 'piket', 'disiplin'];
    } else if (tipe === 'kepala_sekolah' || tipe === 'staf') {
      sembunyi = ['absensi', 'nilai', 'jadwal', 'piket', 'disiplin', 'laporan'];
    }
    doc.querySelectorAll('[data-menu-key]').forEach(function (a) {
      var key = a.getAttribute('data-menu-key');
      a.hidden = sembunyi.indexOf(key) > -1;
    });
  }

  function tampilPesanAkses(judul, isi) {
    var main = doc.querySelector('main');
    if (!main) return;
    main.innerHTML = '<div class="flex-1 flex flex-col items-center justify-center text-center py-20 px-4">' +
      '<i class="ph ph-warning-circle text-5xl text-[#eba048] mb-3"></i>' +
      '<h3 class="text-lg font-bold text-gray-800 mb-1">' + esc(judul) + '</h3>' +
      '<p class="text-sm text-gray-500 max-w-md">' + esc(isi) + '</p></div>';
  }

  var profilData = null;
  var meJanji = S.profil.me().then(function (me) {
    profilData = me;
    var guru = (me && me.guru) || {};
    var tipe = guru.tipe_guru || 'guru_kelas';
    var kelas = (me && me.kelas) || null;
    var mapel = (me && me.mapel) || null;
    var ta = me && me.tahun_ajaran;
    var sem = ta ? (ta.semester_aktif || ta.semester || 'ganjil') : '';

    aturMenuSidebar(tipe);

    var peran = guru.jabatan || '';
    if (!peran) {
      if (tipe === 'guru_mapel') peran = mapel ? ('Guru ' + mapel.nama_mapel) : 'Guru Mapel';
      else if (tipe === 'kepala_sekolah') peran = 'Kepala Sekolah';
      else if (tipe === 'staf') peran = 'Staf Sekolah';
      else peran = kelas ? ('Wali Kelas ' + kelas.nama_kelas) : 'Belum menjadi wali kelas';
    }
    setProfil({ nama: guru.nama_guru, peran: peran });

    doc.querySelectorAll('[data-kelas-awalan]').forEach(function (el) {
      var aw = el.getAttribute('data-kelas-awalan');
      if (tipe === 'guru_mapel') {
        el.textContent = aw.replace(/ Kelas$/i, '') + (mapel ? ' — ' + mapel.nama_mapel : '');
      } else {
        el.textContent = aw + (kelas ? ' ' + kelas.nama_kelas : '');
      }
    });
    doc.querySelectorAll('[data-ta]').forEach(function (el) {
      el.textContent = ta ? ('Tahun Ajaran ' + ta.nama_tahun + ' \u2022 Semester ' + cap(sem) + ' (Berjalan)') : '';
    });

    var pg = global.SIKESA_PAGE || {};
    if (pg.butuhKelas) {
      if (tipe !== 'guru_kelas') {
        tampilPesanAkses('Menu Khusus Wali Kelas', 'Menu ini hanya tersedia untuk Guru Kelas (Wali Kelas).');
      } else if (!kelas) {
        tampilPesanAkses('Belum ditetapkan sebagai wali kelas', 'Akun Anda belum menjadi wali kelas pada tahun ajaran aktif. Hubungi Admin sekolah.');
      }
    } else if (pg.butuhPengajar) {
      if (!ta) {
        tampilPesanAkses('Belum ada tahun ajaran aktif', 'Hubungi Admin sekolah untuk mengaktifkan tahun ajaran.');
      } else if (tipe === 'guru_kelas' && !kelas) {
        tampilPesanAkses('Belum ditetapkan sebagai wali kelas', 'Akun Anda belum menjadi wali kelas pada tahun ajaran aktif. Hubungi Admin sekolah.');
      } else if (tipe === 'guru_mapel' && !mapel) {
        tampilPesanAkses('Mata pelajaran belum ditetapkan', 'Akun Guru Mapel Anda belum dikaitkan ke mata pelajaran. Hubungi Admin sekolah.');
      } else if (tipe !== 'guru_kelas' && tipe !== 'guru_mapel') {
        tampilPesanAkses('Tidak tersedia untuk jabatan ini', 'Fitur pengajaran kelas hanya tersedia untuk Guru Kelas dan Guru Mapel.');
      }
    }
    return me;
  }, function (err) {
    if (err && err.status === 401) return null;
    setProfil({ nama: (getUser() || {}).username || 'Guru', peran: '' });
    toast(pesanGalat(err), 'error');
    throw err;
  });

  function setProfil(p) {
    var nama = p.nama || (getUser() || {}).username || 'Guru';
    var set = function (id, t) { var el = doc.getElementById(id); if (el) el.textContent = t; };
    set('profilNama', nama);
    set('profilPeran', p.peran || '\u00a0');
    set('profilInisial', inisial(nama));
    set('topbarInisial', inisial(nama));
  }

  /* ---------- lonceng: notifikasi absensi hari ini (khusus Wali Kelas) ---------- */
  function muatBell() {
    var btn = doc.getElementById('bellBtn'), dot = doc.getElementById('bellDot'), isi = doc.getElementById('bellIsi'), panel = doc.getElementById('bellPanel');
    if (!btn) return;
    btn.addEventListener('click', function (e) { e.stopPropagation(); panel.hidden = !panel.hidden; });
    doc.addEventListener('click', function (e) { if (!panel.hidden && !e.target.closest('#bellPanel')) panel.hidden = true; });
    meJanji.then(function (me) {
      var tipe = (me && me.guru && me.guru.tipe_guru) || 'guru_kelas';
      if (!me || tipe !== 'guru_kelas' || !me.kelas) {
        isi.textContent = 'Tidak ada pemberitahuan baru.';
        return;
      }
      return api.get('/api/guru/dasbor/absensi').then(function (d) {
        var st = d && d.status;
        if (st === 'belum') {
          dot.hidden = false;
          isi.innerHTML = '<p class="font-semibold text-red-600 mb-1">Absensi hari ini belum diisi</p><p class="mb-3">Kelas ' + esc(me.kelas.nama_kelas) + ' belum tercatat hari ini.</p><a href="' + esc(cfg.base) + '/absensi" class="inline-block bg-[#eba048] text-white px-4 py-2 rounded-lg text-xs font-bold">Isi Absensi</a>';
        } else {
          dot.hidden = true;
          isi.textContent = st === 'libur' ? 'Hari ini libur.' : 'Absensi hari ini sudah diisi. Tidak ada pemberitahuan baru.';
        }
      });
    }).catch(function () { isi.textContent = 'Pemberitahuan belum bisa dimuat.'; });
  }
  muatBell();

  doc.addEventListener('click', function (ev) {
    var b = ev.target.closest && ev.target.closest('[data-action="logout"]');
    if (!b) return;
    ev.preventDefault();
    S.auth.keluar().then(function () { keLogin(); });
  });

  S.getUser = getUser;
  S.me = meJanji;
  S.dataMe = function () { return profilData; };
  S.layout = { setProfil: setProfil };
  S.ui = {
    esc: esc, dua: dua, isoDari: isoDari, dariIso: dariIso, tanggalPanjang: tanggalPanjang, tanggalPendek: tanggalPendek,
    cap: cap, inisial: inisial, toast: toast, pesanGalat: pesanGalat, sibuk: sibuk, BULAN: BULAN, HARI: HARI
  };
})(window);
