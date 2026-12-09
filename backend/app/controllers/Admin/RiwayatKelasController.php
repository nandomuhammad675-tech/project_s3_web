<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\RiwayatKelasService;

// Controller Admin untuk CRUD penempatan siswa ke kelas (riwayat kelas & nomor absen) per tahun ajaran
final class RiwayatKelasController
{
    /** GET /api/admin/riwayat-kelas?id_kelas=&id_tahun_ajaran=&id_siswa= */
    public function index(Request $req): void // GET /api/admin/riwayat-kelas (daftar penempatan siswa dengan filter opsional)
    {
        // Kumpulkan filter ID angka opsional dari query string $req
        $filter = [
            'id_kelas'        => Pagination::angka($req, 'id_kelas'),        // Filter opsional berdasarkan ID kelas
            'id_tahun_ajaran' => Pagination::angka($req, 'id_tahun_ajaran'), // Filter opsional berdasarkan ID tahun ajaran
            'id_siswa'        => Pagination::angka($req, 'id_siswa'),        // Filter opsional berdasarkan ID siswa
        ];
        ResponseHelper::success('OK', (new RiwayatKelasService())->daftar($filter, Pagination::dari($req))); // Panggil RiwayatKelasService::daftar() dengan filter + paginasi $req & balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/riwayat-kelas/{id} (detail satu penempatan siswa)
    {
        ResponseHelper::success('OK', (new RiwayatKelasService())->detail($req->id())); // Ambil detail berdasarkan $req->id() via RiwayatKelasService::detail() & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/riwayat-kelas (tempatkan siswa ke kelas)
    {
        ResponseHelper::created('Siswa berhasil ditempatkan.', (new RiwayatKelasService())->buat($req->json())); // Simpan penempatan dari $req->json() lewat RiwayatKelasService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/riwayat-kelas/{id} (ubah nomor absen siswa di kelas)
    {
        ResponseHelper::success('Nomor absen diperbarui.', (new RiwayatKelasService())->ubah($req->id(), $req->json())); // Perbarui penempatan $req->id() dengan $req->json() lewat RiwayatKelasService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/riwayat-kelas/{id} (hapus penempatan siswa dari kelas)
    {
        (new RiwayatKelasService())->hapus($req->id()); // Hapus penempatan $req->id() lewat RiwayatKelasService::hapus()
        ResponseHelper::success('Penempatan berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
