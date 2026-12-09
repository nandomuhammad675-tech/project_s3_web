<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Guru; // Namespace controller khusus role Guru

use App\Core\Request; // Objek request HTTP masuk (konteks guru & auth)
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\GuruKelasService; // Service penyusun profil guru beserta info kelas wali

final class ProfileController // Controller profil akun Guru yang sedang login
{
    /** GET /api/guru/me: tetap 200 dengan kelas = null bila Guru belum menjadi wali kelas (TDD §3.1). */
    public function me(Request $req): void // GET /api/guru/me -> ambil biodata guru, username, dan info kelas wali aktif (bisa null)
    {
        ResponseHelper::success('OK', (new GuruKelasService())->profil($req->get('guru'), (string) $req->get('auth')['username'])); // Gabungkan konteks $req->get('guru') & username dari $req->get('auth') lewat GuruKelasService::profil(), balas 200 OK
    }
}
