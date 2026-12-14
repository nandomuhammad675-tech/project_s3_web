<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\DataNilaiRepository;
use App\Repositories\MataPelajaranRepository;
use App\Repositories\RiwayatKelasRepository;
use App\Validators\NilaiValidator;

/**
 * Nilai UH, ASTS, dan ASAS:
 * - Wali Kelas: membaca SEMUA nilai di kelasnya (termasuk mapel Guru Mapel), tetapi HANYA dapat
 *   input/ubah/hapus nilai mapel berjenis pengampu 'guru_kelas'.
 * - Guru Mapel: membaca & input/ubah/hapus nilai KHUSUS mapel yang diampunya di kelas 1-6 (sesuai tingkat_berlaku).
 * - Kunci Semester Berjalan (Poin 6): POST/PUT/DELETE hanya diperbolehkan untuk semester aktif!
 */
final class NilaiService
{
    private DataNilaiRepository $repo;
    private MataPelajaranRepository $mapel;
    private RiwayatKelasRepository $riwayat;

    public function __construct()
    {
        $this->repo    = new DataNilaiRepository();
        $this->mapel   = new MataPelajaranRepository();
        $this->riwayat = new RiwayatKelasRepository();
    }

    public function daftar(array $g, array $filter, array $p): array
    {
        $tahun = (int) $g['id_tahun_ajaran'];
        $tipe  = (string) ($g['tipe_guru'] ?? 'guru_kelas');

        if ($tipe === 'guru_mapel') {
            $filter['id_mapel'] = (int) $g['id_mapel'];
            $idKelas = $filter['id_kelas'] ?? null;
            if ($idKelas !== null) {
                $this->periksaKelasUntukGuruMapel($g, (int) $idKelas);
            }
            $rows  = $this->repo->daftar($idKelas, $tahun, $filter, $p['limit'], $p['offset']);
            $total = $this->repo->total($idKelas, $tahun, $filter);
        } else {
            $kelas = (int) $g['id_kelas'];
            $rows  = $this->repo->daftar($kelas, $tahun, $filter, $p['limit'], $p['offset']);
            $total = $this->repo->total($kelas, $tahun, $filter);
        }

        $semAktif = (string) $g['semester'];
        $rows = array_map(static function (array $r) use ($tipe, $semAktif): array {
            $bisaMapel = ($tipe === 'guru_mapel') ? true : ($r['jenis_pengampu'] === 'guru_kelas');
            $r['bisa_ubah'] = $bisaMapel && ($r['semester'] === $semAktif);
            return $r;
        }, $rows);

        return Pagination::hasil($rows, $total, $p);
    }

    public function detail(array $g, int $id): array
    {
        $n = $this->repo->cariByTahun($id, (int) $g['id_tahun_ajaran'])
            ?? throw HttpException::notFound('Nilai tidak ditemukan.');
        $tipe = (string) ($g['tipe_guru'] ?? 'guru_kelas');
        if ($tipe === 'guru_mapel') {
            if ($n['id_mapel'] !== (int) $g['id_mapel']) {
                throw HttpException::notFound('Nilai tidak ditemukan.');
            }
        } elseif ($n['id_kelas'] !== (int) $g['id_kelas']) {
            throw HttpException::notFound('Nilai tidak ditemukan.');
        }
        $bisaMapel = ($tipe === 'guru_mapel') ? true : ($n['jenis_pengampu'] === 'guru_kelas');
        $n['bisa_ubah'] = $bisaMapel && ($n['semester'] === (string) $g['semester']);
        return $n;
    }

