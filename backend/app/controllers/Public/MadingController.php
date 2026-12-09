<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Public; // Namespace controller API publik website sekolah (tanpa login)

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\Pagination; // Helper parsing ?page= dan ?per_page= (default 20, maks 100)
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\MadingService; // Service pembaca karya majalah dinding (mading) siswa yang tampil publik

final class MadingController // Controller publik daftar karya mading siswa (read-only)
{
    /** GET /api/public/mading?kategori=&page=&per_page= : karya dengan status_tampil = 1; kategori = teks bebas (lihat `kategori_tersedia`). */
    public function index(Request $req): void // GET /api/public/mading -> tampilkan karya mading publik dengan filter opsional ?kategori= & pagination
    {
        $k = $req->query('kategori'); // Ambil filter opsional ?kategori= dari query string
        $kategori = is_string($k) && trim($k) !== '' ? mb_substr(trim($k), 0, 50) : null; // Rapikan spasi & batasi panjang kategori maks 50 karakter
        ResponseHelper::success('OK', (new MadingService())->publik(Pagination::dari($req, 20, 100), $kategori)); // Panggil MadingService::publik() lalu balas 200 OK
    }
}
