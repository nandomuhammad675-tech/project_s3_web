<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\ResponseHelper;
use App\Services\DasborAbsensiService;
use App\Validators\AbsensiValidator;

// Controller Admin untuk dasbor pemantauan status absensi harian seluruh kelas (read-only)
final class DasborController
{
    /** GET /api/admin/dasbor/absensi?date= : status absensi seluruh kelas pada tahun ajaran aktif (read-only). */
    public function absensi(Request $req): void // GET /api/admin/dasbor/absensi?date=YYYY-MM-DD
    {
        $tanggal = AbsensiValidator::tanggalQuery($req->query('date')); // Validasi query ?date= (default hari ini jika kosong) via AbsensiValidator
        ResponseHelper::success('OK', (new DasborAbsensiService())->untukAdmin($tanggal)); // Ambil rekap absensi seluruh kelas via DasborAbsensiService & balas 200 OK
    }
}
