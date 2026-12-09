<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\KenaikanKelasService;

// Controller Admin untuk menjalankan proses kenaikan kelas (satu transaksi) dan melihat log hasilnya (tanpa ubah/hapus)
final class KenaikanKelasController
{
    /** POST /api/admin/kenaikan-kelas */
    public function store(Request $req): void // POST /api/admin/kenaikan-kelas (eksekusi batch kenaikan kelas)
    {
        $idUser = (int) $req->get('auth')['id_user']; // Ambil ID user admin pelaksana dari $req->get('auth') untuk dicatat di log
        ResponseHelper::success('Kenaikan kelas berhasil dijalankan.', (new KenaikanKelasService())->jalankan($idUser, $req->json())); // Proses kenaikan kelas dengan $req->json() via KenaikanKelasService::jalankan() & balas 200 OK
    }

    /** GET /api/admin/kenaikan-kelas/log?tahun_ajaran_tujuan=ID */
    public function log(Request $req): void // GET /api/admin/kenaikan-kelas/log (riwayat kenaikan kelas per tahun ajaran tujuan)
    {
        $id = Pagination::angka($req, 'tahun_ajaran_tujuan'); // Ambil parameter query angka ?tahun_ajaran_tujuan= dari $req
        if ($id === null) { // Pastikan parameter tahun ajaran tujuan wajib dikirim
            throw HttpException::badRequest('Parameter tahun_ajaran_tujuan wajib diisi.'); // Balas 400 Bad Request jika kosong/bukan angka
        }
        ResponseHelper::success('OK', (new KenaikanKelasService())->lihatLog($id, Pagination::dari($req))); // Ambil daftar log berpaginasi lewat KenaikanKelasService::lihatLog() & balas 200 OK
    }
}
