<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\MapelService;

// Controller Admin untuk CRUD data master mata pelajaran
final class MapelController
{
    public function index(Request $req): void // GET /api/admin/mapel (daftar mata pelajaran berpaginasi)
    {
        ResponseHelper::success('OK', (new MapelService())->daftar(Pagination::dari($req))); // Panggil MapelService::daftar() dengan paginasi $req & balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/mapel/{id} (detail satu mata pelajaran)
    {
        ResponseHelper::success('OK', (new MapelService())->detail($req->id())); // Ambil detail berdasarkan $req->id() via MapelService::detail() & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/mapel (tambah mata pelajaran baru)
    {
        ResponseHelper::created('Mata pelajaran berhasil dibuat.', (new MapelService())->buat($req->json())); // Simpan body $req->json() lewat MapelService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/mapel/{id} (ubah data mata pelajaran)
    {
        ResponseHelper::success('Mata pelajaran diperbarui.', (new MapelService())->ubah($req->id(), $req->json())); // Perbarui mapel $req->id() pakai $req->json() lewat MapelService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/mapel/{id} (hapus mata pelajaran)
    {
        (new MapelService())->hapus($req->id()); // Hapus mapel $req->id() lewat MapelService::hapus()
        ResponseHelper::success('Mata pelajaran berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
