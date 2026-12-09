<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\GuruEkskulRepository;

/** Relasi Guru - ekstrakurikuler (FR-CONT-03). */
// Peran service: kelola pemetaan Guru pembina <-> Ekstrakurikuler oleh Admin (tanpa ubah; cukup tambah/hapus relasi).
final class GuruEkskulService
{
    private GuruEkskulRepository $repo;

    public function __construct(?GuruEkskulRepository $repo = null)
    {
        $this->repo = $repo ?? new GuruEkskulRepository();
    }

    public function daftar(?int $idGuru, ?int $idEkskul, array $p): array // Daftar relasi pembina berpaginasi (filter opsional guru/ekskul)
    {
        return Pagination::hasil($this->repo->daftar($idGuru, $idEkskul, $p['limit'], $p['offset']), $this->repo->total($idGuru, $idEkskul), $p);
    }

    public function detail(int $id): array // Detail 1 relasi; lempar 404 jika tidak ditemukan
    {
        return $this->repo->cari($id) ?? throw HttpException::notFound('Relasi Guru-ekstrakurikuler tidak ditemukan.');
    }

    /** Duplikat => 409 (UNIQUE); guru atau ekskul tidak ada => 422 (FK). */
    public function buat(array $in): array // Tambah relasi pembina baru (khusus Admin)
    {
        $v = new Validasi($in);
        $idGuru   = $v->bilangan('id_guru', 'Guru', true, 1, 4294967295); // Wajib integer positif (rentang INT UNSIGNED)
        $idEkskul = $v->bilangan('id_ekskul', 'Ekstrakurikuler', true, 1, 255); // Wajib integer positif (rentang TINYINT UNSIGNED)
        $v->selesai(); // Lempar 422 jika format/rentang ID tidak valid

        // Simpan ke DB: pasangan sudah ada -> 409 (UNIQUE), ID guru/ekskul tidak ada -> 422 (FK DB)
        return $this->detail($this->repo->buat((int) $idGuru, (int) $idEkskul));
    }

    public function hapus(int $id): void // Lepas relasi Guru-ekstrakurikuler (khusus Admin)
    {
        $this->detail($id); // Pastikan relasi ada (404 jika tidak ditemukan)
        $this->repo->hapus($id);
    }
}
