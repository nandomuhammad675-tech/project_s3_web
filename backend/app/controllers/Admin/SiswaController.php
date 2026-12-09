<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\SiswaService;

// Controller Admin untuk CRUD data master siswa serta impor massal siswa dari array JSON
final class SiswaController
{
    /** POST /api/admin/siswa/impor  { "rows": [ {nama_siswa, nisn_resmi, nama_wali?, no_hp_wali?}, ... ] } */
    public function impor(Request $req): void // POST /api/admin/siswa/impor (impor banyak siswa sekaligus)
    {
        $rows = $req->json()['rows'] ?? null; // Ambil daftar baris siswa dari body JSON field "rows"
        if (!is_array($rows)) { // Pastikan field "rows" berupa array
            throw HttpException::badRequest('Kirim daftar baris pada field "rows".'); // Balas 400 Bad Request jika format payload salah
        }
        $h = (new SiswaService())->impor($rows); // Proses impor massal lewat SiswaService::impor() (kembalikan ringkasan hasil)
        ResponseHelper::success($h['berhasil'] . ' dari ' . $h['total'] . ' siswa berhasil diimpor.', $h); // Balas 200 OK beserta jumlah berhasil/gagal
    }

    /** GET /api/admin/siswa?q=nama-atau-nisn&status=baru|aktif|lulus|pindah */
    public function index(Request $req): void // GET /api/admin/siswa (daftar siswa dengan pencarian & filter status)
    {
        $q = $req->query('q'); // Baca kata kunci pencarian nama/NISN dari query ?q=
        $status = $req->query('status'); // Baca filter status siswa dari query ?status=
        if ($status !== null && $status !== '' && !in_array($status, ['baru', 'aktif', 'lulus', 'pindah'], true)) { // Validasi whitelist nilai status siswa
            throw HttpException::badRequest('Parameter status harus salah satu dari: baru, aktif, lulus, pindah.'); // Tolak dengan 400 Bad Request jika status tidak dikenal
        }
        // Panggil SiswaService::daftar() dengan kata kunci, filter status, dan paginasi $req
        $hasil = (new SiswaService())->daftar(
            is_string($q) ? trim($q) : null,
            ($status === null || $status === '') ? null : (string) $status,
            Pagination::dari($req)
        );
        ResponseHelper::success('OK', $hasil); // Balas 200 OK berisi daftar siswa + meta paginasi
    }

    public function show(Request $req): void // GET /api/admin/siswa/{id} (detail satu siswa)
    {
        ResponseHelper::success('OK', (new SiswaService())->detail($req->id())); // Ambil detail berdasarkan $req->id() via SiswaService::detail() & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/siswa (tambah siswa baru dengan status default "baru")
    {
        ResponseHelper::created('Siswa berhasil dicatat dengan status baru.', (new SiswaService())->buat($req->json())); // Simpan siswa dari $req->json() lewat SiswaService::buat() & balas 201 Created
    }

    public function update(Request $req): void // PUT /api/admin/siswa/{id} (perbarui biodata/status siswa)
    {
        ResponseHelper::success('Data siswa diperbarui.', (new SiswaService())->ubah($req->id(), $req->json())); // Perbarui siswa $req->id() pakai $req->json() lewat SiswaService::ubah() & balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/admin/siswa/{id} (hapus data siswa)
    {
        (new SiswaService())->hapus($req->id()); // Hapus siswa $req->id() lewat SiswaService::hapus()
        ResponseHelper::success('Siswa berhasil dihapus.'); // Balas 200 OK konfirmasi penghapusan
    }
}
