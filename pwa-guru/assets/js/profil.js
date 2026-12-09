/*
 * SI-KESA PWA Guru: profil Guru dan ganti password (TANPA DOM). Bergantung pada apiClient.js.
 */
// Modul data/API profil akun guru dan ganti password (tanpa DOM); diekspor ke SIKESA.profil.
(function (global) {
  'use strict';

  var api = global.SIKESA.api;

  /**
   * GET /api/guru/me => { guru, tahun_ajaran, kelas }.
   * kelas === null: Guru belum menjadi wali kelas pada tahun ajaran aktif (tampilkan pesan, nonaktifkan menu lain).
   */
  // Endpoint GET /api/guru/me: mengambil identitas guru login, tahun ajaran aktif, dan kelas yang diwali.
  function me() {
    return api.get('/api/guru/me');
  }

  /** Ganti password sendiri; token baru dari server menggantikan token lama (token lama langsung tidak berlaku). */
  // Validasi klien (password lama wajib, baru >= 8 karakter, konfirmasi sama) lalu kirim PUT /api/auth/password.
  function gantiPassword(lama, baru, ulangi) {
    var err = {};
    if (!lama) err.password_lama = 'Password lama wajib diisi.';
    if (!baru || String(baru).length < 8) err.password_baru = 'Password baru minimal 8 karakter.';
    if (baru !== ulangi) err.ulangi = 'Pengulangan password tidak sama.';
    // Jika validasi klien gagal, tolak dengan ApiError 422 tanpa menghubungi server.
    if (Object.keys(err).length) {
      return Promise.reject(api.ApiError(422, Object.keys(err).map(function (k) { return err[k]; })[0], err));
    }
    return api.put('/api/auth/password', { password_lama: lama, password_baru: baru }).then(function (data) {
      // Aturan keamanan: simpan token baru hasil rotasi server agar sesi tetap aktif dan token lama tidak lagi dipakai.
      api.simpanToken(data.token);
      return true;
    });
  }

  global.SIKESA.profil = { me: me, gantiPassword: gantiPassword };
})(typeof window !== 'undefined' ? window : globalThis);
