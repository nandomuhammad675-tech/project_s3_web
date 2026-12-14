/*
 * SI-KESA PWA Guru: data rujukan untuk pilihan di form (TANPA DOM). Bergantung pada apiClient.js.
 */
(function (global) {
  'use strict';

  var api = global.SIKESA.api;

  /** Daftar kelas yang diajar guru pada tahun aktif (1 kelas untuk Wali Kelas; lintas kelas 1-6 untuk Guru Mapel). */
  function kelas() {
    return api.get('/api/guru/kelas').then(function (d) { return (d && d.items) || []; });
  }

  /** Siswa aktif kelas sendiri (Wali Kelas) atau kelas tertentu (Guru Mapel dengan idKelas). */
  function siswa(idKelas) {
    return api.get('/api/guru/siswa', idKelas ? { id_kelas: idKelas } : undefined);
  }

  /** Mata pelajaran relevan (dengan flag bisa_input): [{id_mapel, kode_mapel, nama_mapel, jenis_pengampu, bisa_input, guru_mapel}]. */
  function mapel() {
    return api.get('/api/guru/mapel', { per_page: 200 }).then(function (d) { return (d && d.items) || []; });
  }

  global.SIKESA.referensi = { kelas: kelas, siswa: siswa, mapel: mapel };
})(typeof window !== 'undefined' ? window : globalThis);
