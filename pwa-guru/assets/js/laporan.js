/*
 * SI-KESA PWA Guru: laporan semester (Wali Kelas maupun Guru Mapel; tahun ajaran aktif, boleh pilih ganjil/genap).
 */
(function (global) {
  'use strict';

  var api = global.SIKESA.api;

  function periksa(p) {
    if (['ganjil', 'genap'].indexOf(p.semester) === -1) return api.ApiError(422, 'Pilih semester.', { semester: 'Pilih semester.' });
    if (!p.tahunAjaran) return api.ApiError(422, 'Tahun ajaran aktif belum tersedia.', { tahun_ajaran: 'Wajib.' });
    return null;
  }

  function preview(p) {
    var e = periksa(p);
    if (e) return Promise.reject(e);
    return api.get('/api/guru/laporan', {
      semester: p.semester,
      tahun_ajaran: p.tahunAjaran,
      kelas: p.idKelas || undefined,
      siswa: p.idSiswa || undefined,
      mapel: p.idMapel || undefined
    });
  }

  function unduh(p) {
    var e = periksa(p);
    if (e) return Promise.reject(e);
    return api.unduh('/api/guru/laporan/excel', {
      semester: p.semester,
      tahun_ajaran: p.tahunAjaran,
      jenis: p.jenis,
      kelas: p.idKelas || undefined,
      siswa: p.idSiswa || undefined,
      mapel: p.idMapel || undefined
    });
  }

  function unduhDanSimpan(p) {
    return unduh(p).then(function (r) { api.simpanBlob(r.blob, r.namaFile); return r.namaFile; });
  }

  global.SIKESA.laporan = { preview: preview, unduh: unduh, unduhDanSimpan: unduhDanSimpan };
})(typeof window !== 'undefined' ? window : globalThis);
