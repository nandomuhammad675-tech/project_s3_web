<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\HttpException;
use App\Repositories\KelasRepository;
use App\Repositories\LaporanRepository;
use App\Repositories\TahunAjaranRepository;

// Service penyusun laporan semester (rekap absensi & nilai) secara on-the-fly untuk preview JSON dan ekspor Excel.
/**
 * Laporan semester (rekap absensi + rekap nilai), dibuat saat diminta dari data operasional (tanpa tabel rekap).
 * Dipakai untuk preview JSON dan ekspor Excel; struktur datanya sama.
 */
final class LaporanService
{
    // Batasan akses Guru: hanya boleh akses kelas sendiri pada tahun ajaran aktif (403 jika tahun ajaran beda).
    /**
     * Guru: hanya kelas sendiri dan hanya tahun ajaran aktif (selain itu 403). $g = konteks GuruMiddleware.
     * Parameter $p dari AkademikValidator::laporan; 'kelas' dari klien diabaikan untuk Guru.
     */
    public function untukGuru(array $g, array $p): array
    {
        if ($g['id_tahun_ajaran'] === null || (int) $p['id_tahun_ajaran'] !== (int) $g['id_tahun_ajaran']) {
            throw HttpException::forbidden('Guru hanya dapat melihat atau mengunduh laporan tahun ajaran aktif.');
        }
        return $this->saring($this->susun((int) $g['id_tahun_ajaran'], $p['semester'], (int) $g['id_kelas']), $p);
    }

    // Akses Admin: bebas pilih tahun ajaran; jika kelas dipilih, wajib milik tahun ajaran tsb (422 jika tidak cocok).
    /** Admin: seluruh tahun ajaran; kelas opsional (harus milik tahun ajaran tsb). */
    public function untukAdmin(array $p): array
    {
        if ($p['id_kelas'] !== null) {
            $k = (new KelasRepository())->cari($p['id_kelas']);
            if ($k === null || $k->idTahunAjaran !== (int) $p['id_tahun_ajaran']) {
                throw HttpException::unprocessable('Kelas tidak ditemukan pada tahun ajaran tersebut.', ['kelas' => 'Kelas tidak valid untuk tahun ajaran ini.']);
            }
        }
        return $this->saring($this->susun((int) $p['id_tahun_ajaran'], $p['semester'], $p['id_kelas']), $p);
    }

    // Saring laporan opsional per id_siswa dan/atau id_mapel, lalu hitung ulang meta nama siswa & maks_uh.
    /**
     * Saring per siswa (laporan per anak) dan/atau per mata pelajaran. Tanpa filter, data tidak berubah.
     * Siswa yang dipilih: absensi dan nilai hanya miliknya; sheet kelas lain tanpa data tidak dibuat oleh exporter.
     */
    private function saring(array $laporan, array $p): array
    {
        $idSiswa = $p['id_siswa'] ?? null;
        $idMapel = $p['id_mapel'] ?? null;
        if ($idSiswa === null && $idMapel === null) {
            return $laporan;
        }
        foreach ($laporan['kelas'] as &$k) {
            if ($idSiswa !== null) {
                $k['absensi'] = array_values(array_filter($k['absensi'], static fn(array $r): bool => (int) $r['id_siswa'] === (int) $idSiswa));
            }
            $k['nilai'] = array_values(array_filter(
                $k['nilai'],
                static fn(array $r): bool => ($idSiswa === null || (int) $r['id_siswa'] === (int) $idSiswa)
                    && ($idMapel === null || (int) $r['id_mapel'] === (int) $idMapel)
            ));
        }
        unset($k);
        // Jika filter per siswa aktif, buang kelas yang tidak memiliki data agar tidak jadi sheet kosong saat ekspor.
        if ($idSiswa !== null) {
            $laporan['kelas'] = array_values(array_filter($laporan['kelas'], static fn(array $k): bool => $k['absensi'] || $k['nilai']));
            $nama = $laporan['kelas'][0]['absensi'][0]['nama_siswa'] ?? ($laporan['kelas'][0]['nilai'][0]['nama_siswa'] ?? null);
            $laporan['meta']['siswa'] = $nama;
        }
        $maks = 0;
        foreach ($laporan['kelas'] as $k) {
            foreach ($k['nilai'] as $r) {
                $maks = max($maks, $r['uh'] ? max(array_keys($r['uh'])) : 0);
            }
        }
        $laporan['meta']['maks_uh'] = $maks;
        return $laporan;
    }

