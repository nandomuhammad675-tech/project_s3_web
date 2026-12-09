<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Middleware; // Namespace folder app/middleware/

use App\Core\HttpException; // Untuk lempar 401/403
use App\Core\Request; // Untuk ambil Bearer token & titip data auth
use App\Helpers\JwtHelper; // Untuk verifikasi tanda tangan & expiry token JWT
use App\Repositories\AkunPenggunaRepository; // Untuk cek status akun & waktu ganti password di DB

/**
 * Autentikasi Admin/Guru. Dijalankan di SETIAP permintaan (TDD §3.1):
 *  - token valid dan bertipe "internal"
 *  - akun masih aktif (akun nonaktif langsung ditolak)
 *  - token terbit tidak lebih awal dari kata_sandi_diubah_pada (resolusi detik; tanda "<" disengaja)
 *  - role cocok bila rute membatasi role: [AuthMiddleware::class, 'admin']
 * Role dan scope selalu dari database, bukan dari klaim token.
 */
final class AuthMiddleware // Satpam autentikasi & cek role khusus Admin dan Guru
{
    /** @var string[] */
    private array $roles; // Daftar role yang diizinkan rute (mis. ['admin'] atau ['guru'])

    public function __construct(string ...$roles) // Terima daftar role saat dipasang di routes/api_*.php
    {
        $this->roles = $roles; // Simpan daftar role yang boleh lewat
    }

    public function handle(Request $req): void // Dijalankan Router sebelum masuk Controller
    {
        $token = $req->bearerToken(); // Ambil token dari header "Authorization: Bearer <token>"
        if ($token === null) { // Jika klien lupa/tidak mengirim token
            throw HttpException::unauthorized('Token tidak ditemukan.'); // Tolak 401
        }

        $claims = JwtHelper::verify($token); // Verifikasi tanda tangan HS256 & masa berlaku JWT (gagal -> 401)
        if (($claims['typ'] ?? null) !== 'internal' || !isset($claims['sub'], $claims['iat'])) { // Wajib token tipe "internal" (token Wali ditolak!)
            throw HttpException::unauthorized('Token tidak valid atau sudah kedaluwarsa.'); // Tolak 401
        }

        $akun = (new AkunPenggunaRepository())->cariById((int) $claims['sub']); // Cek ulang akun asli di DB berdasarkan id_user (sub)
        if ($akun === null || !$akun->aktif()) { // Jika akun sudah dihapus atau dinonaktifkan Admin
            throw HttpException::unauthorized('Token tidak valid atau sudah kedaluwarsa.'); // Tolak 401 -> klien tendang ke login
        }
        if ($akun->kataSandiDiubahTs !== null && (int) $claims['iat'] < $akun->kataSandiDiubahTs) { // Jika password diubah SETELAH token ini terbit
            throw HttpException::unauthorized('Token tidak valid atau sudah kedaluwarsa.'); // Token lama langsung mati (401)
        }

        if ($this->roles && !in_array($akun->role, $this->roles, true)) { // Cek apakah role user di DB cocok dengan role rute
            throw HttpException::forbidden(); // Tolak 403 Forbidden (mis. Guru coba akses API Admin)
        }

        $req->set('auth', ['id_user' => $akun->idUser, 'username' => $akun->username, 'role' => $akun->role]); // Titip identitas aman ke $req
    }
}
