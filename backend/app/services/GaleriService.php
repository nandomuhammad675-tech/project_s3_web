<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\FileHelper;
use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\GaleriKegiatanRepository;
use App\Validators\KontenValidator;

/** Foto kegiatan: terkait event atau mandiri (id_event NULL). */
// Peran service: CRUD foto galeri kegiatan (dikelola Admin); foto mandiri dapat diakses publik.
final class GaleriService
{
    private GaleriKegiatanRepository $repo;

    public function __construct(?GaleriKegiatanRepository $repo = null)
    {
        $this->repo = $repo ?? new GaleriKegiatanRepository();
    }

    public function daftar(?int $idEvent, bool $mandiri, array $p): array // Daftar galeri berpaginasi untuk Admin (filter per event atau mandiri)
    {
        return Pagination::hasil($this->repo->daftar($idEvent, $mandiri, $p['limit'], $p['offset']), $this->repo->total($idEvent, $mandiri), $p);
    }

    public function publikMandiri(array $p): array // Daftar galeri mandiri (id_event NULL) untuk halaman publik
    {
        return Pagination::hasil($this->repo->mandiriPublik($p['limit'], $p['offset']), $this->repo->totalMandiri(), $p);
    }

    public function detail(int $id): array // Detail 1 foto galeri; 404 jika tidak ditemukan
    {
        return $this->repo->cari($id) ?? throw HttpException::notFound('Foto galeri tidak ditemukan.');
    }

    /** id_event tidak ada => 422 (FK 1452). */
    public function buat(array $in): array // Tambah entri foto galeri baru (khusus Admin)
    {
        $v = new Validasi($in);
        $d = KontenValidator::galeri($v, true); // Validasi field wajib (file_gambar, id_event opsional, keterangan)
        $v->selesai(); // Lempar 422 jika input tidak valid
        // Simpan ke DB; jika id_event tidak ditemukan di tabel event, error FK 1452 dipetakan menjadi 422
        return $this->detail($this->repo->buat($d['id_event'], (string) $d['file_gambar'], $d['keterangan']));
    }

    public function ubah(int $id, array $in): array // Ubah parsial data galeri (khusus Admin)
    {
        $this->detail($id); // Pastikan foto ada (404 jika tidak ditemukan)
        $v = new Validasi($in);
        $d = KontenValidator::galeri($v, false); // Validasi parsial kolom yang dikirim
        $v->selesai(); // Lempar 422 jika invalid
        $this->repo->ubah($id, $d); // Simpan perubahan (id_event invalid -> 422 via FK 1452)
        return $this->detail($id);
    }

    public function hapus(int $id): void // Hapus foto galeri (khusus Admin) beserta file fisiknya
    {
        $g = $this->detail($id); // Ambil metadata foto dulu agar nama file diketahui (404 jika tidak ada)
        $this->repo->hapus($id); // Hapus baris di DB
        FileHelper::hapus(isset($g['file_gambar']) ? (string) $g['file_gambar'] : null);   // berkas gambarnya ikut dihapus
    }
}
