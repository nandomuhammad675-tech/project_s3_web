<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\EventService;
use App\Validators\KontenValidator;

// Controller Admin untuk CRUD konten kegiatan/event, prestasi, dan kolaborasi website
final class EventController
{
    /** GET /api/admin/event?kategori= : semua event, termasuk yang disembunyikan. */
    public function index(Request $req): void // GET /api/admin/event?kategori= (daftar semua event dengan filter kategori opsional)
    {
        $kategori = $req->query('kategori'); // Baca filter kategori dari query string ?kategori=
        if ($kategori !== null && $kategori !== '' && !in_array($kategori, KontenValidator::KATEGORI_EVENT, true)) { // Cek kategori harus masuk daftar whitelist KontenValidator
            throw HttpException::badRequest('Parameter kategori harus salah satu dari: ' . implode(', ', KontenValidator::KATEGORI_EVENT) . '.'); // Balas 400 Bad Request jika kategori tidak valid
        }
        ResponseHelper::success('OK', (new EventService())->daftar(($kategori === null || $kategori === '') ? null : (string) $kategori, Pagination::dari($req))); // Panggil EventService::daftar() dengan filter & paginasi $req, lalu balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/event/{id} (detail satu kegiatan/event)
    {
        ResponseHelper::success('OK', (new EventService())->detail($req->id())); // Ambil detail berdasarkan $req->id() via EventService & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/event (buat kegiatan/event baru)
    {
        ResponseHelper::created('Kegiatan berhasil dibuat.', (new EventService())->buat($req->json())); // Kirim body $req->json() ke EventService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/event/{id} (ubah data kegiatan/event)
    {
        ResponseHelper::success('Kegiatan diperbarui.', (new EventService())->ubah($req->id(), $req->json())); // Perbarui event $req->id() dengan $req->json() via EventService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/event/{id} (hapus kegiatan beserta galeri terkait)
    {
        (new EventService())->hapus($req->id()); // Hapus event $req->id() beserta foto galeri terkait lewat EventService::hapus()
        ResponseHelper::success('Kegiatan dan galeri terkaitnya berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
