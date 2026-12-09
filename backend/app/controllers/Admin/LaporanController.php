<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Exports\LaporanExporter;
use App\Helpers\ResponseHelper;
use App\Services\LaporanService;
use App\Validators\AkademikValidator;

// Controller Admin (read-only) untuk pratinjau JSON dan ekspor unduhan Excel (.xlsx) laporan semester/tahunan
final class LaporanController
{
    /** GET /api/admin/laporan?semester=&tahun_ajaran=&kelas= : preview JSON (read-only). */
    public function index(Request $req): void // GET /api/admin/laporan (pratinjau JSON laporan akademik)
    {
        ResponseHelper::success('OK', (new LaporanService())->untukAdmin(AkademikValidator::laporan($req))); // Validasi filter query $req via AkademikValidator::laporan(), ambil data dari LaporanService & balas 200 OK
    }

    /** GET /api/admin/laporan/excel?semester=&tahun_ajaran=&kelas=&jenis=absensi|nilai|semua : unduh XLSX. */
    public function excel(Request $req): void // GET /api/admin/laporan/excel (unduh file Excel .xlsx laporan)
    {
        $p = AkademikValidator::laporan($req); // Validasi query filter (semester, tahun_ajaran, kelas, jenis) dari $req
        $laporan = (new LaporanService())->untukAdmin($p); // Ambil data rekap lengkap laporan lewat LaporanService::untukAdmin()
        LaporanExporter::kirim(LaporanExporter::buat($laporan, $p['jenis']), LaporanExporter::namaFile($laporan['meta'])); // Bangun workbook sesuai jenis & kirim stream download file Excel (.xlsx)
    }
}
