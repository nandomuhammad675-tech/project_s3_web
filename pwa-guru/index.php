<?php
declare(strict_types=1);

/**
 * SI-KESA PWA Guru | Front controller (Clean URL, seragam dengan PWA Admin).
 * Rute: /dashboard, /absensi, /nilai, /jadwal, /piket, /disiplin, /laporan, /profil, /password, /login
 * Hak akses sebenarnya dijaga server (API); pengecekan token di browser ada di assets/js/app.js.
 */
require __DIR__ . '/config.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');

$routes = sk_routes();
$base   = rtrim((string) sk_cfg()['base'], '/');

// Kompatibilitas mundur: arahkan URL lama ?hal=... (mis. index.php?hal=login&role=admin) ke Clean URL
if (isset($_GET['hal']) && is_string($_GET['hal']) && $_GET['hal'] !== '') {
    $lama   = trim($_GET['hal'], "/ \t\n\r\0\x0B");
    $tujuan = isset($routes[$lama]) ? $lama : 'dashboard';
    $sisa   = $_GET;
    unset($sisa['hal']);
    header('Location: ' . sk_url($tujuan, $sisa), true, 302);
    exit;
}

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$relPath = ($base !== '' && strncasecmp($uriPath, $base, strlen($base)) === 0)
    ? substr($uriPath, strlen($base))
    : $uriPath;
$route = trim((string) $relPath, '/');
$route = (string) preg_replace('#^index\.php/?#i', '', $route);
$route = $route === '' ? 'dashboard' : $route;

// Arahkan akses eksplisit /index.php ke Clean URL
if (preg_match('#/index\.php/?$#i', $uriPath)) {
    header('Location: ' . sk_url($route, $_GET), true, 302);
    exit;
}

if (!isset($routes[$route])) {
    http_response_code(404);
    header('Location: ' . sk_url('dashboard'), true, 302);
    exit;
}

define('SIKESA_GURU_ROUTED', true);
require __DIR__ . '/views/' . $routes[$route];