    public function buat(array $g, array $in): array
    {
        $v = new Validasi($in);
        $d = NilaiValidator::bidang($v, $in);
        $v->selesai();

        $this->periksaSemesterBerjalan($g, (string) $d['semester']);

        $tipe  = (string) ($g['tipe_guru'] ?? 'guru_kelas');
        $tahun = (int) $g['id_tahun_ajaran'];
        $mapel = $this->mapel->cari((int) $d['id_mapel']);
        if ($mapel === null) {
            throw HttpException::unprocessable('Mata pelajaran tidak ditemukan.', ['id_mapel' => 'Mata pelajaran tidak ditemukan.']);
        }

        if ($tipe === 'guru_mapel') {
            if ((int) $d['id_mapel'] !== (int) $g['id_mapel']) {
                throw HttpException::forbidden('Guru Mapel hanya dapat menginput nilai untuk mata pelajaran yang diampunya (' . ($g['nama_mapel'] ?? '') . ').');
            }
            $penempatan = $this->repo->kelasSiswaAktif((int) $d['id_siswa'], $tahun);
            if ($penempatan === null) {
                throw HttpException::unprocessable('Siswa bukan siswa aktif pada tahun ajaran berjalan.', ['id_siswa' => 'Siswa tidak aktif.']);
            }
            if (!in_array($penempatan['tingkat_kelas'], $mapel['tingkat_berlaku'], true)) {
                throw HttpException::unprocessable(
                    'Mata pelajaran "' . $mapel['nama_mapel'] . '" tidak berlaku untuk kelas ' . $penempatan['nama_kelas'] . '.',
                    ['id_siswa' => 'Tingkat kelas siswa tidak sesuai mapel.']
                );
            }
            $idKelas = $penempatan['id_kelas'];
        } else {
            if ($mapel['jenis_pengampu'] !== 'guru_kelas') {
                throw HttpException::forbidden(
                    'Mata pelajaran "' . $mapel['nama_mapel'] . '" diampu oleh Guru Mapel. Wali kelas hanya dapat melihat dan mengekspor nilainya.'
                );
            }
            if (!in_array((int) $g['tingkat_kelas'], $mapel['tingkat_berlaku'], true)) {
                throw HttpException::unprocessable(
                    'Mata pelajaran "' . $mapel['nama_mapel'] . '" tidak berlaku untuk tingkat kelas Anda.',
                    ['id_mapel' => 'Mapel tidak berlaku di tingkat kelas ini.']
                );
            }
            $this->periksaSiswaKelas((int) $g['id_kelas'], $tahun, (int) $d['id_siswa']);
            $idKelas = (int) $g['id_kelas'];
        }

        if ($this->repo->ada((int) $d['id_siswa'], (int) $d['id_mapel'], $tahun, (string) $d['semester'], (string) $d['jenis'], $d['nomor_uh'])) {
            $label = $d['jenis'] === 'UH' ? 'UH-' . $d['nomor_uh'] : (string) $d['jenis'];
            throw HttpException::conflict(
                'Nilai ' . $label . ' untuk siswa, mata pelajaran, dan semester ini sudah ada. Gunakan perbaikan (PUT) untuk mengubahnya.'
            );
        }

        $id = $this->repo->buat($idKelas, $tahun, (int) $g['id_guru'], $d);
        return $this->detail($g, $id);
    }

    /** Perbaiki nilai (hanya angkanya) pada semester berjalan. */
    public function ubah(array $g, int $id, array $in): array
    {
        $n = $this->detail($g, $id);
        $this->periksaHakUbah($g, $n);

        $v = new Validasi($in);
        $nilai = NilaiValidator::nilai($v);
        $v->selesai();

        $this->periksaSiswaKelas((int) $n['id_kelas'], (int) $g['id_tahun_ajaran'], (int) $n['id_siswa']);
        $this->repo->ubahNilai($id, (int) $nilai);
        return $this->detail($g, $id);
    }

    public function hapus(array $g, int $id): void
    {
        $n = $this->detail($g, $id);
        $this->periksaHakUbah($g, $n);

        if ($n['jenis'] !== 'UH') {
            throw HttpException::unprocessable(
                $n['jenis'] . ' tidak dapat dihapus, hanya diperbaiki. Hanya nilai UH yang salah input yang dapat dihapus.',
                ['jenis' => 'Hanya UH yang dapat dihapus.']
            );
        }
        $this->repo->hapus($id);
    }

    private function periksaSemesterBerjalan(array $g, string $semester): void
    {
        $aktif = (string) ($g['semester'] ?? '');
        if ($aktif !== '' && $semester !== $aktif) {
            throw HttpException::unprocessable(
                'Input atau perubahan nilai hanya diperbolehkan untuk semester yang sedang berjalan (Semester ' . ucfirst($aktif) . ').',
                ['semester' => 'Hanya semester berjalan (' . ucfirst($aktif) . ') yang dapat diubah.']
            );
        }
    }

    private function periksaHakUbah(array $g, array $n): void
    {
        $this->periksaSemesterBerjalan($g, (string) $n['semester']);
        $tipe = (string) ($g['tipe_guru'] ?? 'guru_kelas');
        if ($tipe === 'guru_kelas' && $n['jenis_pengampu'] !== 'guru_kelas') {
            throw HttpException::forbidden(
                'Mata pelajaran "' . $n['nama_mapel'] . '" diampu oleh Guru Mapel. Wali kelas tidak dapat mengubah atau menghapus nilainya.'
            );
        }
        if ($tipe === 'guru_mapel' && $n['id_mapel'] !== (int) $g['id_mapel']) {
            throw HttpException::forbidden('Anda hanya dapat mengubah nilai mata pelajaran yang Anda ampu.');
        }
    }

    private function periksaSiswaKelas(int $idKelas, int $idTahun, int $idSiswa): void
    {
        $boleh = array_column($this->riwayat->siswaAktifKelas($idKelas, $idTahun), 'id_siswa');
        if (!in_array($idSiswa, $boleh, true)) {
            throw HttpException::unprocessable('Siswa bukan siswa aktif pada kelas tersebut.', ['id_siswa' => 'Tidak valid: ' . $idSiswa]);
        }
    }

    private function periksaKelasUntukGuruMapel(array $g, int $idKelas): void
    {
        $boleh = array_column((new GuruKelasService())->daftarKelasAjar($g), 'id_kelas');
        if (!in_array($idKelas, $boleh, true)) {
            throw HttpException::forbidden('Kelas tersebut tidak termasuk tingkat kelas mata pelajaran yang Anda ampu.');
        }
    }
}
