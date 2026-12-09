<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Guru; // Namespace controller khusus role Guru

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\Pagination; // Helper parsing ?page= dan ?per_page= (default 200, maks 500)
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\MapelService; // Service pembaca daftar master mata pelajaran

final class MapelController // Controller read-only daftar mata pelajaran untuk dropdown form Guru
{
    /**
     * GET /api/guru/mapel : daftar mata pelajaran (read-only) untuk pilihan pada form Jadwal dan Nilai.
     * Mapel adalah data master milik Admin; Guru hanya membaca. Tidak ada rute tulis di sini.
     */
    public function index(Request $req): void // GET /api/guru/mapel -> ambil daftar master mapel (read-only)
    {
        ResponseHelper::success('OK', (new MapelService())->daftar(Pagination::dari($req, 200, 500))); // Panggil MapelService::daftar() dengan pagination lalu balas 200 OK
    }
}
