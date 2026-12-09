<?php
declare(strict_types=1);

/**
 * SI-KESA PWA Guru | front controller sederhana.
 * Rute: index.php?hal=dashboard|absensi|nilai|jadwal|piket|disiplin|laporan|profil|login
 * Hak akses sebenarnya dijaga server (API); pengecekan token di browser ada di assets/js/app.js.
 */
require __DIR__ . '/config.php'; // Muat konfigurasi URL API & peta rute sk_routes()

header('X-Content-Type-Options: nosniff'); // Header keamanan anti MIME sniffing
header('Referrer-Policy: same-origin'); // Lindungi URL internal saat pindah situs
header('X-Frame-Options: SAMEORIGIN'); // Cegah halaman ditanam dalam iframe luar

$routes = sk_routes(); // Ambil daftar halaman resmi PWA Guru dari config.php
$hal    = (string) ($_GET['hal'] ?? 'dashboard'); // Baca parameter ?hal=... (default: dashboard)

if (!isset($routes[$hal])) { // Jika ?hal= tidak ada di daftar rute resmi
    http_response_code(404); // Kirim status 404
    $hal = 'dashboard'; // Arahkan kembali ke dashboard
    header('Location: ' . sk_url('dashboard'), true, 302);
    exit;
}

require __DIR__ . '/views/' . $routes[$hal]; // Tampilkan file view halaman tujuan (cek token dilakukan di JS browser + API server)
