<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Wali; // Namespace controller khusus role Wali Murid

use App\Core\HttpException; // Exception HTTP untuk menolak parameter query tidak valid (400)
use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON seragam
use App\Services\WaliService; // Service baca nilai anak untuk Wali Murid

final class NilaiController // Controller read-only nilai akademik anak bagi Wali Murid
{
    /** GET /api/wali/nilai?semester=ganjil|genap (opsional): nilai siswa pada token, tahun ajaran aktif. */
    public function index(Request $req): void // GET /api/wali/nilai -> daftar nilai UH/ASTS/ASAS anak sendiri
    {
        $semester = $req->query('semester'); // Ambil filter opsional ?semester= dari query string
        if ($semester !== null && $semester !== '' && !in_array($semester, ['ganjil', 'genap'], true)) { // Validasi nilai semester hanya ganjil/genap
            throw HttpException::badRequest('Parameter semester harus ganjil atau genap.');
        }
        $wali = $req->get('wali'); // Ambil identitas siswa dari token JWT (disuntik WaliMiddleware)
        ResponseHelper::success('OK', (new WaliService())->nilai((int) $wali['id_siswa'], ($semester === null || $semester === '') ? null : (string) $semester)); // Panggil WaliService::nilai() lalu balas 200 OK
    }
}
