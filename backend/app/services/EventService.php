<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\EventSekolahRepository;
use App\Repositories\GaleriKegiatanRepository;
use App\Validators\KontenValidator;

/** Kegiatan / event / prestasi / kolaborasi beserta galeri terkait (FR-CONT-04). */
// Peran service: CRUD konten event/kegiatan sekolah (dikelola Admin) & tampilan publik tergabung dengan galerinya.
final class EventService
{
    private EventSekolahRepository $repo;
    private GaleriKegiatanRepository $galeri;

    public function __construct()
    {
        $this->repo   = new EventSekolahRepository();
        $this->galeri = new GaleriKegiatanRepository();
    }

    public function daftar(?string $kategori, array $p): array // Daftar seluruh event (tampil & tersembunyi) untuk Admin
    {
        return Pagination::hasil($this->repo->daftar($kategori, $p['limit'], $p['offset']), $this->repo->total($kategori), $p);
    }

    /** Publik: hanya event tampil, masing-masing membawa galerinya. */
    public function publik(?string $kategori, array $p): array // Daftar event publik berstatus tampil beserta foto galerinya
    {
        $items = $this->repo->daftarPublik($kategori, $p['limit'], $p['offset']); // Ambil event yang berstatus tampil saja
        // Batch-load semua galeri milik daftar event dalam 1 query agar tidak terjadi N+1 query
        $peta  = $this->galeri->untukEvent(array_column($items, 'id_event'));
        foreach ($items as &$e) {
            $e['galeri'] = $peta[$e['id_event']] ?? []; // Tempelkan daftar foto ke masing-masing event
        }
        unset($e); // Lepas referensi loop agar aman
        return Pagination::hasil($items, $this->repo->totalPublik($kategori), $p);
    }

    public function detail(int $id): array // Detail 1 event lengkap dengan foto galerinya; 404 jika tidak ada
    {
        $e = $this->repo->cari($id) ?? throw HttpException::notFound('Kegiatan tidak ditemukan.');
        $e['galeri'] = $this->galeri->untukEvent([$id])[$id] ?? []; // Muat foto galeri milik event ini
        return $e;
    }

    public function buat(array $in): array // Tambah event baru (khusus Admin)
    {
        $v = new Validasi($in);
        $d = KontenValidator::event($v, true); // Validasi semua field wajib event
        $v->selesai(); // Lempar 422 jika invalid
        return $this->detail($this->repo->buat($d));
    }

    public function ubah(int $id, array $in): array // Ubah parsial data event (khusus Admin)
    {
        $this->detail($id); // Pastikan event ada (404 jika tidak ditemukan)
        $v = new Validasi($in);
        $d = KontenValidator::event($v, false); // Validasi parsial kolom yang dikirim
        $v->selesai(); // Lempar 422 jika invalid
        $this->repo->ubah($id, $d);
        return $this->detail($id);
    }

    /** Galeri milik event ikut terhapus (CASCADE). */
    public function hapus(int $id): void // Hapus event (khusus Admin); baris galeri terkait di DB ikut terhapus oleh FK CASCADE
    {
        $this->detail($id); // Pastikan event ada (404 jika tidak ditemukan)
        $this->repo->hapus($id);
    }
}
