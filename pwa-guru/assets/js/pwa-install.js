/* SI-KESA | pemasangan PWA: tombol "Pasang Aplikasi" muncul bila browser mengizinkan (beforeinstallprompt).
 * Syarat browser: HTTPS (atau localhost), manifest valid, service worker aktif. Tombol: elemen [data-pwa-install]. */
// Modul handler pemasangan PWA (Add to Home Screen) untuk tombol [data-pwa-install].
(function () {
  'use strict';
  // Menyimpan objek event beforeinstallprompt yang ditunda hingga pengguna mengklik tombol pasang.
  var tunda = null;
  var tombol = function () { return document.querySelectorAll('[data-pwa-install]'); };
  // Menampilkan atau menyembunyikan seluruh tombol pemasangan PWA di halaman.
  function tampil(on) { tombol().forEach(function (b) { b.hidden = !on; }); }
  // Cek apakah PWA sudah berjalan dalam mode aplikasi terpasang (standalone).
  var terpasang = window.matchMedia && window.matchMedia('(display-mode: standalone)').matches;

  // Tangkap event beforeinstallprompt, cegah banner default browser, lalu tampilkan tombol kustom jika belum terpasang.
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); tunda = e; if (!terpasang) tampil(true); });
  // Sembunyikan tombol dan bersihkan state setelah aplikasi berhasil dipasang.
  window.addEventListener('appinstalled', function () { tunda = null; tampil(false); });
  // Delegasi klik tombol [data-pwa-install]: panggil prompt pemasangan bawaan browser sekali pakai.
  document.addEventListener('click', function (e) {
    if (!e.target.closest || !e.target.closest('[data-pwa-install]') || !tunda) return;
    var p = tunda; tunda = null; tampil(false);
    p.prompt(); if (p.userChoice) p.userChoice.catch(function () {});
  });
  // Sinkronisasi tampilan tombol ketika DOM selesai dimuat (jika event prompt datang lebih awal).
  document.addEventListener('DOMContentLoaded', function () { tampil(!!tunda && !terpasang); });
})();
