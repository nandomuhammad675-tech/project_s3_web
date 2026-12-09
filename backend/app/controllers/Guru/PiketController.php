<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Guru; // Namespace controller khusus role Guru (wali kelas)

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\PiketService; // Service CRUD jadwal piket kebersihan kelas

final class PiketController // Controller CRUD jadwal piket kelas sendiri
{
    public function index(Request $req): void // GET /api/guru/piket -> daftar seluruh jadwal piket kelas milik guru
    {
        ResponseHelper::success('OK', (new PiketService())->daftar($req->get('guru'))); // Ambil konteks kelas dari $req->get('guru'), panggil PiketService::daftar(), balas 200 OK
    }

    public function show(Request $req): void // GET /api/guru/piket/{id} -> detail 1 entri piket kelas
    {
        ResponseHelper::success('OK', (new PiketService())->detail($req->get('guru'), $req->id())); // Ambil id path lewat $req->id(), panggil PiketService::detail(), balas 200 OK
    }

    public function store(Request $req): void // POST /api/guru/piket -> tambah jadwal piket baru
    {
        ResponseHelper::created('Jadwal piket berhasil dibuat.', (new PiketService())->buat($req->get('guru'), $req->json())); // Kirim konteks guru & payload $req->json() ke PiketService::buat(), balas 201 Created
    }

    public function update(Request $req): void // PUT /api/guru/piket/{id} -> ubah jadwal piket yang ada
    {
        ResponseHelper::success('Jadwal piket diperbarui.', (new PiketService())->ubah($req->get('guru'), $req->id(), $req->json())); // Kirim guru, $req->id(), & $req->json() ke PiketService::ubah(), balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/guru/piket/{id} -> hapus 1 entri piket
    {
        (new PiketService())->hapus($req->get('guru'), $req->id()); // Hapus jadwal piket via PiketService::hapus()
        ResponseHelper::success('Jadwal piket berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
