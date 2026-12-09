<?php
declare(strict_types=1);

// Konfigurasi koneksi database MySQL/MariaDB untuk PDO (diakses lewat Config::get('database.*')).
// Nilai dibaca dari backend/.env melalui Config::env() ($_ENV -> $_SERVER -> getenv() -> default).

use App\Core\Config;

return [
    // Alamat host server database (dari .env DB_HOST, default '127.0.0.1')
    'host'    => Config::env('DB_HOST', '127.0.0.1'),
    // Port koneksi MySQL/MariaDB (dari .env DB_PORT, default 3306)
    'port'    => (int) Config::env('DB_PORT', 3306),
    // Nama database aplikasi (dari .env DB_NAME, default 'si_kesa')
    'name'    => Config::env('DB_NAME', 'si_kesa'),
    // Username akun database (dari .env DB_USER, default 'root')
    'user'    => Config::env('DB_USER', 'root'),
    // Kata sandi akun database (dari .env DB_PASS, default '' kosong untuk XAMPP lokal)
    'pass'    => Config::env('DB_PASS', ''),
    // Set karakter koneksi (utf8mb4 mendukung penuh huruf Unicode & emoji)
    'charset' => 'utf8mb4',
];
