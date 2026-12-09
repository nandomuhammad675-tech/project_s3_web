<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Core; // Namespace folder app/core/

final class Request // Pembungkus seluruh data HTTP masuk (method, path, query, JSON, header, IP)
{
    private ?array $json = null; // Cache hasil decode body JSON
    private array $params = []; // Parameter dari pola URL (mis. {id})
    private array $attributes = []; // Data titipan Middleware (mis. 'auth', 'guru', 'wali')

    private function __construct( // Constructor private: buat objek hanya lewat Request::capture()
        public readonly string $method, // HTTP Method (GET/POST/PUT/DELETE/OPTIONS)
        public readonly string $path, // Path bersih setelah base_path (mis. /api/guru/absensi)
        private array $query, // Parameter URL setelah tanda ? ($_GET)
        private string $rawBody, // Isi mentah body HTTP dari klien
        private array $headers, // Semua header HTTP (nama sudah lowercase)
        public readonly string $ip // Alamat IP pengirim request (untuk RateLimiter)
    ) {}

    public static function capture(string $basePath = ''): self // Tangkap seluruh request masuk dari PHP superglobal
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'); // Ambil HTTP method dalam huruf besar

        // Di Apache/XAMPP backend berada di subfolder (mis. /si-kesa/backend/public).
        // Bila APP_BASE_PATH kosong, turunkan otomatis dari lokasi index.php.
        if ($basePath === '') {
            $script = (string) ($_SERVER['SCRIPT_NAME'] ?? ''); // Contoh: /si-kesa/backend/public/index.php
            if (str_ends_with($script, '/index.php')) {
                $basePath = rtrim(dirname($script), '/\\'); // Hasil: /si-kesa/backend/public
            }
        }

        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'; // Ambil path URL tanpa query ?...
        $uri = rawurldecode($uri); // Decode karakter %20 dll
        if ($basePath !== '' && str_starts_with($uri, $basePath)) { // Potong prefix folder XAMPP di depan URL
            $uri = substr($uri, strlen($basePath));
        }
        $path = '/' . trim($uri, '/'); // Rapikan garis miring agar selalu diawali 1 "/"

        $headers = []; // Kumpulkan semua header HTTP ke array lowercase
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) { // Header biasa di $_SERVER diawali HTTP_
                $headers[strtolower(str_replace('_', '-', substr($k, 5)))] = (string) $v; // Contoh: HTTP_AUTHORIZATION -> authorization
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) { // Content-Type kadang tidak diawali HTTP_
            $headers['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }
        if (!isset($headers['authorization']) && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) { // Fallback Apache rewrite agar header Bearer tetap terbaca
            $headers['authorization'] = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        // Sengaja hanya REMOTE_ADDR: X-Forwarded-For mudah dipalsukan dan merusak rate limit.
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'); // Ambil IP asli koneksi

        return new self($method, $path, $_GET, (string) file_get_contents('php://input'), $headers, $ip); // Buat & kembalikan objek Request
    }

    public function header(string $name): ?string // Ambil nilai 1 header HTTP (tidak peka huruf besar/kecil)
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function bearerToken(): ?string // Ekstrak token JWT dari header "Authorization: Bearer <token>"
    {
        $h = $this->header('authorization'); // Baca header authorization
        return ($h !== null && preg_match('/^Bearer\s+(\S+)$/i', $h, $m)) ? $m[1] : null; // Ambil teks setelah "Bearer "
    }

    public function query(string $key, mixed $default = null): mixed // Ambil 1 parameter query string (?key=val)
    {
        return $this->query[$key] ?? $default;
    }

    /** Body JSON sebagai array. Body kosong = []. Body bukan JSON object/array = 400. */
    public function json(): array
    {
        if ($this->json === null) { // Decode sekali saja lalu simpan di cache $this->json
            if (trim($this->rawBody) === '') { // Jika body kosong
                $this->json = [];
            } else {
                $data = json_decode($this->rawBody, true); // Ubah teks JSON jadi array asosiatif PHP
                if (!is_array($data)) { // Jika format JSON rusak/tidak valid
                    throw HttpException::badRequest('Body harus berupa JSON yang valid.'); // Lempar 400 Bad Request
                }
                $this->json = $data;
            }
        }
        return $this->json; // Kembalikan array body JSON
    }

    public function setParams(array $p): void { $this->params = $p; } // Dipanggil Router untuk mengisi parameter URL ({id})

    public function param(string $name): ?string { return $this->params[$name] ?? null; } // Ambil 1 parameter URL sebagai string

    /** Parameter rute {id} sebagai integer (rute {id} sudah dibatasi \d+ oleh Router). */
    public function id(string $name = 'id'): int { return (int) ($this->params[$name] ?? 0); } // Ambil parameter {id} sebagai int

    public function set(string $key, mixed $value): void { $this->attributes[$key] = $value; } // Titip data dari Middleware (mis. $req->set('guru', ...))

    public function get(string $key, mixed $default = null): mixed { return $this->attributes[$key] ?? $default; } // Ambil data titipan Middleware di Controller
}
