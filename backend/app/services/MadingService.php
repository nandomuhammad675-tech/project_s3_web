<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\GaleriMadingRepository;
use App\Validators\KontenValidator;

// Service CRUD konten galeri mading / karya siswa untuk Admin serta endpoint publik.
/** Mading / karya siswa (FR-CONT-05). */
final class MadingService
{
    private GaleriMadingRepository $repo;

    public function __construct(?GaleriMadingRepository $repo = null)
    {
        $this->repo = $repo ?? new GaleriMadingRepository();
    }

    // Daftar seluruh karya mading untuk panel Admin dengan pagination.
    public function daftar(array $p): array
    {
        return Pagination::hasil($this->repo->daftar($p['limit'], $p['offset']), $this->repo->total(), $p);
    }

    // Daftar karya mading terpublikasi untuk pengunjung (filter opsional kategori) + daftar kategori tersedia.
    /** Respons publik + `kategori_tersedia` (daftar kategori untuk saringan). $kategori null = semua. */
    public function publik(array $p, ?string $kategori = null): array
    {
        $h = Pagination::hasil($this->repo->daftarPublik($p['limit'], $p['offset'], $kategori), $this->repo->totalPublik($kategori), $p);
        $h['kategori_tersedia'] = $this->repo->kategoriPublik();
        return $h;
    }

    // Ambil detail 1 karya mading; lempar 404 jika tidak ditemukan.
    public function detail(int $id): array
    {
        return $this->repo->cari($id) ?? throw HttpException::notFound('Karya mading tidak ditemukan.');
    }

    // Tambah karya mading baru; validasi field wajib lewat KontenValidator (422 jika tidak valid).
    public function buat(array $in): array
    {
        $v = new Validasi($in);
        $d = KontenValidator::mading($v, true);
        $v->selesai();
        return $this->detail($this->repo->buat($d));
    }

    // Ubah parsial karya mading: pastikan ID ada (404), lalu validasi field yang dikirim (422).
    public function ubah(int $id, array $in): array
    {
        $this->detail($id);
        $v = new Validasi($in);
        $d = KontenValidator::mading($v, false);
        $v->selesai();
        $this->repo->ubah($id, $d);
        return $this->detail($id);
    }

    // Hapus karya mading setelah memastikan data ada (404 jika tidak ditemukan).
    public function hapus(int $id): void
    {
        $this->detail($id);
        $this->repo->hapus($id);
    }
}
