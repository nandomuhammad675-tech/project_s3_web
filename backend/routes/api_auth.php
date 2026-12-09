<?php
declare(strict_types=1);

// Daftar rute autentikasi untuk akun internal (Admin & Guru).
// Login Wali Murid terpisah di routes/api_wali.php (pakai NISN tanpa password).

use App\Controllers\Auth\AuthController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

return static function (Router $r): void {
    // Login Admin/Guru (username + password) -> menghasilkan JWT bertipe "internal".
    // Tanpa middleware (publik), namun percobaan gagal dibatasi rate limit di AuthService.
    $r->post('/api/auth/login',    [AuthController::class, 'login']);
    // Logout sesi internal; dijaga AuthMiddleware (wajib Bearer JWT "internal" valid, boleh Admin maupun Guru).
    $r->post('/api/auth/logout',   [AuthController::class, 'logout'],         [AuthMiddleware::class]);
    // Ganti kata sandi sendiri; dijaga AuthMiddleware. Memperbarui kata_sandi_diubah_pada agar JWT lama otomatis ditolak (401).
    $r->put('/api/auth/password',  [AuthController::class, 'changePassword'], [AuthMiddleware::class]);

    // Utilitas: identitas akun dari token (klien memakainya untuk memeriksa sesi; dipakai juga oleh uji otomatis)
    // Dijaga AuthMiddleware: verifikasi ulang status aktif & role akun dari database, read-only (GET saja).
    $r->get('/api/auth/me',        [AuthController::class, 'me'],             [AuthMiddleware::class]);
};
