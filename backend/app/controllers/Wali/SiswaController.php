<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Wali; // Namespace controller khusus role Wali Murid

use App\Core\HttpException; // Exception HTTP untuk respon 404 jika data siswa tidak ditemukan
use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON seragam
use App\Repositories\DataSiswaRepository; // Repository pembaca profil siswa langsung dari database

final class SiswaController // Controller profil anak bagi Wali Murid
{
    /** GET /api/wali/siswa: profil siswa dari token (id dari klien tidak dipakai). */
    public function show(Request $req): void // GET /api/wali/siswa -> tampilkan biodata & kelas aktif siswa milik wali
    {
        $wali   = $req->get('wali'); // Ambil id_siswa dari payload token JWT (diisi oleh WaliMiddleware)
        $profil = (new DataSiswaRepository())->profilWali((int) $wali['id_siswa']); // Baca profil lengkap siswa lewat DataSiswaRepository
        if ($profil === null) { // Jika data siswa tidak ada di DB, lempar 404 Not Found
            throw HttpException::notFound();
        }
        ResponseHelper::success('OK', $profil); // Balas 200 OK beserta data profil siswa
    }
}
