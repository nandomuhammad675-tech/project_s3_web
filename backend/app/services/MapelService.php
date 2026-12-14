<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\MataPelajaranRepository;

final class MapelService
{
    public const KATEGORI = ['wajib', 'pilihan'];
    public const PENGAMPU = ['guru_kelas', 'guru_mapel'];

    private MataPelajaranRepository $repo;

    public function __construct(?MataPelajaranRepository $repo = null)
    {
        $this->repo = $repo ?? new MataPelajaranRepository();
    }

    public function daftar(array $p, ?string $jenisPengampu = null, ?int $tingkat = null): array
    {
        return Pagination::hasil(
            $this->repo->daftar($p['limit'], $p['offset'], $jenisPengampu, $tingkat),
            $this->repo->total($jenisPengampu, $tingkat),
            $p
        );
    }

    /** Daftar mapel untuk Guru yang sedang login (disesuaikan peran Guru Kelas vs Guru Mapel). */
    public function untukGuru(array $g): array
    {
        $tipe = (string) ($g['tipe_guru'] ?? 'guru_kelas');
        if ($tipe === 'guru_mapel') {
            $idMapel = $g['id_mapel'] ?? null;
            if ($idMapel === null) {
                return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 200];
            }
            $m = $this->repo->cari((int) $idMapel);
            if ($m === null) {
                return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 200];
            }
            $m['bisa_input'] = true;
            $m['guru_mapel'] = [$g['nama_guru']];
            return ['items' => [$m], 'total' => 1, 'page' => 1, 'per_page' => 200];
        }

        // Wali kelas: semua mapel yang berlaku untuk tingkat kelasnya, dengan tanda bisa_input
        $tingkat = isset($g['tingkat_kelas']) ? (int) $g['tingkat_kelas'] : null;
        $rows    = $this->repo->daftar(500, 0, null, $tingkat);
        $petaGm  = $this->repo->petaNamaGuruMapel();
        $items   = array_map(static function (array $m) use ($petaGm): array {
            $m['bisa_input'] = ($m['jenis_pengampu'] === 'guru_kelas');
            $m['guru_mapel'] = $m['jenis_pengampu'] === 'guru_mapel' ? ($petaGm[$m['id_mapel']] ?? []) : [];
            return $m;
        }, $rows);

        return ['items' => $items, 'total' => count($items), 'page' => 1, 'per_page' => 500];
    }

    public function detail(int $id): array
    {
        return $this->repo->cari($id) ?? throw HttpException::notFound('Mata pelajaran tidak ditemukan.');
    }

    public function buat(array $in): array
    {
        $d = $this->validasi($in);
        return $this->detail($this->repo->buat($d['kode'], $d['nama'], $d['kategori'], $d['jenis_pengampu'], $d['tingkat_csv']));
    }

    public function ubah(int $id, array $in): array
    {
        $lama = $this->detail($id);
        $d = $this->validasi($in);

        if ($lama['jenis_pengampu'] === 'guru_mapel' && $d['jenis_pengampu'] === 'guru_kelas' && $this->repo->adaGuruPengampu($id)) {
            throw HttpException::conflict(
                'Mata pelajaran ini masih diampu oleh Guru Mapel. Ubah jabatan/mapel guru terkait terlebih dahulu.'
            );
        }

        $this->repo->ubah($id, $d['kode'], $d['nama'], $d['kategori'], $d['jenis_pengampu'], $d['tingkat_csv']);
        return $this->detail($id);
    }

    /** Ditolak database (409) bila masih dipakai guru mapel, nilai, atau jadwal. */
    public function hapus(int $id): void
    {
        $this->detail($id);
        if ($this->repo->adaGuruPengampu($id)) {
            throw HttpException::conflict('Mata pelajaran masih diampu oleh Guru Mapel dan tidak dapat dihapus.');
        }
        $this->repo->hapus($id);
    }

    private function validasi(array $in): array
    {
        $v = new Validasi($in);
        $kode = $v->string('kode_mapel', 'Kode mata pelajaran', false, 10);
        $nama = $v->string('nama_mapel', 'Nama mata pelajaran', true, 50);

        $kategori = $v->ada('kategori')
            ? $v->enum('kategori', 'Kategori mata pelajaran', self::KATEGORI, true)
            : 'wajib';
        $pengampu = $v->ada('jenis_pengampu')
            ? $v->enum('jenis_pengampu', 'Jenis pengampu', self::PENGAMPU, true)
            : 'guru_kelas';

        $tingkat = [1, 2, 3, 4, 5, 6];
        if ($v->ada('tingkat_berlaku')) {
            $raw = $in['tingkat_berlaku'];
            if (is_string($raw)) {
                $raw = array_filter(array_map('trim', explode(',', $raw)), static fn($x) => $x !== '');
            }
            if (!is_array($raw)) {
                $v->error('tingkat_berlaku', 'Tingkat kelas berlaku harus berupa daftar angka 1 sampai 6.');
            } else {
                $hasil = [];
                foreach ($raw as $x) {
                    if (is_int($x) && $x >= 1 && $x <= 6) {
                        $hasil[$x] = $x;
                    } elseif (is_string($x) && ctype_digit($x) && (int) $x >= 1 && (int) $x <= 6) {
                        $hasil[(int) $x] = (int) $x;
                    } else {
                        $v->error('tingkat_berlaku', 'Tingkat kelas harus antara 1 sampai 6.');
                        break;
                    }
                }
                if (!$hasil) {
                    $v->error('tingkat_berlaku', 'Pilih minimal satu tingkat kelas (1-6).');
                } else {
                    ksort($hasil);
                    $tingkat = array_values($hasil);
                }
            }
        }
        $v->selesai();

        return [
            'kode'           => $kode,
            'nama'           => (string) $nama,
            'kategori'       => (string) $kategori,
            'jenis_pengampu' => (string) $pengampu,
            'tingkat_csv'    => MataPelajaranRepository::formatTingkat($tingkat),
        ];
    }
}
