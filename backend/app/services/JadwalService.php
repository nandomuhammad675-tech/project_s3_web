<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\DataGuruRepository;
use App\Repositories\JadwalPelajaranRepository;
use App\Repositories\KelasRepository;
use App\Repositories\MataPelajaranRepository;
use App\Repositories\SlotJamRepository;
use App\Repositories\TahunAjaranRepository;
use App\Validators\JadwalValidator;

/**
 * Jadwal pelajaran:
 * - Dikelola penuh (CRUD) oleh ADMIN memakai master slot_jam_pelajaran (JP 1..terakhir + istirahat).
 * - Dibaca (read-only) oleh Guru Kelas (jadwal kelasnya) dan Guru Mapel (jadwal mengajar lintas kelas).
 */
final class JadwalService
{
    private JadwalPelajaranRepository $repo;
    private MataPelajaranRepository $mapelRepo;
    private SlotJamRepository $slotRepo;
    private KelasRepository $kelasRepo;
    private DataGuruRepository $guruRepo;
    private TahunAjaranRepository $tahunRepo;

    public function __construct()
    {
        $this->repo      = new JadwalPelajaranRepository();
        $this->mapelRepo = new MataPelajaranRepository();
        $this->slotRepo  = new SlotJamRepository();
        $this->kelasRepo = new KelasRepository();
        $this->guruRepo  = new DataGuruRepository();
        $this->tahunRepo = new TahunAjaranRepository();
    }

    // =========================================================================
    // ADMIN (CRUD)
    // =========================================================================

    public function daftarAdmin(array $filter, array $p): array
    {
        if (($filter['id_tahun_ajaran'] ?? null) === null) {
            $aktif = $this->tahunRepo->aktif();
            if ($aktif !== null) {
                $filter['id_tahun_ajaran'] = $aktif->idTahunAjaran;
            }
        }
        $hasil = Pagination::hasil(
            $this->repo->daftarAdmin($filter, $p['limit'], $p['offset']),
            $this->repo->totalAdmin($filter),
            $p
        );
        $hasil['slots'] = $this->slotRepo->daftar(true);
        return $hasil;
    }

    public function detailAdmin(int $id): array
    {
        return $this->repo->cariById($id) ?? throw HttpException::notFound('Jadwal tidak ditemukan.');
    }

    public function buatAdmin(array $in): array
    {
        $v = new Validasi($in);
        $d = JadwalValidator::bidangAdmin($v, true);
        $v->selesai();

        $siap = $this->siapkanDataAdmin($d, null);
        $id   = $this->repo->buat($siap);
        return $this->detailAdmin($id);
    }

    public function ubahAdmin(int $id, array $in): array
    {
        $this->detailAdmin($id);

        $v = new Validasi($in);
        $d = JadwalValidator::bidangAdmin($v, false);
        $v->selesai();

        $siap = $this->siapkanDataAdmin($d, $id);
        $this->repo->ubah($id, $siap);
        return $this->detailAdmin($id);
    }

    public function hapusAdmin(int $id): void
    {
        $this->detailAdmin($id);
        $this->repo->hapus($id);
    }

