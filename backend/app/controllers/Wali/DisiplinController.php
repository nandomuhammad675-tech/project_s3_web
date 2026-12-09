<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Wali; // Namespace controller khusus role Wali Murid

use App\Core\HttpException; // Exception HTTP untuk menolak query salah format (400)
use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON seragam
use App\Services\WaliService; // Service baca catatan kedisiplinan anak

final class DisiplinController // Controller read-only catatan kedisiplinan anak bagi Wali Murid
{
    /** GET /api/wali/disiplin?bulan=YYYY-MM (opsional): catatan kedisiplinan siswa pada token, tahun ajaran aktif. */
    public function index(Request $req): void // GET /api/wali/disiplin -> daftar catatan pelanggaran kedisiplinan anak
    {
        $bulan = $req->query('bulan'); // Ambil filter opsional ?bulan= dari query string
        if ($bulan !== null && $bulan !== '' && (!is_string($bulan) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan))) { // Validasi format bulan YYYY-MM
            throw HttpException::badRequest('Parameter bulan harus berformat YYYY-MM.');
        }
        $wali = $req->get('wali'); // Ambil identitas siswa dari token JWT (disuntik WaliMiddleware)
        ResponseHelper::success('OK', (new WaliService())->disiplin( // Panggil WaliService::disiplin() memakai id_siswa token lalu balas 200 OK
            (int) $wali['id_siswa'],
            ($bulan === null || $bulan === '') ? null : (string) $bulan
        ));
    }
}
