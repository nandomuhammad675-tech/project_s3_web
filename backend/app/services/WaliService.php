<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\AbsensiSiswaRepository;
use App\Repositories\CatatanKedisiplinanRepository;
use App\Repositories\DataNilaiRepository;
use App\Repositories\DataSiswaRepository;
use App\Repositories\HariLiburRepository;
use App\Repositories\JadwalPelajaranRepository;
use App\Repositories\JadwalPiketRepository;
use App\Repositories\PiketSiswaRepository;
use App\Repositories\SlotJamRepository;
use App\Repositories\TahunAjaranRepository;

/**
 * Data akademik untuk Wali Murid (read-only). Scope SELALU id_siswa dari token (WaliMiddleware)
 * dan tahun ajaran aktif; tidak ada id dari klien. Kontak wali dan data siswa lain tidak pernah dikembalikan.
 */
final class WaliService
{
    /**
     * Profil siswa + status absensi hari ini (Poin 8: langsung tampil di Home Mobile Wali).
     */
    public function profil(int $idSiswa): array
    {
        $repo   = new DataSiswaRepository();
        $profil = $repo->profilWali($idSiswa);
        $ctx    = $repo->konteksWali($idSiswa);
        if ($profil === null || $ctx === null) {
            throw HttpException::notFound();
        }

        $hariIni = (new \DateTimeImmutable('today'))->format('Y-m-d');
        $status  = null;
        $ketLibur = null;

        if ((new \DateTimeImmutable($hariIni))->format('N') === '7') {
            $status   = 'libur';
            $ketLibur = 'Hari Minggu';
        } else {
            $libur = (new HariLiburRepository())->liburUntukKelas($hariIni, $ctx['id_kelas']);
            if ($libur !== null) {
                $status   = 'libur';
                $ketLibur = ($libur['keterangan'] ?? '') !== '' ? (string) $libur['keterangan'] : 'Hari Libur';
            } else {
                $ada = (new AbsensiSiswaRepository())->statusSiswaTanggal($idSiswa, $hariIni);
                $status = $ada ?? 'belum';
            }
        }

        $profil['absensi_hari_ini'] = [
            'tanggal'          => $hariIni,
            'status'           => $status,
            'keterangan_libur' => $ketLibur,
        ];
        return $profil;
    }

    /**
     * Nilai dikelompokkan per mata pelajaran dan semester: UH (daftar bernomor), ASTS, ASAS.
     */
    public function nilai(int $idSiswa, ?string $semester): array
    {
        $tahun = $this->tahunAktif();
        $baris = (new DataNilaiRepository())->untukSiswa($idSiswa, $tahun->idTahunAjaran, $semester);

        $peta = [];
        foreach ($baris as $r) {
            $k = $r['id_mapel'] . '|' . $r['semester'];
            $peta[$k] ??= [
                'id_mapel' => $r['id_mapel'], 'nama_mapel' => $r['nama_mapel'], 'semester' => $r['semester'],
                'uh' => [], 'asts' => null, 'asas' => null,
            ];
            if ($r['jenis'] === 'UH') {
                $peta[$k]['uh'][] = ['nomor_uh' => $r['nomor_uh'], 'nilai' => $r['nilai']];
            } else {
                $peta[$k][strtolower($r['jenis'])] = $r['nilai'];
            }
        }

        return ['tahun_ajaran' => $tahun->namaTahun, 'semester_aktif' => $tahun->semesterAktif, 'items' => array_values($peta)];
    }

    /** Rekap absensi harian + daftar per tanggal. */
    public function absensi(int $idSiswa, ?string $semester, ?string $bulan): array
    {
        $tahun = $this->tahunAktif();
        $items = (new AbsensiSiswaRepository())->untukSiswa($idSiswa, $tahun->idTahunAjaran, $semester, $bulan);

        $rekap = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'total' => count($items)];
        foreach ($items as $r) {
            $rekap[$r['status']]++;
        }

        return ['tahun_ajaran' => $tahun->namaTahun, 'semester_aktif' => $tahun->semesterAktif, 'rekap' => $rekap, 'items' => $items];
    }

    /** Catatan kedisiplinan anak (read-only, tahun ajaran aktif, terbaru di atas). */
    public function disiplin(int $idSiswa, ?string $bulan): array
    {
        $tahun = $this->tahunAktif();
        $items = (new CatatanKedisiplinanRepository())->untukSiswa($idSiswa, $tahun->idTahunAjaran, $bulan);

        return ['tahun_ajaran' => $tahun->namaTahun, 'total' => count($items), 'items' => $items];
    }

    /** Jadwal pelajaran kelas anak (read-only, termasuk slot jam & istirahat). */
    public function jadwal(int $idSiswa, ?string $semester, ?string $hari): array
    {
        $ctx = (new DataSiswaRepository())->konteksWali($idSiswa)
            ?? throw HttpException::unauthorized(AuthService::PESAN_WALI_GAGAL);

        $sem = $semester ?? $ctx['semester_aktif'];
        $items = (new JadwalPelajaranRepository())->daftarKelas($ctx['id_kelas'], $ctx['id_tahun_ajaran'], $sem, $hari, 200, 0);
        $slots = (new SlotJamRepository())->daftar(true);

        return [
            'tahun_ajaran'   => $ctx['nama_tahun'],
            'semester'       => $sem,
            'semester_aktif' => $ctx['semester_aktif'],
            'nama_kelas'     => $ctx['nama_kelas'],
            'slots'          => $slots,
            'items'          => $items,
        ];
    }

    /** Jadwal piket kebersihan kelas anak (read-only), menandai hari & anggota yang termasuk anak sendiri. */
    public function piket(int $idSiswa): array
    {
        $ctx = (new DataSiswaRepository())->konteksWali($idSiswa)
            ?? throw HttpException::unauthorized(AuthService::PESAN_WALI_GAGAL);

        $rows  = (new JadwalPiketRepository())->daftar($ctx['id_kelas'], $ctx['id_tahun_ajaran']);
        $siswa = (new PiketSiswaRepository())->untuk(array_map(static fn(array $r): int => $r['id_piket'], $rows));

        $hariSaya = [];
        $items = array_map(static function (array $r) use ($siswa, $idSiswa, &$hariSaya): array {
            $anggota = $siswa[$r['id_piket']] ?? [];
            $adaSaya = false;
            $daftar = array_map(static function (array $s) use ($idSiswa, &$adaSaya): array {
                $saya = ((int) $s['id_siswa'] === $idSiswa);
                if ($saya) {
                    $adaSaya = true;
                }
                return [
                    'id_siswa'    => (int) $s['id_siswa'],
                    'nama_siswa'  => (string) $s['nama_siswa'],
                    'adalah_saya' => $saya,
                ];
            }, $anggota);

            if ($adaSaya) {
                $hariSaya[] = $r['hari'];
            }
            return [
                'id_piket'         => $r['id_piket'],
                'hari'             => $r['hari'],
                'keterangan'       => $r['keterangan'],
                'adalah_hari_saya' => $adaSaya,
                'siswa'            => $daftar,
            ];
        }, $rows);

        return [
            'tahun_ajaran'    => $ctx['nama_tahun'],
            'nama_kelas'      => $ctx['nama_kelas'],
            'hari_piket_saya' => $hariSaya,
            'items'           => $items,
        ];
    }

    private function tahunAktif(): \App\Models\TahunAjaran
    {
        return (new TahunAjaranRepository())->aktif() ?? throw HttpException::unauthorized(AuthService::PESAN_WALI_GAGAL);
    }
}
