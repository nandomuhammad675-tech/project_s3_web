<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\CatatanKedisiplinanRepository;
use App\Repositories\RiwayatKelasRepository;
use App\Validators\DisiplinValidator;

/** Catatan kedisiplinan kelas sendiri. Input/ubah dikunci ke semester berjalan; TIDAK dapat dihapus. */
final class DisiplinService
{
    private CatatanKedisiplinanRepository $repo;
    private RiwayatKelasRepository $riwayat;

    public function __construct()
    {
        $this->repo    = new CatatanKedisiplinanRepository();
        $this->riwayat = new RiwayatKelasRepository();
    }

    public function daftar(array $g, ?int $idSiswa, array $p): array
    {
        $kelas = (int) $g['id_kelas'];
        $tahun = (int) $g['id_tahun_ajaran'];
        $semAktif = (string) ($g['semester'] ?? 'ganjil');
        $rows = array_map(static function (array $r) use ($semAktif): array {
            $r['bisa_ubah'] = ($r['semester'] === $semAktif);
            return $r;
        }, $this->repo->daftar($kelas, $tahun, $idSiswa, $p['limit'], $p['offset']));
        return Pagination::hasil($rows, $this->repo->total($kelas, $tahun, $idSiswa), $p);
    }

    public function detail(array $g, int $id): array
    {
        $r = $this->repo->cari($id, (int) $g['id_kelas'], (int) $g['id_tahun_ajaran'])
            ?? throw HttpException::notFound('Catatan kedisiplinan tidak ditemukan.');
        $r['bisa_ubah'] = ($r['semester'] === (string) ($g['semester'] ?? 'ganjil'));
        return $r;
    }

    public function buat(array $g, array $in): array
    {
        $v = new Validasi($in);
        $d = DisiplinValidator::bidang($v, true);
        $v->selesai();

        $this->periksaSiswa($g, (int) $d['id_siswa']);
        $id = $this->repo->buat((int) $g['id_kelas'], (int) $g['id_tahun_ajaran'], (string) $g['semester'], (int) $g['id_guru'], $d);
        return $this->detail($g, $id);
    }

    /** Ubah parsial (hanya untuk catatan di semester berjalan). Siswa tidak dapat diganti. */
    public function ubah(array $g, int $id, array $in): array
    {
        $c = $this->detail($g, $id);
        if ($c['semester'] !== (string) $g['semester']) {
            throw HttpException::unprocessable(
                'Perubahan catatan kedisiplinan hanya diperbolehkan pada semester yang sedang berjalan (Semester ' . ucfirst((string) $g['semester']) . ').',
                ['semester' => 'Catatan berasal dari semester sebelumnya.']
            );
        }

        if (array_key_exists('id_siswa', $in) && (int) $in['id_siswa'] !== $c['id_siswa']) {
            throw HttpException::unprocessable('Siswa pada catatan tidak dapat diganti.', ['id_siswa' => 'Tidak dapat diubah.']);
        }

        $v = new Validasi($in);
        $d = DisiplinValidator::bidang($v, false);
        $v->selesai();

        $this->periksaSiswa($g, $c['id_siswa']);
        $this->repo->ubah($id, $d);
        return $this->detail($g, $id);
    }

    private function periksaSiswa(array $g, int $idSiswa): void
    {
        $boleh = array_column($this->riwayat->siswaAktifKelas((int) $g['id_kelas'], (int) $g['id_tahun_ajaran']), 'id_siswa');
        if (!in_array($idSiswa, $boleh, true)) {
            throw HttpException::unprocessable('Siswa bukan siswa aktif di kelas Anda.', ['id_siswa' => 'Tidak valid: ' . $idSiswa]);
        }
    }
}
