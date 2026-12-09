<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Public; // Namespace controller API publik website sekolah (tanpa login)

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\PengaturanService; // Service pembaca pengaturan publik (hanya URL PPDB & video profil)

final class PengaturanController // Controller publik pengaturan tautan sekolah (read-only, field whitelist)
{
    /** GET /api/public/pengaturan : hanya ppdb_form_url dan video_profil_url (daftar putih). */
    public function index(Request $req): void // GET /api/public/pengaturan -> ambil tautan publik (PPDB & video profil)
    {
        ResponseHelper::success('OK', (new PengaturanService())->publik()); // Panggil PengaturanService::publik() lalu balas 200 OK
    }
}
