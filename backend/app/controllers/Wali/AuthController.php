<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Wali; // Namespace controller khusus role Wali Murid

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\AuthService; // Service autentikasi login Wali Murid menggunakan NISN
use App\Validators\AuthValidator; // Validator field string wajib

final class AuthController // Controller login portal Wali Murid
{
    public function login(Request $req): void // POST /api/wali/login -> login wali murid cukup dengan NISN siswa
    {
        $nisn = trim(AuthValidator::wajibString($req->json(), 'nisn', 'NISN')); // Ambil & validasi field nisn dari body JSON
        ResponseHelper::success('Login berhasil.', (new AuthService())->loginWali($nisn, $req->ip)); // Verifikasi NISN via AuthService lalu balas 200 OK + token JWT wali
    }
}
