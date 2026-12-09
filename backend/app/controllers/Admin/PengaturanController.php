<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\ResponseHelper;
use App\Services\PengaturanService;

// Controller Admin untuk membaca & memperbarui pengaturan website (URL Google Form PPDB & video profil)
final class PengaturanController
{
    public function show(Request $req): void // GET /api/admin/pengaturan (ambil pengaturan aktif untuk panel admin)
    {
        ResponseHelper::success('OK', (new PengaturanService())->admin()); // Ambil data pengaturan lewat PengaturanService::admin() & balas 200 OK
    }

    /** PUT /api/admin/pengaturan {ppdb_form_url?, video_profil_url?}: pengubah dan waktu tercatat. */
    public function update(Request $req): void // PUT /api/admin/pengaturan (simpan perubahan URL PPDB / video profil)
    {
        ResponseHelper::success('Pengaturan diperbarui.', (new PengaturanService())->ubah((int) $req->get('auth')['id_user'], $req->json())); // Catat ID admin pengubah dari $req->get('auth') & simpan $req->json() via PengaturanService::ubah(), balas 200 OK
    }
}
