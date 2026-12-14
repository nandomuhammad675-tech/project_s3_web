<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Models\Kelas;
use App\Repositories\DataGuruRepository;
use App\Repositories\KelasRepository;
use App\Repositories\TahunAjaranRepository;
use App\Validators\KelasValidator;

final class KelasService
{
    private KelasRepository $repo;
    private TahunAjaranRepository $tahunRepo;
    private DataGuruRepository $guruRepo;

    public function __construct(?KelasRepository $repo = null, ?TahunAjaranRepository $tahunRepo = null, ?DataGuruRepository $guruRepo = null)
    {
        $this->repo      = $repo ?? new KelasRepository();
        $this->tahunRepo = $tahunRepo ?? new TahunAjaranRepository();
        $this->guruRepo  = $guruRepo ?? new DataGuruRepository();
    }

    public function daftar(?int $idTahun, array $p): array
    {
        return Pagination::hasil($this->repo->daftar($idTahun, $p['limit'], $p['offset']), $this->repo->total($idTahun), $p);
    }

    public function detail(int $id): array
    {
        return $this->ambil($id)->toArray();
    }

    public function buat(array $in): array
    {
        $v = new Validasi($in);
        $d = KelasValidator::bidang($v, true);
        $v->selesai();

        $idTahun = (int) $d['id_tahun_ajaran'];
        $tahun = $this->tahunRepo->cari($idTahun);
        if ($tahun === null) {
            throw HttpException::unprocessable('Tahun ajaran tidak ditemukan.', ['id_tahun_ajaran' => 'Tahun ajaran tidak ditemukan.']);
        }
        $this->periksaRombel($idTahun, (int) $d['tingkat_kelas'], null);
        $wali = $d['id_guru_wali'] ?? null;
        if ($wali !== null) {
            $this->periksaWali($idTahun, (int) $wali, null);
        }

        $id = $this->repo->buat($idTahun, (int) $d['tingkat_kelas'], (string) $d['nama_kelas'], $wali === null ? null : (int) $wali);
        if ($wali !== null && $tahun->statusAktif) {
            $this->sinkronJabatanWali((int) $wali, (string) $d['nama_kelas']);
        }
        return $this->detail($id);
    }

    /** Ubah parsial. Tahun ajaran kelas tidak dapat diubah. Wali dilepas dengan id_guru_wali = null. */
    public function ubah(int $id, array $in): array
    {
        $k = $this->ambil($id);
        $v = new Validasi($in);
        $d = KelasValidator::bidang($v, false);
        $v->selesai();

        if (isset($d['id_tahun_ajaran']) && $d['id_tahun_ajaran'] !== $k->idTahunAjaran) {
            throw HttpException::unprocessable('Tahun ajaran kelas tidak dapat diubah.', ['id_tahun_ajaran' => 'Tidak dapat diubah.']);
        }
        unset($d['id_tahun_ajaran']);

        if (isset($d['tingkat_kelas']) && $d['tingkat_kelas'] !== $k->tingkatKelas) {
            if ($k->jumlahSiswa > 0) {
                throw HttpException::unprocessable('Tingkat tidak dapat diubah karena kelas sudah memiliki siswa.', ['tingkat_kelas' => 'Kelas sudah memiliki siswa.']);
            }
            $this->periksaRombel($k->idTahunAjaran, (int) $d['tingkat_kelas'], $id);
        }
        if (isset($d['id_guru_wali']) && $d['id_guru_wali'] !== $k->idGuruWali) {
            $this->periksaWali($k->idTahunAjaran, (int) $d['id_guru_wali'], $id);
        }

        $this->repo->ubah($id, $d);

        $tahun = $this->tahunRepo->cari($k->idTahunAjaran);
        if ($tahun !== null && $tahun->statusAktif) {
            $namaKelasBaru = (string) ($d['nama_kelas'] ?? $k->namaKelas);
            if (array_key_exists('id_guru_wali', $d)) {
                if ($k->idGuruWali !== null && $k->idGuruWali !== $d['id_guru_wali']) {
                    $this->sinkronJabatanWali($k->idGuruWali, null);
                }
                if ($d['id_guru_wali'] !== null) {
                    $this->sinkronJabatanWali((int) $d['id_guru_wali'], $namaKelasBaru);
                }
            } elseif (isset($d['nama_kelas']) && $k->idGuruWali !== null) {
                $this->sinkronJabatanWali($k->idGuruWali, $namaKelasBaru);
            }
        }

        return $this->detail($id);
    }

    public function hapus(int $id): void
    {
        $this->ambil($id);
        if ($this->repo->adaTargetLibur($id)) {
            throw HttpException::conflict('Kelas masih menjadi target hari libur. Hapus atau ubah target hari libur terlebih dahulu.');
        }
        $this->repo->hapus($id);
    }

    private function ambil(int $id): Kelas
    {
        return $this->repo->cari($id) ?? throw HttpException::notFound('Kelas tidak ditemukan.');
    }

    private function periksaRombel(int $idTahun, int $tingkat, ?int $kecuali): void
    {
        $maks = in_array($tingkat, [1, 6], true) ? 2 : 1;
        $ada  = $this->repo->hitungRombel($idTahun, $tingkat, $kecuali);
        if ($ada >= $maks) {
            $pesan = 'Tingkat ' . $tingkat . ' sudah memiliki ' . $ada . ' kelas pada tahun ajaran ini (maksimal ' . $maks . ').';
            throw HttpException::unprocessable($pesan, ['tingkat_kelas' => $pesan]);
        }
    }

    private function periksaWali(int $idTahun, int $idGuru, ?int $kecuali): void
    {
        $g = $this->guruRepo->cari($idGuru);
        if ($g === null) {
            throw HttpException::unprocessable('Guru tidak ditemukan.', ['id_guru_wali' => 'Guru tidak ditemukan.']);
        }
        if ($g->tipeGuru !== 'guru_kelas') {
            throw HttpException::unprocessable(
                'Hanya Guru Kelas yang dapat ditetapkan sebagai wali kelas. "' . $g->namaGuru . '" berjenis ' . str_replace('_', ' ', $g->tipeGuru) . '.',
                ['id_guru_wali' => 'Pilih guru dengan jenis Guru Kelas.']
            );
        }
        if ($this->repo->waliSudahDipakai($idTahun, $idGuru, $kecuali)) {
            throw HttpException::conflict('Guru sudah menjadi wali kelas lain pada tahun ajaran ini.');
        }
    }

    private function sinkronJabatanWali(int $idGuru, ?string $namaKelas): void
    {
        $g = $this->guruRepo->cari($idGuru);
        if ($g === null || $g->tipeGuru !== 'guru_kelas') {
            return;
        }
        $jabLama = (string) ($g->jabatan ?? '');
        if ($jabLama === '' || stripos($jabLama, 'Guru Kelas') === 0) {
            $this->guruRepo->ubah($idGuru, ['jabatan' => $namaKelas ? ('Guru Kelas ' . $namaKelas) : 'Guru Kelas']);
        }
    }
}