    // Susun data laporan utuh: cek tahun ajaran (404), bangun peta kelas, rekap absensi, dan pivot nilai per mapel.
    private function susun(int $idTahun, string $semester, ?int $idKelas): array
    {
        $tahun = (new TahunAjaranRepository())->cari($idTahun) ?? throw HttpException::notFound('Tahun ajaran tidak ditemukan.');
        $repo  = new LaporanRepository();

        $kelasList = $repo->kelas($idTahun, $idKelas);
        $peta = [];
        foreach ($kelasList as $k) {
            $peta[$k['id_kelas']] = $k + ['absensi' => [], 'nilai' => []];
        }

        // Hitung total absensi (H+S+I+A) per siswa sekaligus lacak rentang tanggal awal-akhir absensi.
        $awal = $akhir = null;
        foreach ($repo->rekapAbsensi($idTahun, $semester, $idKelas) as $r) {
            $r['total'] = $r['hadir'] + $r['sakit'] + $r['izin'] + $r['alpa'];
            if ($r['tanggal_awal'] !== null && ($awal === null || $r['tanggal_awal'] < $awal)) {
                $awal = $r['tanggal_awal'];
            }
            if ($r['tanggal_akhir'] !== null && ($akhir === null || $r['tanggal_akhir'] > $akhir)) {
                $akhir = $r['tanggal_akhir'];
            }
            unset($r['tanggal_awal'], $r['tanggal_akhir']);
            if (isset($peta[$r['id_kelas']])) {
                $peta[$r['id_kelas']]['absensi'][] = $r;
            }
        }

        // Nilai: satu baris per siswa+mapel; UH sebagai peta nomor => nilai.
        $maksUh = 0;
        foreach ($repo->nilai($idTahun, $semester, $idKelas) as $r) {
            if (!isset($peta[$r['id_kelas']])) {
                continue;
            }
            $kunci = $r['id_siswa'] . '|' . $r['id_mapel'];
            $baris = &$peta[$r['id_kelas']]['nilai'];
            $baris[$kunci] ??= [
                'id_siswa' => $r['id_siswa'],
                'nisn' => $r['nisn'], 'nama_siswa' => $r['nama_siswa'], 'nomor_absen' => $r['nomor_absen'],
                'id_siswa' => $r['id_siswa'], 'id_mapel' => $r['id_mapel'], 'kode_mapel' => $r['kode_mapel'], 'nama_mapel' => $r['nama_mapel'], 'uh' => [], 'asts' => null, 'asas' => null,
            ];
            if ($r['jenis'] === 'UH') {
                $baris[$kunci]['uh'][$r['nomor_uh']] = $r['nilai'];
                $maksUh = max($maksUh, (int) $r['nomor_uh']);
            } else {
                $baris[$kunci][strtolower($r['jenis'])] = $r['nilai'];
            }
            unset($baris);
        }

        $kelas = array_values(array_map(static function (array $k): array {
            $k['nilai'] = array_values($k['nilai']);
            return $k;
        }, $peta));

        // Kembalikan struktur standar berisi metadata laporan (sekolah, periode, maks_uh) dan daftar data per kelas.
        return [
            'meta' => [
                'sekolah'        => (string) Config::env('SCHOOL_NAME', 'SDN Kedungsari 1'),
                'tahun_ajaran'   => $tahun->namaTahun,
                'id_tahun_ajaran' => $tahun->idTahunAjaran,
                'semester'       => $semester,
                'kelas'          => $idKelas === null ? 'Semua kelas' : ($kelasList[0]['nama_kelas'] ?? '-'),
                'periode_absensi' => ['awal' => $awal, 'akhir' => $akhir],
                'maks_uh'        => $maksUh,
                'tanggal_ekspor' => (new \DateTimeImmutable('now'))->format('Y-m-d H:i'),
            ],
            'kelas' => $kelas,
        ];
    }
}