<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Public; // Namespace controller API publik website sekolah (tanpa login)

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\EkstrakurikulerService; // Service pembaca daftar ekstrakurikuler aktif untuk publik

final class EkstrakurikulerController // Controller publik daftar ekstrakurikuler sekolah (read-only)
{
    /** GET /api/public/ekstrakurikuler */
    public function index(Request $req): void // GET /api/public/ekstrakurikuler -> tampilkan daftar ekstrakurikuler tanpa perlu login
    {
        ResponseHelper::success('OK', (new EkstrakurikulerService())->publik()); // Panggil EkstrakurikulerService::publik() lalu balas 200 OK
    }
}
