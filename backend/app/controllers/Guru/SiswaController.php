<?php
declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\GuruKelasService;

final class SiswaController
{
    /** GET /api/guru/siswa?id_kelas= : siswa aktif pada kelas sendiri (Wali Kelas) atau kelas ajar (Guru Mapel). */
    public function index(Request $req): void
    {
        $idKelas = Pagination::angka($req, 'id_kelas');
        ResponseHelper::success('OK', (new GuruKelasService())->siswa($req->get('guru'), $idKelas));
    }

    /** GET /api/guru/kelas : daftar kelas yang diajar guru pada tahun ajaran aktif. */
    public function kelas(Request $req): void
    {
        ResponseHelper::success('OK', (new GuruKelasService())->kelas($req->get('guru')));
    }
}
