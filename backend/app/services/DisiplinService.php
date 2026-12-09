<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\CatatanKedisiplinanRepository;
use App\Repositories\RiwayatKelasRepository;
use App\Validators\DisiplinValidator;

/** Catatan kedisiplinan kelas sendiri. Dapat ditambah dan diperbaiki, TIDAK dapat dihapus (tidak ada method hapus). */
// Peran service: pencatatan & perbaikan kedisiplinan khusus Guru wali kelas; ruang lingkup selalu dikunci ke kelas $g (GuruMiddleware).
final class DisiplinService
{
    private CatatanKedisiplinanRepository $repo;
    private RiwayatKelasRepository $riwayat;

    public function __construct()
    {
        $this->repo    = new CatatanKedisiplinanRepository();
        $this->riwayat = new RiwayatKelasRepository();
    }

    public function daftar(array $g, ?int $idSiswa, array $p): array // Daftar catatan disiplin milik kelas Guru ini (opsional filter 1 siswa)
    {
        $kelas = (int) $g['id_kelas']; // Konteks kelas dari server, bukan input user
        $tahun = (int) $g['id_tahun_ajaran'];
        return Pagination::hasil(
            $this->repo->daftar($kelas, $tahun, $idSiswa, $p['limit'], $p['offset']),
            $this->repo->total($kelas, $tahun, $idSiswa),
            $p
        );
    }

    public function detail(array $g, int $id): array // Detail 1 catatan; otomatis cek kepemilikan kelas & tahun ajaran
    {
        // Jika ID tidak ada atau milik kelas lain -> 404 (cegah akses lintas kelas)
        return $this->repo->cari($id, (int) $g['id_kelas'], (int) $g['id_tahun_ajaran'])
            ?? throw HttpException::notFound('Catatan kedisiplinan tidak ditemukan.');
    }

    public function buat(array $g, array $in): array // Tambah catatan kedisiplinan baru
    {
        $v = new Validasi($in);
        $d = DisiplinValidator::bidang($v, true); // Validasi semua field wajib (id_siswa, tanggal, pelanggaran, catatan)
        $v->selesai(); // Lempar 422 jika ada field invalid

        $this->periksaSiswa($g, (int) $d['id_siswa']); // Pastikan siswa benar-benar aktif di kelas Guru ini (422 jika bukan)
        // id_kelas, id_tahun_ajaran, dan id_guru pencatat diisi server dari konteks $g
        $id = $this->repo->buat((int) $g['id_kelas'], (int) $g['id_tahun_ajaran'], (int) $g['id_guru'], $d);
        return $this->detail($g, $id);
    }

    /** Ubah parsial: tanggal, jenis_pelanggaran, catatan. Siswa pada catatan tidak dapat diganti. */
    public function ubah(array $g, int $id, array $in): array // Koreksi catatan kedisiplinan milik kelas sendiri
    {
        $c = $this->detail($g, $id); // Verifikasi catatan ada & milik kelas Guru (404 jika tidak)

        // Aturan bisnis: subjek siswa pada catatan tidak boleh diubah ke siswa lain -> 422
        if (array_key_exists('id_siswa', $in) && (int) $in['id_siswa'] !== $c['id_siswa']) {
            throw HttpException::unprocessable('Siswa pada catatan tidak dapat diganti.', ['id_siswa' => 'Tidak dapat diubah.']);
        }

        $v = new Validasi($in);
        $d = DisiplinValidator::bidang($v, false); // Validasi parsial (hanya field yang dikirim)
        $v->selesai(); // Lempar 422 jika invalid

        $this->periksaSiswa($g, $c['id_siswa']); // Pastikan siswa bersangkutan masih berstatus aktif di kelas ini (422 jika non-aktif)
        $this->repo->ubah($id, $d); // Simpan perubahan ke DB
        return $this->detail($g, $id);
    }

    /** Hanya siswa AKTIF di kelas Guru ini (TDD §4: input untuk siswa non-aktif 422). */
    private function periksaSiswa(array $g, int $idSiswa): void // Pagar keamanan anti input siswa kelas lain / siswa non-aktif
    {
        $boleh = array_column($this->riwayat->siswaAktifKelas((int) $g['id_kelas'], (int) $g['id_tahun_ajaran']), 'id_siswa'); // Daftar ID siswa sah
        if (!in_array($idSiswa, $boleh, true)) { // Tolak 422 jika siswa tidak terdaftar aktif di kelas Guru
            throw HttpException::unprocessable('Siswa bukan siswa aktif di kelas Anda.', ['id_siswa' => 'Tidak valid: ' . $idSiswa]);
        }
    }
}