    /**
     * Upsert satu sel pada tabel jadwal Admin (kelas + semester + hari + slot).
     * Bila id_mapel null/kosong -> hapus jadwal pada sel tsb bila ada.
     */
    public function simpanSelAdmin(array $in): array
    {
        $v = new Validasi($in);
        $idKelas  = $v->bilangan('id_kelas', 'Kelas', true, 1, 65535);
        $semester = $v->enum('semester', 'Semester', ['ganjil', 'genap'], true);
        $hari     = $v->enum('hari', 'Hari', JadwalValidator::HARI, true);
        $idSlot   = $v->bilangan('id_slot', 'Slot jam', true, 1, 255);
        $idMapel  = $v->bilangan('id_mapel', 'Mata pelajaran', false, 1, 255);
        $idGuru   = $v->ada('id_guru') ? $v->bilangan('id_guru', 'Guru pengampu', false, 1, 4294967295) : null;
        $ket      = $v->ada('keterangan') ? $v->string('keterangan', 'Keterangan', false, 100) : null;
        $v->selesai();

        $kelas = $this->kelasRepo->cari((int) $idKelas)
            ?? throw HttpException::unprocessable('Kelas tidak ditemukan.', ['id_kelas' => 'Kelas tidak ditemukan.']);
        $ada = $this->repo->cariPadaSlot((int) $idKelas, $kelas->idTahunAjaran, (string) $semester, (string) $hari, (int) $idSlot);

        if ($idMapel === null) {
            if ($ada !== null) {
                $this->repo->hapus((int) $ada['id_jadwal']);
            }
            return ['aksi' => 'dihapus', 'jadwal' => null];
        }

        $payload = [
            'id_kelas'   => (int) $idKelas,
            'semester'   => (string) $semester,
            'hari'       => (string) $hari,
            'id_slot'    => (int) $idSlot,
            'id_mapel'   => (int) $idMapel,
            'id_guru'    => $idGuru,
            'keterangan' => $ket,
        ];
        $siap = $this->siapkanDataAdmin($payload, $ada ? (int) $ada['id_jadwal'] : null);

        if ($ada !== null) {
            $this->repo->ubah((int) $ada['id_jadwal'], $siap);
            return ['aksi' => 'diubah', 'jadwal' => $this->detailAdmin((int) $ada['id_jadwal'])];
        }
        $id = $this->repo->buat($siap);
        return ['aksi' => 'dibuat', 'jadwal' => $this->detailAdmin($id)];
    }

    // =========================================================================
    // GURU (READ-ONLY)
    // =========================================================================

    public function daftarGuru(array $g, ?string $semester, ?string $hari, array $p): array
    {
        $tahun = (int) $g['id_tahun_ajaran'];
        $tipe  = (string) ($g['tipe_guru'] ?? 'guru_kelas');

        if ($tipe === 'guru_mapel') {
            $idGuru  = (int) $g['id_guru'];
            $idMapel = (int) $g['id_mapel'];
            $hasil = Pagination::hasil(
                $this->repo->daftarGuruMapel($idGuru, $idMapel, $tahun, $semester, $hari, $p['limit'], $p['offset']),
                $this->repo->totalGuruMapel($idGuru, $idMapel, $tahun, $semester, $hari),
                $p
            );
        } else {
            $kelas = (int) $g['id_kelas'];
            $hasil = Pagination::hasil(
                $this->repo->daftarKelas($kelas, $tahun, $semester, $hari, $p['limit'], $p['offset']),
                $this->repo->totalKelas($kelas, $tahun, $semester, $hari),
                $p
            );
        }

        $hasil['slots'] = $this->slotRepo->daftar(true);
        return $hasil;
    }

    public function detailGuru(array $g, int $id): array
    {
        $r = $this->repo->cariById($id) ?? throw HttpException::notFound('Jadwal tidak ditemukan.');
        if ($r['id_tahun_ajaran'] !== (int) $g['id_tahun_ajaran']) {
            throw HttpException::notFound('Jadwal tidak ditemukan.');
        }
        $tipe = (string) ($g['tipe_guru'] ?? 'guru_kelas');
        if ($tipe === 'guru_mapel') {
            if ($r['id_guru'] !== (int) $g['id_guru'] && $r['id_mapel'] !== (int) $g['id_mapel']) {
                throw HttpException::notFound('Jadwal tidak ditemukan.');
            }
        } elseif ($r['id_kelas'] !== (int) $g['id_kelas']) {
            throw HttpException::notFound('Jadwal tidak ditemukan.');
        }
        return $r;
    }

    // =========================================================================
    // INTERNAL VALIDATION
    // =========================================================================

