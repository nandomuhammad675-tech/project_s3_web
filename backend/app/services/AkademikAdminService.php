<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Repositories\AkademikAdminRepository;
use App\Repositories\TahunAjaranRepository;

/** Akses baca Admin ke absensi, nilai, kedisiplinan seluruh kelas. Tidak ada jalur tulis. */
// Peran service: laporan/monitoring read-only khusus Admin lintas kelas (tidak ada operasi tambah/ubah/hapus).
final class AkademikAdminService
{
    /** Tahun ajaran default = yang aktif; id_tahun_ajaran yang tidak ada => 404. */
    public function daftar(string $jenis, array $f, array $p): array // Ambil daftar absensi/nilai/disiplin berpaginasi
    {
        // Resolusi tahun ajaran: jika filter kosong pakai tahun aktif; jika ID dikirim tapi tak ada -> 404
        $tahun = $f['id_tahun_ajaran'] === null
            ? (new TahunAjaranRepository())->aktif()
            : ((new TahunAjaranRepository())->cari($f['id_tahun_ajaran'])
                ?? throw HttpException::notFound('Tahun ajaran tidak ditemukan.'));

        if ($tahun === null) {   // belum ada tahun ajaran aktif
            return Pagination::hasil([], 0, $p) + ['tahun_ajaran' => null]; // Kembalikan daftar kosong tanpa error
        }

        $f['id_tahun_ajaran'] = $tahun->idTahunAjaran; // Kunci filter ke ID tahun ajaran yang sudah tervalidasi
        $repo = new AkademikAdminRepository();
        // Query data + total baris sesuai $jenis ('absensi'/'nilai'/'disiplin') dan bungkus paginasi
        return Pagination::hasil($repo->daftar($jenis, $f, $p['limit'], $p['offset']), $repo->total($jenis, $f), $p)
            + ['tahun_ajaran' => $tahun->namaTahun];
    }

    /**
     * Data untuk ekspor Excel: tahun ajaran (default aktif) + semua baris sesuai filter.
     * @return array{tahun:\App\Models\TahunAjaran|object, rows:array<int, array<string, mixed>>}
     */
    public function untukExcel(string $jenis, array $f): array // Ambil seluruh data tanpa paginasi untuk ekspor Excel
    {
        // Resolusi tahun ajaran sama seperti daftar(): default aktif, ID tidak valid -> 404
        $tahun = $f['id_tahun_ajaran'] === null
            ? (new TahunAjaranRepository())->aktif()
            : ((new TahunAjaranRepository())->cari($f['id_tahun_ajaran'])
                ?? throw HttpException::notFound('Tahun ajaran tidak ditemukan.'));
        if ($tahun === null) {
            throw HttpException::notFound('Belum ada tahun ajaran aktif.'); // Ekspor Excel wajib punya tahun ajaran (404 jika kosong)
        }
        $f['id_tahun_ajaran'] = $tahun->idTahunAjaran;
        // Kembalikan metadata tahun ajaran beserta semua baris matching filter
        return ['tahun' => $tahun, 'rows' => (new AkademikAdminRepository())->semua($jenis, $f)];
    }
}
