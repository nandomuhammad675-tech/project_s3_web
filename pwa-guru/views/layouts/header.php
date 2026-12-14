<?php
require_once __DIR__ . '/../../config.php';
$sk = sk_cfg();
$page_title = $page_title ?? 'Beranda';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#455a2d">
    <title><?= sk_e($page_title) ?> | SI-KESA Guru</title>
    <link rel="icon" href="<?= sk_e($sk['base']) ?>/assets/img/logo-sekolah.png">
    <link rel="apple-touch-icon" href="<?= sk_e($sk['base']) ?>/assets/icons/icon-192.png">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="SI-KESA Guru">
    <link rel="manifest" href="<?= sk_e($sk['base']) ?>/manifest.json">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= sk_e(sk_asset('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= sk_e(sk_asset('assets/css/sidebar.css')) ?>">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    <script>
        /* Konfigurasi klien (dipakai assets/js/apiClient.js dan app.js) */
        window.SIKESA_CONFIG = <?= json_encode([
            'apiBase'  => $sk['api_base'],
            'tokenKey' => $sk['token_key'],
            'userKey'  => $sk['user_key'],
            'loginUrl' => sk_url('login'),
            'homeUrl'  => sk_url('dashboard'),
            'base'     => $sk['base'],
        ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    </script>
<script>
/* Penjaga sesi inline: dimuat dari server pada setiap kunjungan (tidak lewat cache service worker). */
(function () {
  var K = window.SIKESA_CONFIG.tokenKey, U = window.SIKESA_CONFIG.userKey, LOGIN = window.SIKESA_CONFIG.loginUrl;
  function ok() {
    try {
      var t = localStorage.getItem(K);
      if (!t) return false;
      if (t.indexOf('.') < 0) return true;
      var b = t.split('.')[1].replace(/-/g, '+').replace(/_/g, '/');
      while (b.length % 4) b += '=';
      var p = JSON.parse(atob(b));
      return typeof p.exp !== 'number' || p.exp * 1000 > Date.now();
    } catch (e) { return false; }
  }
  function pergi() {
    try { localStorage.removeItem(K); localStorage.removeItem(U); } catch (e) { }
    location.replace(LOGIN);
  }
  if (!ok()) { pergi(); return; }
  addEventListener('pageshow', function (e) { if (e.persisted && !ok()) pergi(); });
  addEventListener('storage', function (e) { if (e.key === K && !ok()) pergi(); });
  document.addEventListener('visibilitychange', function () { if (!document.hidden && !ok()) pergi(); });
})();
</script>
</head>
<body class="bg-[#f7f6f0] flex h-screen overflow-hidden text-gray-800">