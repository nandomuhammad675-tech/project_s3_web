<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\KelasRepository;
use App\Repositories\RiwayatKelasRepository;

/** Informasi profil, kelas ajar, dan siswa untuk Guru (Guru Kelas maupun Guru Mapel). */
final class GuruKelasService
{
    public function profil(array $g, string $username): array
    {
        $tipe = (string) ($g['tipe_guru'] ?? 'guru_kelas');
        $kelasAjar = $this->daftarKelasAjar($g);

        return [
            'guru' => [
                'id_guru'     => $g['id_guru'],
                'nama_guru'   => $g['nama_guru'],
                'username'    => $username,
                'nip'         => $g['nip'],
                'tipe_guru'   => $tipe,
                'jabatan'     => $g['jabatan'],
                'id_mapel'    => $g['id_mapel'],
                'nama_mapel'  => $g['nama_mapel'],
                'email'       => $g['email'],
                'no_telepon'  => $g['no_telepon'],
                'foto_profil' => $g['foto_profil'],
            ],
            'tahun_ajaran' => $g['id_tahun_ajaran'] === null ? null : [
                'id_tahun_ajaran' => $g['id_tahun_ajaran'],
                'nama_tahun'      => $g['nama_tahun'],
                'semester'        => $g['semester'],
                'semester_aktif'  => $g['semester'],
            ],
            'kelas' => $g['id_kelas'] === null ? null : [
                'id_kelas'      => $g['id_kelas'],
                'nama_kelas'    => $g['nama_kelas'],
                'tingkat_kelas' => $g['tingkat_kelas'],
            ],
            'mapel' => $g['id_mapel'] === null ? null : [
                'id_mapel'        => $g['id_mapel'],
                'kode_mapel'      => $g['kode_mapel'],
                'nama_mapel'      => $g['nama_mapel'],
                'tingkat_berlaku' => $g['tingkat_berlaku'],
            ],
            'kelas_ajar' => $kelasAjar,
        ];
    }

    /** Daftar kelas tahun ajaran aktif yang dapat diakses guru (1 kelas untuk Wali Kelas; lintas kelas 1-6 untuk Guru Mapel). */
    public function daftarKelasAjar(array $g): array
    {
        if ($g['id_tahun_ajaran'] === null) {
            return [];
        }
        $tipe = (string) ($g['tipe_guru'] ?? 'guru_kelas');
        if ($tipe === 'guru_kelas') {
            if ($g['id_kelas'] === null) {
                return [];
            }
            return [[
                'id_kelas'      => (int) $g['id_kelas'],
                'nama_kelas'    => (string) $g['nama_kelas'],
                'tingkat_kelas' => (int) $g['tingkat_kelas'],
            ]];
        }
        if ($tipe === 'guru_mapel' && $g['id_mapel'] !== null) {
            $tingkatBoleh = $g['tingkat_berlaku'] ?: [1, 2, 3, 4, 5, 6];
            $semua = (new KelasRepository())->daftar((int) $g['id_tahun_ajaran'], 100, 0);
            $hasil = [];
            foreach ($semua as $k) {
                if (in_array((int) $k['tingkat_kelas'], $tingkatBoleh, true)) {
                    $hasil[] = [
                        'id_kelas'      => (int) $k['id_kelas'],
                        'nama_kelas'    => (string) $k['nama_kelas'],
                        'tingkat_kelas' => (int) $k['tingkat_kelas'],
                        'jumlah_siswa'  => (int) ($k['jumlah_siswa'] ?? 0),
                    ];
                }
            }
            return $hasil;
        }
        return [];
    }

    /** Endpoint GET /api/guru/kelas */
    public function kelas(array $g): array
    {
        $items = $this->daftarKelasAjar($g);
        return ['items' => $items, 'total' => count($items)];
    }

    /**
     * Siswa AKTIF pada kelas yang diajar Guru di tahun ajaran aktif.
     * - Wali kelas: selalu kelas sendiri.
     * - Guru Mapel: wajib memilih ?id_kelas= (atau otomatis kelas pertama dari kelas_ajar bila tidak dikirim).
     */
    public function siswa(array $g, ?int $idKelasParam = null): array
    {
        $tipe = (string) ($g['tipe_guru'] ?? 'guru_kelas');
        if ($tipe === 'guru_mapel') {
            $boleh = $this->daftarKelasAjar($g);
            if (!$boleh) {
                return ['id_kelas' => null, 'kelas' => null, 'total' => 0, 'items' => []];
            }
            $target = null;
            if ($idKelasParam === null) {
                $target = $boleh[0];
            } else {
                foreach ($boleh as $k) {
                    if ($k['id_kelas'] === $idKelasParam) {
                        $target = $k;
                        break;
                    }
                }
                if ($target === null) {
                    throw HttpException::forbidden('Kelas tersebut tidak termasuk dalam tingkat kelas mata pelajaran yang Anda ampu.');
                }
            }
            $items = (new RiwayatKelasRepository())->siswaAktifKelas($target['id_kelas'], (int) $g['id_tahun_ajaran']);
            return ['id_kelas' => $target['id_kelas'], 'kelas' => $target['nama_kelas'], 'total' => count($items), 'items' => $items];
        }

        $items = (new RiwayatKelasRepository())->siswaAktifKelas((int) $g['id_kelas'], (int) $g['id_tahun_ajaran']);
        return ['id_kelas' => (int) $g['id_kelas'], 'kelas' => $g['nama_kelas'], 'total' => count($items), 'items' => $items];
    }
}
