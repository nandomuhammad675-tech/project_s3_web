<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\EkstrakurikulerRepository;
use App\Validators\KontenValidator;

// Peran service: CRUD master data ekstrakurikuler (dikelola Admin, bisa dibaca publik lewat endpoint publik).
final class EkstrakurikulerService
{
    private EkstrakurikulerRepository $repo;

    public function __construct(?EkstrakurikulerRepository $repo = null)
    {
        $this->repo = $repo ?? new EkstrakurikulerRepository();
    }

    public function daftar(array $p): array // Daftar ekstrakurikuler berpaginasi untuk panel Admin
    {
        return Pagination::hasil($this->repo->daftar($p['limit'], $p['offset']), $this->repo->total(), $p);
    }

    public function publik(): array // Daftar semua ekstrakurikuler tanpa paginasi untuk halaman profil publik
    {
        return $this->repo->semua();
    }

    public function detail(int $id): array // Detail 1 ekstrakurikuler; lempar 404 jika tidak ada
    {
        return $this->repo->cari($id) ?? throw HttpException::notFound('Ekstrakurikuler tidak ditemukan.');
    }

    public function buat(array $in): array // Tambah ekstrakurikuler baru (khusus Admin)
    {
        $v = new Validasi($in);
        $d = KontenValidator::ekskul($v, true); // Validasi field wajib ekstrakurikuler
        $v->selesai(); // Lempar 422 jika input tidak valid
        // Simpan ke DB (duplikat nama bila ada constraint UNIQUE DB otomatis jadi 409), lalu kembalikan detailnya
        return $this->detail($this->repo->buat($d));
    }

    public function ubah(int $id, array $in): array // Ubah parsial data ekstrakurikuler (khusus Admin)
    {
        $this->detail($id); // Pastikan data ada (404 jika tidak ditemukan)
        $v = new Validasi($in);
        $d = KontenValidator::ekskul($v, false); // Validasi parsial (hanya kolom yang dikirim)
        $v->selesai(); // Lempar 422 jika invalid
        $this->repo->ubah($id, $d); // Simpan perubahan ke DB
        return $this->detail($id);
    }

    /** Relasi Guru-ekskul ikut terhapus (CASCADE). */
    public function hapus(int $id): void // Hapus ekstrakurikuler (khusus Admin); relasi pembina ikut terhapus oleh FK CASCADE
    {
        $this->detail($id); // Pastikan ID ada (404 jika tidak ditemukan)
        $this->repo->hapus($id);
    }
}
