/*
 * SI-KESA PWA Guru: laporan semester kelas sendiri (TANPA DOM). Bergantung pada apiClient.js.
 * Hanya tahun ajaran AKTIF (id dari profil.me().tahun_ajaran.id_tahun_ajaran); selain itu server membalas 403.
 */
(function (global) { // IIFE: isolasi variabel agar tidak bentrok dengan skrip lain
  'use strict'; // Mode ketat JS

  var api = global.SIKESA.api; // Ambil helper API dari apiClient.js

  function periksa(p) { // Validasi singkat di sisi browser sebelum kirim request ke backend
    if (['ganjil', 'genap'].indexOf(p.semester) === -1) return api.ApiError(422, 'Pilih semester.', { semester: 'Pilih semester.' }); // Semester wajib ganjil/genap
    if (!p.tahunAjaran) return api.ApiError(422, 'Tahun ajaran aktif belum tersedia.', { tahun_ajaran: 'Wajib.' }); // ID tahun ajaran wajib ada
    return null; // Valid
  }

  /** Pratinjau JSON: { meta, kelas: [{ absensi: [...], nilai: [...] }] }. p: { semester, tahunAjaran }. */
  function preview(p) { // Ambil data JSON pratinjau laporan untuk ditampilkan di tabel layar
    var e = periksa(p); // Cek parameter dulu
    if (e) return Promise.reject(e); // Jika tidak valid, langsung tolak Promise tanpa panggil server
    return api.get('/api/guru/laporan', { semester: p.semester, tahun_ajaran: p.tahunAjaran, siswa: p.idSiswa || undefined, mapel: p.idMapel || undefined }); // GET preview JSON
  }

  /** Unduh XLSX => { blob, namaFile }. p: { semester, tahunAjaran, jenis?: 'absensi'|'nilai'|'semua' }. */
  function unduh(p) { // Ambil file biner Excel (.xlsx) dari backend sambil kirim header Authorization Bearer
    var e = periksa(p); // Cek parameter dulu
    if (e) return Promise.reject(e); // Tolak jika invalid
    return api.unduh('/api/guru/laporan/excel', { semester: p.semester, tahun_ajaran: p.tahunAjaran, jenis: p.jenis, siswa: p.idSiswa || undefined, mapel: p.idMapel || undefined }); // Fetch sebagai Blob (bukan JSON)
  }

  /** Unduh lalu langsung disimpan oleh browser. Mengembalikan nama berkas. */
  function unduhDanSimpan(p) { // Shortcut: ambil Blob Excel lalu otomatis picu unduhan file di browser
    return unduh(p).then(function (r) { api.simpanBlob(r.blob, r.namaFile); return r.namaFile; }); // Simpan file & kembalikan namanya
  }

  global.SIKESA.laporan = { preview: preview, unduh: unduh, unduhDanSimpan: unduhDanSimpan }; // Ekspos modul ke window.SIKESA.laporan
})(typeof window !== 'undefined' ? window : globalThis); // Jalankan di browser (window) maupun Node test (globalThis)
