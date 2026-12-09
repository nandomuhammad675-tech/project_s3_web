<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\HariLiburRepository;
use App\Repositories\LiburTargetKelasRepository;

// Peran service: CRUD hari libur sekolah oleh Admin (bisa berlaku umum semua kelas atau khusus daftar kelas target).
final class HariLiburService
{
    private HariLiburRepository $repo;
    private LiburTargetKelasRepository $target;

    public function __construct(?HariLiburRepository $repo = null, ?LiburTargetKelasRepository $target = null)
    {
        $this->repo   = $repo ?? new HariLiburRepository();
        $this->target = $target ?? new LiburTargetKelasRepository();
    }

    public function daftar(?string $dari, ?string $sampai, array $p): array // Daftar hari libur berpaginasi (opsional filter rentang tanggal)
    {
        $rows  = $this->repo->daftar($dari, $sampai, $p['limit'], $p['offset']);
        // Batch-load semua kelas target dalam 1 query agar tidak terjadi N+1 query
        $peta  = $this->target->untukBanyak(array_map(static fn(array $r): int => (int) $r['id_libur'], $rows));
        $items = array_map(static function (array $r) use ($peta): array {
            $r['id_libur'] = (int) $r['id_libur'];
            $r['id_kelas'] = $peta[$r['id_libur']] ?? []; // Array kosong berarti libur umum (berlaku semua kelas)
            return $r;
        }, $rows);

        return Pagination::hasil($items, $this->repo->total($dari, $sampai), $p);
    }

    public function detail(int $id): array // Detail 1 hari libur beserta daftar kelas target; 404 jika tidak ditemukan
    {
        $r = $this->repo->cari($id) ?? throw HttpException::notFound('Hari libur tidak ditemukan.');
        $r['id_libur'] = (int) $r['id_libur'];
        $r['id_kelas'] = $this->target->untuk($id);   // kosong = berlaku untuk semua kelas
        return $r;
    }

    public function buat(array $in): array // Tambah hari libur baru + target kelas (khusus Admin)
    {
        [$tanggal, $ket, $kelas] = $this->validasi($in); // Validasi tanggal, keterangan, & eksistensi kelas target (422)

        // 1 transaksi atomik: simpan hari_libur dan relasi libur_target_kelas sekaligus (duplikat tanggal -> 409 UNIQUE)
        $id = Database::transaksi(function () use ($tanggal, $ket, $kelas): int {
            $id = $this->repo->buat($tanggal, $ket); // 1. Insert baris hari_libur
            if ($kelas) {
                $this->target->ganti($id, $kelas); // 2. Jika ada target spesifik, simpan ke libur_target_kelas
            }
            return $id;
        });

        return $this->detail((int) $id);
    }

    /** id_kelas dikirim => target diganti; tidak dikirim => target tidak berubah. */
    public function ubah(int $id, array $in): array // Ubah hari libur & opsional perbarui target kelas (khusus Admin)
    {
        $this->detail($id); // Pastikan hari libur ada (404 jika tidak ditemukan)
        [$tanggal, $ket, $kelas] = $this->validasi($in); // Validasi input & cek eksistensi kelas target (422)

        // 1 transaksi atomik: update header libur dan ganti target kelas bila field id_kelas ikut dikirim
        Database::transaksi(function () use ($id, $tanggal, $ket, $kelas): void {
            $this->repo->ubah($id, $tanggal, $ket); // Update tanggal & keterangan
            if ($kelas !== null) { // null = field tidak dikirim (pertahankan target lama); [] = ubah jadi libur semua kelas
                $this->target->ganti($id, $kelas);
            }
        });

        return $this->detail($id);
    }

    public function hapus(int $id): void // Hapus hari libur (khusus Admin); target kelas terkait ikut terhapus (CASCADE)
    {
        $this->detail($id); // Pastikan data ada (404 jika tidak ditemukan)
        $this->repo->hapus($id);
    }

    /** @return array{0:string, 1:?string, 2:?array} */
    private function validasi(array $in): array // Validasi format input dan eksistensi seluruh kelas target
    {
        $v = new Validasi($in);
        $tanggal = $v->tanggal('tanggal_libur', 'Tanggal libur', true); // Tanggal wajib (YYYY-MM-DD)
        $ket     = $v->string('keterangan', 'Keterangan', false, 100); // Keterangan opsional, maks 100 karakter
        $kelas   = $v->daftarId('id_kelas', 'Kelas target'); // Opsional array ID kelas unik
        $v->selesai(); // Lempar 422 jika ada field tidak valid
        $this->pastikanKelasAda($kelas); // Tolak 422 bila ada id_kelas yang tidak ada di DB
        return [(string) $tanggal, $ket, $kelas];
    }

    /** Kelas target harus ada; bila tidak, 422 (bukan 500 dari FK). */
    private function pastikanKelasAda(?array $kelas): void // Verifikasi semua ID kelas benar-benar terdaftar di tabel kelas
    {
        if (!$kelas) { // Null atau array kosong (libur umum) tidak perlu cek DB
            return;
        }
        $in = implode(',', array_fill(0, count($kelas), '?')); // Placeholder parameterized query
        $st = Database::connection()->prepare("SELECT COUNT(*) FROM kelas WHERE id_kelas IN ($in)");
        $st->execute($kelas);
        if ((int) $st->fetchColumn() !== count($kelas)) { // Jumlah cocok < jumlah input berarti ada ID kelas fiktif -> 422
            throw HttpException::unprocessable('Kelas target tidak ditemukan.', ['id_kelas' => 'Ada kelas target yang tidak ditemukan.']);
        }
    }
}
