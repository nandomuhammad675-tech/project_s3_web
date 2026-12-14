<?php
declare(strict_types=1);

namespace App\Controllers\Wali;

use App\Core\Request;
use App\Helpers\ResponseHelper;
use App\Services\WaliService;

final class SiswaController
{
    /** GET /api/wali/siswa: profil siswa + status absensi hari ini. */
    public function show(Request $req): void
    {
        $wali = $req->get('wali');
        ResponseHelper::success('OK', (new WaliService())->profil((int) $wali['id_siswa']));
    }
}
