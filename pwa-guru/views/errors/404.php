<?php
declare(strict_types=1);

if (!defined('SIKESA_GURU_BOOT')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$sk = sk_cfg();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Halaman Tidak Ditemukan | SI-KESA Guru</title>
  <meta name="theme-color" content="#455a2d">
  <link rel="icon" href="<?= sk_e($sk['base']) ?>/assets/img/logo-sekolah.png">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 24px;
      background: #f7f6f0;
      color: #1f2937;
      font-family: Inter, system-ui, -apple-system, sans-serif;
    }
    .card {
      width: min(100%, 420px);
      background: #ffffff;
      border: 1px solid #e5e7eb;
      border-radius: 20px;
      padding: 36px 28px;
      text-align: center;
      box-shadow: 0 12px 32px rgba(31, 41, 55, 0.08);
    }
    .code {
      display: inline-block;
      padding: 6px 14px;
      border-radius: 999px;
      background: #eef2e6;
      color: #455a2d;
      font-weight: 700;
      font-size: 0.85rem;
      letter-spacing: 0.06em;
      margin-bottom: 14px;
    }
    h1 {
      font-size: 1.4rem;
      font-weight: 700;
      margin-bottom: 8px;
    }
    p {
      font-size: 0.92rem;
      color: #6b7280;
      line-height: 1.55;
      margin-bottom: 24px;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 11px 22px;
      border-radius: 12px;
      background: #455a2d;
      color: #ffffff;
      text-decoration: none;
      font-weight: 600;
      font-size: 0.9rem;
    }
    .btn:hover { background: #374923; }
  </style>
</head>
<body>
  <main class="card">
    <span class="code">404</span>
    <h1>Halaman tidak ditemukan</h1>
    <p>Alamat yang Anda buka tidak tersedia di SI-KESA Guru.</p>
    <a class="btn" href="<?= sk_e(sk_url('dashboard')) ?>">Kembali ke Beranda</a>
  </main>
</body>
</html>
