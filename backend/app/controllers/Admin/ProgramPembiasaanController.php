<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\ResponseHelper;
use App\Services\ProgramPembiasaanService;

// Controller Admin untuk membaca & memperbarui 6 program pembiasaan tetap sekolah (hanya GET dan PUT)
/** Enam program tetap: hanya GET dan PUT (tidak ada tambah/hapus). */
final class ProgramPembiasaanController
{
    public function index(Request $req): void // GET /api/admin/program-pembiasaan (daftar seluruh 6 program pembiasaan)
    {
        ResponseHelper::success('OK', (new ProgramPembiasaanService())->daftar()); // Ambil daftar 6 program tetap lewat ProgramPembiasaanService::daftar() & balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/program-pembiasaan/{id} (detail satu program pembiasaan)
    {
        ResponseHelper::success('OK', (new ProgramPembiasaanService())->detail($req->id())); // Ambil detail berdasarkan $req->id() via ProgramPembiasaanService::detail() & balas 200 OK
    }

    public function update(Request $req): void // PUT /api/admin/program-pembiasaan/{id} (ubah deskripsi/gambar program pembiasaan)
    {
        ResponseHelper::success('Program pembiasaan diperbarui.', (new ProgramPembiasaanService())->ubah($req->id(), $req->json())); // Perbarui program $req->id() dengan $req->json() lewat ProgramPembiasaanService::ubah() & balas 200 OK
    }
}
