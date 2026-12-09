<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Core; // Namespace folder app/core/

/** Error yang aman ditampilkan ke klien (pesan + status HTTP). */
class HttpException extends \RuntimeException // Exception khusus error HTTP yang langsung diubah jadi JSON oleh ErrorHandler
{
    public function __construct(
        public readonly int $status, // Kode status HTTP (400, 401, 403, 404, 405, 409, 422, 429)
        string $message, // Pesan error berbahasa Indonesia yang aman ditampilkan ke user
        public readonly array $errors = [], // Rincian error per kolom input (mis. ['nilai' => 'Harus 0-100'])
        ?\Throwable $previous = null // Exception penyebab sebelumnya (opsional)
    ) {
        parent::__construct($message, $status, $previous); // Panggil constructor RuntimeException bawaan PHP
    }

    public static function badRequest(string $m = 'Request tidak valid.', array $e = []): self { return new self(400, $m, $e); } // 400: format parameter/JSON salah
    public static function unauthorized(string $m = 'Unauthorized.'): self { return new self(401, $m); } // 401: belum login / token invalid / expired
    public static function forbidden(string $m = 'Anda tidak berwenang mengakses sumber daya ini.'): self { return new self(403, $m); } // 403: role/akses ditolak
    public static function notFound(string $m = 'Data tidak ditemukan.'): self { return new self(404, $m); } // 404: endpoint/data tidak ditemukan
    public static function methodNotAllowed(string $m = 'Metode tidak tersedia.'): self { return new self(405, $m); } // 405: HTTP method tidak diizinkan (mis. DELETE)
    public static function conflict(string $m, array $e = []): self { return new self(409, $m, $e); } // 409: data duplikat atau masih berelasi
    public static function unprocessable(string $m, array $e = []): self { return new self(422, $m, $e); } // 422: gagal aturan validasi bisnis
    public static function tooManyRequests(string $m = 'Terlalu banyak percobaan. Coba lagi nanti.'): self { return new self(429, $m); } // 429: kena blokir RateLimiter
}
