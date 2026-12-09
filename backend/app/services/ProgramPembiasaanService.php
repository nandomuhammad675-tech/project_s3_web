<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Validasi;
use App\Repositories\ProgramPembiasaanRepository;
use App\Validators\KontenValidator;

// Service manajemen 6 program pembiasaan harian (Admin hanya lihat & ubah isi, tanpa tambah/hapus).
/** Enam program pembiasaan: Admin hanya melihat dan mengubah isinya (tidak ada tambah/hapus; hari tetap). */
final class ProgramPembiasaanService
{
    private ProgramPembiasaanRepository $repo;

    public function __construct(?ProgramPembiasaanRepository $repo = null)
    {
        $this->repo = $repo ?? new ProgramPembiasaanRepository();
    }

    // Ambil daftar seluruh program pembiasaan untuk tampilan Admin.
    public function daftar(): array
    {
        return $this->repo->daftar();
    }

    // Ambil daftar program pembiasaan untuk tampilan halaman publik website sekolah.
    public function publik(): array
    {
        return $this->repo->publik();
    }

    // Ambil detail 1 program pembiasaan; lempar 404 jika tidak ditemukan.
    public function detail(int $id): array
    {
        return $this->repo->cari($id) ?? throw HttpException::notFound('Program pembiasaan tidak ditemukan.');
    }

    // Ubah parsial isi program (nama_program/deskripsi/ikon): cek ID (404) & wajib kirim minimal 1 kolom (422).
    public function ubah(int $id, array $in): array
    {
        $this->detail($id);
        $v = new Validasi($in);
        $d = KontenValidator::program($v);
        if (!$d) {
            $v->error('nama_program', 'Kirim minimal satu kolom yang diubah: nama_program, deskripsi, atau ikon.');
        }
        $v->selesai();

        $this->repo->ubah($id, $d);
        return $this->detail($id);
    }
}
