<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Public; // Namespace controller API publik website sekolah (tanpa login)

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\GuruService; // Service pembaca profil publik guru (field terbatas / whitelist)

final class GuruController // Controller publik daftar guru & staf sekolah (read-only, tanpa data sensitif)
{
    /** GET /api/public/guru: nama, NIP, jabatan, foto, ekskul (nama ekstrakurikuler yang diajar) (tanpa email/telepon; NFR-SEC-08). */
    public function index(Request $req): void // GET /api/public/guru -> tampilkan profil publik guru tanpa email/telepon
    {
        ResponseHelper::success('OK', (new GuruService())->publik()); // Panggil GuruService::publik() lalu balas 200 OK
    }
}
