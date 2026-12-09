<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\GuruEkskulService;

// Controller Admin untuk mengelola relasi pembina antara Guru dan Ekstrakurikuler (many-to-many)
final class GuruEkskulController
{
    /** GET /api/admin/guru-ekskul?id_guru=&id_ekskul= (opsional) */
    public function index(Request $req): void // GET /api/admin/guru-ekskul (daftar relasi guru-ekskul dengan filter opsional)
    {
        ResponseHelper::success('OK', (new GuruEkskulService())->daftar( // Panggil GuruEkskulService::daftar() & balas 200 OK
            Pagination::angka($req, 'id_guru'), Pagination::angka($req, 'id_ekskul'), Pagination::dari($req) // Baca query angka id_guru, id_ekskul, dan paginasi dari $req
        ));
    }

    public function store(Request $req): void // POST /api/admin/guru-ekskul (kaitkan guru dengan ekstrakurikuler)
    {
        ResponseHelper::created('Guru berhasil dikaitkan dengan ekstrakurikuler.', (new GuruEkskulService())->buat($req->json())); // Simpan pasangan relasi dari $req->json() lewat GuruEkskulService::buat() & balas 201 Created
    }

    public function destroy(Request $req): void // DELETE /api/admin/guru-ekskul/{id} (lepas keterkaitan guru-ekskul)
    {
        (new GuruEkskulService())->hapus($req->id()); // Hapus relasi sesuai $req->id() lewat GuruEkskulService::hapus()
        ResponseHelper::success('Keterkaitan Guru dan ekstrakurikuler dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