    private function siapkanDataAdmin(array $d, ?int $kecuali): array
    {
        $kelas = $this->kelasRepo->cari((int) $d['id_kelas'])
            ?? throw HttpException::unprocessable('Kelas tidak ditemukan.', ['id_kelas' => 'Kelas tidak ditemukan.']);

        $mapel = $this->mapelRepo->cari((int) $d['id_mapel'])
            ?? throw HttpException::unprocessable('Mata pelajaran tidak ditemukan.', ['id_mapel' => 'Mata pelajaran tidak ditemukan.']);

        if (!in_array($kelas->tingkatKelas, $mapel['tingkat_berlaku'], true)) {
            throw HttpException::unprocessable(
                'Mata pelajaran "' . $mapel['nama_mapel'] . '" tidak berlaku untuk kelas tingkat ' . $kelas->tingkatKelas .
                ' (hanya tingkat: ' . implode(', ', $mapel['tingkat_berlaku']) . ').',
                ['id_mapel' => 'Mapel tidak berlaku di tingkat kelas ini.']
            );
        }

        $slot = $this->slotRepo->cari((int) $d['id_slot'])
            ?? throw HttpException::unprocessable('Slot jam pelajaran tidak ditemukan.', ['id_slot' => 'Slot jam tidak ditemukan.']);
        if ($slot['jenis'] !== 'pelajaran') {
            throw HttpException::unprocessable('Slot "' . $slot['nama_slot'] . '" adalah jam istirahat dan tidak dapat diisi mata pelajaran.', ['id_slot' => 'Slot istirahat.']);
        }
        if (!$slot['aktif']) {
            throw HttpException::unprocessable('Slot "' . $slot['nama_slot'] . '" sedang nonaktif.', ['id_slot' => 'Slot nonaktif.']);
        }

        $jamMulai   = $slot['jam_mulai'] . ':00';
        $jamSelesai = $slot['jam_selesai'] . ':00';

        // Tentukan guru pengampu otomatis sesuai jenis_pengampu mapel
        $idGuru = null;
        if ($mapel['jenis_pengampu'] === 'guru_mapel') {
            $kandidat = $this->guruRepo->daftarByMapel((int) $mapel['id_mapel']);
            if (!empty($d['id_guru'])) {
                $cocok = array_filter($kandidat, static fn(array $x): bool => $x['id_guru'] === (int) $d['id_guru']);
                if (!$cocok) {
                    throw HttpException::unprocessable(
                        'Guru yang dipilih bukan Guru Mapel aktif untuk ' . $mapel['nama_mapel'] . '.',
                        ['id_guru' => 'Guru pengampu tidak sesuai mapel.']
                    );
                }
                $idGuru = (int) $d['id_guru'];
            } elseif (count($kandidat) >= 1) {
                $idGuru = (int) $kandidat[0]['id_guru'];
            }
        } else {
            $idGuru = $kelas->idGuruWali;
        }

        $idTahun  = $kelas->idTahunAjaran;
        $semester = (string) $d['semester'];
        $hari     = (string) $d['hari'];

        $bKelas = $this->repo->bentrokKelas($kelas->idKelas, $idTahun, $semester, $hari, (int) $slot['id_slot'], $jamMulai, $jamSelesai, $kecuali);
        if ($bKelas !== null) {
            throw HttpException::conflict(sprintf(
                'Kelas %s sudah terisi %s pada %s %s (%s-%s).',
                $kelas->namaKelas,
                $bKelas['nama_mapel'],
                ucfirst($hari),
                $bKelas['nama_slot'] ?? '',
                substr((string) $bKelas['jam_mulai'], 0, 5),
                substr((string) $bKelas['jam_selesai'], 0, 5)
            ));
        }

        // Cek bentrok guru mapel di kelas lain pada hari & slot yang sama
        if ($idGuru !== null && $mapel['jenis_pengampu'] === 'guru_mapel') {
            $bGuru = $this->repo->bentrokGuru($idGuru, $idTahun, $semester, $hari, (int) $slot['id_slot'], $jamMulai, $jamSelesai, $kecuali);
            if ($bGuru !== null) {
                throw HttpException::conflict(sprintf(
                    'Guru %s (%s) sudah memiliki jadwal di kelas %s pada %s %s (%s-%s).',
                    $bGuru['nama_guru'] ?? 'Mapel',
                    $mapel['nama_mapel'],
                    $bGuru['nama_kelas'],
                    ucfirst($hari),
                    $bGuru['nama_slot'] ?? '',
                    substr((string) $bGuru['jam_mulai'], 0, 5),
                    substr((string) $bGuru['jam_selesai'], 0, 5)
                ));
            }
        }

        return [
            'id_kelas'        => $kelas->idKelas,
            'id_tahun_ajaran' => $idTahun,
            'semester'        => $semester,
            'id_mapel'        => (int) $mapel['id_mapel'],
            'id_guru'         => $idGuru,
            'id_slot'         => (int) $slot['id_slot'],
            'hari'            => $hari,
            'jam_mulai'       => $jamMulai,
            'jam_selesai'     => $jamSelesai,
            'keterangan'      => $d['keterangan'] ?? null,
        ];
    }
}
