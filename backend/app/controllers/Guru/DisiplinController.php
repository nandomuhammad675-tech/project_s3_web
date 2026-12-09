<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Guru; // Namespace controller khusus role Guru (wali kelas)

use App\Core\Request; // Objek request HTTP masuk (query, path id, body JSON, konteks guru)
use App\Helpers\Pagination; // Helper parsing ?page=, ?per_page=, dan filter integer query
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\DisiplinService; // Service logika bisnis catatan kedisiplinan siswa

/** Tidak ada method destroy: catatan kedisiplinan tidak dapat dihapus (DELETE => 405). */
final class DisiplinController // Controller pengelolaan catatan kedisiplinan kelas sendiri (tanpa hapus)
{
    /** GET /api/guru/disiplin?id_siswa= (opsional) */
    public function index(Request $req): void // GET /api/guru/disiplin -> daftar catatan kedisiplinan kelas guru (opsional filter ?id_siswa= & pagination)
    {
        $hasil = (new DisiplinService())->daftar($req->get('guru'), Pagination::angka($req, 'id_siswa'), Pagination::dari($req, 100)); // Panggil DisiplinService::daftar() dengan konteks guru dari GuruMiddleware
        ResponseHelper::success('OK', $hasil); // Balas 200 OK dengan daftar catatan + meta pagination
    }

    public function show(Request $req): void // GET /api/guru/disiplin/{id} -> detail 1 catatan kedisiplinan kelas sendiri
    {
        ResponseHelper::success('OK', (new DisiplinService())->detail($req->get('guru'), $req->id())); // Ambil id path lewat $req->id(), panggil DisiplinService::detail(), balas 200 OK
    }

    public function store(Request $req): void // POST /api/guru/disiplin -> buat catatan kedisiplinan baru
    {
        ResponseHelper::created('Catatan kedisiplinan berhasil disimpan.', (new DisiplinService())->buat($req->get('guru'), $req->json())); // Kirim konteks guru & payload $req->json() ke DisiplinService::buat(), balas 201 Created
    }

    public function update(Request $req): void // PUT /api/guru/disiplin/{id} -> ubah catatan kedisiplinan yang ada
    {
        ResponseHelper::success('Catatan kedisiplinan diperbarui.', (new DisiplinService())->ubah($req->get('guru'), $req->id(), $req->json())); // Kirim guru, $req->id(), & $req->json() ke DisiplinService::ubah(), balas 200 OK
    }
}
