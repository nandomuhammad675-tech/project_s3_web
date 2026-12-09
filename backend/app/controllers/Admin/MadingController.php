<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\MadingService;

// Controller Admin untuk CRUD karya mading (majalah dinding digital) website sekolah
final class MadingController
{
    public function index(Request $req): void // GET /api/admin/mading (daftar karya mading berpaginasi)
    {
        ResponseHelper::success('OK', (new MadingService())->daftar(Pagination::dari($req))); // Panggil MadingService::daftar() dengan paginasi $req & balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/mading/{id} (detail satu karya mading)
    {
        ResponseHelper::success('OK', (new MadingService())->detail($req->id())); // Ambil detail berdasarkan $req->id() via MadingService::detail() & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/mading (tambah karya mading baru)
    {
        ResponseHelper::created('Karya mading berhasil dibuat.', (new MadingService())->buat($req->json())); // Simpan body $req->json() lewat MadingService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/mading/{id} (perbarui karya mading)
    {
        ResponseHelper::success('Karya mading diperbarui.', (new MadingService())->ubah($req->id(), $req->json())); // Perbarui mading $req->id() dengan $req->json() lewat MadingService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/mading/{id} (hapus karya mading)
    {
        (new MadingService())->hapus($req->id()); // Hapus karya mading $req->id() lewat MadingService::hapus()
        ResponseHelper::success('Karya mading berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
