<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Middleware; // Namespace folder app/middleware/

use App\Core\HttpException; // Untuk lempar 401
use App\Core\Request; // Untuk ambil Bearer token & titip id_siswa
use App\Helpers\JwtHelper; // Untuk verifikasi token JWT
use App\Repositories\DataSiswaRepository; // Untuk cek ulang siswa masih aktif & punya kelas di DB
use App\Services\AuthService; // Untuk memakai pesan gagal yang seragam (PESAN_WALI_GAGAL)

/**
 * Autentikasi Wali Murid. Pada SETIAP permintaan memeriksa ulang bahwa siswa pada token
 * masih berstatus aktif dan punya penempatan kelas di tahun ajaran aktif (FR-AUTH-14).
 * Scope hanya dari id_siswa di token; id dari klien tidak pernah dipakai.
 */
final class WaliMiddleware // Satpam khusus endpoint /api/wali/* (akses read-only 1 siswa)
{
    public function handle(Request $req): void // Dijalankan di setiap request Wali Murid
    {
        $token = $req->bearerToken(); // Ambil token dari header "Authorization: Bearer <token>"
        if ($token === null) { // Jika tidak ada token
            throw HttpException::unauthorized(AuthService::PESAN_WALI_GAGAL); // Tolak 401 dengan pesan seragam
        }

        $claims = JwtHelper::verify($token); // Verifikasi tanda tangan & expiry token (60 menit)
        if (($claims['typ'] ?? null) !== 'wali' || !isset($claims['id_siswa'])) { // Wajib token bertipe "wali" (token Admin/Guru ditolak!)
            throw HttpException::unauthorized(AuthService::PESAN_WALI_GAGAL); // Tolak 401
        }

        $siswa = (new DataSiswaRepository())->cariWaliAktifById((int) $claims['id_siswa']); // Cek ulang di DB: siswa masih aktif & punya kelas aktif?
        if ($siswa === null) { // Jika siswa sudah lulus/pindah/belum ditempatkan
            throw HttpException::unauthorized(AuthService::PESAN_WALI_GAGAL); // Tolak 401
        }

        $req->set('wali', ['id_siswa' => $siswa->idSiswa]); // Titip id_siswa aman ke $req (parameter id_siswa dari klien diabaikan)
    }
}
