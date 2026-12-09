<?php
declare(strict_types=1);

// Daftar rute portal Wali Murid (orang tua siswa).
// Aturan penting:
// - Wali tidak punya akun/password; login cukup memakai NISN siswa aktif.
// - Semua endpoint data dijaga WaliMiddleware (wajib JWT tipe "wali", cek ulang di DB bahwa siswa masih aktif & punya kelas).
// - Seluruh endpoint data bersifat read-only (hanya GET; POST/PUT/DELETE -> 405) dan anti-IDOR (id_siswa selalu dari token, bukan klien).

use App\Controllers\Wali\AbsensiController;
use App\Controllers\Wali\AuthController;
use App\Controllers\Wali\DisiplinController;
use App\Controllers\Wali\NilaiController;
use App\Controllers\Wali\SiswaController;
use App\Core\Router;
use App\Middleware\WaliMiddleware;

return static function (Router $r): void {
    // Login Wali Murid pakai NISN (tanpa middleware, dilindungi rate limit per NISN & IP) -> hasilkan JWT bertipe "wali"
    $r->post('/api/wali/login', [AuthController::class, 'login']);
    // Biodata & kelas aktif siswa milik wali yang login (read-only, dijaga WaliMiddleware)
    $r->get('/api/wali/siswa',  [SiswaController::class, 'show'], [WaliMiddleware::class]);

    // Read-only; scope dari token (id_siswa), tahun ajaran aktif
    // Rekap nilai anak (UH/UTS/UAS) tahun ajaran aktif (read-only, dijaga WaliMiddleware)
    $r->get('/api/wali/nilai',    [NilaiController::class, 'index'],    [WaliMiddleware::class]);
    // Rekap kehadiran/absensi anak tahun ajaran aktif (read-only, dijaga WaliMiddleware)
    $r->get('/api/wali/absensi',  [AbsensiController::class, 'index'],  [WaliMiddleware::class]);
    // Catatan kedisiplinan anak (read-only, tahun ajaran aktif; FR-DIS-06)
    // Dijaga WaliMiddleware; tanpa POST/PUT/DELETE (=> 405)
    $r->get('/api/wali/disiplin', [DisiplinController::class, 'index'], [WaliMiddleware::class]);
};
