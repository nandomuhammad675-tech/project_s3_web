<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\MataPelajaranRepository;

// Service CRUD master data mata pelajaran yang dikelola Admin.
final class MapelService
{
    private MataPelajaranRepository $repo;

    public function __construct(?MataPelajaranRepository $repo = null)
    {
        $this->repo = $repo ?? new MataPelajaranRepository();
    }

    // Ambil daftar mata pelajaran dengan pagination.
    public function daftar(array $p): array
    {
        return Pagination::hasil($this->repo->daftar($p['limit'], $p['offset']), $this->repo->total(), $p);
    }

    // Ambil detail 1 mata pelajaran; lempar 404 jika tidak ditemukan.
    public function detail(int $id): array
    {
        return $this->repo->cari($id) ?? throw HttpException::notFound('Mata pelajaran tidak ditemukan.');
    }

    // Tambah mata pelajaran baru: validasi input (422); duplikat kode/nama ditolak DB (1062 => 409).
    public function buat(array $in): array
    {
        [$kode, $nama] = $this->validasi($in);
        return $this->detail($this->repo->buat($kode, $nama));
    }

    // Ubah mata pelajaran: cek ID ada (404), validasi ulang (422); duplikat ditolak DB (1062 => 409).
    public function ubah(int $id, array $in): array
    {
        $this->detail($id);
        [$kode, $nama] = $this->validasi($in);
        $this->repo->ubah($id, $kode, $nama);
        return $this->detail($id);
    }

    // Hapus mata pelajaran (404 jika tidak ada); ditolak DB (FK 1451 => 409) bila masih dipakai nilai/jadwal.
    /** Ditolak database (409) bila masih dipakai nilai atau jadwal. */
    public function hapus(int $id): void
    {
        $this->detail($id);
        $this->repo->hapus($id);
    }

    // Helper validasi input: kode_mapel opsional maks 10 karakter, nama_mapel wajib maks 50 karakter (422).
    /** @return array{0:?string, 1:string} */
    private function validasi(array $in): array
    {
        $v = new Validasi($in);
        $kode = $v->string('kode_mapel', 'Kode mata pelajaran', false, 10);
        $nama = $v->string('nama_mapel', 'Nama mata pelajaran', true, 50);
        $v->selesai();
        return [$kode, (string) $nama];
    }
}
