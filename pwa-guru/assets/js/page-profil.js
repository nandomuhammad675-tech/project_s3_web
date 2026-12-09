/* SI-KESA PWA Guru | halaman Ganti Password (PUT /api/auth/password; token baru menggantikan yang lama). */
// Controller halaman Ganti Password: menangani validasi form, pemanggilan PUT /api/auth/password, dan tampilan feedback.
(function () {
  'use strict';
  var S = window.SIKESA, U = S.ui;
  var $ = function (id) { return document.getElementById(id); };

  // Menampilkan banner notifikasi hasil proses ganti password (hijau jika berhasil, merah jika gagal).
  function alertBox(t, jenis) {
    var a = $('pwAlert'); a.hidden = !t; a.textContent = t || '';
    a.className = 'rounded-xl px-4 py-3 text-sm font-medium mb-5 ' + (jenis === 'ok' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700');
  }
  // Memetakan pesan error validasi 422 ke elemen [data-err] di bawah masing-masing kolom input password.
  function galat(peta) {
    document.querySelectorAll('#formPassword [data-err]').forEach(function (p) {
      var m = peta && peta[p.getAttribute('data-err')]; p.hidden = !m; p.textContent = m || '';
    });
  }

  // Event submit form: kirim password lama/baru ke S.profil.gantiPassword() (otomatis menyimpan token baru hasil rotasi server).
  $('formPassword').addEventListener('submit', function (e) {
    e.preventDefault();
    galat(null); alertBox('');
    // Kunci tombol selama request berjalan untuk mencegah pengiriman ganda.
    var btn = $('pwSimpan'); btn.disabled = true;
    S.profil.gantiPassword($('pwLama').value, $('pwBaru').value, $('pwUlang').value).then(function () {
      $('formPassword').reset();
      alertBox('Password berhasil diganti.', 'ok');
    }, function (err) {
      // Tampilkan error spesifik per kolom jika status 422; tampilkan alert umum untuk galat lain (mis. 400/500/jaringan).
      var peta = (err && err.errors) || {}; galat(peta);
      alertBox(Object.keys(peta).length && err.status === 422 ? '' : U.pesanGalat(err));
    }).then(function () { btn.disabled = false; });
  });
})();
