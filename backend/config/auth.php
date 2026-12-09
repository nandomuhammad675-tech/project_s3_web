<?php
declare(strict_types=1);

// Konfigurasi autentikasi JWT & rate limit login (diakses lewat Config::get('auth.*')).
// Nilai dibaca dari backend/.env melalui Config::env() ($_ENV -> $_SERVER -> getenv() -> default).

use App\Core\Config;

return [
    // Kunci rahasia untuk menandatangani & memverifikasi JWT (wajib diisi di .env JWT_SECRET, min. 32 karakter)
    'jwt_secret'   => (string) Config::env('JWT_SECRET', ''),
    // Algoritma tanda tangan JWT simetris (tetap HS256 / HMAC-SHA256)
    'jwt_algo'     => 'HS256',
    // Masa berlaku token Admin & Guru dalam detik (dari .env JWT_TTL_INTERNAL, default 28800 = 8 jam)
    'ttl_internal' => (int) Config::env('JWT_TTL_INTERNAL', 28800), // 8 jam (FR-AUTH-05)
    // Masa berlaku token Wali Murid dalam detik (dari .env JWT_TTL_WALI, default 3600 = 60 menit)
    'ttl_wali'     => (int) Config::env('JWT_TTL_WALI', 3600),      // usulan 60 menit

    // Login Wali (NISN saja): batasi percobaan GAGAL per NISN dan per IP (NFR-SEC-07)
    'rate_limit_wali' => [
        // Batas maksimal gagal login per NISN dalam 1 jendela waktu (dari .env RATE_LIMIT_WALI_MAX, default 5)
        'max'    => (int) Config::env('RATE_LIMIT_WALI_MAX', 5),
        // Batas maksimal gagal login per alamat IP untuk cegah brute-force (dari .env RATE_LIMIT_WALI_MAX_IP, default 20)
        'max_ip' => (int) Config::env('RATE_LIMIT_WALI_MAX_IP', 20),
        // Durasi jendela hitungan rate limit dalam detik (dari .env RATE_LIMIT_WALI_WINDOW, default 300 = 5 menit)
        'window' => (int) Config::env('RATE_LIMIT_WALI_WINDOW', 300),
    ],
    // Login Admin/Guru dan ganti password (TDD §12: disarankan)
    'rate_limit_login' => [
        // Batas maksimal percobaan gagal per username/akun (dari .env RATE_LIMIT_LOGIN_MAX, default 10)
        'max'    => (int) Config::env('RATE_LIMIT_LOGIN_MAX', 10),
        // Batas maksimal percobaan gagal per alamat IP (dari .env RATE_LIMIT_LOGIN_MAX_IP, default 30)
        'max_ip' => (int) Config::env('RATE_LIMIT_LOGIN_MAX_IP', 30),
        // Durasi jendela hitungan rate limit dalam detik (dari .env RATE_LIMIT_LOGIN_WINDOW, default 300 = 5 menit)
        'window' => (int) Config::env('RATE_LIMIT_LOGIN_WINDOW', 300),
    ],
];
