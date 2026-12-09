<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\EkstrakurikulerService;

// Controller Admin untuk CRUD data ekstrakurikuler sekolah (tampil di website publik)
final class EkstrakurikulerController
{
    public function index(Request $req): void // GET /api/admin/ekstrakurikuler (daftar ekstrakurikuler berpaginasi)
    {
        ResponseHelper::success('OK', (new EkstrakurikulerService())->daftar(Pagination::dari($req))); // Panggil EkstrakurikulerService::daftar() dengan paginasi $req & balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/ekstrakurikuler/{id} (detail satu ekstrakurikuler)
    {
        ResponseHelper::success('OK', (new EkstrakurikulerService())->detail($req->id())); // Ambil detail berdasarkan parameter rute $req->id() via EkstrakurikulerService & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/ekstrakurikuler (tambah ekstrakurikuler baru)
    {
        ResponseHelper::created('Ekstrakurikuler berhasil dibuat.', (new EkstrakurikulerService())->buat($req->json())); // Simpan body $req->json() lewat EkstrakurikulerService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/ekstrakurikuler/{id} (perbarui data ekstrakurikuler)
    {
        ResponseHelper::success('Ekstrakurikuler diperbarui.', (new EkstrakurikulerService())->ubah($req->id(), $req->json())); // Perbarui ID $req->id() dengan body $req->json() lewat EkstrakurikulerService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/ekstrakurikuler/{id} (hapus ekstrakurikuler)
    {
        (new EkstrakurikulerService())->hapus($req->id()); // Hapus data sesuai $req->id() melalui EkstrakurikulerService::hapus()
        ResponseHelper::success('Ekstrakurikuler berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
