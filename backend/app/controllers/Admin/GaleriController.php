<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\GaleriService;

// Controller Admin untuk CRUD foto galeri sekolah (galeri terkait event maupun galeri mandiri)
final class GaleriController
{
    /** GET /api/admin/galeri?id_event=N atau ?mandiri=1 (hanya galeri tanpa event) */
    public function index(Request $req): void // GET /api/admin/galeri (daftar foto galeri dengan filter id_event/mandiri)
    {
        $mandiri = in_array($req->query('mandiri'), ['1', 'true'], true); // Konversi query ?mandiri=1|true menjadi boolean (hanya foto tanpa event)
        ResponseHelper::success('OK', (new GaleriService())->daftar(Pagination::angka($req, 'id_event'), $mandiri, Pagination::dari($req))); // Panggil GaleriService::daftar() dengan angka ?id_event=, flag mandiri & paginasi, balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/galeri/{id} (detail satu foto galeri)
    {
        ResponseHelper::success('OK', (new GaleriService())->detail($req->id())); // Ambil detail berdasarkan $req->id() via GaleriService & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/galeri (tambah foto galeri baru)
    {
        ResponseHelper::created('Foto galeri berhasil dibuat.', (new GaleriService())->buat($req->json())); // Simpan body $req->json() lewat GaleriService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/galeri/{id} (ubah metadata/gambar galeri)
    {
        ResponseHelper::success('Foto galeri diperbarui.', (new GaleriService())->ubah($req->id(), $req->json())); // Perbarui galeri $req->id() dengan $req->json() lewat GaleriService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/galeri/{id} (hapus foto galeri)
    {
        (new GaleriService())->hapus($req->id()); // Hapus data galeri $req->id() lewat GaleriService::hapus()
        ResponseHelper::success('Foto galeri berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
