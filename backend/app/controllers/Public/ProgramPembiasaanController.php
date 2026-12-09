<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Public; // Namespace controller API publik website sekolah (tanpa login)

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\ProgramPembiasaanService; // Service pembaca program pembiasaan harian sekolah

final class ProgramPembiasaanController // Controller publik daftar program pembiasaan sekolah (read-only)
{
    /** GET /api/public/program-pembiasaan: enam program, urut Senin-Sabtu. */
    public function index(Request $req): void // GET /api/public/program-pembiasaan -> tampilkan daftar program pembiasaan Senin-Sabtu
    {
        ResponseHelper::success('OK', (new ProgramPembiasaanService())->publik()); // Panggil ProgramPembiasaanService::publik() lalu balas 200 OK
    }
}
