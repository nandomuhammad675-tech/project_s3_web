<?php
declare(strict_types=1);

// Konfigurasi umum aplikasi backend (diakses lewat Config::get('app.*')).
// Nilai .env dimuat sekali di public/index.php (Dotenv) dari backend/.env,
// lalu dibaca oleh Config::env() berurutan dari $_ENV -> $_SERVER -> getenv() -> nilai default.

use App\Core\Config;

return [
    // Nama aplikasi API (dari .env APP_NAME, default 'SI-KESA API')
    'name'      => Config::env('APP_NAME', 'SI-KESA API'),
    // Mode lingkungan jalan aplikasi, mis. 'local' atau 'production' (dari .env APP_ENV, default 'local')
    'env'       => Config::env('APP_ENV', 'local'),
    // Zona waktu default PHP agar tanggal & absensi sesuai WIB (dari .env APP_TIMEZONE, default 'Asia/Jakarta')
    'timezone'  => Config::env('APP_TIMEZONE', 'Asia/Jakarta'),
    // Awalan path URL jika dipasang di subfolder XAMPP; rtrim buang '/' di akhir (dari .env APP_BASE_PATH, kosong = deteksi otomatis)
    'base_path' => rtrim((string) Config::env('APP_BASE_PATH', ''), '/'),
];
