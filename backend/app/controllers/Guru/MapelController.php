<?php
declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Request;
use App\Helpers\ResponseHelper;
use App\Services\MapelService;

final class MapelController
{
    /**
     * GET /api/guru/mapel : daftar mata pelajaran yang relevan untuk guru yang sedang login.
     * - Wali Kelas: mapel yang berlaku untuk tingkat kelasnya, dengan flag bisa_input (true bila guru_kelas, false bila guru_mapel).
     * - Guru Mapel: hanya mapel yang diampunya dengan bisa_input = true.
     */
    public function index(Request $req): void
    {
        ResponseHelper::success('OK', (new MapelService())->untukGuru($req->get('guru')));
    }
}
