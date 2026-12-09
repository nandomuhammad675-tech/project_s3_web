<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\ResponseHelper;
use App\Services\TahunAjaranService;

// Controller Admin untuk CRUD data tahun ajaran serta mengaktifkan satu tahun ajaran berjalan
final class TahunAjaranController
{
    public function index(Request $req): void // GET /api/admin/tahun-ajaran (daftar seluruh tahun ajaran)
    {
        ResponseHelper::success('OK', (new TahunAjaranService())->daftar()); // Ambil semua tahun ajaran lewat TahunAjaranService::daftar() & balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/tahun-ajaran/{id} (detail satu tahun ajaran)
    {
        ResponseHelper::success('OK', (new TahunAjaranService())->detail($req->id())); // Ambil detail berdasarkan $req->id() via TahunAjaranService::detail() & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/tahun-ajaran (tambah tahun ajaran baru)
    {
        ResponseHelper::created('Tahun ajaran berhasil dibuat.', (new TahunAjaranService())->buat($req->json())); // Simpan body $req->json() lewat TahunAjaranService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/tahun-ajaran/{id} (perbarui data tahun ajaran)
    {
        ResponseHelper::success('Tahun ajaran diperbarui.', (new TahunAjaranService())->ubah($req->id(), $req->json())); // Perbarui tahun ajaran $req->id() dengan $req->json() lewat TahunAjaranService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/tahun-ajaran/{id} (hapus tahun ajaran)
    {
        (new TahunAjaranService())->hapus($req->id()); // Hapus tahun ajaran $req->id() lewat TahunAjaranService::hapus()
        ResponseHelper::success('Tahun ajaran berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }

    public function aktifkan(Request $req): void // PUT /api/admin/tahun-ajaran/{id}/aktifkan (jadikan tahun ajaran aktif)
    {
        ResponseHelper::success('Tahun ajaran diaktifkan.', (new TahunAjaranService())->aktifkan($req->id())); // Aktifkan tahun ajaran $req->id() (dan nonaktifkan lainnya) via TahunAjaranService::aktifkan(), balas 200 OK
    }
}
