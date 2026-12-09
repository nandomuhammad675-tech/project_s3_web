<?php
declare(strict_types=1); // Wajib tipe data ketat (mis. int tidak otomatis jadi string)

$root = dirname(__DIR__); // Ambil path folder root "backend/" (1 tingkat di atas "public/")
require $root . '/vendor/autoload.php'; // Muat otomatis semua class (Composer PSR-4 + library)

use App\Core\Config; // Import class pembaca file config & .env
use App\Core\ErrorHandler; // Import penangkap error terpusat
use App\Core\Request; // Import penangkap data request HTTP (method, URL, body, header)
use App\Core\Router; // Import pencocok URL rute -> Controller
use App\Middleware\CorsMiddleware; // Import pengatur izin CORS antar domain/browser

Dotenv\Dotenv::createImmutable($root)->safeLoad(); // Muat isi file .env (DB_*, JWT_SECRET)
date_default_timezone_set((string) Config::get('app.timezone', 'Asia/Jakarta')); // Set zona waktu server ke WIB
ErrorHandler::register(); // Aktifkan penangkap semua error agar selalu balas JSON rapi

$request = Request::capture((string) Config::get('app.base_path', '')); // Tangkap request masuk dari klien
(new CorsMiddleware())->handle($request); // Jalankan CORS sebelum routing (menjawab OPTIONS/preflight)

$router = new Router(); // Buat objek Router baru
foreach (['api_auth', 'api_public', 'api_admin', 'api_guru', 'api_wali'] as $file) { // Loop 5 file daftar rute API
    (require $root . '/routes/' . $file . '.php')($router); // Daftarkan semua endpoint dari tiap file rute
}

$router->dispatch($request); // Jalankan endpoint yang cocok (Middleware -> Controller -> Response)
