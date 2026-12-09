<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Helpers; // Namespace folder app/helpers/

use App\Core\Config; // Untuk baca JWT_SECRET & algoritma dari config/auth.php
use App\Core\HttpException; // Untuk lempar 401 saat token tidak valid
use Firebase\JWT\JWT; // Library firebase/php-jwt untuk encode/decode JWT
use Firebase\JWT\Key; // Pembungkus kunci rahasia + algoritma untuk decode JWT

final class JwtHelper // Helper pembuat (issue) dan pemeriksa (verify) token JWT
{
    public static function issue(array $claims, int $ttl): string // Terbitkan token JWT baru dengan masa berlaku $ttl detik
    {
        $now = time(); // Waktu Unix saat ini (detik)
        $payload = array_merge($claims, ['iat' => $now, 'exp' => $now + $ttl]); // Tambah iat (jam terbit) & exp (jam kedaluwarsa)
        return JWT::encode($payload, self::secret(), (string) Config::get('auth.jwt_algo', 'HS256')); // Tanda tangani JWT pakai HS256
    }

    /** @return array<string, mixed> claims; lempar 401 bila rusak/kedaluwarsa/tanda tangan salah */
    public static function verify(string $token): array // Verifikasi token JWT yang dikirim klien
    {
        $key  = self::secret();                         // Ambil secret di luar try: secret kosong = error 500 server, bukan 401 klien
        $algo = (string) Config::get('auth.jwt_algo', 'HS256'); // Algoritma enkripsi tanda tangan (default HS256)
        try {
            return (array) JWT::decode($token, new Key($key, $algo)); // Validasi tanda tangan & exp; kembalikan isi payload
        } catch (\Throwable $e) { // Jika token dipalsukan, rusak, atau sudah expired
            throw HttpException::unauthorized('Token tidak valid atau sudah kedaluwarsa.'); // Tolak 401
        }
    }

    private static function secret(): string // Ambil JWT_SECRET dari .env dan pastikan cukup kuat
    {
        $s = (string) Config::get('auth.jwt_secret', ''); // Baca JWT_SECRET
        if (strlen($s) < 32) { // Wajib minimal 32 karakter agar aman dari brute-force
            throw new \RuntimeException('JWT_SECRET belum diatur di .env (minimal 32 karakter).'); // Error server 500
        }
        return $s; // Kembalikan secret
    }
}
