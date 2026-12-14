<?php
declare(strict_types=1);

namespace App\Controllers\Wali;

use App\Core\Request;
use App\Helpers\ResponseHelper;
use App\Services\WaliService;

final class PiketController
{
    /** GET /api/wali/piket: jadwal piket kelas anak (Senin-Sabtu). */
    public function index(Request $req): void
    {
        $wali = $req->get('wali');
        ResponseHelper::success('OK', (new WaliService())->piket((int) $wali['id_siswa']));
    }
}
