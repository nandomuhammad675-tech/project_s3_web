<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\AkunPenggunaRepository;
use App\Repositories\DataGuruRepository;
use App\Repositories\KelasRepository;
use App\Repositories\MataPelajaranRepository;
use App\Repositories\TahunAjaranRepository;
use App\Validators\AkunValidator;
use App\Validators\GuruValidator;

/** Data Guru (guru_kelas, guru_mapel, kepala_sekolah, staf) dan akun internalnya dikelola bersama. */
final class GuruService
{
    private DataGuruRepository $repo;
    private AkunPenggunaRepository $akunRepo;
    private MataPelajaranRepository $mapelRepo;
    private KelasRepository $kelasRepo;
    private TahunAjaranRepository $tahunRepo;

    public function __construct(
        ?DataGuruRepository $repo = null,
        ?AkunPenggunaRepository $akunRepo = null,
        ?MataPelajaranRepository $mapelRepo = null,
        ?KelasRepository $kelasRepo = null,
        ?TahunAjaranRepository $tahunRepo = null
    ) {
        $this->repo      = $repo ?? new DataGuruRepository();
        $this->akunRepo  = $akunRepo ?? new AkunPenggunaRepository();
        $this->mapelRepo = $mapelRepo ?? new MataPelajaranRepository();
        $this->kelasRepo = $kelasRepo ?? new KelasRepository();
        $this->tahunRepo = $tahunRepo ?? new TahunAjaranRepository();
    }

    public function daftar(?string $q, array $p, ?string $tipe = null): array
    {
        return Pagination::hasil($this->repo->daftar($q, $p['limit'], $p['offset'], $tipe), $this->repo->total($q, $tipe), $p);
    }

    /** Untuk GET /api/public/guru. */
    public function publik(): array
    {
        return $this->repo->publik();
    }

    public function detail(int $id): array
    {
        return ($this->repo->cari($id) ?? throw HttpException::notFound('Guru tidak ditemukan.'))->toArray();
    }

    /** Membuat akun (role guru) dan data Guru dalam satu transaksi. */
    public function buat(array $in): array
    {
        $v = new Validasi($in);
        $username = AkunValidator::username($v);
        $password = AkunValidator::password($v, 'password');
        $d = GuruValidator::bidang($v, true);
        $v->selesai();

        $hasKelasWali = array_key_exists('id_kelas_wali', $d);
        $idKelasWali  = $d['id_kelas_wali'] ?? null;
        unset($d['id_kelas_wali']);

        $d = $this->validasiRelasiPeran($d, $idKelasWali, null);

        $idGuru = Database::transaksi(function () use ($username, $password, $d, $hasKelasWali, $idKelasWali): int {
            $idUser = $this->akunRepo->buat((string) $username, password_hash((string) $password, PASSWORD_DEFAULT), 'guru');
            $idGuru = $this->repo->buat($idUser, $d);
            if ($hasKelasWali && $idKelasWali !== null && $d['tipe_guru'] === 'guru_kelas') {
                $this->kelasRepo->ubah((int) $idKelasWali, ['id_guru_wali' => $idGuru]);
            }
            return $idGuru;
        });

        return $this->detail((int) $idGuru);
    }

    /** Ubah parsial: hanya kolom yang dikirim. Username/password/status akun lewat /api/admin/akun. */
    public function ubah(int $id, array $in): array
    {
        $lama = $this->repo->cari($id) ?? throw HttpException::notFound('Guru tidak ditemukan.');

        $v = new Validasi($in);
        $d = GuruValidator::bidang($v, false);
        $v->selesai();

        $hasKelasWali = array_key_exists('id_kelas_wali', $d);
        $idKelasWali  = $d['id_kelas_wali'] ?? null;
        unset($d['id_kelas_wali']);

        $tipeBaru = (string) ($d['tipe_guru'] ?? $lama->tipeGuru);
        $idMapelBaru = array_key_exists('id_mapel', $d) ? $d['id_mapel'] : $lama->idMapel;

        // Cegah ganti tipe keluar dari guru_kelas bila masih menjadi wali kelas di tahun aktif
        if ($lama->tipeGuru === 'guru_kelas' && $tipeBaru !== 'guru_kelas') {
            $waliAktif = $this->repo->kelasWaliAktif($id);
            if ($waliAktif !== null) {
                throw HttpException::conflict(
                    'Guru masih menjadi wali kelas ' . $waliAktif['nama_kelas'] . ' pada tahun ajaran aktif. Lepas penetapan wali kelas terlebih dahulu.'
                );
            }
        }

        $gabung = [
            'tipe_guru' => $tipeBaru,
            'id_mapel'  => $idMapelBaru,
            'jabatan'   => array_key_exists('jabatan', $d) ? $d['jabatan'] : $lama->jabatan,
        ];
        $cek = $this->validasiRelasiPeran($gabung, $hasKelasWali ? $idKelasWali : null, $id);
        $d['tipe_guru'] = $cek['tipe_guru'];
        $d['id_mapel']  = $cek['id_mapel'];
        if (array_key_exists('jabatan', $d) || array_key_exists('tipe_guru', $in) || array_key_exists('id_mapel', $in) || $hasKelasWali) {
            $d['jabatan'] = $cek['jabatan'];
        }

        Database::transaksi(function () use ($id, $d, $hasKelasWali, $idKelasWali, $tipeBaru): void {
            $this->repo->ubah($id, $d);
            if ($hasKelasWali && $tipeBaru === 'guru_kelas') {
                $waliLama = $this->repo->kelasWaliAktif($id);
                if ($waliLama !== null && ($idKelasWali === null || (int) $waliLama['id_kelas'] !== (int) $idKelasWali)) {
                    $this->kelasRepo->ubah((int) $waliLama['id_kelas'], ['id_guru_wali' => null]);
                }
                if ($idKelasWali !== null && ($waliLama === null || (int) $waliLama['id_kelas'] !== (int) $idKelasWali)) {
                    $this->kelasRepo->ubah((int) $idKelasWali, ['id_guru_wali' => $id]);
                }
            }
        });

        return $this->detail($id);
    }

