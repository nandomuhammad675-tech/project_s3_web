<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Public; // Namespace controller API publik website sekolah (tanpa login)

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\Pagination; // Helper parsing ?page= dan ?per_page= (default 20, maks 100)
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\GaleriService; // Service pembaca foto galeri mandiri untuk website publik

final class GaleriController // Controller publik galeri foto sekolah (read-only)
{
    /** GET /api/public/galeri : hanya galeri mandiri (id_event NULL); foto event datang bersama /api/public/event. */
    public function index(Request $req): void // GET /api/public/galeri -> tampilkan galeri foto mandiri dengan pagination
    {
        ResponseHelper::success('OK', (new GaleriService())->publikMandiri(Pagination::dari($req, 20, 100))); // Panggil GaleriService::publikMandiri() lalu balas 200 OK
    }
}
