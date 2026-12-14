/*
 * SI-KESA PWA Guru: jadwal pelajaran READ-ONLY (dikelola Admin memakai master slot JP & istirahat).
 */
(function (global) {
  'use strict';

  var api = global.SIKESA.api;
  var HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

  /** Mengembalikan { items: [...], slots: [...] } */
  function daftarPenuh(filter) {
    var f = { per_page: 200 };
    for (var k in (filter || {})) f[k] = filter[k];
    return api.get('/api/guru/jadwal', f).then(function (d) {
      return { items: (d && d.items) || [], slots: (d && d.slots) || [] };
    });
  }

  function daftar(filter) {
    return daftarPenuh(filter).then(function (d) { return d.items; });
  }

  function perHari(items) {
    var h = {};
    HARI.forEach(function (x) { h[x] = []; });
    (items || []).forEach(function (j) { if (h[j.hari]) h[j.hari].push(j); });
    HARI.forEach(function (x) {
      h[x].sort(function (a, b) {
        var ua = a.urutan_slot != null ? a.urutan_slot : 99;
        var ub = b.urutan_slot != null ? b.urutan_slot : 99;
        if (ua !== ub) return ua - ub;
        return a.jam_mulai < b.jam_mulai ? -1 : a.jam_mulai > b.jam_mulai ? 1 : 0;
      });
    });
    return h;
  }

  global.SIKESA.jadwal = { HARI: HARI, daftar: daftar, daftarPenuh: daftarPenuh, perHari: perHari };
})(typeof window !== 'undefined' ? window : globalThis);
