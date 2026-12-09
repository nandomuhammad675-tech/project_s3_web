/*
 * SI-KESA PWA Guru: piket kebersihan kelas sendiri, berulang per HARI (TANPA DOM). Bergantung pada apiClient.js.
 */
// Modul data/API piket kebersihan kelas per hari (tanpa DOM); diekspor ke SIKESA.piket.
(function (global) {
  'use strict';

  var api = global.SIKESA.api;
  // Hari sekolah yang memiliki jadwal piket mingguan (Senin s.d. Sabtu).
  var HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

  /** => [{ id_piket, hari, keterangan, siswa: [{ id_siswa, nama_siswa }] }] (siswa non-aktif sudah disaring server). */
  // Endpoint GET /api/guru/piket: mengambil seluruh jadwal piket kelas beserta daftar siswa aktifnya.
  function daftar() {
    return api.get('/api/guru/piket').then(function (d) { return d.items; });
  }

  /** d: { hari, keterangan?, id_siswa: [ids] }. Hari yang sudah punya piket => ApiError 409 (gunakan ubah). */
  // Endpoint POST /api/guru/piket: membuat jadwal piket baru (1 hari hanya boleh punya 1 piket; duplikat dibalas 409).
  function buat(d) { return api.post('/api/guru/piket', d); }

  // Endpoint PUT /api/guru/piket/{id}: mengganti daftar petugas dan keterangan piket pada hari terkait.
  function ubah(id, d) { return api.put('/api/guru/piket/' + id, d); }

  /** Menghapus piket ikut menghapus daftar siswanya. */
  // Endpoint DELETE /api/guru/piket/{id}: menghapus jadwal piket hari tersebut beserta seluruh relasi siswanya.
  function hapus(id) { return api.del('/api/guru/piket/' + id); }

  /** Enam kartu hari: { senin: piket|null, ..., sabtu: piket|null }. */
  // Memetakan array piket menjadi objek 6 hari (bernilai null jika hari tersebut belum punya petugas).
  function perHari(items) {
    var h = {};
    HARI.forEach(function (x) { h[x] = null; });
    items.forEach(function (p) { if (p.hari in h) h[p.hari] = p; });
    return h;
  }

  global.SIKESA.piket = { HARI: HARI, daftar: daftar, buat: buat, ubah: ubah, hapus: hapus, perHari: perHari };
})(typeof window !== 'undefined' ? window : globalThis);