    /** Hapus Guru: ditolak (409) bila masih menjadi wali kelas atau masih punya data akademik/jadwal. */
    public function hapus(int $id): void
    {
        $g = $this->repo->cari($id) ?? throw HttpException::notFound('Guru tidak ditemukan.');

        if ($this->repo->adaKelasWali($id)) {
            throw HttpException::conflict('Guru masih menjadi wali kelas. Lepas penetapan wali pada kelas terlebih dahulu.');
        }

        Database::transaksi(function () use ($id, $g): void {
            $this->repo->hapus($id);
            $this->akunRepo->hapusAkunGuru($g->idUser);
        });
    }

    private function validasiRelasiPeran(array $d, ?int $idKelasWali, ?int $idGuru): array
    {
        $tipe = (string) ($d['tipe_guru'] ?? 'guru_kelas');

        if ($tipe === 'guru_mapel') {
            $idMapel = $d['id_mapel'] ?? null;
            if ($idMapel === null) {
                throw HttpException::unprocessable(
                    'Mata pelajaran wajib dipilih untuk Guru Mapel.',
                    ['id_mapel' => 'Pilih mata pelajaran yang diampu.']
                );
            }
            $mapel = $this->mapelRepo->cari((int) $idMapel);
            if ($mapel === null) {
                throw HttpException::unprocessable('Mata pelajaran tidak ditemukan.', ['id_mapel' => 'Mata pelajaran tidak ditemukan.']);
            }
            if ($mapel['jenis_pengampu'] !== 'guru_mapel') {
                throw HttpException::unprocessable(
                    'Mata pelajaran "' . $mapel['nama_mapel'] . '" diampu oleh Guru Kelas, bukan Guru Mapel. Ubah pengampu pada menu Mata Pelajaran terlebih dahulu.',
                    ['id_mapel' => 'Mapel ini bukan kategori Guru Mapel.']
                );
            }
            $d['id_mapel'] = (int) $idMapel;
            if (empty($d['jabatan']) || str_starts_with((string) $d['jabatan'], 'Guru ')) {
                $d['jabatan'] = 'Guru ' . $mapel['nama_mapel'];
            }
            return $d;
        }

        // Selain guru_mapel, id_mapel harus NULL
        $d['id_mapel'] = null;

        if ($tipe === 'kepala_sekolah') {
            if (empty($d['jabatan'])) {
                $d['jabatan'] = 'Kepala Sekolah';
            }
            return $d;
        }

        if ($tipe === 'staf') {
            if (empty($d['jabatan'])) {
                $d['jabatan'] = 'Staf Sekolah';
            }
            return $d;
        }

        // tipe === 'guru_kelas'
        if ($idKelasWali !== null) {
            $tahunAktif = $this->tahunRepo->aktif();
            $kelas = $this->kelasRepo->cari($idKelasWali);
            if ($kelas === null || $tahunAktif === null || $kelas->idTahunAjaran !== $tahunAktif->idTahunAjaran) {
                throw HttpException::unprocessable(
                    'Kelas wali yang dipilih tidak ditemukan pada tahun ajaran aktif.',
                    ['id_kelas_wali' => 'Kelas tidak valid untuk tahun ajaran aktif.']
                );
            }
            if ($kelas->idGuruWali !== null && $kelas->idGuruWali !== $idGuru) {
                throw HttpException::conflict(
                    'Kelas ' . $kelas->namaKelas . ' sudah memiliki wali kelas (' . ($kelas->namaGuruWali ?? 'guru lain') . ').'
                );
            }
            $d['jabatan'] = 'Guru Kelas ' . $kelas->namaKelas;
        } elseif (empty($d['jabatan'])) {
            $d['jabatan'] = 'Guru Kelas';
        }

        return $d;
    }
}
