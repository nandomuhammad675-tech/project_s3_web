/*
 * SI-KESA PWA Guru: data rujukan untuk pilihan di form (TANPA DOM). Bergantung pada apiClient.js.
 */
// Modul data referensi read-only (siswa kelas & mata pelajaran) untuk dropdown form; diekspor ke SIKESA.referensi.
(function (global) {
  'use strict';

  var api = global.SIKESA.api;

  /** Siswa aktif kelas sendiri: { kelas, total, items: [{id_siswa, nama_siswa, nisn_resmi, nomor_absen}] }. */
  // Endpoint GET /api/guru/siswa: mengambil daftar siswa aktif di kelas wali saat ini.
  function siswa() {
    return api.get('/api/guru/siswa');
  }

  /** Mata pelajaran (read-only): [{id_mapel, kode_mapel, nama_mapel}]. */
  // Endpoint GET /api/guru/mapel (per_page=200): mengambil seluruh daftar mata pelajaran untuk opsi jadwal/nilai/laporan.
  function mapel() {
    return api.get('/api/guru/mapel', { per_page: 200 }).then(function (d) { return d.items; });
  }

  // Ekspor referensi ke namespace global SIKESA.
  global.SIKESA.referensi = { siswa: siswa, mapel: mapel };
})(typeof window !== 'undefined' ? window : globalThis);
