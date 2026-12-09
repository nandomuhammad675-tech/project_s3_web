<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Auth; // Namespace controller autentikasi Admin & Guru

use App\Core\Request; // Objek request HTTP masuk (body JSON, IP, atribut auth)
use App\Helpers\ResponseHelper; // Pengirim respon JSON standar API
use App\Services\AuthService; // Service logika login & ganti password
use App\Validators\AuthValidator; // Validator field string wajib autentikasi

final class AuthController // Controller autentikasi akun staf (Admin & Guru)
{
    public function login(Request $req): void // POST /api/auth/login -> autentikasi username & password
    {
        $body     = $req->json(); // Ambil payload JSON dari body request
        $username = trim(AuthValidator::wajibString($body, 'username', 'Username')); // Validasi & rapikan spasi username
        $password = AuthValidator::wajibString($body, 'password', 'Password'); // Validasi password wajib diisi

        ResponseHelper::success('Login berhasil.', (new AuthService())->login($username, $password, $req->ip)); // Verifikasi via AuthService (termasuk IP untuk audit/rate-limit) lalu balas 200 + token JWT
    }

    /** Logout hanya di sisi klien (token dihapus); token tidak dicabut di server (FR-AUTH-05). */
    public function logout(Request $req): void // POST /api/auth/logout -> konfirmasi logout (middleware AuthMiddleware wajib token valid)
    {
        ResponseHelper::success('Logout berhasil. Hapus token pada perangkat Anda.'); // Balas 200 OK; klien bertugas menghapus token lokal
    }

    public function changePassword(Request $req): void // PUT /api/auth/password -> ganti password akun yang sedang login
    {
        $body = $req->json(); // Ambil payload JSON berisi password_lama & password_baru
        $lama = AuthValidator::wajibString($body, 'password_lama', 'Password lama'); // Validasi password lama wajib ada
        $baru = AuthValidator::wajibString($body, 'password_baru', 'Password baru'); // Validasi password baru wajib ada
        $auth = $req->get('auth'); // Ambil identitas user dari hasil verifikasi JWT di AuthMiddleware

        $data = (new AuthService())->changePassword((int) $auth['id_user'], $lama, $baru, $req->ip); // Proses ganti password + terbitkan token baru via AuthService
        ResponseHelper::success('Password berhasil diganti. Gunakan token baru ini.', $data); // Balas 200 OK beserta token baru
    }

    /** SEMENTARA untuk menguji middleware; digantikan GET /api/guru/me di langkah 4. */
    public function me(Request $req): void // GET /api/auth/me -> cek identitas akun aktif dari token JWT
    {
        ResponseHelper::success('OK', $req->get('auth')); // Kembalikan payload user ($req->get('auth')) dengan status 200 OK
    }
}
