<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Helpers\Validasi;
use App\Services\HariLiburService;

// Controller Admin untuk CRUD data hari libur sekolah (dan target kelasnya) sebagai acuan absensi
final class HariLiburController
{
    /** GET /api/admin/hari-libur?dari=YYYY-MM-DD&sampai=YYYY-MM-DD (keduanya opsional) */
    public function index(Request $req): void // GET /api/admin/hari-libur (daftar hari libur dengan filter rentang tanggal)
    {
        $dari   = $this->tanggalQuery($req, 'dari'); // Ambil & validasi query ?dari= (format YYYY-MM-DD)
        $sampai = $this->tanggalQuery($req, 'sampai'); // Ambil & validasi query ?sampai= (format YYYY-MM-DD)
        ResponseHelper::success('OK', (new HariLiburService())->daftar($dari, $sampai, Pagination::dari($req))); // Panggil HariLiburService::daftar() dengan rentang & paginasi $req, balas 200 OK
    }

    public function show(Request $req): void // GET /api/admin/hari-libur/{id} (detail satu hari libur)
    {
        ResponseHelper::success('OK', (new HariLiburService())->detail($req->id())); // Ambil detail berdasarkan $req->id() via HariLiburService & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/hari-libur (tambah hari libur baru)
    {
        ResponseHelper::created('Hari libur berhasil dibuat.', (new HariLiburService())->buat($req->json())); // Simpan body $req->json() lewat HariLiburService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/hari-libur/{id} (perbarui data hari libur)
    {
        ResponseHelper::success('Hari libur diperbarui.', (new HariLiburService())->ubah($req->id(), $req->json())); // Perbarui hari libur $req->id() dengan $req->json() via HariLiburService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/hari-libur/{id} (hapus hari libur)
    {
        (new HariLiburService())->hapus($req->id()); // Hapus hari libur $req->id() lewat HariLiburService::hapus()
        ResponseHelper::success('Hari libur berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }

    // Helper private: baca parameter query tanggal $nama dari $req dan pastikan berformat YYYY-MM-DD
    private function tanggalQuery(Request $req, string $nama): ?string
    {
        $v = $req->query($nama); // Ambil nilai query string ?dari= atau ?sampai=
        if ($v === null || $v === '') { // Jika tidak dikirim / kosong, kembalikan null (opsional)
            return null;
        }
        if (!is_string($v) || !Validasi::adalahTanggal($v)) { // Validasi format tanggal YYYY-MM-DD lewat helper Validasi
            throw HttpException::badRequest('Parameter ' . $nama . ' harus berformat YYYY-MM-DD.'); // Tolak dengan 400 Bad Request jika format salah
        }
        return $v; // Kembalikan string tanggal yang sudah valid
    }
}
