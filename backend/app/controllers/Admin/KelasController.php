<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\KelasService;

// Controller Admin untuk CRUD data master kelas per tahun ajaran
final class KelasController
{
    /** GET /api/admin/kelas?id_tahun_ajaran= */
    public function index(Request $req): void // GET /api/admin/kelas?id_tahun_ajaran= (daftar kelas dengan filter tahun ajaran)
    {
        ResponseHelper::success('OK', (new KelasService())->daftar(Pagination::angka($req, 'id_tahun_ajaran'), Pagination::dari($req))); // Baca angka ?id_tahun_ajaran= & paginasi $req, panggil KelasService::daftar(), balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/kelas/{id} (detail satu kelas)
    {
        ResponseHelper::success('OK', (new KelasService())->detail($req->id())); // Ambil detail kelas $req->id() via KelasService::detail() & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/kelas (tambah kelas baru)
    {
        ResponseHelper::created('Kelas berhasil dibuat.', (new KelasService())->buat($req->json())); // Simpan body $req->json() lewat KelasService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/kelas/{id} (perbarui data kelas/wali kelas)
    {
        ResponseHelper::success('Kelas diperbarui.', (new KelasService())->ubah($req->id(), $req->json())); // Perbarui kelas $req->id() pakai $req->json() via KelasService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/kelas/{id} (hapus kelas)
    {
        (new KelasService())->hapus($req->id()); // Hapus kelas $req->id() lewat KelasService::hapus()
        ResponseHelper::success('Kelas berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
