<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Middleware; // Namespace folder app/middleware/

use App\Core\Config; // Pembaca daftar origin/method yang diizinkan di config/cors.php
use App\Core\Request; // Objek request masuk

/** Dipanggil dari public/index.php sebelum routing agar preflight OPTIONS terjawab. */
final class CorsMiddleware // Pengatur izin CORS agar browser/PWA dari port/domain lain boleh akses API
{
    public function handle(Request $req): void // Cek header Origin & balas header CORS
    {
        $cfg    = Config::get('cors'); // Baca aturan CORS dari config/cors.php
        $origin = $req->header('origin'); // Ambil asal domain pengirim request (mis. http://localhost)

        if ($origin !== null) { // Jika request datang dari browser lintas-origin
            $allowed = in_array('*', $cfg['allowed_origins'], true) || in_array($origin, $cfg['allowed_origins'], true); // Cek apakah origin diizinkan
            if ($allowed) {
                header('Access-Control-Allow-Origin: ' . $origin); // Izinkan origin tersebut
                header('Vary: Origin'); // Beri tahu cache browser bahwa respons bergantung pada Origin
                header('Access-Control-Allow-Methods: ' . $cfg['allowed_methods']); // Method yang boleh (GET, POST, PUT, DELETE, OPTIONS)
                header('Access-Control-Allow-Headers: ' . $cfg['allowed_headers']); // Header yang boleh (Authorization, Content-Type)
                header('Access-Control-Max-Age: ' . $cfg['max_age']); // Lama browser boleh menyimpan hasil izin preflight
                header('Access-Control-Expose-Headers: Content-Disposition');   // Ekspos nama file unduhan Excel agar terbaca JS
            }
        }

        if ($req->method === 'OPTIONS') { // Jika ini cuma pengecekan preflight browser sebelum request asli
            http_response_code(204); // Balas 204 No Content (sukses tanpa body)
            exit; // Hentikan eksekusi di sini, tidak perlu lanjut ke Router
        }
    }
}
