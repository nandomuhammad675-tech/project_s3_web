<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Core; // Namespace folder app/core/

/** Pembaca .env dan file config/*.php (notasi titik: "database.host"). */
final class Config // Helper terpusat untuk membaca pengaturan dari .env dan folder config/
{
    /** @var array<string, array> */
    private static array $cache = []; // Cache isi file config/*.php agar tidak dibaca ulang berkali-kali

    public static function env(string $key, mixed $default = null): mixed // Ambil 1 variabel dari .env atau environment server
    {
        $v = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key); // Cek urutan: $_ENV -> $_SERVER -> getenv()
        return ($v === false || $v === null || $v === '') ? $default : $v; // Jika kosong, pakai nilai $default
    }

    public static function get(string $key, mixed $default = null): mixed // Ambil isi config pakai notasi titik (mis. "auth.jwt_secret")
    {
        $parts = explode('.', $key); // Pecah string berdasarkan titik -> ['auth', 'jwt_secret']
        $file  = array_shift($parts); // Bagian pertama adalah nama file di folder config/ (mis. 'auth')

        if (!isset(self::$cache[$file])) { // Jika file config ini belum pernah dimuat
            $path = dirname(__DIR__, 2) . '/config/' . $file . '.php'; // Susun path ke backend/config/<nama>.php
            self::$cache[$file] = is_file($path) ? (require $path) : []; // Muat array config atau [] jika file tidak ada
        }

        $value = self::$cache[$file]; // Mulai telusuri dari array utama file config
        foreach ($parts as $p) { // Telusuri tiap sub-key bersarang
            if (!is_array($value) || !array_key_exists($p, $value)) { // Jika key tidak ditemukan
                return $default; // Kembalikan nilai default
            }
            $value = $value[$p]; // Turun ke level array berikutnya
        }
        return $value; // Kembalikan nilai config yang dicari
    }
}
