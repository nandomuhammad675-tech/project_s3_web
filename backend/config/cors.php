<?php
declare(strict_types=1);

// Konfigurasi CORS (Cross-Origin Resource Sharing) yang dibaca CorsMiddleware lewat Config::get('cors.*').
// Nilai origin berasal dari backend/.env melalui Config::env() ($_ENV -> $_SERVER -> getenv() -> default).

use App\Core\Config;

// Ambil daftar origin dari .env CORS_ALLOWED_ORIGINS (default '*' = semua origin), pisahkan berdasar koma, rapikan spasi, lalu buang item kosong
$origins = array_filter(array_map('trim', explode(',', (string) Config::env('CORS_ALLOWED_ORIGINS', '*'))));

return [
    // Daftar origin/domain frontend yang diizinkan mengakses API (mis. domain PWA/website saat produksi)
    'allowed_origins' => $origins,
    // Metode HTTP yang diizinkan browser lintas-origin (termasuk OPTIONS untuk preflight)
    'allowed_methods' => 'GET, POST, PUT, DELETE, OPTIONS',
    // Header HTTP yang boleh dikirim klien (Content-Type untuk JSON/form, Authorization untuk Bearer JWT)
    'allowed_headers' => 'Content-Type, Authorization',
    // Lama cache preflight OPTIONS di browser dalam detik (600 detik = 10 menit)
    'max_age'         => 600,
];
