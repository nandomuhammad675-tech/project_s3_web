<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Guru; // Namespace controller khusus role Guru (wali kelas)

use App\Core\HttpException; // Exception HTTP untuk menolak query salah (400 Bad Request)
use App\Core\Request; // Objek request HTTP masuk (query, path id, body JSON, konteks guru)
use App\Helpers\Pagination; // Helper parsing filter angka query & pagination
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\NilaiService; // Service aturan bisnis CRUD nilai UH/ASTS/ASAS

final class NilaiController // Controller CRUD nilai siswa kelas sendiri (hapus hanya diizinkan untuk UH di Service)
{
    /** GET /api/guru/nilai?id_mapel=&semester=&id_siswa= (semua opsional) */
    public function index(Request $req): void // GET /api/guru/nilai -> daftar nilai kelas sendiri dengan filter opsional
    {
        $semester = $req->query('semester'); // Ambil filter opsional ?semester= dari query string
        if ($semester !== null && $semester !== '' && !in_array($semester, ['ganjil', 'genap'], true)) { // Validasi nilai semester hanya ganjil/genap
            throw HttpException::badRequest('Parameter semester harus ganjil atau genap.');
        }
        $filter = [ // Susun filter mapel, siswa, dan semester dari query string
            'id_mapel' => Pagination::angka($req, 'id_mapel'),
            'id_siswa' => Pagination::angka($req, 'id_siswa'),
            'semester' => ($semester === null || $semester === '') ? null : (string) $semester,
        ];
        ResponseHelper::success('OK', (new NilaiService())->daftar($req->get('guru'), $filter, Pagination::dari($req, 100))); // Panggil NilaiService::daftar() untuk kelas $req->get('guru'), balas 200 OK
    }

    public function show(Request $req): void // GET /api/guru/nilai/{id} -> detail 1 catatan nilai siswa
    {
        ResponseHelper::success('OK', (new NilaiService())->detail($req->get('guru'), $req->id())); // Ambil id path via $req->id(), panggil NilaiService::detail(), balas 200 OK
    }

    public function store(Request $req): void // POST /api/guru/nilai -> simpan nilai baru (UH/ASTS/ASAS)
    {
        ResponseHelper::created('Nilai berhasil disimpan.', (new NilaiService())->buat($req->get('guru'), $req->json())); // Kirim konteks guru & payload $req->json() ke NilaiService::buat(), balas 201 Created
    }

    public function update(Request $req): void // PUT /api/guru/nilai/{id} -> ubah nilai yang sudah ada
    {
        ResponseHelper::success('Nilai diperbarui.', (new NilaiService())->ubah($req->get('guru'), $req->id(), $req->json())); // Kirim guru, $req->id(), & $req->json() ke NilaiService::ubah(), balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/guru/nilai/{id} -> hapus nilai (hanya jenis UH; ASTS/ASAS ditolak di Service)
    {
        (new NilaiService())->hapus($req->get('guru'), $req->id()); // Validasi & hapus nilai UH via NilaiService::hapus()
        ResponseHelper::success('Nilai UH berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
