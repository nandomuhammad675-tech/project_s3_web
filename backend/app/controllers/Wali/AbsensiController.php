<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Wali; // Namespace controller khusus role Wali Murid (read-only)

use App\Core\HttpException; // Exception HTTP untuk menolak query yang tidak valid (400 Bad Request)
use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON seragam
use App\Services\WaliService; // Service khusus data akademik anak bagi Wali Murid

final class AbsensiController // Controller baca rekap absensi anak bagi Wali Murid
{
    /** GET /api/wali/absensi?semester=ganjil|genap&bulan=YYYY-MM (keduanya opsional): rekap absensi siswa pada token. */
    public function index(Request $req): void // GET /api/wali/absensi -> lihat riwayat & rekap absensi anak sendiri
    {
        $semester = $req->query('semester'); // Ambil filter opsional ?semester= dari query string
        if ($semester !== null && $semester !== '' && !in_array($semester, ['ganjil', 'genap'], true)) { // Tolak jika nilai semester bukan ganjil/genap
            throw HttpException::badRequest('Parameter semester harus ganjil atau genap.');
        }
        $bulan = $req->query('bulan'); // Ambil filter opsional ?bulan= dari query string
        if ($bulan !== null && $bulan !== '' && (!is_string($bulan) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan))) { // Pastikan format bulan YYYY-MM (01..12)
            throw HttpException::badRequest('Parameter bulan harus berformat YYYY-MM.');
        }
        $wali = $req->get('wali'); // Ambil identitas siswa dari token JWT (diisi oleh WaliMiddleware)
        ResponseHelper::success('OK', (new WaliService())->absensi( // Panggil WaliService::absensi() memakai id_siswa dari token, lalu balas 200 OK
            (int) $wali['id_siswa'],
            ($semester === null || $semester === '') ? null : (string) $semester,
            ($bulan === null || $bulan === '') ? null : (string) $bulan
        ));
    }
}
