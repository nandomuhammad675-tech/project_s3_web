<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Guru; // Namespace controller khusus role Guru (wali kelas)

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\GuruKelasService; // Service pembaca daftar siswa aktif pada kelas wali

final class SiswaController // Controller daftar siswa kelas sendiri untuk Guru
{
    /** GET /api/guru/siswa: siswa aktif kelas sendiri. */
    public function index(Request $req): void // GET /api/guru/siswa -> tampilkan seluruh siswa aktif di kelas yang diampu guru
    {
        ResponseHelper::success('OK', (new GuruKelasService())->siswa($req->get('guru'))); // Panggil GuruKelasService::siswa() dengan konteks $req->get('guru') lalu balas 200 OK
    }
}
