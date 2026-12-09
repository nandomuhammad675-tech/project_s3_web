<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\GuruService;

// Controller Admin untuk CRUD data master Guru beserta akun login internalnya
final class GuruController
{
    /** GET /api/admin/guru?q=nama-atau-nip */
    public function index(Request $req): void // GET /api/admin/guru?q= (daftar guru dengan pencarian nama/NIP + paginasi)
    {
        $q = $req->query('q'); // Ambil kata kunci pencarian opsional dari query string ?q=
        ResponseHelper::success('OK', (new GuruService())->daftar(is_string($q) ? trim($q) : null, Pagination::dari($req))); // Panggil GuruService::daftar() dengan kata kunci + paginasi $req & balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/guru/{id} (detail satu guru)
    {
        ResponseHelper::success('OK', (new GuruService())->detail($req->id())); // Ambil detail guru berdasarkan $req->id() via GuruService & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/guru (tambah guru baru sekaligus akun loginnya)
    {
        ResponseHelper::created('Guru dan akunnya berhasil dibuat.', (new GuruService())->buat($req->json())); // Simpan data guru + akun dari $req->json() via GuruService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/guru/{id} (perbarui data profil guru)
    {
        ResponseHelper::success('Data guru diperbarui.', (new GuruService())->ubah($req->id(), $req->json())); // Perbarui guru $req->id() pakai $req->json() via GuruService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/guru/{id} (hapus data guru)
    {
        (new GuruService())->hapus($req->id()); // Hapus guru $req->id() lewat GuruService::hapus()
        ResponseHelper::success('Guru berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
