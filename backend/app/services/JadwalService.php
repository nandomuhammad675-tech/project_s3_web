<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\JadwalPelajaranRepository;
use App\Repositories\MataPelajaranRepository;
use App\Validators\JadwalValidator;

/**
 * CRUD jadwal pelajaran oleh Guru untuk kelasnya (FR-PWA-GURU-01). Kelas dan tahun ajaran selalu dari konteks Guru
 * ($g dari GuruMiddleware), tidak pernah dari input. Admin tidak punya akses (BR-15).
 */
// Peran service: CRUD jadwal pelajaran khusus Guru wali kelas; dilengkapi cek mapel (422) & anti bentrok jam (409).
final class JadwalService
{
    private JadwalPelajaranRepository $repo;
    private MataPelajaranRepository $mapelRepo;

    public function __construct()
    {
        $this->repo      = new JadwalPelajaranRepository();
        $this->mapelRepo = new MataPelajaranRepository();
    }

    public function daftar(array $g, ?string $semester, ?string $hari, array $p): array // Daftar jadwal kelas milik Guru sendiri (filter opsional semester/hari)
    {
        $kelas = (int) $g['id_kelas']; // Selalu diambil dari konteks GuruMiddleware, anti lintas kelas
        $tahun = (int) $g['id_tahun_ajaran'];
        return Pagination::hasil(
            $this->repo->daftar($kelas, $tahun, $semester, $hari, $p['limit'], $p['offset']),
            $this->repo->total($kelas, $tahun, $semester, $hari),
            $p
        );
    }

    public function detail(array $g, int $id): array // Detail 1 jadwal milik kelas & tahun ajaran Guru; 404 jika bukan miliknya
    {
        return $this->repo->cari($id, (int) $g['id_kelas'], (int) $g['id_tahun_ajaran'])
            ?? throw HttpException::notFound('Jadwal tidak ditemukan.');
    }

    public function buat(array $g, array $in): array // Tambah jadwal pelajaran baru pada kelas Guru
    {
        $v = new Validasi($in);
        $d = JadwalValidator::bidang($v, true); // Validasi mapel, semester, hari, jam_mulai < jam_selesai, keterangan
        $v->selesai(); // Lempar 422 jika ada field invalid

        $this->periksaMapel((int) $d['id_mapel']); // Pastikan mata pelajaran ada di master (422 jika tidak)
        $this->periksaBentrok($g, $d, null); // Cek tumpang-tindih jam di hari & semester sama (409 jika bentrok)

        // id_kelas & id_tahun_ajaran diisi server dari konteks $g
        $id = $this->repo->buat((int) $g['id_kelas'], (int) $g['id_tahun_ajaran'], $d);
        return $this->detail($g, $id);
    }

    /** Lima kolom utama wajib dikirim ulang; keterangan hanya berubah bila dikirim. */
    public function ubah(array $g, int $id, array $in): array // Ubah jadwal milik kelas Guru sendiri
    {
        $this->detail($g, $id); // Verifikasi jadwal ada & milik kelas Guru (404 jika tidak)

        $v = new Validasi($in);
        $d = JadwalValidator::bidang($v, false); // Validasi 5 kolom utama + keterangan opsional
        $v->selesai(); // Lempar 422 jika invalid

        $this->periksaMapel((int) $d['id_mapel']); // Pastikan mata pelajaran valid (422)
        $this->periksaBentrok($g, $d, $id); // Cek bentrok terhadap jadwal lain (kecualikan $id jadwal ini sendiri -> 409)

        $this->repo->ubah($id, $d); // Simpan perubahan jadwal
        return $this->detail($g, $id);
    }

    public function hapus(array $g, int $id): void // Hapus jadwal milik kelas Guru sendiri
    {
        $this->detail($g, $id); // Verifikasi kepemilikan kelas & eksistensi jadwal (404 jika tidak)
        $this->repo->hapus($id);
    }

    private function periksaMapel(int $idMapel): void // Pastikan id_mapel eksis di tabel mata_pelajaran (422 bila tidak)
    {
        if ($this->mapelRepo->cari($idMapel) === null) {
            throw HttpException::unprocessable('Mata pelajaran tidak ditemukan.', ['id_mapel' => 'Mata pelajaran tidak ditemukan.']);
        }
    }

    private function periksaBentrok(array $g, array $d, ?int $kecuali): void // Cek irisan jam pelajaran di kelas, tahun ajaran, semester & hari sama
    {
        $b = $this->repo->bentrok(
            (int) $g['id_kelas'], (int) $g['id_tahun_ajaran'],
            (string) $d['semester'], (string) $d['hari'], (string) $d['jam_mulai'], (string) $d['jam_selesai'], $kecuali
        );
        if ($b !== null) { // Jika ada jadwal lain yang jamnya bertabrakan -> tolak 409 Conflict
            throw HttpException::conflict(sprintf(
                'Jadwal bertabrakan dengan %s (%s-%s) pada hari %s.',
                $b['nama_mapel'], substr((string) $b['jam_mulai'], 0, 5), substr((string) $b['jam_selesai'], 0, 5), $b['hari']
            ));
        }
    }
}
