<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Repositories\DataGuruRepository;

/**
 * Scope Guru. Dijalankan SETELAH AuthMiddleware('guru').
 *
 * Mode:
 *   'wajib' / 'wali' => Khusus Guru Kelas (Wali Kelas) yang punya kelas pada tahun ajaran aktif (Absensi, Piket, Disiplin).
 *   'pengajar'       => Guru Kelas (punya kelas aktif) ATAU Guru Mapel (punya id_mapel & ada tahun aktif)
 *                       (Jadwal, Nilai, Mapel, Siswa/Kelas ajar, Laporan).
 *   'opsional'       => Semua akun guru (termasuk Kepsek/Staf/belum dapat kelas) untuk GET /api/guru/me.
 */
final class GuruMiddleware
{
    public function __construct(private string $mode = 'wajib') {}

    public function handle(Request $req): void
    {
        $auth = $req->get('auth');
        if (!is_array($auth)) {
            throw HttpException::unauthorized();
        }

        $k = (new DataGuruRepository())->konteksAktif((int) $auth['id_user']);
        if ($k === null) {
            throw HttpException::forbidden('Akun ini belum memiliki data guru.');
        }

        if ($this->mode === 'opsional') {
            $req->set('guru', $k);
            return;
        }

        if ($k['id_tahun_ajaran'] === null) {
            throw HttpException::forbidden('Belum ada tahun ajaran aktif.');
        }

        $tipe = (string) ($k['tipe_guru'] ?? 'guru_kelas');

        if ($this->mode === 'pengajar') {
            if ($tipe === 'guru_kelas') {
                if ($k['id_kelas'] === null) {
                    throw HttpException::forbidden('Anda belum ditetapkan sebagai wali kelas pada tahun ajaran aktif.');
                }
            } elseif ($tipe === 'guru_mapel') {
                if ($k['id_mapel'] === null) {
                    throw HttpException::forbidden('Mata pelajaran yang Anda ampu belum ditetapkan oleh Admin.');
                }
            } else {
                throw HttpException::forbidden('Akun dengan jabatan ini tidak memiliki akses fitur pengajaran kelas.');
            }
            $req->set('guru', $k);
            return;
        }

        // Mode 'wajib' / 'wali': hanya Guru Kelas yang punya kelas aktif
        if ($tipe !== 'guru_kelas') {
            throw HttpException::forbidden('Menu ini hanya tersedia untuk Wali Kelas (Guru Kelas).');
        }
        if ($k['id_kelas'] === null) {
            throw HttpException::forbidden('Anda belum ditetapkan sebagai wali kelas pada tahun ajaran aktif.');
        }

        $req->set('guru', $k);
    }
}
